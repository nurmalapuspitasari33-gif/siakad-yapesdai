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
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SertifikatPklController extends Controller
{
    private const LAYOUT_ELEMENTS = [
        'depan' => [
            'certificate_title',
            'certificate_number',
            'given_label',
            'student_name',
            'details',
            'principal_signature',
            'instructor_signature',
        ],
        'belakang' => [
            'heading_identity',
            'score_table',
            'criteria_box',
        ],
    ];

    private const LAYOUT_FONT_FAMILIES = [
        'Times New Roman',
        'Book Antiqua',
        'Georgia',
        'Arial',
        'Custom Font',
    ];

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
        $setting = $selectedClass
            ? SertifikatPklSetting::query()
                ->where('konsentrasi_keahlian_id', $selectedClass->konsentrasi_keahlian_id)
                ->first()
            : null;
        $defaultLayouts = $this->defaultLayouts();
        $layouts = $this->resolvedLayouts($setting, $defaultLayouts);
        $students = $selectedClass
            ? Siswa::query()
                ->where('kelas_id', $selectedClass->id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->orderBy('id')
                ->get(['id', 'nama_lengkap', 'nisn'])
            : collect();

        $numberOffset = 0;
        $studentRows = $students->map(function (Siswa $student, int $index) use (
            $records,
            $setting,
            &$numberOffset,
        ): array {
            $record = $records->get($student->id);
            $scores = $this->scores($record);
            $summary = $this->scoreSummary($scores);
            $readyToPrint = $record !== null
                && $summary['rata_rata'] !== null
                && filled($record->tempat_pkl)
                && $record->tanggal_mulai !== null
                && $record->tanggal_selesai !== null
                && filled($record->nama_instruktur);
            $number = $readyToPrint
                ? $this->certificateNumber($setting, $numberOffset++, $this->issueDate($setting))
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
            ]),
            'selectedKelasId' => (string) ($selectedClass?->id ?? ''),
            'kelas' => $selectedClass ? [
                'id' => $selectedClass->id,
                'nama_kelas' => $selectedClass->nama_kelas,
                'nama_konsentrasi' => $selectedClass->konsentrasiKeahlian?->nama_konsentrasi,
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
                    ? $this->assetUrl($setting?->bg_sertifikat_depan, $selectedClass->id, 'depan')
                    : null,
                'bg_sertifikat_belakang_url' => $selectedClass
                    ? $this->assetUrl($setting?->bg_sertifikat_belakang, $selectedClass->id, 'belakang')
                    : null,
                'custom_font_url' => $selectedClass
                    ? $this->assetUrl($setting?->custom_font_path, $selectedClass->id, 'font')
                    : null,
                'custom_font_format' => $this->fontFormat($setting?->custom_font_path),
                'layout_depan' => $layouts['depan'],
                'layout_belakang' => $layouts['belakang'],
            ],
            'tahunAjaran' => $activeYear ? [
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
        ]);
    }

    public function asset(Request $request, int $kelasId, string $asset): StreamedResponse
    {
        $class = $this->authorizedClass($request->user(), $kelasId, $this->activeGanjilYear());
        $setting = SertifikatPklSetting::query()
            ->where('konsentrasi_keahlian_id', $class->konsentrasi_keahlian_id)
            ->firstOrFail();
        $attribute = match ($asset) {
            'depan' => 'bg_sertifikat_depan',
            'belakang' => 'bg_sertifikat_belakang',
            'font' => 'custom_font_path',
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
        $activeYear = $this->activeGanjilYear();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'nomor_awal' => ['required', 'regex:/^\d{1,6}$/'],
            'tempat_terbit' => ['required', 'string', 'max:120'],
            'tanggal_terbit' => ['required', 'date_format:Y-m-d'],
            'bg_sertifikat_depan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:8192'],
            'bg_sertifikat_belakang' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:8192'],
            'custom_font' => ['nullable', 'file', 'mimes:ttf,woff2', 'extensions:ttf,woff2', 'max:4096'],
            ...$this->layoutRules(),
        ]);
        $this->validateLayoutBounds($validated);
        $class = $this->authorizedClass($request->user(), (int) $validated['kelas_id'], $activeYear);
        $uploadedPaths = [];

        try {
            $directory = 'sertifikat/konsentrasi_'.$class->konsentrasi_keahlian_id;
            $uploadDirectories = [
                'bg_sertifikat_depan' => $directory,
                'bg_sertifikat_belakang' => $directory,
                'custom_font' => $directory,
            ];
            foreach ($uploadDirectories as $field => $directory) {
                if (! $request->hasFile($field)) {
                    continue;
                }

                $path = $request->file($field)->store($directory, 'public');
                if (! is_string($path)) {
                    throw new RuntimeException('Berkas sertifikat gagal disimpan.');
                }

                $uploadedPaths[$field === 'custom_font' ? 'custom_font_path' : $field] = $path;
            }
        } catch (Throwable $exception) {
            $this->deleteStoredPaths($uploadedPaths);

            throw $exception;
        }

        $oldPaths = [];

        try {
            DB::transaction(function () use ($class, $validated, $uploadedPaths, &$oldPaths): void {
                $setting = SertifikatPklSetting::query()->firstOrCreate([
                    'konsentrasi_keahlian_id' => $class->konsentrasi_keahlian_id,
                ]);
                $oldPaths = array_intersect_key(
                    $setting->only(array_keys($uploadedPaths)),
                    $uploadedPaths,
                );
                $setting->fill([
                    'nomor_awal' => $validated['nomor_awal'],
                    'tempat_terbit' => $validated['tempat_terbit'],
                    'tanggal_terbit' => $validated['tanggal_terbit'],
                    ...array_intersect_key($validated, [
                        'layout_depan' => true,
                        'layout_belakang' => true,
                    ]),
                    ...$uploadedPaths,
                ]);
                $setting->save();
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
                return to_route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id])
                    ->with('error', 'Pengaturan tersimpan, tetapi berkas lama gagal dihapus.');
            }
        }

        return to_route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id])
            ->with('success', 'Pengaturan sertifikat PKL berhasil disimpan.');
    }

    public function print(Request $request): Response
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
        $class = $this->authorizedClass($request->user(), (int) $validated['kelas_id'], $activeYear);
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
        $defaultLayouts = $this->defaultLayouts();
        $layouts = $this->resolvedLayouts($setting, $defaultLayouts);
        $issueDate = $this->issueDate($setting);
        $numberOffset = 0;
        $certificates = $students
            ->map(function (Siswa $student) use ($records, $setting, $issueDate, $class, &$numberOffset): ?array {
                $record = $records->get($student->id);
                $scores = $this->scores($record);
                $summary = $this->scoreSummary($scores);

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

                $objectives = [];
                foreach (array_slice(PklLearningObjectives::DEFAULT_OBJECTIVES, 0, 4) as $index => $objective) {
                    $objectives[] = [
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
                    'tujuan_pembelajaran' => $objectives,
                    'rata_rata' => $summary['rata_rata'],
                    'predikat' => $summary['predikat'],
                    'nomor_sertifikat' => $this->certificateNumber($setting, $numberOffset++, $issueDate),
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
                'depan' => $this->assetUrl($setting?->bg_sertifikat_depan, $class->id, 'depan'),
                'belakang' => $this->assetUrl($setting?->bg_sertifikat_belakang, $class->id, 'belakang'),
            ],
            'tataLetak' => [
                'depan' => $layouts['depan'],
                'belakang' => $layouts['belakang'],
            ],
            'fontKhusus' => [
                'url' => $this->assetUrl($setting?->custom_font_path, $class->id, 'font'),
                'format' => $this->fontFormat($setting?->custom_font_path),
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

    private function authorizedClass(User $user, int $classId, TahunAjaran $activeYear): Kelas
    {
        $concentrationIds = $this->assignedConcentrations($user);

        return Kelas::query()
            ->whereKey($classId)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('tingkat', 12)
            ->whereIn('konsentrasi_keahlian_id', $concentrationIds)
            ->with('konsentrasiKeahlian:id,nama_konsentrasi')
            ->firstOrFail();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function layoutRules(): array
    {
        $rules = [];

        foreach (self::LAYOUT_ELEMENTS as $side => $elementIds) {
            $field = 'layout_'.$side;
            $rules[$field] = ['sometimes', 'array:'.implode(',', $elementIds)];

            foreach ($elementIds as $elementId) {
                $block = "{$field}.{$elementId}";
                $style = "{$block}.style";
                $rules[$block] = ["required_with:{$field}", 'array:x,y,width,height,style'];
                $rules["{$block}.x"] = ["required_with:{$field}", 'numeric', 'between:0,100'];
                $rules["{$block}.y"] = ["required_with:{$field}", 'numeric', 'between:0,100'];
                $rules["{$block}.width"] = ["required_with:{$field}", 'numeric', 'between:8,100'];
                $rules["{$block}.height"] = ["required_with:{$field}", 'numeric', 'between:4,100'];
                $rules[$style] = [
                    "required_with:{$field}",
                    'array:font_family,font_size,bold,italic,underline,color,text_align',
                ];
                $rules["{$style}.font_family"] = [
                    "required_with:{$field}",
                    Rule::in(self::LAYOUT_FONT_FAMILIES),
                ];
                $rules["{$style}.font_size"] = [
                    "required_with:{$field}",
                    'numeric',
                    'between:4,96',
                ];
                $rules["{$style}.bold"] = ["required_with:{$field}", 'boolean'];
                $rules["{$style}.italic"] = ["required_with:{$field}", 'boolean'];
                $rules["{$style}.underline"] = ["required_with:{$field}", 'boolean'];
                $rules["{$style}.color"] = [
                    "required_with:{$field}",
                    'regex:/^#[0-9A-Fa-f]{6}$/',
                ];
                $rules["{$style}.text_align"] = [
                    "required_with:{$field}",
                    Rule::in(['left', 'center', 'right']),
                ];
            }
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateLayoutBounds(array $validated): void
    {
        foreach (self::LAYOUT_ELEMENTS as $side => $elementIds) {
            $field = 'layout_'.$side;

            foreach ($elementIds as $elementId) {
                $element = $validated[$field][$elementId] ?? null;

                if ($element !== null && $element['x'] + $element['width'] > 100) {
                    throw ValidationException::withMessages([
                        "{$field}.{$elementId}.width" => 'Lebar elemen harus tetap berada di dalam kanvas.',
                    ]);
                }

                if ($element !== null && $element['y'] + $element['height'] > 100) {
                    throw ValidationException::withMessages([
                        "{$field}.{$elementId}.height" => 'Tinggi elemen harus tetap berada di dalam kanvas.',
                    ]);
                }
            }
        }
    }

    /**
     * @return array{
     *     depan: array<string, array{x: float, y: float, width: float, height: float, style: array<string, mixed>}>,
     *     belakang: array<string, array{x: float, y: float, width: float, height: float, style: array<string, mixed>}>
     * }
     */
    private function defaultLayouts(): array
    {
        return [
            'depan' => [
                'certificate_title' => $this->layoutBlock(25, 24, 50, 5, 22, true, 'center', true),
                'certificate_number' => $this->layoutBlock(20, 30, 60, 4, 12, false, 'center'),
                'given_label' => $this->layoutBlock(30, 36, 40, 4, 12, false, 'center'),
                'student_name' => $this->layoutBlock(15, 41, 70, 6, 24, true, 'center'),
                'details' => $this->layoutBlock(15, 50, 70, 14, 12, false, 'center'),
                'principal_signature' => $this->layoutBlock(10, 72, 32, 22, 11, false, 'center'),
                'instructor_signature' => $this->layoutBlock(58, 72, 32, 22, 11, false, 'center'),
            ],
            'belakang' => [
                'heading_identity' => $this->layoutBlock(10, 5, 80, 18, 11, false, 'left'),
                'score_table' => $this->layoutBlock(8, 25, 84, 50, 10.5, false, 'left'),
                'criteria_box' => $this->layoutBlock(67, 76, 25, 22, 9, false, 'center'),
            ],
        ];
    }

    /**
     * @return array{x: float, y: float, width: float, style: array<string, mixed>}
     */
    private function layoutBlock(
        float $x,
        float $y,
        float $width,
        float $height,
        float $fontSize,
        bool $bold,
        string $textAlign,
        bool $underline = false,
    ): array {
        return [
            'x' => $x,
            'y' => $y,
            'width' => $width,
            'height' => $height,
            'style' => [
                'font_family' => 'Times New Roman',
                'font_size' => $fontSize,
                'bold' => $bold,
                'italic' => false,
                'underline' => $underline,
                'color' => '#211b12',
                'text_align' => $textAlign,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $defaultLayouts
     * @return array{depan: array<string, mixed>, belakang: array<string, mixed>}
     */
    private function resolvedLayouts(?SertifikatPklSetting $setting, array $defaultLayouts): array
    {
        $savedBackLayout = $setting?->layout_belakang ?? [];

        if (! isset($savedBackLayout['score_table']['height'])) {
            $savedBackLayout['score_table']['y'] = $defaultLayouts['belakang']['score_table']['y'];
        }

        return [
            'depan' => array_replace_recursive($defaultLayouts['depan'], $setting?->layout_depan ?? []),
            'belakang' => array_replace_recursive($defaultLayouts['belakang'], $savedBackLayout),
        ];
    }

    private function fontFormat(?string $path): ?string
    {
        return match (strtolower(pathinfo($path ?? '', PATHINFO_EXTENSION))) {
            'woff2' => 'woff2',
            'ttf' => 'truetype',
            default => null,
        };
    }

    private function assetMimeType(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'ttf' => 'font/ttf',
            'woff2' => 'font/woff2',
            default => 'application/octet-stream',
        };
    }

    /**
     * @return array<int, int|null>
     */
    private function scores(?NilaiPkl $record): array
    {
        return array_map(function (int $index) use ($record): ?int {
            $score = $record?->skor_tujuan_pembelajaran[$index]
                ?? $record?->{'tp'.($index + 1).'_skor'};

            return is_numeric($score) ? (int) $score : null;
        }, range(0, 3));
    }

    /**
     * @param  array<int, int|null>  $scores
     * @return array{rata_rata: float|null, predikat: string|null}
     */
    private function scoreSummary(array $scores): array
    {
        if (count(array_filter($scores, static fn (?int $score): bool => $score !== null)) !== 4) {
            return ['rata_rata' => null, 'predikat' => null];
        }

        $average = round(array_sum($scores) / 4, 2);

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

    private function certificateNumber(?SertifikatPklSetting $setting, int $offset, Carbon $issueDate): string
    {
        $start = (string) ($setting?->nomor_awal ?? '001');
        $number = str_pad((string) ((int) $start + $offset), max(3, strlen($start)), '0', STR_PAD_LEFT);

        return "{$number}/PKL/SMK.ALM./KSG/XII/{$issueDate->format('Y')}";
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

    private function assetUrl(?string $path, int $classId, string $asset): ?string
    {
        return is_string($path) && Storage::disk('public')->exists($path)
            ? route('guru.sertifikat-pkl.asset', ['kelasId' => $classId, 'asset' => $asset])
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
