<?php

namespace App\Support;

use App\Models\PengaturanSekolah;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\CarbonImmutable;

class GuruInputNilaiDeadline
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(private GuruGradeAssignments $guruGradeAssignments)
    {
    }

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
        $assignments = $this->guruGradeAssignments->forUser($user, $activeYearId, $semester);
        $completedAssignments = collect($assignments)
            ->where('is_complete', true)
            ->count();
        $totalAssignments = count($assignments);

        return [
            'completed_assignments' => $completedAssignments,
            'total_assignments' => $totalAssignments,
            'is_complete' => $totalAssignments > 0 && $completedAssignments === $totalAssignments,
        ];
    }
}
