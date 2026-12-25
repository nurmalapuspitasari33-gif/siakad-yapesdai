<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\HasilUjian;
use App\Models\Jadwal;
use App\Models\MataPelajaran;
use App\Models\PenilaianAdministrasi;
use App\Models\PenilaianAdministrasiMateri;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use App\Support\MataPelajaranMatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PenilaianAdministrasiController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const SCORE_COLUMNS = [
        'tp1',
        'tp2',
        'tp3',
        'tp4',
        'tp5',
        'lm1_tes',
        'lm1_nontes',
        'lm2_tes',
        'lm2_nontes',
        'lm3_tes',
        'lm3_nontes',
        'lm4_tes',
        'lm4_nontes',
        'lm5_tes',
        'lm5_nontes',
        'tengah_semester',
        'akhir_semester',
        'deskripsi_capaian',
    ];

    public function index(Request $request): Response
    {
        $guru = $request->user()->guru;
        abort_unless($guru instanceof Guru, 404);

        $term = TahunAjaran::query()->where('is_aktif', true)->first();
        $assignments = $term
            ? Jadwal::query()
                ->publishedForSemester($term->id, $term->semester)
                ->where('guru_id', $guru->id)
                ->with(['kelas', 'mataPelajaran'])
                ->get()
                ->filter(fn (Jadwal $schedule): bool => $schedule->mapel_id !== null
                    && ! MataPelajaranMatcher::isExcludedFromGeneralReport(
                        (string) $schedule->mataPelajaran?->nama_mapel,
                        (string) $schedule->mataPelajaran?->kode_mapel,
                        (string) $schedule->mataPelajaran?->kelompok_mapel,
                    ))
                ->unique(fn (Jadwal $schedule): string => "{$schedule->kelas_id}:{$schedule->mapel_id}")
                ->values()
            : collect();

        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'mapel_id' => ['nullable', 'integer'],
        ]);
        $hasFilters = isset($filters['kelas_id']) || isset($filters['mapel_id']);
        $selectedSchedule = $assignments->first(fn (Jadwal $schedule): bool => (
            (! isset($filters['kelas_id']) || (int) $schedule->kelas_id === (int) $filters['kelas_id'])
            && (! isset($filters['mapel_id']) || (int) $schedule->mapel_id === (int) $filters['mapel_id'])
        ));

        abort_if($hasFilters && ! $selectedSchedule, 404);
        $selectedSchedule ??= $assignments->first();

        $students = $selectedSchedule
            ? Siswa::query()
                ->where('kelas_id', $selectedSchedule->kelas_id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nis', 'nisn', 'nama_lengkap'])
            : collect();

        $scores = $selectedSchedule && $term
            ? PenilaianAdministrasi::query()
                ->where('tahun_ajaran_id', $term->id)
                ->where('semester', $term->semester)
                ->where('kelas_id', $selectedSchedule->kelas_id)
                ->where('mapel_id', $selectedSchedule->mapel_id)
                ->whereIn('siswa_id', $students->pluck('id'))
                ->get()
                ->keyBy('siswa_id')
            : collect();

        $material = $selectedSchedule && $term
            ? PenilaianAdministrasiMateri::query()
                ->where('tahun_ajaran_id', $term->id)
                ->where('semester', $term->semester)
                ->where('kelas_id', $selectedSchedule->kelas_id)
                ->where('mapel_id', $selectedSchedule->mapel_id)
                ->first()
            : null;

        $objectives = [];
        $learningScopes = [];

        foreach (range(1, 5) as $number) {
            $objectiveColumn = "tp{$number}_deskripsi";
            $scopeColumn = "lm{$number}_deskripsi";
            $objectives[] = $material?->{$objectiveColumn} ?? '';
            $learningScopes[] = $material?->{$scopeColumn} ?? '';
        }

        $scoreRows = $students->map(function (Siswa $student) use ($scores): array {
            $score = $scores->get($student->id);
            $values = [];

            foreach (self::SCORE_COLUMNS as $column) {
                $values[$column] = $score?->{$column};
            }

            return [
                'siswa_id' => $student->id,
                ...$values,
            ];
        });

        $exams = $selectedSchedule && $term
            ? Ujian::query()
                ->where('guru_id', $guru->id)
                ->where('kelas_id', $selectedSchedule->kelas_id)
                ->where('mapel_id', $selectedSchedule->mapel_id)
                ->orderByDesc('waktu_mulai')
                ->get(['id', 'judul_ujian', 'waktu_mulai'])
                ->map(fn (Ujian $exam): array => [
                    'id' => $exam->id,
                    'judul_ujian' => $exam->judul_ujian,
                    'waktu_mulai' => $exam->waktu_mulai?->format('d-m-Y H:i'),
                ])
            : collect();

        return Inertia::render('Guru/AdministrasiKelas/Penilaian', [
            'tahunAjaranAktif' => $term?->only(['id', 'nama_tahun', 'semester']),
            'assignments' => $assignments->map(fn (Jadwal $schedule): array => [
                'kelas_id' => $schedule->kelas_id,
                'mapel_id' => $schedule->mapel_id,
                'nama_kelas' => $schedule->kelas?->nama_kelas,
                'nama_mapel' => $schedule->mataPelajaran?->nama_mapel,
            ])->values(),
            'selectedAssignment' => $selectedSchedule ? [
                'kelas_id' => $selectedSchedule->kelas_id,
                'mapel_id' => $selectedSchedule->mapel_id,
                'nama_kelas' => $selectedSchedule->kelas?->nama_kelas,
                'nama_mapel' => $selectedSchedule->mataPelajaran?->nama_mapel,
            ] : null,
            'tujuanPembelajaran' => $objectives,
            'lingkupMateri' => $learningScopes,
            'siswas' => $students->values(),
            'nilai' => $scoreRows->values(),
            'ujians' => $exams->values(),
            'isWaliKelas' => $guru->kelasWalianAktif()->isNotEmpty(),
            'waliKelasName' => $guru->nama_lengkap,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer'],
            'semester' => ['required', 'in:ganjil,genap'],
            'kelas_id' => ['required', 'integer'],
            'mapel_id' => ['required', 'integer'],
            'tujuan_pembelajaran' => ['required', 'array', 'size:5'],
            'tujuan_pembelajaran.*' => ['nullable', 'string', 'max:1000'],
            'lingkup_materi' => ['required', 'array', 'size:5'],
            'lingkup_materi.*' => ['nullable', 'string', 'max:1000'],
            'nilai' => ['required', 'array'],
            'nilai.*.siswa_id' => ['required', 'integer', 'distinct'],
            'nilai.*.tp1' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.tp2' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.tp3' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.tp4' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.tp5' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm1_tes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm1_nontes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm2_tes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm2_nontes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm3_tes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm3_nontes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm4_tes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm4_nontes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm5_tes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.lm5_nontes' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.tengah_semester' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.akhir_semester' => ['nullable', 'integer', 'between:0,100'],
            'nilai.*.deskripsi_capaian' => ['nullable', 'string', 'max:2000'],
        ]);

        $term = $this->activeTerm(
            (int) $validated['tahun_ajaran_id'],
            $validated['semester'],
        );
        $guru = $this->authorizeTeachingAssignment(
            $request,
            $term,
            (int) $validated['kelas_id'],
            (int) $validated['mapel_id'],
        );

        $studentIds = collect($validated['nilai'])->pluck('siswa_id')->map(fn ($id): int => (int) $id);
        $activeStudentIds = Siswa::query()
            ->where('kelas_id', $validated['kelas_id'])
            ->where('status_siswa', 'aktif')
            ->whereIn('id', $studentIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id);

        if ($studentIds->count() !== $activeStudentIds->count()) {
            throw ValidationException::withMessages([
                'nilai' => 'Daftar siswa tidak sesuai dengan siswa aktif pada kelas yang dipilih.',
            ]);
        }

        $now = now();
        $scoreRows = collect($validated['nilai'])->map(function (array $row) use ($validated, $term, $guru, $now): array {
            $scoreData = [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'kelas_id' => $validated['kelas_id'],
                'mapel_id' => $validated['mapel_id'],
                'guru_id' => $guru->id,
                'siswa_id' => $row['siswa_id'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach (self::SCORE_COLUMNS as $column) {
                $scoreData[$column] = $row[$column] ?? null;
            }

            return $scoreData;
        })->all();

        $materialData = [
            'updated_at' => $now,
        ];

        foreach (range(1, 5) as $number) {
            $materialData["tp{$number}_deskripsi"] = $validated['tujuan_pembelajaran'][$number - 1] ?? null;
            $materialData["lm{$number}_deskripsi"] = $validated['lingkup_materi'][$number - 1] ?? null;
        }

        DB::transaction(function () use ($validated, $term, $guru, $materialData, $scoreRows, $now): void {
            PenilaianAdministrasiMateri::query()->updateOrCreate(
                [
                    'tahun_ajaran_id' => $term->id,
                    'semester' => $term->semester,
                    'kelas_id' => $validated['kelas_id'],
                    'mapel_id' => $validated['mapel_id'],
                ],
                ['guru_id' => $guru->id, ...$materialData],
            );

            if ($scoreRows !== []) {
                PenilaianAdministrasi::query()->upsert(
                    $scoreRows,
                    ['tahun_ajaran_id', 'semester', 'kelas_id', 'mapel_id', 'siswa_id'],
                    [...self::SCORE_COLUMNS, 'guru_id', 'updated_at'],
                );
            }
        });

        return to_route('guru.administrasi-kelas.penilaian.index', [
            'kelas_id' => $validated['kelas_id'],
            'mapel_id' => $validated['mapel_id'],
        ])->with('success', 'Tujuan pembelajaran, lingkup materi, dan nilai berhasil disimpan.');
    }

    public function importExamResults(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer'],
            'mapel_id' => ['required', 'integer'],
            'ujian_id' => ['required', 'integer'],
            'lingkup_materi' => ['required', 'integer', 'between:1,5'],
        ]);

        $term = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless($term, 404);
        $guru = $this->authorizeTeachingAssignment(
            $request,
            $term,
            (int) $validated['kelas_id'],
            (int) $validated['mapel_id'],
        );

        $exam = Ujian::query()
            ->whereKey($validated['ujian_id'])
            ->where('guru_id', $guru->id)
            ->where('kelas_id', $validated['kelas_id'])
            ->where('mapel_id', $validated['mapel_id'])
            ->firstOrFail();

        $results = HasilUjian::query()
            ->where('ujian_id', $exam->id)
            ->where('status_pengerjaan', 'selesai')
            ->whereNotNull('skor_akhir')
            ->whereBetween('skor_akhir', [0, 100])
            ->whereHas('siswa', fn ($query) => $query
                ->where('kelas_id', $validated['kelas_id'])
                ->where('status_siswa', 'aktif'))
            ->get(['siswa_id', 'skor_akhir']);

        if ($results->isEmpty()) {
            throw ValidationException::withMessages([
                'ujian_id' => 'Belum ada hasil ujian online selesai yang dapat dipanggil.',
            ]);
        }

        $column = "lm{$validated['lingkup_materi']}_tes";
        $now = now();
        $scoreRows = $results->map(fn (HasilUjian $result): array => [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $validated['kelas_id'],
            'mapel_id' => $validated['mapel_id'],
            'guru_id' => $guru->id,
            'siswa_id' => $result->siswa_id,
            $column => (int) round((float) $result->skor_akhir),
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::transaction(function () use ($scoreRows, $column): void {
            PenilaianAdministrasi::query()->upsert(
                $scoreRows,
                ['tahun_ajaran_id', 'semester', 'kelas_id', 'mapel_id', 'siswa_id'],
                [$column, 'guru_id', 'updated_at'],
            );
        });

        return response()->json([
            'message' => count($scoreRows).' hasil ujian ditarik ke LM Tes.',
            'scores' => $results->map(fn (HasilUjian $result): array => [
                'siswa_id' => $result->siswa_id,
                'nilai' => (int) round((float) $result->skor_akhir),
            ])->values(),
            'lingkup_materi' => (int) $validated['lingkup_materi'],
        ]);
    }

    private function activeTerm(int $termId, string $semester): TahunAjaran
    {
        $term = TahunAjaran::query()
            ->whereKey($termId)
            ->where('is_aktif', true)
            ->first();

        abort_unless($term && $term->semester === $semester, 404);

        return $term;
    }

    private function authorizeTeachingAssignment(
        Request $request,
        TahunAjaran $term,
        int $classId,
        int $subjectId,
    ): Guru {
        $guru = $request->user()->guru;
        abort_unless($guru instanceof Guru, 404);

        $isAssigned = Jadwal::query()
            ->publishedForSemester($term->id, $term->semester)
            ->where('guru_id', $guru->id)
            ->where('kelas_id', $classId)
            ->where('mapel_id', $subjectId)
            ->exists();
        $subject = MataPelajaran::query()->find($subjectId);

        abort_unless(
            $isAssigned
            && $subject
            && ! MataPelajaranMatcher::isExcludedFromGeneralReport(
                (string) $subject->nama_mapel,
                (string) $subject->kode_mapel,
                (string) $subject->kelompok_mapel,
            ),
            404,
        );

        return $guru;
    }
}
