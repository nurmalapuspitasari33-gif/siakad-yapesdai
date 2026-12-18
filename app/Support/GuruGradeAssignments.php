<?php

namespace App\Support;

use App\Models\Jadwal;
use App\Models\NilaiGuru;
use App\Models\NilaiPesantren;
use App\Models\PenugasanGuruPesantren;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class GuruGradeAssignments
{
    /**
     * @return array<int, array{
     *     type: 'general'|'pesantren',
     *     kelas_id: int,
     *     nama_kelas: string,
     *     nama_mapel: string,
     *     completed_students: int,
     *     total_students: int,
     *     is_complete: bool
     * }>
     */
    public function forUser(User $user, int $activeYearId, string $semester): array
    {
        $guru = $user->guru;
        $generalAssignments = $guru
            ? Jadwal::query()
                ->publishedForSemester($activeYearId, $semester)
                ->where('guru_id', $guru->id)
                ->with([
                    'kelas:id,nama_kelas',
                    'mataPelajaran:id,nama_mapel,kode_mapel,kelompok_mapel',
                ])
                ->get(['kelas_id', 'mapel_id'])
                ->filter(fn (Jadwal $schedule): bool => $schedule->mapel_id !== null
                    && ! MataPelajaranMatcher::isExcludedFromGeneralReport(
                        (string) $schedule->mataPelajaran?->nama_mapel,
                        (string) $schedule->mataPelajaran?->kode_mapel,
                        (string) $schedule->mataPelajaran?->kelompok_mapel,
                    ))
                ->unique(fn (Jadwal $schedule): string => "{$schedule->kelas_id}:{$schedule->mapel_id}")
                ->values()
            : collect();
        $pesantrenAssignments = PenugasanGuruPesantren::query()
            ->where('user_id', $user->id)
            ->where('tahun_ajaran_id', $activeYearId)
            ->where('semester', $semester)
            ->with([
                'kelas:id,nama_kelas',
                'mapelPesantren:id,nama_mapel',
            ])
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
                ->whereHas('siswa', fn (Builder $query): Builder => $query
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
                ->whereHas('siswa', fn (Builder $query): Builder => $query
                    ->where('status_siswa', 'aktif')
                    ->whereColumn('siswas.kelas_id', 'nilai_pesantrens.kelas_id'))
                ->selectRaw('kelas_id, mapel_pesantren_id, COUNT(DISTINCT siswa_id) as jumlah_nilai')
                ->groupBy('kelas_id', 'mapel_pesantren_id')
                ->get()
                ->keyBy(fn (NilaiPesantren $score): string => "{$score->kelas_id}:{$score->mapel_pesantren_id}");
        }

        $generalProgress = $generalAssignments->map(function (Jadwal $schedule) use (
            $activeStudentCounts,
            $generalScoreCounts,
        ): array {
            $key = "{$schedule->kelas_id}:{$schedule->mapel_id}";
            $studentCount = (int) $activeStudentCounts->get($schedule->kelas_id, 0);
            $gradeCount = (int) ($generalScoreCounts->get($key)?->jumlah_nilai ?? 0);

            return [
                'type' => 'general',
                'kelas_id' => (int) $schedule->kelas_id,
                'nama_kelas' => $schedule->kelas?->nama_kelas ?? "Kelas {$schedule->kelas_id}",
                'nama_mapel' => $schedule->mataPelajaran?->nama_mapel ?? 'Mata pelajaran',
                'completed_students' => min($gradeCount, $studentCount),
                'total_students' => $studentCount,
                'is_complete' => $studentCount > 0 && $gradeCount >= $studentCount,
            ];
        });
        $pesantrenProgress = $pesantrenAssignments->map(function (PenugasanGuruPesantren $assignment) use (
            $activeStudentCounts,
            $pesantrenScoreCounts,
        ): array {
            $key = "{$assignment->kelas_id}:{$assignment->mapel_pesantren_id}";
            $studentCount = (int) $activeStudentCounts->get($assignment->kelas_id, 0);
            $gradeCount = (int) ($pesantrenScoreCounts->get($key)?->jumlah_nilai ?? 0);

            return [
                'type' => 'pesantren',
                'kelas_id' => (int) $assignment->kelas_id,
                'nama_kelas' => $assignment->kelas?->nama_kelas ?? "Kelas {$assignment->kelas_id}",
                'nama_mapel' => $assignment->mapelPesantren?->nama_mapel ?? 'Mata pelajaran',
                'completed_students' => min($gradeCount, $studentCount),
                'total_students' => $studentCount,
                'is_complete' => $studentCount > 0 && $gradeCount >= $studentCount,
            ];
        });

        return $generalProgress->concat($pesantrenProgress)->values()->all();
    }
}
