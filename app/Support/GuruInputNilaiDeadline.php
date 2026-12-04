<?php

namespace App\Support;

use App\Models\Jadwal;
use App\Models\NilaiGuru;
use App\Models\NilaiPesantren;
use App\Models\PengaturanSekolah;
use App\Models\PenugasanGuruPesantren;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class GuruInputNilaiDeadline
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * @return array{
     *     tanggal_cetak_rapor: string|null,
     *     deadline_input_nilai: string|null,
     *     is_overdue: bool,
     *     progress: array{completed_assignments: int, total_assignments: int, is_complete: bool}
     * }
     */
    public function forUser(User $user): array
    {
        $activeYear = TahunAjaran::query()
            ->where('is_aktif', true)
            ->first(['id', 'semester']);
        $reportDate = $activeYear ? PengaturanSekolah::query()->find(1)?->tanggal_rapor : null;
        $progress = $activeYear
            ? $this->progress($user, (int) $activeYear->id, (string) $activeYear->semester)
            : [
                'completed_assignments' => 0,
                'total_assignments' => 0,
                'is_complete' => false,
            ];

        if (! $reportDate) {
            return [
                'tanggal_cetak_rapor' => null,
                'deadline_input_nilai' => null,
                'is_overdue' => false,
                'progress' => $progress,
            ];
        }

        $deadline = CarbonImmutable::parse($reportDate->toDateString(), self::TIMEZONE)
            ->subDays(2)
            ->setTime(23, 59, 59);

        return [
            'tanggal_cetak_rapor' => $reportDate->toDateString(),
            'deadline_input_nilai' => $deadline->toIso8601String(),
            'is_overdue' => now(self::TIMEZONE)->isAfter($deadline),
            'progress' => $progress,
        ];
    }

    /**
     * @return array{completed_assignments: int, total_assignments: int, is_complete: bool}
     */
    private function progress(User $user, int $activeYearId, string $semester): array
    {
        $guru = $user->guru;
        $generalAssignments = $guru
            ? Jadwal::query()
                ->where('tahun_ajaran_id', $activeYearId)
                ->where('guru_id', $guru->id)
                ->with('mataPelajaran:id,nama_mapel,kode_mapel')
                ->get(['kelas_id', 'mapel_id'])
                ->filter(fn (Jadwal $schedule): bool => $schedule->mapel_id !== null
                    && ! MataPelajaranMatcher::isExcludedFromGeneralReport(
                        (string) $schedule->mataPelajaran?->nama_mapel,
                        (string) $schedule->mataPelajaran?->kode_mapel,
                    ))
                ->unique(fn (Jadwal $schedule): string => "{$schedule->kelas_id}:{$schedule->mapel_id}")
                ->values()
            : new Collection;
        $pesantrenAssignments = PenugasanGuruPesantren::query()
            ->where('user_id', $user->id)
            ->where('tahun_ajaran_id', $activeYearId)
            ->where('semester', $semester)
            ->get(['kelas_id', 'mapel_pesantren_id']);
        $classIds = $generalAssignments->pluck('kelas_id')
            ->merge($pesantrenAssignments->pluck('kelas_id'))
            ->unique()
            ->values();
        $activeStudentCounts = $classIds->isNotEmpty()
            ? Siswa::query()
                ->whereIn('kelas_id', $classIds)
                ->where('status_siswa', 'aktif')
                ->selectRaw('kelas_id, COUNT(*) as jumlah_siswa')
                ->groupBy('kelas_id')
                ->pluck('jumlah_siswa', 'kelas_id')
            : collect();

        $generalScoreCounts = collect();

        if ($generalAssignments->isNotEmpty()) {
            $generalScoreCounts = NilaiGuru::query()
                ->where('tahun_ajaran_id', $activeYearId)
                ->where('guru_id', $guru->id)
                ->whereIn('kelas_id', $generalAssignments->pluck('kelas_id')->unique())
                ->whereIn('mapel_id', $generalAssignments->pluck('mapel_id')->unique())
                ->whereNotNull('nilai_akhir')
                ->whereHas('siswa', fn ($query) => $query
                    ->where('status_siswa', 'aktif')
                    ->whereColumn('siswas.kelas_id', 'nilai_gurus.kelas_id'))
                ->selectRaw('kelas_id, mapel_id, COUNT(DISTINCT siswa_id) as jumlah_nilai')
                ->groupBy('kelas_id', 'mapel_id')
                ->get()
                ->keyBy(fn (NilaiGuru $score): string => "{$score->kelas_id}:{$score->mapel_id}");
        }

        $pesantrenScoreCounts = collect();

        if ($pesantrenAssignments->isNotEmpty()) {
            $pesantrenScoreCounts = NilaiPesantren::query()
                ->where('tahun_ajaran_id', $activeYearId)
                ->where('semester', $semester)
                ->whereIn('kelas_id', $pesantrenAssignments->pluck('kelas_id')->unique())
                ->whereIn('mapel_pesantren_id', $pesantrenAssignments->pluck('mapel_pesantren_id')->unique())
                ->whereHas('siswa', fn ($query) => $query
                    ->where('status_siswa', 'aktif')
                    ->whereColumn('siswas.kelas_id', 'nilai_pesantrens.kelas_id'))
                ->selectRaw('kelas_id, mapel_pesantren_id, COUNT(DISTINCT siswa_id) as jumlah_nilai')
                ->groupBy('kelas_id', 'mapel_pesantren_id')
                ->get()
                ->keyBy(fn (NilaiPesantren $score): string => "{$score->kelas_id}:{$score->mapel_pesantren_id}");
        }

        $completedGeneralAssignments = $generalAssignments->filter(function (Jadwal $schedule) use (
            $activeStudentCounts,
            $generalScoreCounts,
        ): bool {
            $key = "{$schedule->kelas_id}:{$schedule->mapel_id}";
            $studentCount = (int) $activeStudentCounts->get($schedule->kelas_id, 0);

            return $studentCount > 0
                && (int) ($generalScoreCounts->get($key)?->jumlah_nilai ?? 0) >= $studentCount;
        })->count();
        $completedPesantrenAssignments = $pesantrenAssignments->filter(function (PenugasanGuruPesantren $assignment) use (
            $activeStudentCounts,
            $pesantrenScoreCounts,
        ): bool {
            $key = "{$assignment->kelas_id}:{$assignment->mapel_pesantren_id}";
            $studentCount = (int) $activeStudentCounts->get($assignment->kelas_id, 0);

            return $studentCount > 0
                && (int) ($pesantrenScoreCounts->get($key)?->jumlah_nilai ?? 0) >= $studentCount;
        })->count();
        $completedAssignments = $completedGeneralAssignments + $completedPesantrenAssignments;
        $totalAssignments = $generalAssignments->count() + $pesantrenAssignments->count();

        return [
            'completed_assignments' => $completedAssignments,
            'total_assignments' => $totalAssignments,
            'is_complete' => $totalAssignments > 0 && $completedAssignments === $totalAssignments,
        ];
    }
}
