<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AbsensiHarianKelas;
use App\Models\AbsensiJpPiket;
use App\Models\GuruPiketSchedule;
use App\Models\GuruTidakHadirPiket;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Support\GuruPiketAccess;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RekapKehadiranController extends Controller
{
    public function __construct(private GuruPiketAccess $access) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $user = $request->user();
        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $canViewAllClasses = $this->access->canViewRekap($user);
        abort_unless($canViewAllClasses, 403);
        $kelasOptions = $this->access->classesFor($user, $tanggal, true);

        $classIds = $kelasOptions->modelKeys();
        $siswasByClass = Siswa::query()
            ->whereIn('kelas_id', $classIds)
            ->where('status_siswa', 'aktif')
            ->orderBy('nama_lengkap')
            ->get(['id', 'kelas_id', 'nama_lengkap', 'nis'])
            ->groupBy('kelas_id');
        $attendanceByClass = AbsensiHarianKelas::query()
            ->whereDate('tanggal', $tanggal)
            ->whereIn('kelas_id', $classIds)
            ->with([
                'siswa:id,nama_lengkap,nis',
                'absensiJpPikets:id,absensi_harian_kelas_id,jp_ke',
            ])
            ->get()
            ->groupBy('kelas_id');
        $bolosByClassAndStudent = AbsensiJpPiket::query()
            ->whereDate('tanggal', $tanggal)
            ->where('status', 'B')
            ->whereIn('kelas_id', $classIds)
            ->with('siswa:id,nama_lengkap,nis')
            ->orderBy('jp_ke')
            ->get()
            ->groupBy(['kelas_id', 'siswa_id']);
        $kelasRekap = $kelasOptions
            ->map(function (Kelas $kelas) use ($attendanceByClass, $bolosByClassAndStudent, $siswasByClass): array {
                $students = $siswasByClass->get($kelas->id, collect());
                $attendanceRows = $attendanceByClass->get($kelas->id, collect())->keyBy('siswa_id');
                $bolosByStudent = $bolosByClassAndStudent->get($kelas->id, collect());
                $details = [
                    'S' => [],
                    'I' => [],
                    'A' => [],
                    'B' => [],
                    'T' => [],
                ];
                $counts = [
                    'H' => 0,
                    'S' => 0,
                    'I' => 0,
                    'A' => 0,
                    'B' => 0,
                    'T' => 0,
                ];
                $printRows = [];

                foreach ($students as $student) {
                    $attendance = $attendanceRows->get($student->id);
                    $status = $attendance?->status ?? 'H';
                    $bolosRows = $bolosByStudent->get($student->id, collect());
                    $jpBolos = $bolosRows->pluck('jp_ke')
                        ->map(fn ($jp): int => (int) $jp)
                        ->sort()
                        ->values()
                        ->all();
                    $studentPayload = [
                        'id' => $student->id,
                        'nama_lengkap' => $student->nama_lengkap,
                        'nis' => $student->nis,
                    ];

                    if ($status === 'H' && $bolosRows->isEmpty()) {
                        $counts['H']++;
                    } elseif ($status === 'S' || $status === 'I' || $status === 'A') {
                        $counts[$status]++;
                        $details[$status][] = $studentPayload;
                    } elseif ($status === 'T') {
                        $counts['T']++;
                        $details['T'][] = [
                            ...$studentPayload,
                            'menit_terlambat' => $attendance->menit_terlambat,
                            'catatan_piket' => $attendance->catatan_piket,
                        ];
                    }

                    if ($status === 'B' && $bolosRows->isEmpty()) {
                        $counts['B']++;
                        $details['B'][] = [
                            ...$studentPayload,
                            'jp_ke' => [],
                        ];
                    }

                    if ($bolosRows->isNotEmpty()) {
                        $counts['B']++;
                        $details['B'][] = [
                            ...$studentPayload,
                            'jp_ke' => $jpBolos,
                        ];
                    }

                    if (in_array($status, ['S', 'I', 'A', 'T', 'B'], true) || $bolosRows->isNotEmpty()) {
                        $printRows[] = [
                            ...$studentPayload,
                            'status' => $status,
                            'has_bolos' => $status === 'B' || $bolosRows->isNotEmpty(),
                            'menit_terlambat' => $attendance?->menit_terlambat,
                            'keterangan' => $attendance?->catatan_piket
                                ?: $attendance?->keterangan
                                ?: ($jpBolos !== [] ? 'JP '.implode(', ', $jpBolos) : null),
                        ];
                    }
                }

                return [
                    'id' => $kelas->id,
                    'nama_kelas' => $kelas->nama_kelas,
                    'jumlah_siswa' => $students->count(),
                    'counts' => $counts,
                    'details' => $details,
                    'students' => $printRows,
                ];
            })
            ->values();
        $guruTidakHadirQuery = GuruTidakHadirPiket::query()
            ->whereDate('tanggal', $tanggal)
            ->with([
                'guru:id,nama_lengkap',
                'kelas:id,nama_kelas',
                'guruPiket:id,nama_lengkap',
                'mapel:id,nama_mapel',
            ]);

        if (! $canViewAllClasses) {
            $guruTidakHadirQuery->whereIn('kelas_id', $classIds);
        }

        $guruTidakHadir = $guruTidakHadirQuery
            ->orderBy('jp_ke')
            ->get()
            ->map(fn (GuruTidakHadirPiket $laporan): array => [
                'id' => $laporan->id,
                'guru' => $laporan->guru?->nama_lengkap,
                'jp_ke' => $laporan->jp_ke,
                'kelas' => $laporan->kelas?->nama_kelas,
                'rincian_tugas' => $laporan->rincian_tugas,
                'alasan' => $laporan->alasan,
                'mapel' => $laporan->mapel?->nama_mapel,
            ]);
        $guruPiketSchedules = GuruPiketSchedule::query()
            ->whereDate('tanggal', $tanggal)
            ->with('guru:id,nama_lengkap')
            ->orderBy('id')
            ->get()
            ->map(fn (GuruPiketSchedule $schedule): string => $schedule->guru?->nama_lengkap ?? '')
            ->filter()
            ->values();

        return Inertia::render('RekapKehadiran/Index', [
            'mode' => 'harian',
            'tanggal' => $tanggal,
            'canViewMonthly' => $user->role === 'admin' || $user->isWakaKesiswaan(),
            'canDownloadPng' => $user->role === 'admin'
                || $this->access->isScheduledToday($user),
            'kelasRekap' => $kelasRekap,
            'guruTidakHadir' => $guruTidakHadir,
            'guruPiketSchedules' => $guruPiketSchedules,
        ]);
    }

    public function monthly(Request $request): Response
    {
        abort_unless(
            $request->user()->role === 'admin' || $request->user()->isWakaKesiswaan(),
            403,
        );
        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $bulan = $validated['bulan'] ?? now()->month;
        $tahun = $validated['tahun'] ?? now()->year;
        $startDate = CarbonImmutable::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $endDate = CarbonImmutable::create($tahun, $bulan, 1)->endOfMonth()->toDateString();
        $alphaRows = AbsensiHarianKelas::query()
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where('status', 'A')
            ->with(['siswa:id,nama_lengkap,nis', 'kelas:id,nama_kelas'])
            ->get(['id', 'tanggal', 'siswa_id', 'kelas_id']);
        $bolosRows = AbsensiJpPiket::query()
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->where('status', 'B')
            ->with(['siswa:id,nama_lengkap,nis', 'kelas:id,nama_kelas'])
            ->orderBy('tanggal')
            ->orderBy('jp_ke')
            ->get(['id', 'tanggal', 'siswa_id', 'kelas_id', 'jp_ke']);
        $reports = [];

        foreach ($alphaRows as $row) {
            if ($row->siswa === null) {
                continue;
            }

            $reports[$row->siswa_id] ??= $this->monthlyStudentPayload($row->siswa, $row->kelas);
            $reports[$row->siswa_id]['alpha_dates'][] = $row->tanggal->toDateString();
        }

        foreach ($bolosRows as $row) {
            if ($row->siswa === null) {
                continue;
            }

            $reports[$row->siswa_id] ??= $this->monthlyStudentPayload($row->siswa, $row->kelas);
            $reports[$row->siswa_id]['bolos_jp'][] = [
                'tanggal' => $row->tanggal->toDateString(),
                'kelas' => $row->kelas?->nama_kelas,
                'jp_ke' => (int) $row->jp_ke,
            ];
        }

        $siswaPelanggaran = collect($reports)
            ->map(function (array $report): array {
                $alphaDates = array_values(array_unique($report['alpha_dates']));

                return [
                    ...$report,
                    'alpha_dates' => $alphaDates,
                    'alpha_count' => count($alphaDates),
                    'bolos_count' => count(array_unique(array_column($report['bolos_jp'], 'tanggal'))),
                    'bolos_jp_count' => count($report['bolos_jp']),
                ];
            })
            ->sortByDesc(fn (array $report): int => $report['alpha_count'] + $report['bolos_jp_count'])
            ->values();

        return Inertia::render('RekapKehadiran/Index', [
            'mode' => 'bulanan',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'siswaPelanggaran' => $siswaPelanggaran,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function monthlyStudentPayload(Siswa $siswa, ?Kelas $kelas): array
    {
        return [
            'siswa_id' => $siswa->id,
            'nama_lengkap' => $siswa->nama_lengkap,
            'nis' => $siswa->nis,
            'kelas' => $kelas?->nama_kelas,
            'alpha_dates' => [],
            'bolos_jp' => [],
        ];
    }
}
