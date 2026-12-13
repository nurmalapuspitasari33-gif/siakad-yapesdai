<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\NilaiPkl;
use App\Models\SertifikatPklSetting;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\PklLearningObjectives;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SertifikatPklController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->renderIndex($request);
    }

    public function adminIndex(Request $request): Response
    {
        return $this->renderIndex($request, true);
    }

    private function renderIndex(Request $request, bool $isAdmin = false): Response
    {
        $user = $request->user();
        $assignedConcentrations = $isAdmin ? collect() : $this->assignedConcentrations($user);
        $activeYear = TahunAjaran::query()
            ->where('is_aktif', true)
            ->first(['id', 'nama_tahun', 'semester']);
        $classesQuery = Kelas::query()
            ->where('tingkat', 12)
            ->with('konsentrasiKeahlian:id,kode_konsentrasi,nama_konsentrasi,tujuan_pembelajaran_pkl')
            ->orderBy('nama_kelas');

        if (! $isAdmin) {
            $classesQuery->whereIn('konsentrasi_keahlian_id', $assignedConcentrations);
        }

        $classes = $activeYear?->semester === 'ganjil'
            ? $classesQuery
                ->where('tahun_ajaran_id', $activeYear->id)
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
        $setting = $selectedClass
            ? SertifikatPklSetting::query()->firstOrCreate([
                'konsentrasi_keahlian_id' => $selectedClass->konsentrasi_keahlian_id,
            ])
            : null;
        $students = $selectedClass
            ? Siswa::query()
                ->where('kelas_id', $selectedClass->id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->orderBy('id')
                ->get(['id', 'nama_lengkap', 'nisn'])
            : collect();

        $numberOffset = 0;
        $concentrationCode = $selectedClass?->konsentrasiKeahlian?->kode_konsentrasi ?? '';
        $objectives = PklLearningObjectives::normalize(
            $selectedClass?->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
        );
        $studentRows = $students->map(function (Siswa $student, int $index) use (
            $records,
            $setting,
            $concentrationCode,
            $objectives,
            &$numberOffset,
        ): array {
            $record = $records->get($student->id);
            $studentObjectives = PklLearningObjectives::normalize(
                $record?->tujuan_pembelajaran_pkl ?? $objectives,
            );
            $scores = $this->scores($record, count($studentObjectives));
            $summary = $this->scoreSummary($scores, count($studentObjectives));
            $readyToPrint = $record !== null
                && $summary['rata_rata'] !== null
                && filled($record->tempat_pkl)
                && $record->tanggal_mulai !== null
                && $record->tanggal_selesai !== null
                && filled($record->nama_instruktur);
            $number = $readyToPrint
                ? $this->certificateNumber($setting, $numberOffset++, $this->issueDate($setting), $concentrationCode)
                : null;

            return [
                'id' => $student->id,
                'nomor' => $index + 1,
                'nama_lengkap' => $student->nama_lengkap,
                'nisn' => $student->nisn,
                'tempat_pkl' => $record?->tempat_pkl,
                'rata_rata' => $summary['rata_rata'],
                'predikat' => $summary['predikat'],
                'nomor_sertifikat' => $number,
                'siap_cetak' => $readyToPrint,
            ];
        });

        return Inertia::render('Guru/SertifikatPkl/Index', [
            'kelasOptions' => $classes->map(fn (Kelas $class): array => [
                'id' => $class->id,
                'nama_kelas' => $class->nama_kelas,
                'nama_konsentrasi' => $class->konsentrasiKeahlian?->nama_konsentrasi,
                'kode_konsentrasi' => $class->konsentrasiKeahlian?->kode_konsentrasi,
            ]),
            'selectedKelasId' => (string) ($selectedClass?->id ?? ''),
            'kelas' => $selectedClass ? [
                'id' => $selectedClass->id,
                'nama_kelas' => $selectedClass->nama_kelas,
                'nama_konsentrasi' => $selectedClass->konsentrasiKeahlian?->nama_konsentrasi,
                'kode_konsentrasi' => $selectedClass->konsentrasiKeahlian?->kode_konsentrasi,
                'kode_sertifikat' => $this->certificateConcentrationCode(
                    $selectedClass->konsentrasiKeahlian?->kode_konsentrasi ?? '',
                ),
            ] : null,
            'students' => $studentRows,
            'summary' => [
                'jumlah_siswa' => $studentRows->count(),
                'siap_cetak' => $studentRows->where('siap_cetak', true)->count(),
            ],
            'settings' => [
                'nomor_awal' => $setting?->nomor_awal ?? '001',
                'tempat_terbit' => $setting?->tempat_terbit ?? 'Cilacap',
                'tanggal_terbit' => $setting?->tanggal_terbit?->format('Y-m-d') ?? now()->toDateString(),
                'bg_sertifikat_depan_url' => $selectedClass
                    ? $this->assetUrl($setting?->bg_sertifikat_depan, $selectedClass->id, 'depan', $isAdmin)
                    : null,
                'bg_sertifikat_belakang_url' => $selectedClass
                    ? $this->assetUrl($setting?->bg_sertifikat_belakang, $selectedClass->id, 'belakang', $isAdmin)
                    : null,
            ],
            'tahunAjaran' => $activeYear ? [
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function asset(Request $request, int $kelasId, string $asset): StreamedResponse
    {
        return $this->streamAsset($request, $kelasId, $asset);
    }

    public function adminAsset(Request $request, int $kelasId, string $asset): StreamedResponse
    {
        return $this->streamAsset($request, $kelasId, $asset, true);
    }

    private function streamAsset(
        Request $request,
        int $kelasId,
        string $asset,
        bool $isAdmin = false,
    ): StreamedResponse {
        $class = $this->authorizedClass($request->user(), $kelasId, $this->activeGanjilYear(), $isAdmin);
        $setting = SertifikatPklSetting::query()
            ->where('konsentrasi_keahlian_id', $class->konsentrasi_keahlian_id)
            ->firstOrFail();
        $attribute = match ($asset) {
            'depan' => 'bg_sertifikat_depan',
            'belakang' => 'bg_sertifikat_belakang',
            default => null,
        };
        abort_unless(is_string($attribute), 404);

        $path = $setting->getAttribute($attribute);
        abort_unless(is_string($path) && Storage::disk('public')->exists($path), 404);

        $stream = Storage::disk('public')->readStream($path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(
            static function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            },
            200,
            [
                'Content-Type' => $this->assetMimeType($path),
                'Content-Disposition' => 'inline; filename="'.basename($path).'"',
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        return $this->saveSettings($request);
    }

    public function adminUpdateSettings(Request $request): RedirectResponse
    {
        return $this->saveSettings($request, true);
    }

    private function saveSettings(Request $request, bool $isAdmin = false): RedirectResponse
    {
        $activeYear = $this->activeGanjilYear();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'nomor_awal' => ['required', 'regex:/^\d{1,6}$/'],
            'tempat_terbit' => ['required', 'string', 'max:120'],
            'tanggal_terbit' => ['required', 'date_format:Y-m-d'],
            'bg_sertifikat_depan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:8192'],
            'bg_sertifikat_belakang' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:8192'],
        ]);
        $class = $this->authorizedClass($request->user(), (int) $validated['kelas_id'], $activeYear, $isAdmin);
        $uploadedPaths = [];

        try {
            $directory = 'sertifikat/konsentrasi_'.$class->konsentrasi_keahlian_id;
            $uploadDirectories = [
                'bg_sertifikat_depan' => $directory,
                'bg_sertifikat_belakang' => $directory,
            ];
            foreach ($uploadDirectories as $field => $directory) {
                if (! $request->hasFile($field)) {
                    continue;
                }

                $path = $request->file($field)->store($directory, 'public');
                if (! is_string($path)) {
                    throw new RuntimeException('Berkas sertifikat gagal disimpan.');
                }

                $uploadedPaths[$field] = $path;
            }
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($uploadedPaths);

            throw $exception;
        }

        $oldPaths = [];

        try {
            DB::transaction(function () use ($class, $validated, $uploadedPaths, &$oldPaths): void {
                $setting = SertifikatPklSetting::query()->where([
                    'konsentrasi_keahlian_id' => $class->konsentrasi_keahlian_id,
                ])->first();
                $oldPaths = array_intersect_key(
                    $setting?->only(array_keys($uploadedPaths)) ?? [],
                    $uploadedPaths,
                );
                SertifikatPklSetting::query()->updateOrCreate(
                    ['konsentrasi_keahlian_id' => $class->konsentrasi_keahlian_id],
                    [
                        'nomor_awal' => $validated['nomor_awal'],
                        'tempat_terbit' => $validated['tempat_terbit'],
                        'tanggal_terbit' => $validated['tanggal_terbit'],
                        ...$uploadedPaths,
                    ],
                );
            });
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($uploadedPaths);

            throw $exception;
        }

        foreach ($oldPaths as $oldPath) {
            if (
                is_string($oldPath)
                && Storage::disk('public')->exists($oldPath)
                && ! Storage::disk('public')->delete($oldPath)
            ) {
                return to_route($isAdmin ? 'admin.sertifikat-pkl.index' : 'guru.sertifikat-pkl.index', ['kelas_id' => $class->id])
                    ->with('error', 'Pengaturan tersimpan, tetapi berkas lama gagal dihapus.');
            }
        }

        return to_route($isAdmin ? 'admin.sertifikat-pkl.index' : 'guru.sertifikat-pkl.index', ['kelas_id' => $class->id])
            ->with('success', 'Pengaturan sertifikat PKL berhasil disimpan.');
    }

    public function print(Request $request): Response
    {
        return $this->renderPrint($request);
    }

    public function adminPrint(Request $request): Response
    {
        return $this->renderPrint($request, true);
    }

    private function renderPrint(Request $request, bool $isAdmin = false): Response
    {
        $activeYear = $this->activeGanjilYear();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'semua' => ['sometimes', 'boolean'],
            'siswa_id' => [
                Rule::requiredIf(fn (): bool => ! $request->boolean('semua')),
                'nullable',
                'integer',
            ],
        ]);
        $class = $this->authorizedClass($request->user(), (int) $validated['kelas_id'], $activeYear, $isAdmin);
        $students = Siswa::query()
            ->where('kelas_id', $class->id)
            ->where('status_siswa', 'aktif')
            ->orderBy('nama_lengkap')
            ->orderBy('id')
            ->get(['id', 'nama_lengkap']);

        if (! $request->boolean('semua')) {
            abort_unless($students->contains('id', (int) $validated['siswa_id']), 404);
        }

        $records = NilaiPkl::query()
            ->where('kelas_id', $class->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', 'ganjil')
            ->whereIn('siswa_id', $students->pluck('id'))
            ->get()
            ->keyBy('siswa_id');
        $setting = SertifikatPklSetting::query()
            ->where('konsentrasi_keahlian_id', $class->konsentrasi_keahlian_id)
            ->first();
        $issueDate = $this->issueDate($setting);
        $numberOffset = 0;
        $concentrationCode = $class->konsentrasiKeahlian?->kode_konsentrasi ?? '';
        $certificates = $students
            ->map(function (Siswa $student) use ($records, $setting, $issueDate, $class, $concentrationCode, &$numberOffset): ?array {
                $record = $records->get($student->id);
                $objectives = PklLearningObjectives::normalize(
                    $record?->tujuan_pembelajaran_pkl
                        ?? $class->konsentrasiKeahlian?->tujuan_pembelajaran_pkl,
                );
                $scores = $this->scores($record, count($objectives));
                $summary = $this->scoreSummary($scores, count($objectives));

                if (
                    $record === null
                    || $summary['rata_rata'] === null
                    || blank($record->tempat_pkl)
                    || $record->tanggal_mulai === null
                    || $record->tanggal_selesai === null
                    || blank($record->nama_instruktur)
                ) {
                    return null;
                }

                $certificateObjectives = [];
                foreach ($objectives as $index => $objective) {
                    $certificateObjectives[] = [
                        'tujuan' => $objective['tujuan'],
                        'skor' => $scores[$index],
                    ];
                }

                return [
                    'id' => $student->id,
                    'nama_siswa' => $student->nama_lengkap,
                    'konsentrasi_keahlian' => $class->konsentrasiKeahlian?->nama_konsentrasi ?? '',
                    'tempat_pkl' => $record->tempat_pkl,
                    'tanggal_mulai' => $this->formatIndonesianDate($record->tanggal_mulai),
                    'tanggal_selesai' => $this->formatIndonesianDate($record->tanggal_selesai),
                    'nama_instruktur' => $record->nama_instruktur,
                    'tujuan_pembelajaran' => $certificateObjectives,
                    'rata_rata' => $summary['rata_rata'],
                    'predikat' => $summary['predikat'],
                    'nomor_sertifikat' => $this->certificateNumber($setting, $numberOffset++, $issueDate, $concentrationCode),
                    'tempat_terbit' => $setting?->tempat_terbit ?? 'Cilacap',
                    'tanggal_sertifikat' => $this->formatIndonesianDate($issueDate),
                    'tahun_sertifikat' => $issueDate->format('Y'),
                ];
            })
            ->filter()
            ->values();

        if (! $request->boolean('semua')) {
            $certificates = $certificates
                ->where('id', (int) $validated['siswa_id'])
                ->values();
        }

        if (! $request->boolean('semua') && $certificates->isEmpty()) {
            abort(404);
        }

        return Inertia::render('Guru/SertifikatPkl/Print', [
            'kelasId' => (string) $class->id,
            'kelasNama' => $class->nama_kelas,
            'latar' => [
                'depan' => $this->assetUrl($setting?->bg_sertifikat_depan, $class->id, 'depan', $isAdmin),
                'belakang' => $this->assetUrl($setting?->bg_sertifikat_belakang, $class->id, 'belakang', $isAdmin),
            ],
            'certificates' => $certificates,
        ]);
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

    private function authorizedClass(
        User $user,
        int $classId,
        TahunAjaran $activeYear,
        bool $isAdmin = false,
    ): Kelas {
        $query = Kelas::query()
            ->whereKey($classId)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('tingkat', 12)
            ->with('konsentrasiKeahlian:id,kode_konsentrasi,nama_konsentrasi,tujuan_pembelajaran_pkl');

        if ($isAdmin) {
            abort_unless($user->role === 'admin', 403);
        } else {
            $query->whereIn('konsentrasi_keahlian_id', $this->assignedConcentrations($user));
        }

        return $query->firstOrFail();
    }

    private function assetMimeType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    /**
     * @return array<int, int|null>
     */
    private function scores(?NilaiPkl $record, int $objectiveCount): array
    {
        return array_map(function (int $index) use ($record): ?int {
            $score = $record?->skor_tujuan_pembelajaran[$index]
                ?? $record?->{'tp'.($index + 1).'_skor'};

            return is_numeric($score) ? (int) $score : null;
        }, range(0, $objectiveCount - 1));
    }

    /**
     * @param  array<int, int|null>  $scores
     * @return array{rata_rata: float|null, predikat: string|null}
     */
    private function scoreSummary(array $scores, int $objectiveCount): array
    {
        if ($objectiveCount === 0 || count(array_filter($scores, static fn (?int $score): bool => $score !== null)) !== $objectiveCount) {
            return ['rata_rata' => null, 'predikat' => null];
        }

        $average = round(array_sum($scores) / $objectiveCount, 2);

        return [
            'rata_rata' => $average,
            'predikat' => match (true) {
                $average < 60 => 'Kurang (K)',
                $average < 75 => 'Cukup (C)',
                $average < 90 => 'Baik (B)',
                default => 'Sangat Baik (SB)',
            },
        ];
    }

    private function issueDate(?SertifikatPklSetting $setting): Carbon
    {
        return $setting?->tanggal_terbit ?? now()->startOfDay();
    }

    private function certificateNumber(
        ?SertifikatPklSetting $setting,
        int $offset,
        Carbon $issueDate,
        string $concentrationCode,
    ): string {
        $start = (string) ($setting?->nomor_awal ?? '001');
        $number = str_pad((string) ((int) $start + $offset), max(3, strlen($start)), '0', STR_PAD_LEFT);
        $certificateConcentrationCode = $this->certificateConcentrationCode($concentrationCode);

        return "{$number}/PKL/{$certificateConcentrationCode}/SMK.ALM./KSG/XII/{$issueDate->format('Y')}";
    }

    private function certificateConcentrationCode(string $concentrationCode): string
    {
        return match (strtoupper($concentrationCode)) {
            'KK01' => 'TKR',
            'KK02' => 'TSM',
            'KK03' => 'AK',
            'KK04' => 'FI',
            default => strtoupper($concentrationCode),
        };
    }

    private function formatIndonesianDate(?Carbon $date): string
    {
        if ($date === null) {
            return '';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $date->format('j').' '.$months[(int) $date->format('n')].' '.$date->format('Y');
    }

    private function assetUrl(?string $path, int $classId, string $asset, bool $isAdmin = false): ?string
    {
        return is_string($path) && Storage::disk('public')->exists($path)
            ? route($isAdmin ? 'admin.sertifikat-pkl.asset' : 'guru.sertifikat-pkl.asset', [
                'kelasId' => $classId,
                'asset' => $asset,
                'v' => hash('sha256', $path),
            ])
            : null;
    }

    /**
     * @param  array<string, string>  $paths
     */
    private function deleteStoredPaths(array $paths): void
    {
        foreach ($paths as $path) {
            if (Storage::disk('public')->exists($path) && ! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('Berkas latar sertifikat gagal dibersihkan setelah penyimpanan gagal.');
            }
        }
    }
}
