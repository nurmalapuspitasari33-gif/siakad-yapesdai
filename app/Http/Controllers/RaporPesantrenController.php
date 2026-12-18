<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\NilaiPesantren;
use App\Models\PengaturanBulanSholat;
use App\Models\PengaturanKepesantrenan;
use App\Models\PengaturanSekolah;
use App\Models\RekapSholatBulanan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\KepesantrenanCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class RaporPesantrenController extends Controller
{
    private const LEVELS = [
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function adminIndex(Request $request): InertiaResponse
    {
        return $this->index($request, true);
    }

    public function waliIndex(Request $request): InertiaResponse
    {
        return $this->index($request, false);
    }

    public function adminPrintClass(Kelas $kelas, KepesantrenanCalculator $calculator): InertiaResponse
    {
        $this->assertActiveClass($kelas);

        return $this->printReports($kelas, $calculator);
    }

    public function waliPrintClass(Request $request, Kelas $kelas, KepesantrenanCalculator $calculator): InertiaResponse
    {
        $this->assertWaliClass($request->user(), $kelas);

        return $this->printReports($kelas, $calculator);
    }

    public function adminPrintStudent(Kelas $kelas, Siswa $siswa, KepesantrenanCalculator $calculator): InertiaResponse
    {
        $this->assertActiveClass($kelas);
        abort_unless($siswa->kelas_id === $kelas->id, 404);

        return $this->printReports($kelas, $calculator, $siswa);
    }

    public function waliPrintStudent(
        Request $request,
        Kelas $kelas,
        Siswa $siswa,
        KepesantrenanCalculator $calculator,
    ): InertiaResponse {
        $this->assertWaliClass($request->user(), $kelas);
        abort_unless($siswa->kelas_id === $kelas->id, 404);

        return $this->printReports($kelas, $calculator, $siswa);
    }

    private function index(Request $request, bool $isAdmin): InertiaResponse
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        $classes = $this->availableClasses($request->user(), $activeYear, $isAdmin);
        $filters = $request->validate([
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
        ]);
        $selectedClassId = (int) ($filters['kelas_id'] ?? $classes->first()?->id ?? 0);

        if ($selectedClassId && ! $classes->contains('id', $selectedClassId)) {
            abort(404);
        }

        $class = $classes->firstWhere('id', $selectedClassId);
        $level = $class ? (self::LEVELS[$class->tingkat] ?? null) : null;
        $students = $class
            ? Siswa::query()
                ->where('kelas_id', $class->id)
                ->where('status_siswa', 'aktif')
                ->orderBy('nama_lengkap')
                ->get(['id', 'nisn', 'nama_lengkap'])
            : collect();
        $subjectIds = $class && $level
            ? MapelPesantren::query()
                ->where('is_active', true)
                ->whereHas('tingkat', fn ($query) => $query->where('tingkat', $level))
                ->pluck('id')
            : collect();
        $completedSubjectsByStudent = $class && $activeYear && $subjectIds->isNotEmpty()
            ? NilaiPesantren::query()
                ->where('kelas_id', $class->id)
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('semester', $activeYear->semester)
                ->whereIn('mapel_pesantren_id', $subjectIds)
                ->whereNotNull('nilai_akhir')
                ->get(['siswa_id', 'mapel_pesantren_id'])
                ->groupBy('siswa_id')
                ->map(fn ($scores): int => $scores->pluck('mapel_pesantren_id')->unique()->count())
            : collect();
        $students = $students->map(fn (Siswa $student): array => [
            'id' => $student->id,
            'nisn' => $student->nisn,
            'nama_lengkap' => $student->nama_lengkap,
            'status_nilai_lengkap' => $subjectIds->isNotEmpty()
                && ($completedSubjectsByStudent->get($student->id, 0) === $subjectIds->count()),
        ]);

        return Inertia::render('Kepesantrenan/RaporIndex', [
            'kelasOptions' => $classes->map(fn (Kelas $item): array => [
                'id' => $item->id,
                'nama_kelas' => $item->nama_kelas,
                'tingkat' => self::LEVELS[$item->tingkat] ?? null,
            ]),
            'selectedKelasId' => (string) ($class?->id ?? ''),
            'kelas' => $class ? [
                'id' => $class->id,
                'nama_kelas' => $class->nama_kelas,
            ] : null,
            'siswas' => $students,
            'tahunAjaran' => $activeYear ? [
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'isAdmin' => $isAdmin,
        ]);
    }

    private function availableClasses(User $user, ?TahunAjaran $activeYear, bool $isAdmin): Collection
    {
        if (! $activeYear) {
            return collect();
        }

        $classYearIds = $activeYear->kelasTahunAjaranIds();
        $query = Kelas::query()
            ->whereIn('tahun_ajaran_id', $classYearIds)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas');

        if (! $isAdmin) {
            abort_unless($user->role === 'guru' && $user->guru, 403);
            $query->whereIn('id', $user->guru->kelasWalian()
                ->whereIn('tahun_ajaran_id', $classYearIds)
                ->pluck('kelas.id'));
        }

        return $query->get(['id', 'nama_kelas', 'tingkat', 'tahun_ajaran_id', 'wali_kelas_id']);
    }

    private function assertActiveClass(Kelas $kelas): void
    {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        abort_unless(
            $activeYear
                && in_array((int) $kelas->tahun_ajaran_id, $activeYear->kelasTahunAjaranIds(), true),
            404,
        );
    }

    private function assertWaliClass(User $user, Kelas $kelas): void
    {
        $this->assertActiveClass($kelas);
        abort_unless(
            $user->role === 'guru'
                && $user->guru
                && $user->guru->kelasWalian()->whereKey($kelas->id)->exists(),
            404,
        );
    }

    private function printReports(
        Kelas $kelas,
        KepesantrenanCalculator $calculator,
        ?Siswa $singleStudent = null,
    ): InertiaResponse {
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        $reportDate = PengaturanSekolah::query()->find(1)?->tanggal_rapor ?? now();
        $students = Siswa::query()
            ->where('kelas_id', $kelas->id)
            ->where('status_siswa', 'aktif')
            ->when($singleStudent, fn ($query) => $query->whereKey($singleStudent->id))
            ->with([
                'kelas.waliKelas:id,nama_lengkap,nip',
            ])
            ->orderBy('nama_lengkap')
            ->get(['id', 'user_id', 'kelas_id', 'nisn', 'nama_lengkap']);
        $level = self::LEVELS[$kelas->tingkat] ?? null;
        abort_unless($level, 404);
        $subjects = MapelPesantrenTingkat::query()
            ->where('tingkat', $level)
            ->whereHas('mapelPesantren', fn ($query) => $query->where('is_active', true))
            ->with('mapelPesantren:id,nama_mapel,kkm,is_active')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(function (MapelPesantrenTingkat $levelSubject): ?MapelPesantren {
                $subject = $levelSubject->mapelPesantren;

                if ($subject === null) {
                    return null;
                }

                $subject->setAttribute('kkm', (int) $levelSubject->kkm);

                return $subject;
            })
            ->filter()
            ->keyBy('id');
        $activeMonths = PengaturanBulanSholat::query()
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', $activeYear->semester)
            ->where('is_aktif', true)
            ->orderBy('bulan')
            ->get();
        $monthNumbers = $activeMonths->pluck('bulan');
        $studentIds = $students->pluck('id');
        $scores = NilaiPesantren::query()
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', $activeYear->semester)
            ->whereIn('siswa_id', $studentIds)
            ->get()
            ->groupBy('siswa_id');
        $attendance = RekapSholatBulanan::query()
            ->where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', $activeYear->semester)
            ->whereIn('siswa_id', $studentIds)
            ->whereIn('bulan', $monthNumbers)
            ->get()
            ->groupBy('siswa_id');
        $template = PengaturanKepesantrenan::query()
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', $activeYear->semester)
            ->first();

        $reports = $students->map(function (Siswa $student) use (
            $activeMonths,
            $activeYear,
            $attendance,
            $calculator,
            $kelas,
            $scores,
            $subjects,
            $template,
        ): array {
            $studentScores = $scores->get($student->id, collect())->keyBy('mapel_pesantren_id');
            $summary = $calculator->reportDescriptions(
                $activeMonths,
                $attendance->get($student->id, collect()),
                $template?->template_akhlak ?? $calculator->defaultTemplateAkhlak(),
                $template?->template_kepribadian ?? $calculator->defaultTemplateKepribadian(),
            );

            return [
                'siswa_id' => $student->id,
                'nama_lengkap' => $student->nama_lengkap,
                'nisn' => $student->nisn,
                'nama_kelas' => $kelas->nama_kelas,
                'semester' => $this->semesterLabel($activeYear->semester),
                'tahun_ajaran' => $activeYear->nama_tahun,
                'wali_kelas' => $student->kelas->waliKelas?->nama_lengkap,
                'wali_niky' => $student->kelas->waliKelas?->nip,
                'mata_pelajaran' => $subjects->map(function (MapelPesantren $subject) use ($studentScores, $calculator): array {
                    $score = $studentScores->get($subject->id)?->nilai_akhir;

                    return [
                        'nama_mapel' => $subject->nama_mapel,
                        'kkm' => $subject->kkm,
                        'nilai' => $score,
                        'huruf' => $score === null ? '' : $calculator->terbilang((int) $score),
                    ];
                })->values(),
                'sholat' => [
                    [
                        'nama' => "Sholat Jama'ah Dhuha",
                        'predikat' => $summary['predikat_dhuha'],
                        'keterangan' => $summary['keterangan_dhuha'],
                        'persentase' => $summary['persentase_dhuha'],
                    ],
                    [
                        'nama' => "Sholat Jama'ah Dhuhur",
                        'predikat' => $summary['predikat_dhuhur'],
                        'keterangan' => $summary['keterangan_dhuhur'],
                        'persentase' => $summary['persentase_dhuhur'],
                    ],
                ],
                'akhlak' => $summary['akhlak'],
                'kepribadian' => $summary['kepribadian'],
            ];
        });

        return Inertia::render('Kepesantrenan/RaporPrint', [
            'reports' => $reports,
            'tanggalCetak' => $reportDate->day.' '.self::MONTHS[$reportDate->month].' '.$reportDate->year,
            'kepalaSekolah' => 'Mochammad Habibulloh, M.Pd.',
            'nikyKepalaSekolah' => '684 002 013',
        ]);
    }

    private function semesterLabel(string $semester): string
    {
        return ucfirst($semester);
    }
}
