<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\NilaiPkl;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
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
    private const DEFAULT_TP_DESCRIPTIONS = [
        1 => 'Menunjukkan soft skill yang dibutuhkan dalam dunia kerja.',
        2 => 'Menerapkan norma, prosedur operasional, dan K3LH di lingkungan kerja.',
        3 => 'Menguasai kompetensi teknis sesuai konsentrasi keahlian.',
        4 => 'Memahami alur bisnis di tempat PKL.',
    ];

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

        return SpreadsheetFile::downloadTemplate(
            'template-leger-pkl.xlsx',
            self::IMPORT_HEADERS,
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
                ->with('konsentrasiKeahlian:id,nama_konsentrasi')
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
        $students = $selectedClass
            ? Siswa::query()
                ->where('kelas_id', $selectedClass->id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'nisn'])
                ->map(fn (Siswa $student): array => [
                    'id' => $student->id,
                    'nama_lengkap' => $student->nama_lengkap,
                    'nisn' => $student->nisn,
                    'nilai_pkl' => $records->get($student->id)?->only([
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
                    ]) ?? [],
                ])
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
            'deskripsiDefault' => self::DEFAULT_TP_DESCRIPTIONS,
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
        $now = now();
        $rows = collect($validated['records'])
            ->map(function (array $record) use ($class, $activeYear, $now): array {
                return [
                    ...$this->recordValues($record),
                    'siswa_id' => $record['siswa_id'],
                    'kelas_id' => $class->id,
                    'tahun_ajaran_id' => $activeYear->id,
                    'semester' => 'ganjil',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            })
            ->all();

        DB::transaction(function () use ($rows): void {
            NilaiPkl::query()->upsert(
                $rows,
                ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                [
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
        $rows = SpreadsheetFile::readRows(
            $validated['file'],
            self::IMPORT_HEADERS,
            self::IMPORT_HEADER_ALIASES,
            ['nama_lengkap', 'nisn'],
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
            $rowValidator = Validator::make($data, [
                'tanggal_mulai' => ['nullable', 'date'],
                'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
                'tempat_pkl' => ['nullable', 'string', 'max:255'],
                'nama_pembimbing' => ['nullable', 'string', 'max:255'],
                'nama_instruktur' => ['nullable', 'string', 'max:255'],
                'tp1_skor' => ['nullable', 'integer', 'between:0,100'],
                'tp1_deskripsi' => ['nullable', 'string', 'max:5000'],
                'tp2_skor' => ['nullable', 'integer', 'between:0,100'],
                'tp2_deskripsi' => ['nullable', 'string', 'max:5000'],
                'tp3_skor' => ['nullable', 'integer', 'between:0,100'],
                'tp3_deskripsi' => ['nullable', 'string', 'max:5000'],
                'tp4_skor' => ['nullable', 'integer', 'between:0,100'],
                'tp4_deskripsi' => ['nullable', 'string', 'max:5000'],
                'catatan_pkl' => ['nullable', 'string', 'max:5000'],
                'sakit' => ['nullable', 'integer', 'min:0', 'max:365'],
                'izin' => ['nullable', 'integer', 'min:0', 'max:365'],
                'tanpa_keterangan' => ['nullable', 'integer', 'min:0', 'max:365'],
                'catatan_wali_kelas' => ['nullable', 'string', 'max:5000'],
            ]);

            if ($rowValidator->fails()) {
                $errors[] = "Baris {$item['row']}: ".implode(' ', $rowValidator->errors()->all());

                continue;
            }

            $rowData = $rowValidator->validated();
            $imported[] = [
                ...$this->recordValues($rowData),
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
    private function recordValues(array $record): array
    {
        $record = $this->withDefaultDescriptions($record);

        return [
            'tempat_pkl' => $record['tempat_pkl'] ?? null,
            'tanggal_mulai' => $record['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $record['tanggal_selesai'] ?? null,
            'nama_pembimbing' => $record['nama_pembimbing'] ?? null,
            'nama_instruktur' => $record['nama_instruktur'] ?? null,
            'tp1_skor' => $record['tp1_skor'] ?? null,
            'tp1_deskripsi' => $record['tp1_deskripsi'],
            'tp2_skor' => $record['tp2_skor'] ?? null,
            'tp2_deskripsi' => $record['tp2_deskripsi'],
            'tp3_skor' => $record['tp3_skor'] ?? null,
            'tp3_deskripsi' => $record['tp3_deskripsi'],
            'tp4_skor' => $record['tp4_skor'] ?? null,
            'tp4_deskripsi' => $record['tp4_deskripsi'],
            'catatan_pkl' => $record['catatan_pkl'] ?? null,
            'sakit' => (int) ($record['sakit'] ?? 0),
            'izin' => (int) ($record['izin'] ?? 0),
            'tanpa_keterangan' => (int) ($record['tanpa_keterangan'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function withDefaultDescriptions(array $record): array
    {
        foreach (self::DEFAULT_TP_DESCRIPTIONS as $number => $description) {
            $key = "tp{$number}_deskripsi";

            if (blank($record[$key] ?? null)) {
                $record[$key] = $description;
            }
        }

        return $record;
    }
}
