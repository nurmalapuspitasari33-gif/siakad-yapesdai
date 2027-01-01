<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarianKelas;
use App\Models\AbsensiJpPiket;
use App\Models\Guru;
use App\Models\GuruPiketSchedule;
use App\Models\GuruTidakHadirPiket;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\PenugasanGuruBk;
use App\Models\Siswa;
use App\Models\SuratIzinPiket;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\GuruPiketAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GuruPiketController extends Controller
{
    private const JP_START_TIMES = [
        '07:00',
        '07:40',
        '08:20',
        '09:00',
        '10:00',
        '10:40',
        '11:20',
        '12:30',
        '13:10',
    ];

    private const BREAK_TIMES = [
        ['09:40', '10:00'],
        ['12:00', '12:30'],
    ];

    private const WEEKDAYS = [
        1 => 'senin',
        2 => 'selasa',
        3 => 'rabu',
        4 => 'kamis',
        5 => 'jumat',
        6 => 'sabtu',
    ];

    public function __construct(private GuruPiketAccess $access) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);
        $user = $request->user();
        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $kelasOptions = $this->access->classesFor($user, $tanggal);
        $kelas = isset($validated['kelas_id'])
            ? $kelasOptions->firstWhere('id', (int) $validated['kelas_id'])
            : $kelasOptions->first();

        if (isset($validated['kelas_id']) && ! $kelas) {
            abort(404);
        }

        $term = $kelas ? TahunAjaran::query()->findOrFail($kelas->tahun_ajaran_id) : null;
        $attendanceByStudent = $kelas
            ? AbsensiHarianKelas::query()
                ->where('kelas_id', $kelas->id)
                ->whereDate('tanggal', $tanggal)
                ->with('absensiJpPikets:id,absensi_harian_kelas_id,jp_ke,catatan')
                ->get()
                ->keyBy('siswa_id')
            : collect();
        $siswas = $kelas
            ? Siswa::query()
                ->where('kelas_id', $kelas->id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nis', 'nisn', 'nama_lengkap'])
            : new Collection;
        $guruPiketSchedules = GuruPiketSchedule::query()
            ->whereDate('tanggal', $tanggal)
            ->with('guru:id,nama_lengkap')
            ->orderBy('id')
            ->get();
        $guruOptions = $this->guruOptions();
        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();
        $routineSchedules = $this->weeklyScheduleValues($activeTerm);
        $termIds = $activeTerm?->kelasTahunAjaranIds() ?? [];

        if ($kelas) {
            $termIds[] = (int) $kelas->tahun_ajaran_id;
        }

        $guruBkOptions = $kelas
            ? PenugasanGuruBk::query()
                ->where('kelas_id', $kelas->id)
                ->whereIn('tahun_ajaran_id', array_values(array_unique($termIds)))
                ->with('user:id,name')
                ->get()
                ->unique('user_id')
                ->map(fn (PenugasanGuruBk $assignment): array => [
                    'id' => $assignment->user_id,
                    'name' => $assignment->user?->name,
                ])
                ->values()
            : collect();
        $suratIzin = $kelas
            ? SuratIzinPiket::query()
                ->where('kelas_id', $kelas->id)
                ->whereDate('tanggal', $tanggal)
                ->with([
                    'siswa:id,nama_lengkap,nis',
                    'guruPiket:id,nama_lengkap',
                    'guruBk:id,name',
                ])
                ->latest('id')
                ->get()
                ->map(fn (SuratIzinPiket $surat): array => [
                    'id' => $surat->id,
                    'nomor_surat' => $surat->nomor_surat,
                    'jenis' => $surat->jenis,
                    'tanggal' => $surat->tanggal->toDateString(),
                    'jam' => substr((string) $surat->jam, 0, 5),
                    'siswa_id' => $surat->siswa_id,
                    'siswa' => $surat->siswa?->nama_lengkap,
                    'kelas_id' => $surat->kelas_id,
                    'kelas' => $kelas?->nama_kelas,
                    'menit_terlambat' => $surat->menit_terlambat,
                    'alasan' => $surat->alasan,
                    'guru_piket_id' => $surat->guru_piket_id,
                    'guru_piket' => $surat->guruPiket?->nama_lengkap,
                    'guru_bk_id' => $surat->guru_bk_id,
                    'guru_bk' => $surat->guruBk?->name,
                    'status_kembali' => $surat->status_kembali,
                ])
            : collect();
        $guruTidakHadir = GuruTidakHadirPiket::query()
            ->whereDate('tanggal', $tanggal)
            ->when(
                ! $this->access->canManagePiketActions($user, $tanggal),
                fn ($query) => $query->whereIn('kelas_id', $kelasOptions->modelKeys()),
            )
            ->when($kelas, fn ($query) => $query->where('kelas_id', $kelas->id))
            ->with([
                'guru:id,nama_lengkap',
                'kelas:id,nama_kelas',
                'guruPiket:id,nama_lengkap',
                'mapel:id,nama_mapel',
            ])
            ->orderBy('jp_ke')
            ->get()
            ->map(fn (GuruTidakHadirPiket $laporan): array => [
                'id' => $laporan->id,
                'tanggal' => $laporan->tanggal->toDateString(),
                'guru_id' => $laporan->guru_id,
                'guru' => $laporan->guru?->nama_lengkap,
                'kelas_id' => $laporan->kelas_id,
                'kelas' => $laporan->kelas?->nama_kelas,
                'jp_ke' => $laporan->jp_ke,
                'rincian_tugas' => $laporan->rincian_tugas,
                'alasan' => $laporan->alasan,
                'guru_piket_id' => $laporan->guru_piket_id,
                'guru_piket' => $laporan->guruPiket?->nama_lengkap,
                'mapel_id' => $laporan->mapel_id,
                'mapel' => $laporan->mapel?->nama_mapel,
            ]);

        return Inertia::render('GuruPiket/Index', [
            'tanggal' => $tanggal,
            'kelas' => $kelas ? [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tahun_ajaran_id' => $term?->id,
                'semester' => $term?->semester,
            ] : null,
            'kelasOptions' => $kelasOptions->map(fn (Kelas $option): array => [
                'id' => $option->id,
                'nama_kelas' => $option->nama_kelas,
                'wali_kelas' => $option->waliKelas?->nama_lengkap,
            ]),
            'siswas' => $siswas->map(function (Siswa $siswa) use ($attendanceByStudent): array {
                $attendance = $attendanceByStudent->get($siswa->id);

                return [
                    'id' => $siswa->id,
                    'nis' => $siswa->nis,
                    'nisn' => $siswa->nisn,
                    'nama_lengkap' => $siswa->nama_lengkap,
                    'attendance_id' => $attendance?->id,
                    'has_attendance' => $attendance !== null,
                    'status' => $attendance?->status ?? 'H',
                    'keterangan' => $attendance?->keterangan,
                    'menit_terlambat' => $attendance?->menit_terlambat,
                    'catatan_piket' => $attendance?->catatan_piket,
                    'jp_ke' => $attendance?->absensiJpPikets->pluck('jp_ke')->map(
                        fn ($jp): int => (int) $jp,
                    )->all() ?? [],
                    'catatan' => $attendance?->absensiJpPikets->first()?->catatan,
                ];
            }),
            'guruPiketSchedules' => $guruPiketSchedules->map(fn (GuruPiketSchedule $schedule): array => [
                'id' => $schedule->id,
                'guru_id' => $schedule->guru_id,
                'guru' => $schedule->guru?->nama_lengkap,
                'keterangan' => $schedule->keterangan,
                'is_rutin' => $schedule->is_rutin,
            ]),
            'activeTerm' => $activeTerm ? [
                'nama_tahun' => $activeTerm->nama_tahun,
                'semester' => $activeTerm->semester,
            ] : null,
            'routineSchedules' => $routineSchedules,
            'guruOptions' => $guruOptions,
            'guruBkOptions' => $guruBkOptions,
            'suratIzin' => $suratIzin,
            'guruTidakHadir' => $guruTidakHadir,
            'canManageSchedules' => $this->access->canManageSchedules($user),
            'canManagePiketActions' => $this->access->canManagePiketActions($user, $tanggal),
            'canManageSelectedClass' => $kelas !== null
                && $this->access->canManageClass($user, $kelas, $tanggal),
            'currentGuruId' => $user->guru?->id,
            'jpOptions' => range(1, count(self::JP_START_TIMES)),
        ]);
    }

    public function updateSchedules(Request $request): RedirectResponse
    {
        abort_unless($this->access->canManageSchedules($request->user()), 403);

        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'assignments' => ['present', 'array'],
            'assignments.*.guru_id' => ['required', 'integer', 'distinct', Rule::exists('gurus', 'id')],
            'assignments.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);
        $guruIds = collect($validated['assignments'])->pluck('guru_id')->unique();
        $eligibleGuruCount = Guru::query()
            ->whereIn('id', $guruIds)
            ->whereHas('user', fn ($query) => $query->whereIn('role', ['guru', 'waka_kesiswaan']))
            ->count();

        if ($eligibleGuruCount !== $guruIds->count()) {
            throw ValidationException::withMessages([
                'assignments' => 'Pilih guru yang memiliki akun guru aktif.',
            ]);
        }

        DB::transaction(function () use ($validated): void {
            GuruPiketSchedule::query()
                ->whereDate('tanggal', $validated['tanggal'])
                ->lockForUpdate()
                ->get();
            GuruPiketSchedule::query()
                ->whereDate('tanggal', $validated['tanggal'])
                ->delete();

            foreach ($validated['assignments'] as $assignment) {
                GuruPiketSchedule::query()->create([
                    'tanggal' => $validated['tanggal'],
                    'guru_id' => $assignment['guru_id'],
                    'keterangan' => $assignment['keterangan'] ?? null,
                    'is_rutin' => false,
                ]);
            }
        });

        return to_route('guru-piket.index', ['tanggal' => $validated['tanggal']])
            ->with('success', 'Jadwal guru piket berhasil diperbarui.');
    }

    public function generateWeeklySchedules(Request $request): RedirectResponse
    {
        abort_unless($this->access->canManageSchedules($request->user()), 403);

        $rules = ['schedule' => ['required', 'array']];

        foreach (self::WEEKDAYS as $day) {
            $rules["schedule.{$day}"] = ['sometimes', 'array'];
            $rules["schedule.{$day}.*"] = [
                'integer',
                'distinct',
                Rule::exists('gurus', 'id'),
            ];
        }

        $validated = $request->validate($rules);
        $scheduleByDay = collect($validated['schedule'])
            ->map(fn (array $guruIds): array => array_map('intval', $guruIds))
            ->all();
        $guruIds = collect($scheduleByDay)->flatten()->unique()->values();
        $eligibleGuruCount = Guru::query()
            ->whereIn('id', $guruIds)
            ->whereHas('user', fn ($query) => $query->whereIn('role', ['guru', 'waka_kesiswaan']))
            ->count();

        if ($eligibleGuruCount !== $guruIds->count()) {
            throw ValidationException::withMessages([
                'schedule' => 'Pilih guru yang memiliki akun guru aktif.',
            ]);
        }

        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();
        if (! $activeTerm) {
            throw ValidationException::withMessages([
                'schedule' => 'Tahun ajaran aktif belum ditentukan.',
            ]);
        }

        $dateRange = $this->semesterDateRange($activeTerm);
        if ($dateRange === null) {
            throw ValidationException::withMessages([
                'schedule' => 'Format tahun ajaran harus berupa YYYY/YYYY agar semester dapat dibuat.',
            ]);
        }

        [$startDate, $endDate] = $dateRange;
        DB::transaction(function () use ($scheduleByDay, $startDate, $endDate): void {
            $overrideDates = GuruPiketSchedule::query()
                ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                ->where('is_rutin', false)
                ->pluck('tanggal')
                ->map(fn ($date): string => CarbonImmutable::parse($date)->toDateString())
                ->flip();

            GuruPiketSchedule::query()
                ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                ->where('is_rutin', true)
                ->delete();

            $now = now();
            $rows = [];

            for ($date = $startDate; $date->lte($endDate); $date = $date->addDay()) {
                $day = self::WEEKDAYS[$date->dayOfWeekIso] ?? null;
                if ($day === null || $overrideDates->has($date->toDateString())) {
                    continue;
                }

                foreach ($scheduleByDay[$day] ?? [] as $guruId) {
                    $rows[] = [
                        'tanggal' => $date->toDateString(),
                        'guru_id' => $guruId,
                        'keterangan' => 'Jadwal rutin',
                        'is_rutin' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                GuruPiketSchedule::query()->insert($chunk);
            }
        });

        return back()->with('success', 'Jadwal piket rutin berhasil diterapkan ke semester aktif.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'siswa_id' => [
                'required',
                'integer',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'status' => ['required', Rule::in(['H', 'S', 'I', 'A', 'B', 'T'])],
            'jp_ke' => ['nullable', 'array', 'required_if:status,B', 'min:1'],
            'jp_ke.*' => ['required', 'integer', 'distinct', 'between:1,'.count(self::JP_START_TIMES)],
            'menit_terlambat' => ['nullable', 'integer', 'required_if:status,T', 'min:1', 'max:1440'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'jp_ke.required_if' => 'Jam pelajaran wajib dipilih untuk status bolos.',
            'jp_ke.min' => 'Pilih minimal satu jam pelajaran untuk status bolos.',
            'menit_terlambat.required_if' => 'Menit terlambat wajib diisi untuk status terlambat.',
        ]);
        $user = $request->user();
        $kelas = $this->authorizedClass($user, $validated['kelas_id'], $validated['tanggal']);
        $term = TahunAjaran::query()->findOrFail($kelas->tahun_ajaran_id);
        $jpKe = collect($validated['jp_ke'] ?? [])
            ->map(fn ($jp): int => (int) $jp)
            ->unique()
            ->sort()
            ->values()
            ->all();

        DB::transaction(function () use ($validated, $user, $kelas, $term, $jpKe): void {
            $attendance = AbsensiHarianKelas::query()
                ->where('kelas_id', $kelas->id)
                ->where('siswa_id', $validated['siswa_id'])
                ->whereDate('tanggal', $validated['tanggal'])
                ->first()
                ?? new AbsensiHarianKelas([
                    'kelas_id' => $kelas->id,
                    'siswa_id' => $validated['siswa_id'],
                    'tanggal' => $validated['tanggal'],
                ]);
            $existingStatus = $attendance->exists ? $attendance->status : null;
            $status = $validated['status'] === 'B'
                ? (in_array($existingStatus, ['S', 'I', 'A'], true) ? $existingStatus : 'H')
                : $validated['status'];
            $attendance->fill([
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'status' => $status,
                'keterangan' => $validated['keterangan'] ?? null,
                'menit_terlambat' => $validated['status'] === 'T'
                    ? $validated['menit_terlambat']
                    : null,
                'catatan_piket' => $validated['status'] === 'B'
                    ? 'Bolos JP '.implode(', ', $jpKe)
                    : null,
                'updated_by' => $user->id,
            ]);
            $attendance->dicatat_oleh ??= $user->guru?->id;
            $attendance->save();
            AbsensiJpPiket::query()
                ->whereDate('tanggal', $validated['tanggal'])
                ->where('siswa_id', $validated['siswa_id'])
                ->delete();

            if ($validated['status'] === 'B') {
                foreach ($jpKe as $jp) {
                    $attendance->absensiJpPikets()->create([
                        'tanggal' => $validated['tanggal'],
                        'kelas_id' => $kelas->id,
                        'siswa_id' => $validated['siswa_id'],
                        'jp_ke' => $jp,
                        'status' => 'B',
                        'catatan' => $validated['catatan'] ?? null,
                        'updated_by' => $user->id,
                    ]);
                }
            }
        });

        return to_route('guru-piket.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $kelas->id,
        ])->with('success', 'Kehadiran siswa berhasil disimpan.');
    }

    public function destroyAttendance(
        Request $request,
        AbsensiHarianKelas $absensiHarianKelas,
    ): RedirectResponse {
        $tanggal = $absensiHarianKelas->tanggal->toDateString();
        $this->assertCanManageClass($request->user(), $absensiHarianKelas->kelas, $tanggal);
        $kelasId = $absensiHarianKelas->kelas_id;

        DB::transaction(function () use ($absensiHarianKelas, $tanggal): void {
            AbsensiJpPiket::query()
                ->whereDate('tanggal', $tanggal)
                ->where('siswa_id', $absensiHarianKelas->siswa_id)
                ->delete();
            $absensiHarianKelas->delete();
        });

        return to_route('guru-piket.index', [
            'tanggal' => $tanggal,
            'kelas_id' => $kelasId,
        ])->with('success', 'Catatan kehadiran siswa berhasil dihapus.');
    }

    public function storeSuratIzin(Request $request): RedirectResponse
    {
        $validated = $this->validateSuratIzin($request);
        $this->assertStudentBelongsToClass($validated['siswa_id'], $validated['kelas_id']);
        $guruPiketId = $this->resolveGuruPiketId(
            $request->user(),
            $validated['tanggal'],
            $validated['guru_piket_id'],
        );
        $this->assertAssignedGuruBk($validated['guru_bk_id'], $validated['kelas_id']);

        DB::transaction(function () use ($validated, $guruPiketId, $request): void {
            $surat = SuratIzinPiket::query()->create([
                ...$validated,
                'guru_piket_id' => $guruPiketId,
            ]);

            if ($surat->jenis === 'masuk' && $surat->menit_terlambat !== null) {
                $this->syncLateAttendance(
                    $request->user(),
                    $surat->siswa_id,
                    $surat->kelas_id,
                    $surat->tanggal->toDateString(),
                    $surat->menit_terlambat,
                );
            }
        });

        return to_route('guru-piket.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $validated['kelas_id'],
        ])->with('success', 'Surat izin berhasil disimpan.');
    }

    public function updateSuratIzin(Request $request, SuratIzinPiket $suratIzinPiket): RedirectResponse
    {
        $this->assertCanManagePiketDate($request->user(), $suratIzinPiket->tanggal->toDateString());
        $validated = $this->validateSuratIzin($request);
        $this->assertStudentBelongsToClass($validated['siswa_id'], $validated['kelas_id']);
        $guruPiketId = $this->resolveGuruPiketId(
            $request->user(),
            $validated['tanggal'],
            $validated['guru_piket_id'],
        );
        $this->assertAssignedGuruBk($validated['guru_bk_id'], $validated['kelas_id']);

        DB::transaction(function () use ($validated, $guruPiketId, $request, $suratIzinPiket): void {
            $suratIzinPiket->update([
                ...$validated,
                'guru_piket_id' => $guruPiketId,
            ]);

            if ($suratIzinPiket->jenis === 'masuk' && $suratIzinPiket->menit_terlambat !== null) {
                $this->syncLateAttendance(
                    $request->user(),
                    $suratIzinPiket->siswa_id,
                    $suratIzinPiket->kelas_id,
                    $suratIzinPiket->tanggal->toDateString(),
                    $suratIzinPiket->menit_terlambat,
                );
            }
        });

        return to_route('guru-piket.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $validated['kelas_id'],
        ])->with('success', 'Surat izin berhasil diperbarui.');
    }

    public function destroySuratIzin(Request $request, SuratIzinPiket $suratIzinPiket): RedirectResponse
    {
        $this->assertCanManagePiketDate($request->user(), $suratIzinPiket->tanggal->toDateString());
        $tanggal = $suratIzinPiket->tanggal->toDateString();
        $kelasId = $suratIzinPiket->kelas_id;
        $suratIzinPiket->delete();

        return to_route('guru-piket.index', [
            'tanggal' => $tanggal,
            'kelas_id' => $kelasId,
        ])->with('success', 'Surat izin berhasil dihapus.');
    }

    public function jadwalGuru(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);
        $user = $request->user();
        $kelasOptions = $this->access->classesFor($user, $validated['tanggal']);
        abort_unless($kelasOptions->isNotEmpty() || $this->access->canManageSchedules($user), 403);

        $guru = Guru::query()
            ->whereHas('user', fn ($query) => $query->whereIn('role', ['guru', 'waka_kesiswaan']))
            ->findOrFail($validated['guru_id']);
        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless($activeTerm, 422, 'Tahun ajaran aktif belum ditentukan.');
        $allowedClassIds = $kelasOptions->modelKeys();
        $jadwals = collect($this->schedulePeriodPayload($guru->id, $validated['tanggal']))
            ->filter(fn (array $schedule): bool => $this->access->canManageSchedules($user)
                || in_array($schedule['kelas_id'], array_map('intval', $allowedClassIds), true))
            ->values();

        return response()->json([
            'jadwals' => $jadwals,
        ]);
    }

    public function storeGuruTidakHadir(Request $request): RedirectResponse
    {
        $validated = $this->validateGuruTidakHadir($request);
        $user = $request->user();
        $kelas = $this->authorizedClass($user, $validated['kelas_id'], $validated['tanggal']);
        $mapelId = $this->assertPeriodsBelongToTeacherSchedule(
            $validated['guru_id'],
            $validated['kelas_id'],
            $validated['tanggal'],
            $validated['jp_ke'],
        );

        GuruTidakHadirPiket::query()->create([
            'tanggal' => $validated['tanggal'],
            'guru_id' => $validated['guru_id'],
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapelId,
            'jp_ke' => implode(', ', collect($validated['jp_ke'])->map(fn ($jp): int => (int) $jp)->sort()->values()->all()),
            'rincian_tugas' => $validated['rincian_tugas'] ?? null,
            'alasan' => $validated['alasan'],
            'guru_piket_id' => $user->guru?->id,
        ]);

        return to_route('guru-piket.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $kelas->id,
        ])->with('success', 'Laporan guru tidak hadir berhasil disimpan.');
    }

    public function updateGuruTidakHadir(
        Request $request,
        GuruTidakHadirPiket $guruTidakHadirPiket,
    ): RedirectResponse {
        $this->assertCanManageClass(
            $request->user(),
            $guruTidakHadirPiket->kelas,
            $guruTidakHadirPiket->tanggal->toDateString(),
        );
        $validated = $this->validateGuruTidakHadir($request);
        $kelas = $this->authorizedClass($request->user(), $validated['kelas_id'], $validated['tanggal']);
        $mapelId = $this->assertPeriodsBelongToTeacherSchedule(
            $validated['guru_id'],
            $validated['kelas_id'],
            $validated['tanggal'],
            $validated['jp_ke'],
        );
        $guruTidakHadirPiket->update([
            'tanggal' => $validated['tanggal'],
            'guru_id' => $validated['guru_id'],
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapelId,
            'jp_ke' => implode(', ', collect($validated['jp_ke'])->map(fn ($jp): int => (int) $jp)->sort()->values()->all()),
            'rincian_tugas' => $validated['rincian_tugas'] ?? null,
            'alasan' => $validated['alasan'],
            'guru_piket_id' => $request->user()->guru?->id,
        ]);

        return to_route('guru-piket.index', [
            'tanggal' => $validated['tanggal'],
            'kelas_id' => $kelas->id,
        ])->with('success', 'Laporan guru tidak hadir berhasil diperbarui.');
    }

    public function destroyGuruTidakHadir(
        Request $request,
        GuruTidakHadirPiket $guruTidakHadirPiket,
    ): RedirectResponse {
        $this->assertCanManageClass(
            $request->user(),
            $guruTidakHadirPiket->kelas,
            $guruTidakHadirPiket->tanggal->toDateString(),
        );
        $tanggal = $guruTidakHadirPiket->tanggal->toDateString();
        $kelasId = $guruTidakHadirPiket->kelas_id;
        $guruTidakHadirPiket->delete();

        return to_route('guru-piket.index', [
            'tanggal' => $tanggal,
            'kelas_id' => $kelasId,
        ])->with('success', 'Laporan guru tidak hadir berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSuratIzin(Request $request): array
    {
        $validated = $request->validate([
            'nomor_surat' => ['nullable', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'siswa_id' => ['required', 'integer', Rule::exists('siswas', 'id')],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'menit_terlambat' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'alasan' => ['required', 'string', 'max:2000'],
            'guru_piket_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'guru_bk_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'status_kembali' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validated['jenis'] === 'keluar' && ($validated['menit_terlambat'] ?? null) !== null) {
            throw ValidationException::withMessages([
                'menit_terlambat' => 'Menit terlambat hanya berlaku untuk surat izin masuk.',
            ]);
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateGuruTidakHadir(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')],
            'jp_ke' => ['required', 'array', 'min:1'],
            'jp_ke.*' => ['required', 'integer', 'distinct', 'between:1,'.count(self::JP_START_TIMES)],
            'rincian_tugas' => ['nullable', 'string', 'max:2000'],
            'alasan' => ['required', 'string', 'max:1000'],
        ]);
    }

    private function assertStudentBelongsToClass(int $siswaId, int $kelasId): void
    {
        if (! Siswa::query()
            ->whereKey($siswaId)
            ->where('kelas_id', $kelasId)
            ->where('status_siswa', 'aktif')
            ->exists()) {
            throw ValidationException::withMessages([
                'siswa_id' => 'Siswa yang dipilih tidak aktif atau bukan anggota kelas tersebut.',
            ]);
        }
    }

    private function assertAssignedGuruBk(int $userId, int $kelasId): void
    {
        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();
        $termIds = $activeTerm?->kelasTahunAjaranIds() ?? [];
        $kelasTermId = Kelas::query()->whereKey($kelasId)->value('tahun_ajaran_id');

        if ($kelasTermId !== null) {
            $termIds[] = (int) $kelasTermId;
        }

        if (! PenugasanGuruBk::query()
            ->where('user_id', $userId)
            ->where('kelas_id', $kelasId)
            ->whereIn('tahun_ajaran_id', array_values(array_unique($termIds)))
            ->exists()) {
            throw ValidationException::withMessages([
                'guru_bk_id' => 'Pilih Guru BK yang ditugaskan untuk kelas tersebut.',
            ]);
        }
    }

    private function resolveGuruPiketId(User $user, string $tanggal, int $submittedGuruId): int
    {
        $this->assertCanManagePiketDate($user, $tanggal);

        if (! $this->access->canManageSchedules($user)) {
            $currentGuruId = $user->guru?->id;
            abort_unless($currentGuruId !== null, 403);

            return $currentGuruId;
        }

        abort_unless(
            GuruPiketSchedule::query()
                ->whereDate('tanggal', $tanggal)
                ->where('guru_id', $submittedGuruId)
                ->exists(),
            403,
            'Pilih guru yang ditugaskan piket pada tanggal tersebut.',
        );

        return $submittedGuruId;
    }

    private function assertCanManagePiketDate(User $user, string $tanggal): void
    {
        abort_unless($this->access->canManagePiketActions($user, $tanggal), 403);
    }

    private function authorizedClass(User $user, int $kelasId, string $tanggal): Kelas
    {
        $kelas = Kelas::query()->findOrFail($kelasId);
        $this->assertCanManageClass($user, $kelas, $tanggal);

        return $kelas;
    }

    private function assertCanManageClass(User $user, Kelas $kelas, string $tanggal): void
    {
        abort_unless($this->access->canManageClass($user, $kelas, $tanggal), 404);
    }

    /**
     * @param  array<int, int|string>  $jpKe
     */
    private function assertPeriodsBelongToTeacherSchedule(
        int $guruId,
        int $kelasId,
        string $tanggal,
        array $jpKe,
    ): ?int {
        $schedule = collect($this->schedulePeriodPayload($guruId, $tanggal))
            ->firstWhere('kelas_id', $kelasId);
        $periods = collect($schedule['periods'] ?? [])->keyBy('jp_ke');
        $requestedPeriods = collect($jpKe)->map(fn ($jp): int => (int) $jp)->all();
        $scheduledPeriods = $periods->keys()->map(fn ($jp): int => (int) $jp)->all();

        if (array_diff($requestedPeriods, $scheduledPeriods) !== []) {
            throw ValidationException::withMessages([
                'jp_ke' => 'Jam pelajaran dan kelas harus sesuai jadwal mengajar guru pada tanggal tersebut.',
            ]);
        }

        $mapelIds = collect($requestedPeriods)
            ->map(fn (int $jp): ?int => $periods->get($jp)['mapel_id'])
            ->unique()
            ->values();

        if ($mapelIds->count() > 1) {
            throw ValidationException::withMessages([
                'jp_ke' => 'Pilih jam pelajaran dalam mata pelajaran yang sama untuk satu laporan.',
            ]);
        }

        return $mapelIds->first();
    }

    /**
     * @return array<string, array<int, int>>
     */
    private function weeklyScheduleValues(?TahunAjaran $activeTerm): array
    {
        $scheduleByDay = array_fill_keys(array_values(self::WEEKDAYS), []);
        $dateRange = $activeTerm ? $this->semesterDateRange($activeTerm) : null;

        if ($dateRange === null) {
            return $scheduleByDay;
        }

        [$startDate, $endDate] = $dateRange;
        $schedules = GuruPiketSchedule::query()
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->where('is_rutin', true)
            ->get(['tanggal', 'guru_id']);

        foreach ($schedules as $schedule) {
            $day = self::WEEKDAYS[$schedule->tanggal->dayOfWeekIso] ?? null;
            if ($day !== null) {
                $scheduleByDay[$day][] = (int) $schedule->guru_id;
            }
        }

        foreach ($scheduleByDay as $day => $guruIds) {
            $scheduleByDay[$day] = array_values(array_unique($guruIds));
        }

        return $scheduleByDay;
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}|null
     */
    private function semesterDateRange(TahunAjaran $activeTerm): ?array
    {
        if (preg_match('/^(\d{4})\s*\/\s*(\d{4})$/', trim($activeTerm->nama_tahun), $matches) !== 1) {
            return null;
        }

        $startYear = (int) $matches[1];
        $endYear = (int) $matches[2];

        if ($endYear !== $startYear + 1) {
            return null;
        }

        if ($activeTerm->semester === 'ganjil') {
            return [
                CarbonImmutable::create($startYear, 7, 1)->startOfDay(),
                CarbonImmutable::create($startYear, 12, 31)->endOfDay(),
            ];
        }

        if ($activeTerm->semester === 'genap') {
            return [
                CarbonImmutable::create($endYear, 1, 1)->startOfDay(),
                CarbonImmutable::create($endYear, 6, 30)->endOfDay(),
            ];
        }

        return null;
    }

    /**
     * @return array<int, array{
     *     kelas_id: int,
     *     kelas: string|null,
     *     periods: array<int, array{jp_ke: int, mapel_id: int|null, mapel: string|null}>
     * }>
     */
    private function schedulePeriodPayload(int $guruId, string $tanggal): array
    {
        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();

        if (! $activeTerm) {
            return [];
        }

        $dayNames = [1 => 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
        $hari = $dayNames[CarbonImmutable::parse($tanggal)->dayOfWeekIso];
        $jadwals = Jadwal::query()
            ->publishedForSemester($activeTerm->id, $activeTerm->semester)
            ->where('guru_id', $guruId)
            ->where('hari', $hari)
            ->with([
                'kelas:id,nama_kelas',
                'mataPelajaran:id,nama_mapel',
                'tugasMengajar:id,kelas_id,mapel_id',
                'tugasMengajar.mataPelajaran:id,nama_mapel',
            ])
            ->orderBy('jam_mulai')
            ->get();
        $periodsByClass = [];

        foreach ($jadwals as $jadwal) {
            $kelasId = $jadwal->kelas_id ?? $jadwal->tugasMengajar?->kelas_id;

            if ($kelasId === null) {
                continue;
            }

            $mapel = $jadwal->mataPelajaran ?? $jadwal->tugasMengajar?->mataPelajaran;
            $mapelId = $jadwal->mapel_id ?? $jadwal->tugasMengajar?->mapel_id;
            $periodsByClass[$kelasId] ??= [
                'kelas_id' => (int) $kelasId,
                'kelas' => $jadwal->kelas?->nama_kelas
                    ?? Kelas::query()->whereKey($kelasId)->value('nama_kelas'),
                'periods' => [],
            ];

            foreach ($this->periodsForSchedule($jadwal->jam_mulai, $jadwal->jam_selesai, $jadwal->jumlah_jp) as $jp) {
                $periodsByClass[$kelasId]['periods'][$jp] ??= [
                    'jp_ke' => $jp,
                    'mapel_id' => $mapelId === null ? null : (int) $mapelId,
                    'mapel' => $mapel?->nama_mapel,
                ];
            }
        }

        foreach ($periodsByClass as &$classSchedule) {
            ksort($classSchedule['periods']);
            $classSchedule['periods'] = array_values($classSchedule['periods']);
        }

        return array_values($periodsByClass);
    }

    /**
     * @return array<int, int>
     */
    private function periodsForSchedule(string $jamMulai, string $jamSelesai, ?int $jumlahJp): array
    {
        $jamKeAwal = array_search(substr($jamMulai, 0, 5), self::JP_START_TIMES, true);

        if ($jamKeAwal === false) {
            return [];
        }

        $jumlahJp ??= $this->jumlahJpDariWaktu($jamMulai, $jamSelesai);
        $lastPeriod = min(count(self::JP_START_TIMES), $jamKeAwal + max(1, $jumlahJp));

        return range($jamKeAwal + 1, $lastPeriod);
    }

    private function jumlahJpDariWaktu(string $jamMulai, string $jamSelesai): int
    {
        $startMinutes = $this->minutesFromMidnight($jamMulai);
        $endMinutes = $this->minutesFromMidnight($jamSelesai);
        $breakMinutes = 0;

        foreach (self::BREAK_TIMES as [$breakStart, $breakEnd]) {
            $breakMinutes += max(
                0,
                min($endMinutes, $this->minutesFromMidnight($breakEnd))
                    - max($startMinutes, $this->minutesFromMidnight($breakStart)),
            );
        }

        return max(1, (int) round(($endMinutes - $startMinutes - $breakMinutes) / 40));
    }

    private function minutesFromMidnight(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }

    private function syncLateAttendance(
        User $user,
        int $siswaId,
        int $kelasId,
        string $tanggal,
        int $menitTerlambat,
    ): void {
        $kelas = Kelas::query()->findOrFail($kelasId);
        $term = TahunAjaran::query()->findOrFail($kelas->tahun_ajaran_id);
        $attendance = AbsensiHarianKelas::query()
            ->where('kelas_id', $kelasId)
            ->where('siswa_id', $siswaId)
            ->whereDate('tanggal', $tanggal)
            ->first()
            ?? new AbsensiHarianKelas([
                'kelas_id' => $kelasId,
                'siswa_id' => $siswaId,
                'tanggal' => $tanggal,
            ]);
        $attendance->fill([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'status' => 'T',
            'menit_terlambat' => $menitTerlambat,
            'updated_by' => $user->id,
        ]);
        $attendance->dicatat_oleh ??= $user->guru?->id;
        $attendance->save();
    }

    /**
     * @return array<int, array{id: int, nama_lengkap: string}>
     */
    private function guruOptions(): array
    {
        return Guru::query()
            ->whereHas('user', fn ($query) => $query->whereIn('role', ['guru', 'waka_kesiswaan']))
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap'])
            ->map(fn (Guru $guru): array => [
                'id' => $guru->id,
                'nama_lengkap' => $guru->nama_lengkap,
            ])
            ->all();
    }
}
