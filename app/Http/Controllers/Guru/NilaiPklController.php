<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\NilaiPkl;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\PklLearningObjectives;
use App\Support\SpreadsheetFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiPklController extends Controller
{
    private const IMPORT_HEADERS = [
        'nama_lengkap',
        'nisn',
        'tp1_skor',
        'tp1_deskripsi',
        'tp2_skor',
        'tp2_deskripsi',
        'tp3_skor',
        'tp3_deskripsi',
        'tp4_skor',
        'tp4_deskripsi',
        'catatan_pkl',
        'tanggal_mulai',
        'tanggal_selesai',
        'tempat_pkl',
        'nama_pembimbing',
        'nama_instruktur',
        'sakit',
        'izin',
        'tanpa_keterangan',
        'catatan_wali_kelas',
    ];

    private const IMPORT_HEADER_ALIASES = [
        'nama' => 'nama_lengkap',
        'nama siswa' => 'nama_lengkap',
        'nama peserta didik' => 'nama_lengkap',
        'tp 1 skor' => 'tp1_skor',
        'skor tp 1' => 'tp1_skor',
        'tp 1 deskripsi' => 'tp1_deskripsi',
        'deskripsi tp 1' => 'tp1_deskripsi',
        'tp 2 skor' => 'tp2_skor',
        'skor tp 2' => 'tp2_skor',
        'tp 2 deskripsi' => 'tp2_deskripsi',
        'deskripsi tp 2' => 'tp2_deskripsi',
        'tp 3 skor' => 'tp3_skor',
        'skor tp 3' => 'tp3_skor',
        'tp 3 deskripsi' => 'tp3_deskripsi',
        'deskripsi tp 3' => 'tp3_deskripsi',
        'tp 4 skor' => 'tp4_skor',
        'skor tp 4' => 'tp4_skor',
        'tp 4 deskripsi' => 'tp4_deskripsi',
        'deskripsi tp 4' => 'tp4_deskripsi',
        'catatan' => 'catatan_pkl',
        'pembimbing' => 'nama_pembimbing',
        'instruktur' => 'nama_instruktur',
        'tanpa keterangan' => 'tanpa_keterangan',
        'catatan wali' => 'catatan_wali_kelas',
    ];

    public function template(Request $request): StreamedResponse
    {
        abort_unless($this->assignedConcentrations($request->user())->isNotEmpty(), 403);
        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);
        $headers = self::IMPORT_HEADERS;

        if (isset($filters['kelas_id'])) {
            $class = $this->authorizedClass(
                $request->user(),
                (int) $filters['kelas_id'],
                $this->activeGanjilYear(),
            );
            $objectives = PklLearningObjectives::normalize(
                $class->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
            );
            $headers = $this->templateHeaders(count($objectives));
        }

        return SpreadsheetFile::downloadTemplate(
            'template-leger-pkl.xlsx',
            $headers,
            'LEGER',
            7,
        );
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $assignedConcentrations = $this->assignedConcentrations($user);
        $activeYear = TahunAjaran::query()
            ->where('is_aktif', true)
            ->first(['id', 'nama_tahun', 'semester']);
        $classes = $activeYear?->semester === 'ganjil'
            ? Kelas::query()
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('tingkat', 12)
                ->whereIn('konsentrasi_keahlian_id', $assignedConcentrations)
                ->with('konsentrasiKeahlian:id,nama_konsentrasi,tujuan_pembelajaran_pkl')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat', 'konsentrasi_keahlian_id', 'tahun_ajaran_id'])
            : collect();
        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);
        $selectedClassId = (int) ($filters['kelas_id'] ?? $classes->first()?->id ?? 0);

        if ($selectedClassId > 0 && ! $classes->contains('id', $selectedClassId)) {
            abort(404);
        }

        $selectedClass = $classes->firstWhere('id', $selectedClassId);
        $records = $selectedClass
            ? NilaiPkl::query()
                ->where('kelas_id', $selectedClass->id)
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('semester', 'ganjil')
                ->get()
                ->keyBy('siswa_id')
            : collect();
        $objectives = PklLearningObjectives::normalize(
            $records->first()?->tujuan_pembelajaran_pkl
                ?? $selectedClass?->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
        );
        $students = $selectedClass
            ? Siswa::query()
                ->where('kelas_id', $selectedClass->id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nisn'])
                ->map(function (Siswa $student) use ($records): array {
                    $record = $records->get($student->id);

                    return [
                        'id' => $student->id,
                        'nama_lengkap' => $student->nama_lengkap,
                        'nisn' => $student->nisn,
                        'nilai_pkl' => $record?->only([
                            'tempat_pkl',
                            'tanggal_mulai',
                            'tanggal_selesai',
                            'nama_pembimbing',
                            'nama_instruktur',
                            'tujuan_pembelajaran_pkl',
                            'skor_tujuan_pembelajaran',
                            'tp1_skor',
                            'tp1_deskripsi',
                            'tp2_skor',
                            'tp2_deskripsi',
                            'tp3_skor',
                            'tp3_deskripsi',
                            'tp4_skor',
                            'tp4_deskripsi',
                            'catatan_pkl',
                            'sakit',
                            'izin',
                            'tanpa_keterangan',
                        ]) ?? [],
                    ];
                })
            : collect();

        return Inertia::render('Guru/NilaiPkl/Index', [
            'kelasOptions' => $classes->map(fn (Kelas $class): array => [
                'id' => $class->id,
                'nama_kelas' => $class->nama_kelas,
                'nama_konsentrasi' => $class->konsentrasiKeahlian?->nama_konsentrasi,
            ]),
            'selectedKelasId' => (string) ($selectedClass?->id ?? ''),
            'kelas' => $selectedClass ? [
                'id' => $selectedClass->id,
                'nama_kelas' => $selectedClass->nama_kelas,
            ] : null,
            'siswas' => $students,
            'tahunAjaran' => $activeYear ? [
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'tujuanPembelajaran' => $objectives,
            'tujuanPembelajaranDefault' => PklLearningObjectives::DEFAULT_OBJECTIVES,
            'konsentrasiDitugaskan' => $user->penugasanKaprogKonsentrasis()
                ->with('konsentrasiKeahlian:id,nama_konsentrasi')
                ->get()
                ->pluck('konsentrasiKeahlian.nama_konsentrasi')
                ->filter()
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $activeYear = $this->activeGanjilYear();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'records' => ['required', 'array', 'min:1'],
            'records.*.siswa_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'tujuan_pembelajaran' => ['nullable', 'array', 'min:1'],
            'tujuan_pembelajaran.*.tujuan' => ['required', 'string', 'max:1000'],
            'tujuan_pembelajaran.*.deskripsi' => ['nullable', 'string', 'max:5000'],
            'records.*.skor_tujuan_pembelajaran' => ['nullable', 'array'],
            'records.*.skor_tujuan_pembelajaran.*' => ['nullable', 'integer', 'between:0,100'],
            'records.*.tempat_pkl' => ['nullable', 'string', 'max:255'],
            'records.*.tanggal_mulai' => ['nullable', 'date'],
            'records.*.tanggal_selesai' => ['nullable', 'date', 'after_or_equal:records.*.tanggal_mulai'],
            'records.*.nama_pembimbing' => ['nullable', 'string', 'max:255'],
            'records.*.nama_instruktur' => ['nullable', 'string', 'max:255'],
            'records.*.tp1_skor' => ['nullable', 'integer', 'between:0,100'],
            'records.*.tp1_deskripsi' => ['nullable', 'string', 'max:5000'],
            'records.*.tp2_skor' => ['nullable', 'integer', 'between:0,100'],
            'records.*.tp2_deskripsi' => ['nullable', 'string', 'max:5000'],
            'records.*.tp3_skor' => ['nullable', 'integer', 'between:0,100'],
            'records.*.tp3_deskripsi' => ['nullable', 'string', 'max:5000'],
            'records.*.tp4_skor' => ['nullable', 'integer', 'between:0,100'],
            'records.*.tp4_deskripsi' => ['nullable', 'string', 'max:5000'],
            'records.*.catatan_pkl' => ['nullable', 'string', 'max:5000'],
            'records.*.sakit' => ['nullable', 'integer', 'min:0', 'max:365'],
            'records.*.izin' => ['nullable', 'integer', 'min:0', 'max:365'],
            'records.*.tanpa_keterangan' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);
        $class = $this->authorizedClass($request->user(), (int) $validated['kelas_id'], $activeYear);
        $concentration = $class->konsentrasiKeahlian;
        abort_unless($concentration, 404);
        $objectives = PklLearningObjectives::normalize(
            $validated['tujuan_pembelajaran'] ?? $concentration->tujuan_pembelajaran_pkl,
        );
        $records = collect($validated['records'])
            ->map(function (array $record, int $index) use ($objectives): array {
                $scores = $record['skor_tujuan_pembelajaran'] ?? array_map(
                    fn (int $number): mixed => $record["tp{$number}_skor"] ?? null,
                    range(1, count($objectives)),
                );

                if (count($scores) !== count($objectives)) {
                    throw ValidationException::withMessages([
                        "records.{$index}.skor_tujuan_pembelajaran" => 'Jumlah skor harus sama dengan jumlah tujuan pembelajaran.',
                    ]);
                }

                $record['skor_tujuan_pembelajaran'] = array_map(
                    fn (mixed $score): ?int => filled($score) ? (int) $score : null,
                    array_values($scores),
                );

                return $record;
            });
        $now = now();
        $rows = $records
            ->map(function (array $record) use ($class, $activeYear, $now, $objectives): array {
                return [
                    ...$this->recordValues($record, $objectives),
                    'tujuan_pembelajaran_pkl' => json_encode($objectives, JSON_THROW_ON_ERROR),
                    'siswa_id' => $record['siswa_id'],
                    'kelas_id' => $class->id,
                    'tahun_ajaran_id' => $activeYear->id,
                    'semester' => 'ganjil',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->all();

        DB::transaction(function () use ($rows, $concentration, $objectives): void {
            $concentration->update(['tujuan_pembelajaran_pkl' => $objectives]);
            NilaiPkl::query()->upsert(
                $rows,
                ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                [
                    'tujuan_pembelajaran_pkl',
                    'skor_tujuan_pembelajaran',
                    'tempat_pkl',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'nama_pembimbing',
                    'nama_instruktur',
                    'tp1_skor',
                    'tp1_deskripsi',
                    'tp2_skor',
                    'tp2_deskripsi',
                    'tp3_skor',
                    'tp3_deskripsi',
                    'tp4_skor',
                    'tp4_deskripsi',
                    'catatan_pkl',
                    'sakit',
                    'izin',
                    'tanpa_keterangan',
                    'updated_at',
                ],
            );
        });

        return to_route('guru.nilai-pkl.index', ['kelas_id' => $class->id])
            ->with('success', 'Nilai dan ketidakhadiran PKL berhasil disimpan.');
    }

    public function import(Request $request): RedirectResponse
    {
        $activeYear = $this->activeGanjilYear();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:5120'],
        ]);
        $class = $this->authorizedClass($request->user(), (int) $validated['kelas_id'], $activeYear);
        $objectives = PklLearningObjectives::normalize(
            $class->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
        );
        $objectiveCount = max(4, count($objectives));
        $importHeaders = $this->importHeaders($objectiveCount);
        $importHeaderAliases = self::IMPORT_HEADER_ALIASES;
        $optionalHeaders = ['nama_lengkap', 'nisn'];

        foreach (range(1, $objectiveCount) as $number) {
            $optionalHeaders[] = "tp{$number}_skor";
            $optionalHeaders[] = "tp{$number}_deskripsi";

            if ($number > 4) {
                $importHeaderAliases["tp {$number} skor"] = "tp{$number}_skor";
                $importHeaderAliases["skor tp {$number}"] = "tp{$number}_skor";
            }
        }
        $rows = SpreadsheetFile::readRows(
            $validated['file'],
            $importHeaders,
            $importHeaderAliases,
            $optionalHeaders,
            'LEGER',
            7,
        );
        $students = Siswa::query()
            ->where('kelas_id', $class->id)
            ->where('status_siswa', 'aktif')
            ->get(['id', 'nama_lengkap', 'nisn']);
        $studentsByNisn = $students
            ->filter(fn (Siswa $student): bool => filled($student->nisn))
            ->keyBy(fn (Siswa $student): string => trim((string) $student->nisn));
        $studentsByName = $students->groupBy(fn (Siswa $student): string => mb_strtolower(trim($student->nama_lengkap)));
        $imported = [];
        $seenStudentIds = [];
        $errors = [];

        foreach ($rows as $item) {
            $data = $item['data'];
            $nisn = trim((string) ($data['nisn'] ?? ''));
            $name = mb_strtolower(trim((string) ($data['nama_lengkap'] ?? '')));
            $student = $nisn !== ''
                ? $studentsByNisn->get($nisn)
                : ($studentsByName->get($name)?->count() === 1 ? $studentsByName->get($name)->first() : null);

            if (! $student) {
                $errors[] = "Baris {$item['row']}: Siswa dengan NISN atau nama tersebut tidak ditemukan secara unik di kelas ini.";

                continue;
            }

            if (isset($seenStudentIds[$student->id])) {
                $errors[] = "Baris {$item['row']}: Siswa tercantum lebih dari sekali.";

                continue;
            }

            $seenStudentIds[$student->id] = true;
            $rowRules = [
                'tanggal_mulai' => ['nullable', 'date'],
                'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
                'tempat_pkl' => ['nullable', 'string', 'max:255'],
                'nama_pembimbing' => ['nullable', 'string', 'max:255'],
                'nama_instruktur' => ['nullable', 'string', 'max:255'],
                'catatan_pkl' => ['nullable', 'string', 'max:5000'],
                'sakit' => ['nullable', 'integer', 'min:0', 'max:365'],
                'izin' => ['nullable', 'integer', 'min:0', 'max:365'],
                'tanpa_keterangan' => ['nullable', 'integer', 'min:0', 'max:365'],
                'catatan_wali_kelas' => ['nullable', 'string', 'max:5000'],
            ];

            foreach (range(1, $objectiveCount) as $number) {
                $rowRules["tp{$number}_skor"] = ['nullable', 'integer', 'between:0,100'];
                $rowRules["tp{$number}_deskripsi"] = ['nullable', 'string', 'max:5000'];
            }

            $rowValidator = Validator::make($data, $rowRules);

            if ($rowValidator->fails()) {
                $errors[] = "Baris {$item['row']}: ".implode(' ', $rowValidator->errors()->all());

                continue;
            }

            $rowData = $rowValidator->validated();
            $rowObjectives = $this->importObjectives($objectives, $rowData);
            $imported[] = [
                ...$this->recordValues($rowData, $rowObjectives, true),
                'tujuan_pembelajaran_pkl' => json_encode($rowObjectives, JSON_THROW_ON_ERROR),
                'catatan_wali_kelas' => $rowData['catatan_wali_kelas'] ?? null,
                'siswa_id' => $student->id,
                'kelas_id' => $class->id,
                'tahun_ajaran_id' => $activeYear->id,
                'semester' => 'ganjil',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => implode("\n", $errors)]);
        }

        DB::transaction(function () use ($imported): void {
            NilaiPkl::query()->upsert(
                $imported,
                ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                [
                    'tujuan_pembelajaran_pkl',
                    'skor_tujuan_pembelajaran',
                    'tempat_pkl',
                    'tanggal_mulai',
                    'tanggal_selesai',
                    'nama_pembimbing',
                    'nama_instruktur',
                    'tp1_skor',
                    'tp1_deskripsi',
                    'tp2_skor',
                    'tp2_deskripsi',
                    'tp3_skor',
                    'tp3_deskripsi',
                    'tp4_skor',
                    'tp4_deskripsi',
                    'catatan_pkl',
                    'sakit',
                    'izin',
                    'tanpa_keterangan',
                    'catatan_wali_kelas',
                    'updated_at',
                ],
            );
        });

        return to_route('guru.nilai-pkl.index', ['kelas_id' => $class->id])
            ->with('success', count($imported).' data rapor PKL berhasil diimpor.');
    }

    /**
     * @return Collection<int, int>
     */
    private function assignedConcentrations(User $user): Collection
    {
        abort_unless($user->role === 'guru', 403);

        $concentrationIds = $user->penugasanKaprogKonsentrasis()->pluck('konsentrasi_keahlian_id');
        abort_unless($concentrationIds->isNotEmpty(), 403);

        return $concentrationIds;
    }

    private function activeGanjilYear(): TahunAjaran
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless($activeYear && $activeYear->semester === 'ganjil', 404);

        return $activeYear;
    }

    private function authorizedClass(User $user, int $classId, TahunAjaran $activeYear): Kelas
    {
        $concentrationIds = $this->assignedConcentrations($user);

        return Kelas::query()
            ->whereKey($classId)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('tingkat', 12)
            ->whereIn('konsentrasi_keahlian_id', $concentrationIds)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function recordValues(array $record, array $objectives, bool $preserveLegacyDescriptions = false): array
    {
        $scores = $record['skor_tujuan_pembelajaran'] ?? array_map(
            fn (int $number): mixed => $record["tp{$number}_skor"] ?? null,
            range(1, count($objectives)),
        );
        $normalizedScores = array_values(array_map(
            fn (mixed $score): ?int => filled($score) ? (int) $score : null,
            $scores,
        ));
        $values = [
            'skor_tujuan_pembelajaran' => json_encode($normalizedScores, JSON_THROW_ON_ERROR),
            'tempat_pkl' => $record['tempat_pkl'] ?? null,
            'tanggal_mulai' => $record['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $record['tanggal_selesai'] ?? null,
            'nama_pembimbing' => $record['nama_pembimbing'] ?? null,
            'nama_instruktur' => $record['nama_instruktur'] ?? null,
            'catatan_pkl' => $record['catatan_pkl'] ?? null,
            'sakit' => (int) ($record['sakit'] ?? 0),
            'izin' => (int) ($record['izin'] ?? 0),
            'tanpa_keterangan' => (int) ($record['tanpa_keterangan'] ?? 0),
        ];

        foreach (range(1, 4) as $number) {
            $objectiveIndex = $number - 1;
            $description = $preserveLegacyDescriptions
                ? ($objectives[$objectiveIndex]['deskripsi'] ?? $record["tp{$number}_deskripsi"] ?? null)
                : ($objectives[$objectiveIndex]['deskripsi'] ?? null);
            $values["tp{$number}_skor"] = $normalizedScores[$objectiveIndex] ?? null;
            $values["tp{$number}_deskripsi"] = $description;
        }

        return $values;
    }

    /**
     * @param  array<int, array{tujuan: string, deskripsi: string}>  $objectives
     * @param  array<string, mixed>  $record
     * @return array<int, array{tujuan: string, deskripsi: string}>
     */
    private function importObjectives(array $objectives, array $record): array
    {
        foreach (range(1, min(4, count($objectives))) as $number) {
            $description = $record["tp{$number}_deskripsi"] ?? null;
            if (filled($description)) {
                $objectives[$number - 1]['deskripsi'] = $description;
            }
        }

        return $objectives;
    }

    /**
     * @return array<int, string>
     */
    private function templateHeaders(int $objectiveCount): array
    {
        return [
            'nama_lengkap',
            'nisn',
            ...array_map(
                fn (int $number): string => "tp{$number}_skor",
                range(1, $objectiveCount),
            ),
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];
    }

    /**
     * @return array<int, string>
     */
    private function importHeaders(int $objectiveCount): array
    {
        $headers = ['nama_lengkap', 'nisn'];

        foreach (range(1, $objectiveCount) as $number) {
            $headers[] = "tp{$number}_skor";
            $headers[] = "tp{$number}_deskripsi";
        }

        return [
            ...$headers,
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];
    }
}
