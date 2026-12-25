<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarianKelas;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\PengaturanSekolah;
use App\Models\PenilaianAdministrasi;
use App\Models\PenilaianAdministrasiMateri;
use App\Models\PresensiKelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AdministrasiKelasController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $guru = $user->guru;
        $isAdmin = $user->role === 'admin';
        $canAccessAllClasses = $this->canAccessAllClasses($user);
        abort_unless($canAccessAllClasses || $guru, 403);

        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();
        $termOptions = TahunAjaran::query()
            ->orderByDesc('nama_tahun')
            ->orderBy('semester')
            ->get(['id', 'nama_tahun', 'semester', 'is_aktif']);
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'mapel_id' => ['nullable', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $selectedTermId = $filters['tahun_ajaran_id'] ?? null;
        $selectedTerm = $selectedTermId
            ? $termOptions->firstWhere('id', (int) $selectedTermId)
            : $activeTerm;
        $selectedTerm ??= $termOptions->first();
        $selectedSemester = $filters['semester'] ?? $selectedTerm?->semester;
        abort_unless(
            $selectedTerm && $selectedSemester === $selectedTerm->semester,
            404,
        );

        $teacherSchedules = $canAccessAllClasses
            ? collect()
            : Jadwal::query()
                ->publishedForSemester($selectedTerm->id, $selectedTerm->semester)
                ->where('guru_id', $guru->id)
                ->with('mataPelajaran:id,kode_mapel,nama_mapel,kelompok_mapel')
                ->get(['kelas_id', 'mapel_id']);
        $classOptions = $canAccessAllClasses
            ? Kelas::query()
                ->whereIn('tahun_ajaran_id', $selectedTerm->kelasTahunAjaranIds())
                ->with('waliKelas:id,nama_lengkap,nip')
                ->orderBy('nama_kelas')
                ->get()
            : Kelas::query()
                ->whereIn('tahun_ajaran_id', $selectedTerm->kelasTahunAjaranIds())
                ->whereIn('id', $teacherSchedules->pluck('kelas_id')
                    ->merge($guru->kelasWalian()
                        ->whereIn('tahun_ajaran_id', $selectedTerm->kelasTahunAjaranIds())
                        ->pluck('kelas.id'))
                    ->unique())
                ->with('waliKelas:id,nama_lengkap,nip')
                ->orderBy('nama_kelas')
                ->get();
        abort_unless($canAccessAllClasses || $classOptions->isNotEmpty(), 403);

        $selectedClassId = $filters['kelas_id'] ?? $classOptions->first()?->id;
        $selectedClass = $selectedClassId
            ? $classOptions->firstWhere('id', (int) $selectedClassId)
            : null;
        abort_unless($selectedClass, 404);

        $mapelOptions = $canAccessAllClasses
            ? MataPelajaran::query()
                ->orderBy('nama_mapel')
                ->get(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel'])
                ->map(fn (MataPelajaran $option): array => [
                    ...$option->only(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']),
                    'kelas_id' => null,
                ])
            : $teacherSchedules
                ->map(fn (Jadwal $schedule): ?array => $schedule->mataPelajaran ? [
                    ...$schedule->mataPelajaran->only([
                        'id',
                        'kode_mapel',
                        'nama_mapel',
                        'kelompok_mapel',
                    ]),
                    'kelas_id' => $schedule->kelas_id,
                ] : null)
                ->filter()
                ->unique(fn (array $mapel): string => "{$mapel['kelas_id']}:{$mapel['id']}")
                ->sortBy('nama_mapel')
                ->values();
        $classMapelOptions = $canAccessAllClasses
            ? $mapelOptions
            : $mapelOptions->where('kelas_id', $selectedClass->id)->values();
        $selectedMapelId = $filters['mapel_id'] ?? $classMapelOptions->first()['id'] ?? null;
        $selectedMapel = $selectedMapelId
            ? $classMapelOptions->firstWhere('id', (int) $selectedMapelId)
            : null;

        return Inertia::render('Guru/AdministrasiKelas/Index', [
            'isAdmin' => $isAdmin,
            'canAccessAllClasses' => $canAccessAllClasses,
            'guruId' => $guru?->id,
            'pengaturanSekolah' => $this->schoolSettings(),
            'kelasOptions' => $classOptions->map(fn (Kelas $option): array => [
                'id' => $option->id,
                'nama_kelas' => $option->nama_kelas,
                'tingkat' => $option->tingkat,
                'fase' => $option->fase,
                'tahun_ajaran_id' => $option->tahun_ajaran_id,
                'wali_kelas' => $option->waliKelas ? [
                    'id' => $option->waliKelas->id,
                    'nama_lengkap' => $option->waliKelas->nama_lengkap,
                    'nip' => $option->waliKelas->nip,
                ] : null,
            ]),
            'mapelOptions' => $mapelOptions,
            'tahunAjaranOptions' => $termOptions->map(
                fn (TahunAjaran $option): array => [
                    'id' => $option->id,
                    'nama_tahun' => $option->nama_tahun,
                    'semester' => $option->semester,
                    'is_aktif' => $option->is_aktif,
                ],
            ),
            'selectedFilters' => [
                'tahun_ajaran_id' => $selectedTerm->id,
                'semester' => $selectedSemester,
                'kelas_id' => $selectedClass->id,
                'mapel_id' => $selectedMapel['id'] ?? '',
                'bulan' => $filters['bulan'] ?? (int) now()->format('n'),
            ],
        ]);
    }

    public function absenKelas(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'bulan' => ['required', 'integer', 'between:1,12'],
        ]);
        $kelas = Kelas::query()->findOrFail($filters['kelas_id']);
        $term = $this->validatedTerm($filters['tahun_ajaran_id'], $filters['semester']);
        $this->authorizeClass($request, $kelas);

        $students = $this->activeStudents($kelas->id);
        $attendance = AbsensiHarianKelas::query()
            ->where('tahun_ajaran_id', $term->id)
            ->where('semester', $filters['semester'])
            ->where('kelas_id', $kelas->id)
            ->whereMonth('tanggal', $filters['bulan'])
            ->get(['siswa_id', 'tanggal', 'status', 'keterangan']);
        $attendanceByDayAndStudent = $attendance->keyBy(
            fn (AbsensiHarianKelas $row): string => "{$row->tanggal->format('j')}:{$row->siswa_id}",
        );

        $studentRows = $students->map(function (Siswa $student) use ($attendanceByDayAndStudent): array {
            $matrix = collect(range(1, 31))->map(function (int $day) use ($attendanceByDayAndStudent, $student): array {
                $row = $attendanceByDayAndStudent->get("{$day}:{$student->id}");

                return [
                    'tanggal' => $day,
                    'status' => $row?->status,
                    'keterangan' => $row?->keterangan,
                ];
            })->values();

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'nama_lengkap' => $student->nama_lengkap,
                'jenis_kelamin' => $student->jenis_kelamin,
                'matriks' => $matrix,
                ...$this->attendanceSummary($matrix->pluck('status')),
            ];
        });

        return response()->json([
            'pengaturanSekolah' => $this->schoolSettings(),
            'kelas' => $this->classPayload($kelas),
            'tahunAjaran' => $term->only(['id', 'nama_tahun', 'semester']),
            'semester' => $filters['semester'],
            'bulan' => $filters['bulan'],
            'tanggal' => collect(range(1, 31))->values(),
            'siswa' => $studentRows,
            ...$this->genderSummary($students),
        ]);
    }

    public function absenGuru(Request $request): JsonResponse
    {
        $canAccessAllClasses = $this->canAccessAllClasses($request->user());
        $filters = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mapel_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'guru_id' => $canAccessAllClasses
                ? ['nullable', 'integer', Rule::exists('gurus', 'id')]
                : ['required', 'integer', Rule::exists('gurus', 'id')],
        ]);
        $kelas = Kelas::query()->findOrFail($filters['kelas_id']);
        $mapel = MataPelajaran::query()->findOrFail($filters['mapel_id']);
        $term = $this->validatedTerm($filters['tahun_ajaran_id'], $filters['semester']);
        $guruId = isset($filters['guru_id']) ? (int) $filters['guru_id'] : null;

        if (! $canAccessAllClasses) {
            $guru = $request->user()->guru;
            abort_unless($guru && $guruId === $guru->id, 404);
            $this->authorizeTeachingAssignment($term, $kelas, $mapel, $guruId);
        }

        $attendance = PresensiKelas::query()
            ->whereIn('siswa_id', $this->activeStudents($kelas->id)->pluck('id'))
            ->whereHas('jadwal', function ($query) use ($filters, $guruId): void {
                $query
                    ->where('tahun_ajaran_id', $filters['tahun_ajaran_id'])
                    ->where('semester', $filters['semester'])
                    ->where('kelas_id', $filters['kelas_id'])
                    ->where('mapel_id', $filters['mapel_id']);

                if ($guruId !== null) {
                    $query->where('guru_id', $guruId);
                }
            })
            ->when($guruId !== null, fn ($query) => $query->where('guru_id', $guruId))
            ->get(['id', 'siswa_id', 'tanggal', 'status', 'guru_id']);
        $dates = $attendance
            ->map(fn (PresensiKelas $row): string => $row->tanggal->toDateString())
            ->unique()
            ->sort()
            ->take(31)
            ->values();
        $attendanceByDateAndStudent = $attendance
            ->sortBy('id')
            ->groupBy(fn (PresensiKelas $row): string => $row->tanggal->toDateString())
            ->map(fn (Collection $rows): Collection => $rows->keyBy('siswa_id'));
        $students = $this->activeStudents($kelas->id);
        $studentRows = $students->map(function (Siswa $student) use ($dates, $attendanceByDateAndStudent): array {
            $matrix = $dates->map(function (string $date) use ($attendanceByDateAndStudent, $student): array {
                $row = $attendanceByDateAndStudent->get($date)?->get($student->id);

                return [
                    'tanggal' => $date,
                    'status' => $row?->status,
                ];
            })->values();

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'nama_lengkap' => $student->nama_lengkap,
                'jenis_kelamin' => $student->jenis_kelamin,
                'matriks' => $matrix,
                ...$this->attendanceSummary($matrix->pluck('status')),
            ];
        });
        $gurus = $guruId === null
            ? Guru::query()
                ->whereIn('id', $attendance->pluck('guru_id')->unique())
                ->get(['id', 'nama_lengkap', 'nip', 'kode_guru'])
            : collect([$guruId])->map(fn (int $id): ?Guru => Guru::query()->find($id))->filter();

        return response()->json([
            'pengaturanSekolah' => $this->schoolSettings(),
            'kelas' => $this->classPayload($kelas),
            'mataPelajaran' => $mapel->only(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']),
            'guru' => $guruId === null ? null : $this->guruPayload($gurus->first()),
            'gurus' => $gurus->map(fn (Guru $guru): array => $this->guruPayload($guru)),
            'tahunAjaran' => $term->only(['id', 'nama_tahun', 'semester']),
            'semester' => $filters['semester'],
            'pertemuan' => $dates->map(fn (string $date, int $index): array => [
                'urut' => $index + 1,
                'tanggal' => $date,
            ]),
            'siswa' => $studentRows,
            ...$this->genderSummary($students),
        ]);
    }

    public function nilaiAkhir(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'mapel_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id')],
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);
        $kelas = Kelas::query()->findOrFail($filters['kelas_id']);
        $mapel = MataPelajaran::query()->findOrFail($filters['mapel_id']);
        $term = $this->validatedTerm($filters['tahun_ajaran_id'], $filters['semester']);
        $this->authorizeNilaiAkhir($request, $term, $kelas, $mapel);

        $students = $this->activeStudents($kelas->id);
        $scores = PenilaianAdministrasi::query()
            ->where('tahun_ajaran_id', $term->id)
            ->where('semester', $filters['semester'])
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->get()
            ->keyBy('siswa_id');
        $reportScores = Nilai::query()
            ->where('tahun_ajaran_id', $term->id)
            ->where('mapel_id', $mapel->id)
            ->whereIn('siswa_id', $students->pluck('id'))
            ->get(['siswa_id', 'nilai_akhir', 'capaian_kompetensi'])
            ->keyBy('siswa_id');
        $material = PenilaianAdministrasiMateri::query()
            ->where('tahun_ajaran_id', $term->id)
            ->where('semester', $filters['semester'])
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->first();
        $objectives = [];
        $learningScopes = [];

        foreach (range(1, 5) as $number) {
            $objectives[] = $material?->{"tp{$number}_deskripsi"} ?? '';
            $learningScopes[] = $material?->{"lm{$number}_deskripsi"} ?? '';
        }

        $studentRows = $students->map(function (Siswa $student) use ($scores, $reportScores): array {
            $score = $scores->get($student->id);
            $reportScore = $reportScores->get($student->id);

            return [
                'id' => $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'nama_lengkap' => $student->nama_lengkap,
                'jenis_kelamin' => $student->jenis_kelamin,
                'penilaian' => [
                    'tp1' => $score?->tp1,
                    'tp2' => $score?->tp2,
                    'tp3' => $score?->tp3,
                    'tp4' => $score?->tp4,
                    'tp5' => $score?->tp5,
                    'lm1_tes' => $score?->lm1_tes,
                    'lm1_nontes' => $score?->lm1_nontes,
                    'lm2_tes' => $score?->lm2_tes,
                    'lm2_nontes' => $score?->lm2_nontes,
                    'lm3_tes' => $score?->lm3_tes,
                    'lm3_nontes' => $score?->lm3_nontes,
                    'lm4_tes' => $score?->lm4_tes,
                    'lm4_nontes' => $score?->lm4_nontes,
                    'lm5_tes' => $score?->lm5_tes,
                    'lm5_nontes' => $score?->lm5_nontes,
                    'rata_rata_lm' => $score?->averageLm(),
                    'tengah_semester' => $score?->tengah_semester,
                    'akhir_semester' => $score?->akhir_semester,
                    'nilai_rapor' => $reportScore?->nilai_akhir,
                    'deskripsi_capaian' => $reportScore?->capaian_kompetensi
                        ?? $score?->deskripsi_capaian,
                ],
            ];
        });
        $guru = $this->resolveGuru($request, $term, $kelas, $mapel, $scores);

        return response()->json([
            'pengaturanSekolah' => $this->schoolSettings(),
            'kelas' => $this->classPayload($kelas),
            'mataPelajaran' => $mapel->only(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']),
            'guru' => $guru ? $this->guruPayload($guru) : null,
            'tahunAjaran' => $term->only(['id', 'nama_tahun', 'semester']),
            'semester' => $filters['semester'],
            'tujuanPembelajaran' => $objectives,
            'lingkupMateri' => $learningScopes,
            'siswa' => $studentRows,
            ...$this->genderSummary($students),
        ]);
    }

    public function pdf(Request $request): HttpResponse
    {
        $selection = $request->validate([
            'tab' => ['required', Rule::in(['absen-kelas', 'absen-guru', 'nilai-akhir'])],
            'mode' => ['required', Rule::in(['rekap', 'blanko'])],
        ]);
        $canAccessAllClasses = $this->canAccessAllClasses($request->user());
        $isBlanko = $selection['mode'] === 'blanko';
        $isBulkBlanko = $canAccessAllClasses && $isBlanko;
        $rules = [
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'kelas_id' => $isBulkBlanko
                ? ['nullable', 'integer', Rule::exists('kelas', 'id')]
                : ['required', 'integer', Rule::exists('kelas', 'id')],
        ];

        if (! $isBlanko) {
            if ($selection['tab'] === 'absen-kelas') {
                $rules['bulan'] = ['required', 'integer', 'between:1,12'];
            } else {
                $rules['mapel_id'] = ['required', 'integer', Rule::exists('mata_pelajarans', 'id')];
            }

            if ($selection['tab'] === 'absen-guru') {
                $rules['guru_id'] = $canAccessAllClasses
                    ? ['nullable', 'integer', Rule::exists('gurus', 'id')]
                    : ['required', 'integer', Rule::exists('gurus', 'id')];
            }
        }

        $filters = array_merge($selection, $request->validate($rules));
        $term = $this->validatedTerm((int) $filters['tahun_ajaran_id'], $filters['semester']);

        if ($isBlanko) {
            $classesQuery = Kelas::query()
                ->with([
                    'waliKelas:id,nama_lengkap',
                    'siswas' => static function ($query): void {
                        $query->where('status_siswa', 'aktif')
                            ->orderBy('nama_lengkap')
                            ->select(['id', 'kelas_id', 'nama_lengkap', 'jenis_kelamin']);
                    },
                ]);

            if ($isBulkBlanko) {
                $classesQuery->whereIn('tahun_ajaran_id', $term->kelasTahunAjaranIds());
            } else {
                $classesQuery->whereKey($filters['kelas_id']);
            }

            $classes = $classesQuery
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'wali_kelas_id']);
            abort_if($classes->isEmpty(), 404, 'Tidak ada kelas untuk filter yang dipilih.');
        } else {
            $classes = collect([
                Kelas::query()->findOrFail($filters['kelas_id']),
            ]);
        }

        $blankoSchoolSettings = $isBlanko ? $this->schoolSettings() : [];
        $reports = $classes->map(function (Kelas $kelas) use (
            $request,
            $filters,
            $isBlanko,
            $blankoSchoolSettings,
            $term,
        ): array {
            if ($isBlanko) {
                return $this->blankoReport(
                    $request,
                    $kelas,
                    $filters['tab'],
                    $kelas->siswas,
                    $blankoSchoolSettings,
                    $term,
                    $filters['semester'],
                );
            }

            $request->merge(['kelas_id' => $kelas->id]);
            $response = match ($filters['tab']) {
                'absen-kelas' => $this->absenKelas($request),
                'absen-guru' => $this->absenGuru($request),
                'nilai-akhir' => $this->nilaiAkhir($request),
            };
            $data = $response->getData(true);

            if (! is_array($data)) {
                throw new RuntimeException('Pratinjau cetak Administrasi Kelas tidak dapat disiapkan.');
            }

            $data['tab'] = $filters['tab'];
            $data['mode'] = $filters['mode'];

            if ($filters['tab'] === 'absen-guru') {
                $teacherNames = collect($data['gurus'] ?? [])
                    ->pluck('nama_lengkap')
                    ->filter()
                    ->values();

                if (isset($data['guru']['nama_lengkap'])) {
                    $teacherNames = collect([$data['guru']['nama_lengkap']]);
                }

                if ($teacherNames->isEmpty()) {
                    $teacher = Jadwal::query()
                        ->publishedForSemester(
                            (int) $data['tahunAjaran']['id'],
                            (string) $data['semester'],
                        )
                        ->where('kelas_id', $data['kelas']['id'])
                        ->where('mapel_id', $data['mataPelajaran']['id'])
                        ->with('guru:id,nama_lengkap,nip,kode_guru')
                        ->first()
                        ?->guru;

                    if ($teacher) {
                        $teacherNames = collect([$teacher->nama_lengkap]);
                    }
                }

                $data['guruNama'] = $teacherNames->implode(', ') ?: '-';
            }

            return $data;
        })->all();

        return response()->view('admin.administrasi-kelas.pdf', [
            'tab' => $filters['tab'],
            'reports' => $reports,
        ]);
    }

    private function blankoReport(
        Request $request,
        Kelas $kelas,
        string $tab,
        Collection $students,
        array $schoolSettings,
        TahunAjaran $term,
        string $semester,
    ): array {
        $this->authorizeClass($request, $kelas);

        return [
            'tab' => $tab,
            'mode' => 'blanko',
            'tahunAjaran' => ['nama_tahun' => $term->nama_tahun],
            'semester' => $semester,
            'kelas' => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'wali_kelas' => $kelas->waliKelas ? [
                    'nama_lengkap' => $kelas->waliKelas->nama_lengkap,
                ] : null,
            ],
            'mataPelajaran' => ['nama_mapel' => '................................'],
            'guruNama' => '',
            'guru' => ['nama_lengkap' => ''],
            'pengaturanSekolah' => $schoolSettings,
            'siswa' => $students
                ->map(fn (Siswa $student): array => [
                    'nama_lengkap' => $student->nama_lengkap,
                ])
                ->all(),
            ...$this->genderSummary($students),
        ];
    }

    private function validatedTerm(int $termId, string $semester): TahunAjaran
    {
        $term = TahunAjaran::query()->findOrFail($termId);
        abort_unless($term->semester === $semester, 404);

        return $term;
    }

    private function authorizeClass(Request $request, Kelas $kelas): void
    {
        if ($this->canAccessAllClasses($request->user())) {
            return;
        }

        $guru = $request->user()->guru;
        abort_unless($guru && (int) $kelas->wali_kelas_id === (int) $guru->id, 404);
    }

    private function authorizeTeachingAssignment(
        TahunAjaran $term,
        Kelas $kelas,
        MataPelajaran $mapel,
        int $guruId,
    ): void {
        abort_unless(Jadwal::query()
            ->publishedForSemester($term->id, $term->semester)
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->where('guru_id', $guruId)
            ->exists(), 404);
    }

    private function authorizeNilaiAkhir(
        Request $request,
        TahunAjaran $term,
        Kelas $kelas,
        MataPelajaran $mapel,
    ): void {
        if ($this->canAccessAllClasses($request->user())) {
            return;
        }

        $guru = $request->user()->guru;
        abort_unless($guru, 404);

        $isWaliKelas = (int) $kelas->wali_kelas_id === (int) $guru->id;
        $isTeaching = Jadwal::query()
            ->publishedForSemester($term->id, $term->semester)
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->where('guru_id', $guru->id)
            ->exists();

        abort_unless($isWaliKelas || $isTeaching, 404);
    }

    private function canAccessAllClasses(User $user): bool
    {
        return $user->role === 'admin'
            || $user->isWakaKurikulum()
            || $user->isAsistenKurikulum();
    }

    private function activeStudents(int $classId): Collection
    {
        return Siswa::query()
            ->where('kelas_id', $classId)
            ->where('status_siswa', 'aktif')
            ->orderBy('nama_lengkap')
            ->get(['id', 'nis', 'nisn', 'nama_lengkap', 'jenis_kelamin']);
    }

    private function attendanceSummary(Collection $statuses): array
    {
        $counts = [
            'H' => 0,
            'S' => 0,
            'I' => 0,
            'A' => 0,
        ];

        foreach ($statuses->filter() as $status) {
            if (array_key_exists($status, $counts)) {
                $counts[$status]++;
            }
        }

        $total = array_sum($counts);

        return [
            'total_hadir' => $counts['H'],
            'total_sakit' => $counts['S'],
            'total_izin' => $counts['I'],
            'total_alpha' => $counts['A'],
            'persentase_hadir' => $total > 0
                ? round(($counts['H'] / $total) * 100, 2)
                : 0.0,
        ];
    }

    private function genderSummary(Collection $students): array
    {
        return [
            'jumlah_laki_laki' => $students->where('jenis_kelamin', 'L')->count(),
            'jumlah_perempuan' => $students->where('jenis_kelamin', 'P')->count(),
            'total_siswa' => $students->count(),
        ];
    }

    private function resolveGuru(
        Request $request,
        TahunAjaran $term,
        Kelas $kelas,
        MataPelajaran $mapel,
        Collection $scores,
    ): ?Guru {
        if ($request->user()->role !== 'admin') {
            $userGuru = $request->user()->guru;
            $isAssigned = $userGuru && Jadwal::query()
                ->publishedForSemester($term->id, $term->semester)
                ->where('kelas_id', $kelas->id)
                ->where('mapel_id', $mapel->id)
                ->where('guru_id', $userGuru->id)
                ->exists();

            if ($isAssigned) {
                return $userGuru;
            }
        }

        $guruId = $scores->first()?->guru_id;
        if ($guruId !== null) {
            return Guru::query()->find($guruId);
        }

        return Jadwal::query()
            ->publishedForSemester($term->id, $term->semester)
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->with('guru:id,nama_lengkap,nip,kode_guru')
            ->first()
            ?->guru;
    }

    private function schoolSettings(): array
    {
        return PengaturanSekolah::query()->first()?->only([
            'kepala_sekolah',
            'niky_kepala_sekolah',
        ]) ?? [
            'kepala_sekolah' => null,
            'niky_kepala_sekolah' => null,
        ];
    }

    private function classPayload(Kelas $kelas): array
    {
        $kelas->loadMissing('waliKelas:id,nama_lengkap,nip');

        return [
            'id' => $kelas->id,
            'nama_kelas' => $kelas->nama_kelas,
            'tingkat' => $kelas->tingkat,
            'fase' => $kelas->fase,
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'wali_kelas_id' => $kelas->wali_kelas_id,
            'wali_kelas' => $kelas->waliKelas ? [
                'id' => $kelas->waliKelas->id,
                'nama_lengkap' => $kelas->waliKelas->nama_lengkap,
                'nip' => $kelas->waliKelas->nip,
            ] : null,
        ];
    }

    private function guruPayload(?Guru $guru): ?array
    {
        return $guru ? [
            'id' => $guru->id,
            'nama_lengkap' => $guru->nama_lengkap,
            'nip' => $guru->nip,
            'kode_guru' => $guru->kode_guru,
        ] : null;
    }
}
