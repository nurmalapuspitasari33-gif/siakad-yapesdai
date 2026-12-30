<?php

namespace App\Services\Timetable;

use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRuleSetting;
use App\Support\TimetableTermGuard;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AscSchedulerService
{
    private array $profileMs = [];

    private array $scoreCache = [];

    private const DAY_ORDER = [
        'senin' => 1,
        'selasa' => 2,
        'rabu' => 3,
        'kamis' => 4,
        'jumat' => 5,
        'sabtu' => 6,
        'minggu' => 7,
    ];

    private const DEFAULT_MAX_SECONDS = 25;

    private const MAX_SECONDS = 25;

    private const DEFAULT_MAX_ITERATIONS = 12000;

    private const MAX_ITERATIONS = 30000;

    private const MAX_PLANS_PER_BRANCH = 4;

    private const CONSECUTIVE_SUBJECT_DAYS_PENALTY = 25;

    public function __construct(private TimetableTermGuard $termGuard)
    {
        $this->profileMs = [
            'mrv' => 0,
            'domains' => 0,
            'placement_conflict' => 0,
            'backtracking' => 0,
            'score' => 0,
            'occupancy' => 0,
            'auto_repair' => 0,
        ];
    }

    public function generate(
        TahunAjaran $term,
        ?int $createdBy,
        int $maxSeconds = self::DEFAULT_MAX_SECONDS,
        int $maxIterations = self::DEFAULT_MAX_ITERATIONS,
        ?ScheduleRun $sourceRun = null,
    ): ScheduleRun {
        $this->scoreCache = [];
        $this->profileMs = [
            'mrv' => 0,
            'domains' => 0,
            'placement_conflict' => 0,
            'backtracking' => 0,
            'score' => 0,
            'occupancy' => 0,
            'auto_repair' => 0,
        ];
        $maxSeconds = max(1, min(self::MAX_SECONDS, $maxSeconds));
        $maxIterations = max(1, min(self::MAX_ITERATIONS, $maxIterations));
        $state = [
            'deadline' => hrtime(true) + ($maxSeconds * 1_000_000_000),
            'iterations' => 0,
            'max_iterations' => $maxIterations,
            'timed_out' => false,
            'iteration_limit_reached' => false,
            'best_assignments' => [],
            'best_card_count' => -1,
            'best_score' => PHP_INT_MAX,
            'score_samples' => 0,
        ];

        return DB::transaction(function () use (
            $term,
            $createdBy,
            $maxSeconds,
            $sourceRun,
            &$state,
        ): ScheduleRun {
            $term = $this->termGuard->lockForMutation($term);
            if (! $term->is_aktif) {
                throw ValidationException::withMessages([
                    'tahun_ajaran_id' => 'Generate jadwal hanya tersedia untuk tahun ajaran dan semester yang aktif.',
                ]);
            }

            $scope = [
                'academic_year_id' => (int) $term->academic_year_id,
                'semester' => (string) $term->semester,
            ];
            if ($sourceRun !== null) {
                $sourceRun = ScheduleRun::query()
                    ->whereKey($sourceRun->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    (int) $sourceRun->academic_year_id !== $scope['academic_year_id']
                    || $sourceRun->semester !== $scope['semester']
                    || $sourceRun->status !== 'draft'
                ) {
                    throw ValidationException::withMessages([
                        'schedule_run' => 'Generate ulang hanya dapat memakai draft pada semester yang sama.',
                    ]);
                }
            }
            $periods = TimetablePeriod::query()
                ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
                ->orderBy('day_of_week')
                ->orderBy('slot_order')
                ->get();
            $lessons = TimetableLesson::query()
                ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
                ->with([
                    'kelas:id,nama_kelas',
                    'guru:id,nama_lengkap',
                    'mataPelajaran:id,nama_mapel',
                    'mapelPesantren:id,nama_mapel',
                    'requiredRoomGroup:id,name,room_names,is_active',
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $this->assertWeeklyCapacity($lessons, $periods);
            $constraints = $this->constraintIndex(
                TimetableConstraint::query()
                    ->where($scope)
                    ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type']),
            );
            $settings = TimetableRuleSetting::query()
                ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
                ->first();
            $periodsByDay = $this->periodsByDay($periods);
            $unitData = $this->buildUnits($lessons);
            [$domains, $domainReasons] = $this->buildDomains(
                $unitData['units'],
                $periodsByDay,
                $constraints,
                $state,
            );
            $fixedAssignments = $sourceRun === null
                ? []
                : $this->lockedAssignments($sourceRun, $unitData['units'], $domains);
            $fixedUnitIds = array_fill_keys(array_keys($fixedAssignments), true);
            $fixedOccupancy = $this->occupancyFor($fixedAssignments, $unitData['units']);
            $state['best_assignments'] = $fixedAssignments;
            $this->recordBest(
                $fixedAssignments,
                $unitData['units'],
                $periods,
                $periodsByDay,
                $settings,
                $state,
            );
            $remaining = array_values(array_diff(array_keys($unitData['units']), array_keys($fixedUnitIds)));
            $remaining = array_values(array_filter(
                $remaining,
                fn (string $unitId): bool => collect($unitData['units'][$unitId]['blocks'])
                    ->contains(fn (int $duration): bool => $duration >= 2),
            ));
            $remaining = $this->prioritizeUnits($remaining, $unitData['units'], $domains);
            $attemptCount = min(5, max(1, (int) ceil($maxSeconds / 2.5)));
            $state['attempts'] = $attemptCount;
            $state['best_assignments'] = $fixedAssignments;
            $state['best_card_count'] = $this->placedCardCount($fixedAssignments, $unitData['units']);
            $state['best_score'] = PHP_INT_MAX;
            $bestPlacedCards = -1;
            $bestScore = PHP_INT_MAX;
            $bestAssignments = $fixedAssignments;
            $totalIterations = 0;

            for ($attempt = 1; $attempt <= $attemptCount; $attempt++) {
                $remainingSeconds = ($state['deadline'] - hrtime(true)) / 1_000_000_000;
                if ($remainingSeconds <= 6) {
                    break;
                }
                $attemptState = $state;
                $attemptState['attempt_seed'] = $attempt * 104729;
                $attemptState['iterations'] = 0;
                $attemptState['timed_out'] = false;
                $attemptState['iteration_limit_reached'] = false;
                $attemptState['best_assignments'] = $fixedAssignments;
                $attemptState['best_card_count'] = $this->placedCardCount($fixedAssignments, $unitData['units']);
                $attemptState['best_score'] = PHP_INT_MAX;
                $attemptRemaining = $attempt === 1
                    ? $remaining
                    : $this->seededTiebreak($remaining, $attempt);

                $this->search(
                    $attemptRemaining,
                    $fixedAssignments,
                    $fixedOccupancy,
                    $unitData['units'],
                    $domains,
                    $periods,
                    $periodsByDay,
                    $settings,
                    $attemptState,
                );
                $attemptState['best_assignments'] = $this->greedyFill(
                    $attemptState['best_assignments'],
                    $unitData['units'],
                    $domains,
                );
                $attemptPlacedCards = $this->placedCardCount(
                    $attemptState['best_assignments'],
                    $unitData['units'],
                );
                $attemptScore = $this->scoreAssignments(
                    $attemptState['best_assignments'],
                    $unitData['units'],
                    $periods,
                    $periodsByDay,
                    $settings,
                )['total'];
                $totalIterations += $attemptState['iterations'];

                if (
                    $attemptPlacedCards > $bestPlacedCards
                    || ($attemptPlacedCards === $bestPlacedCards && $attemptScore < $bestScore)
                ) {
                    $bestPlacedCards = $attemptPlacedCards;
                    $bestScore = $attemptScore;
                    $bestAssignments = $attemptState['best_assignments'];
                    $state['timed_out'] = $attemptState['timed_out'];
                    $state['iteration_limit_reached'] = $attemptState['iteration_limit_reached'];
                }
            }

            $state['iterations'] = $totalIterations;
            $repairResult = $this->autoRepair(
                $bestAssignments,
                $unitData['units'],
                $domains,
                $fixedUnitIds,
                $state,
            );
            $state['best_assignments'] = $repairResult['assignments'];
            $state['auto_repair_swaps'] = $repairResult['swaps'];
            $state['iterations'] = 0;
            $assignments = $this->improveAssignments(
                $unitData['units'],
                $domains,
                $periods,
                $periodsByDay,
                $settings,
                $state,
                $fixedUnitIds,
            );
            $state['iterations'] += $totalIterations;
            $score = $this->scoreAssignments($assignments, $unitData['units'], $periods, $periodsByDay, $settings);
            $unplacedCards = $this->unplacedCards(
                $lessons,
                $unitData,
                $assignments,
                $domains,
                $domainReasons,
                $state,
            );
            $placedAssignments = array_filter(
                $assignments,
                fn (array $plan): bool => $plan !== [],
            );
            $placedLessonIds = collect($placedAssignments)
                ->keys()
                ->flatMap(fn (string $unitId): array => array_column($unitData['units'][$unitId]['members'], 'id'))
                ->all();
            $totalJp = (int) $lessons->sum('jp_per_week');
            $placedJp = 0;
            $placedBlocks = 0;

            foreach ($placedAssignments as $unitId => $plan) {
                $placedBlocks += count($plan) * count($unitData['units'][$unitId]['members']);
                $placedJp += array_sum(array_column($plan, 'duration_jp'))
                    * count($unitData['units'][$unitId]['members']);
            }
            $diagnostics = [
                'solver' => 'asc-mrv-forward-check-local-search',
                'termination' => $this->terminationReason($state),
                'limits' => [
                    'max_seconds' => $this->requestedMaxSeconds($maxSeconds),
                    'max_iterations' => $state['max_iterations'],
                ],
                'attempts' => $attemptCount,
                'auto_repair_swaps' => $state['auto_repair_swaps'] ?? 0,
                'iterations' => $state['iterations'],
                'profile_ms' => array_map(
                    fn (float $milliseconds): float => round($milliseconds, 3),
                    $this->profileMs,
                ),
                'summary' => [
                    'total_cards' => $lessons->count(),
                    'placed_cards' => count($placedLessonIds),
                    'unplaced_cards' => count($unplacedCards),
                    'total_jp' => $totalJp,
                    'placed_jp' => $placedJp,
                    'unplaced_jp' => $totalJp - $placedJp,
                    'placed_blocks' => $placedBlocks,
                    'locked_blocks' => collect($fixedAssignments)->sum(fn (array $plan): int => count($plan)),
                    'penalty_score' => $score['total'],
                    'score_direction' => 'lower_is_better',
                    'penalties' => $score['penalties'],
                ],
                'unplaced_cards' => $unplacedCards,
            ];
            $version = ((int) ScheduleRun::query()
                ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
                ->lockForUpdate()
                ->max('version')) + 1;
            $run = ScheduleRun::query()->create([
                ...$scope,
                'version' => $version,
                'status' => 'draft',
                'score' => $score['total'],
                'diagnostics' => $diagnostics,
                'created_by' => $createdBy,
            ]);

            foreach ($assignments as $unitId => $plan) {
                foreach ($plan as $blockIndex => $placement) {
                    foreach ($unitData['units'][$unitId]['members'] as $member) {
                        ScheduleEntry::query()->create([
                            ...$scope,
                            'schedule_run_id' => $run->id,
                            'timetable_lesson_id' => $member['id'],
                            'timetable_period_id' => $placement['start_period_id'],
                            'room_group_id' => $placement['room_group_id'],
                            'legacy_jadwal_id' => null,
                            'segment_number' => $blockIndex + 1,
                            'duration_jp' => $placement['duration_jp'],
                            'room_name_snapshot' => $placement['room_name'],
                            'is_locked' => isset($fixedUnitIds[$unitId]),
                        ]);
                    }
                }
            }

            return $run->loadCount('entries');
        });
    }

    public function setDraftCardLock(
        ScheduleRun $run,
        TimetableLesson $lesson,
        bool $isLocked,
    ): ScheduleRun {
        if ($run->status !== 'draft') {
            throw ValidationException::withMessages([
                'schedule_run' => 'Kartu hanya dapat dikunci pada draft.',
            ]);
        }

        $scope = [
            'academic_year_id' => (int) $run->academic_year_id,
            'semester' => (string) $run->semester,
        ];
        $lessons = TimetableLesson::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap',
                'mataPelajaran:id,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->orderBy('id')
            ->get();
        $unitData = $this->buildUnits($lessons);
        $unitIdByLessonId = [];

        foreach ($unitData['units'] as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $unitIdByLessonId[$member['id']] = $unitId;
            }
        }

        $unitId = $unitIdByLessonId[(int) $lesson->id] ?? null;

        if ($unitId === null) {
            throw ValidationException::withMessages([
                'timetable_lesson_id' => 'Kartu yang tidak valid atau tidak terhubung ke grup joint tidak dapat dikunci.',
            ]);
        }

        $unit = $unitData['units'][$unitId];
        $lessonIds = array_column($unit['members'], 'id');
        $entries = $run->entries()
            ->whereIn('timetable_lesson_id', $lessonIds)
            ->lockForUpdate()
            ->get();

        if ($isLocked) {
            if ($entries->count() !== count($lessonIds) * count($unit['blocks'])) {
                throw ValidationException::withMessages([
                    'schedule_run' => 'Kartu harus terpasang lengkap sebelum dapat dikunci.',
                ]);
            }

            foreach ($lessonIds as $lessonId) {
                $segmentNumbers = $entries
                    ->where('timetable_lesson_id', $lessonId)
                    ->pluck('segment_number')
                    ->map(fn (int $segmentNumber): int => $segmentNumber)
                    ->sort()
                    ->values()
                    ->all();

                if ($segmentNumbers !== range(1, count($unit['blocks']))) {
                    throw ValidationException::withMessages([
                        'schedule_run' => 'Semua blok kartu harus terpasang tepat satu kali sebelum dikunci.',
                    ]);
                }
            }
        }

        $run->entries()
            ->whereIn('timetable_lesson_id', $lessonIds)
            ->update(['is_locked' => $isLocked]);

        return $run->loadCount('entries');
    }

    /**
     * @return array{placed_now: int, remaining_unplaced: int, message: string}
     */
    public function autoPlaceUnplaced(ScheduleRun $run, int $maxSeconds = 20): array
    {
        return DB::transaction(function () use ($run, $maxSeconds): array {
            $lockedRun = ScheduleRun::query()
                ->whereKey($run->id)
                ->lockForUpdate()
                ->firstOrFail();

            return $this->autoPlaceUnplacedInTransaction($lockedRun, $maxSeconds);
        });
    }

    /**
     * @return array{placed_now: int, remaining_unplaced: int, message: string}
     */
    private function autoPlaceUnplacedInTransaction(ScheduleRun $run, int $maxSeconds): array
    {
        if ($run->status !== 'draft') {
            throw ValidationException::withMessages([
                'schedule_run' => 'Penempatan otomatis hanya tersedia pada draft.',
            ]);
        }

        $scope = [
            'academic_year_id' => (int) $run->academic_year_id,
            'semester' => (string) $run->semester,
        ];
        $deadline = hrtime(true) + (max(1, min(20, $maxSeconds)) * 1_000_000_000);
        $lessons = TimetableLesson::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap',
                'mataPelajaran:id,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->get();
        $unitData = $this->buildUnits($lessons);
        $units = $unitData['units'];
        $periods = TimetablePeriod::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->orderBy('day_of_week')
            ->orderBy('slot_order')
            ->get();
        $periodsByDay = $this->periodsByDay($periods);
        $constraints = $this->constraintIndex(
            TimetableConstraint::query()
                ->where($scope)
                ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type']),
        );
        $domainState = [
            'deadline' => $deadline,
            'timed_out' => false,
        ];
        [$domains, $domainReasons] = $this->buildDomains($units, $periodsByDay, $constraints, $domainState);
        $entries = $run->entries()
            ->with(['timetableLesson', 'timetablePeriod'])
            ->lockForUpdate()
            ->get();
        $unitIdByLessonId = [];
        foreach ($units as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $unitIdByLessonId[(int) $member['id']] = $unitId;
            }
        }

        $lockedUnitIds = [];
        foreach ($entries as $entry) {
            if ($entry->is_locked) {
                $lockedUnitId = $unitIdByLessonId[(int) $entry->timetable_lesson_id] ?? null;
                if ($lockedUnitId !== null) {
                    $lockedUnitIds[$lockedUnitId] = true;
                }
            }
        }

        $assignments = [];
        $processed = [];
        foreach ($entries as $entry) {
            $lesson = $entry->timetableLesson;
            if ($lesson === null) {
                continue;
            }
            $unitId = $unitIdByLessonId[$lesson->id] ?? null;
            if ($unitId === null) {
                continue;
            }
            $blockIndex = (int) $entry->segment_number - 1;
            $key = $unitId.':'.$blockIndex;
            if (isset($processed[$key]) || ! isset($units[$unitId]['blocks'][$blockIndex])) {
                continue;
            }
            $placement = $this->candidateFromEntry($entry, $units[$unitId], $periodsByDay, $constraints);
            if ($placement !== null) {
                $assignments[$unitId][$blockIndex] = $placement;
                $processed[$key] = true;
            }
        }

        $beforeUnplacedLessonIds = collect($run->diagnostics['unplaced_cards'] ?? [])
            ->pluck('timetable_lesson_id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->all();
        $placedBefore = count($beforeUnplacedLessonIds) === 0
            ? count($lessons)
            : count($lessons) - count($beforeUnplacedLessonIds);

        $orderedUnits = $units;
        uksort($orderedUnits, function (string $left, string $right) use ($units): int {
            $leftMax = max($units[$left]['blocks']);
            $rightMax = max($units[$right]['blocks']);

            if ($leftMax === $rightMax) {
                $leftDuration = array_sum($units[$left]['blocks']);
                $rightDuration = array_sum($units[$right]['blocks']);

                return $rightDuration <=> $leftDuration;
            }

            return $rightMax <=> $leftMax;
        });

        $improved = 0;
        $placedBlocksNow = 0;
        foreach ($orderedUnits as $unitId => $unit) {
            if (isset($lockedUnitIds[$unitId]) || hrtime(true) >= $deadline) {
                continue;
            }
            $expectedBlocks = count($unit['blocks']);
            $currentBlocks = count($assignments[$unitId] ?? []);
            if ($currentBlocks >= $expectedBlocks) {
                continue;
            }

            $baseAssignments = $assignments;
            unset($baseAssignments[$unitId]);
            $baseOccupancy = $this->occupancyFor($baseAssignments, $units);
            $plan = $this->greedyUnitPlan($unit, $domains[$unitId] ?? [], $baseOccupancy, 500);
            $changedBlockerPlans = [];

            if ($plan === null) {
                foreach (array_keys($baseAssignments) as $blockerId) {
                    if (isset($lockedUnitIds[$blockerId]) || hrtime(true) >= $deadline) {
                        continue;
                    }
                    $targetTeacherIds = $this->resourceIds($unit, 'teacher');
                    $targetClassIds = $this->resourceIds($unit, 'class');
                    $blockerUnit = $units[$blockerId];
                    $blockerTeacherIds = $this->resourceIds($blockerUnit, 'teacher');
                    $blockerClassIds = $this->resourceIds($blockerUnit, 'class');
                    $sharesRelevantResource = array_intersect($targetTeacherIds, $blockerTeacherIds) !== []
                        || array_intersect($targetClassIds, $blockerClassIds) !== [];
                    $targetRooms = array_filter(array_map(
                        fn ($room): ?string => $room === null ? null : Str::lower(trim((string) $room)),
                        $unit['room_names'] ?? [],
                    ));
                    $blockerRooms = array_filter(array_map(
                        fn ($room): ?string => $room === null ? null : Str::lower(trim((string) $room)),
                        $blockerUnit['room_names'] ?? [],
                    ));
                    $sharesRelevantResource = $sharesRelevantResource
                        || ($targetRooms !== [] && array_intersect($targetRooms, $blockerRooms) !== []);
                    if (! $sharesRelevantResource) {
                        continue;
                    }
                    $reduced = $baseAssignments;
                    unset($reduced[$blockerId]);
                    $targetOccupancy = $this->occupancyFor($reduced, $units);
                    $plan = $this->greedyUnitPlan($unit, $domains[$unitId] ?? [], $targetOccupancy, 500);
                    if ($plan === null) {
                        continue;
                    }
                    $withTarget = $reduced;
                    $withTarget[$unitId] = $plan;
                    $blockerOccupancy = $this->occupancyFor($withTarget, $units);
                    $blockerPlan = $this->greedyUnitPlan($units[$blockerId], $domains[$blockerId] ?? [], $blockerOccupancy, 300);
                    if ($blockerPlan === null) {
                        continue;
                    }
                    $reduced[$blockerId] = $blockerPlan;
                    $assignments = $reduced;
                    $changedBlockerPlans[$blockerId] = $blockerPlan;

                    break;
                }
            }

            if ($plan !== null) {
                foreach ($changedBlockerPlans as $blockerId => $blockerPlan) {
                    $blockerUnit = $units[$blockerId];
                    $run->entries()
                        ->whereIn('timetable_lesson_id', array_column($blockerUnit['members'], 'id'))
                        ->where('is_locked', false)
                        ->delete();
                }
                $run->entries()
                    ->whereIn('timetable_lesson_id', array_column($unit['members'], 'id'))
                    ->where('is_locked', false)
                    ->delete();

                $plansToPersist = [$unitId => $plan] + $changedBlockerPlans;
                $stableAssignments = $assignments;
                foreach (array_keys($plansToPersist) as $replacedUnitId) {
                    unset($stableAssignments[$replacedUnitId]);
                }
                $occupancy = $this->occupancyFor($stableAssignments, $units);

                foreach ($plansToPersist as $plannedUnitId => $unitPlan) {
                    $this->persistValidatedPlan(
                        $run,
                        $units[$plannedUnitId],
                        $unitPlan,
                        $scope,
                        $occupancy,
                    );
                    $assignments[$plannedUnitId] = $unitPlan;
                }

                $improved += count($unit['members']);
                $placedBlocksNow += count($plan);
            }
        }

        $settings = TimetableRuleSetting::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->first();
        $state = [
            'timed_out' => hrtime(true) >= $deadline,
            'iteration_limit_reached' => false,
        ];
        $unplacedCards = $this->unplacedCards(
            $lessons,
            $unitData,
            $assignments,
            $domains,
            $domainReasons,
            $state,
        );
        $placedLessonIds = collect($assignments)
            ->keys()
            ->flatMap(fn (string $unitId): array => array_column($units[$unitId]['members'], 'id'))
            ->all();
        $placedBlocks = collect($assignments)->sum(fn (array $plan): int => count($plan));
        $diagnostics = $run->diagnostics ?? [];
        $diagnostics['summary'] = [
            ...($diagnostics['summary'] ?? []),
            'placed_cards' => count($placedLessonIds),
            'unplaced_cards' => count($unplacedCards),
            'placed_blocks' => $placedBlocks,
        ];
        $diagnostics['unplaced_cards'] = $unplacedCards;
        $diagnostics['auto_place_unplaced'] = [
            'placed_now' => $improved,
            'remaining_unplaced' => count($unplacedCards),
            'completed_at' => now()->toIso8601String(),
        ];
        $run->update(['diagnostics' => $diagnostics, 'score' => $this->scoreAssignments($assignments, $units, $periods, $periodsByDay, $settings)['total']]);

        return [
            'placed_now' => $improved,
            'placed_blocks_now' => $placedBlocksNow,
            'remaining_unplaced' => count($unplacedCards),
            'message' => $improved > 0
                ? "Berhasil menempatkan {$improved} kartu ({$placedBlocksNow} blok baru). Sisa ".count($unplacedCards).' kartu belum lengkap.'
                : 'Tidak ada kartu tambahan yang dapat ditempatkan.',
        ];
    }

    /**
     * @param  array<string, mixed>  $unit
     * @param  array<int, array<string, mixed>>  $plan
     * @param  array<string, int|string>  $scope
     */
    private function persistUnitEntries(ScheduleRun $run, array $unit, array $plan, array $scope): void
    {
        foreach ($unit['members'] as $member) {
            foreach ($plan as $blockIndex => $placement) {
                ScheduleEntry::query()->updateOrCreate([
                    'schedule_run_id' => $run->id,
                    'timetable_lesson_id' => $member['id'],
                    'segment_number' => $blockIndex + 1,
                ], [
                    ...$scope,
                    'timetable_period_id' => $placement['start_period_id'],
                    'room_group_id' => $placement['room_group_id'],
                    'duration_jp' => $placement['duration_jp'],
                    'room_name_snapshot' => $placement['room_name'],
                    'is_locked' => false,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $unit
     * @param  array<int, array<string, mixed>>  $plan
     * @param  array<string, int|string>  $scope
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     */
    private function persistValidatedPlan(
        ScheduleRun $run,
        array $unit,
        array $plan,
        array $scope,
        array &$occupancy,
    ): void {
        $placedJp = 0;

        foreach ($plan as $blockIndex => $placement) {
            $result = $this->canPlace($unit, $placement, $occupancy, $placedJp, (int) $blockIndex);

            if (! $result['allowed']) {
                throw ValidationException::withMessages([
                    'schedule_run' => 'Penempatan otomatis dihentikan karena blok '.$blockIndex.' melanggar hard constraint: '.implode(', ', $result['violations']).'.',
                ]);
            }

            $this->applyPlacement($unit, $placement, $occupancy);
            $this->persistUnitEntries($run, $unit, [(int) $blockIndex => $placement], $scope);
            $placedJp += (int) $placement['duration_jp'];
        }
    }

    public function moveDraftBlock(
        ScheduleRun $run,
        TimetableLesson $lesson,
        int $segmentNumber,
        TimetablePeriod $startPeriod,
        ?string $roomName,
    ): ScheduleRun {
        if ($run->status !== 'draft') {
            throw ValidationException::withMessages([
                'schedule_run' => 'Penyesuaian hanya tersedia pada draft.',
            ]);
        }

        $scope = [
            'academic_year_id' => (int) $run->academic_year_id,
            'semester' => (string) $run->semester,
        ];
        $lessons = TimetableLesson::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap',
                'mataPelajaran:id,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->orderBy('id')
            ->get();
        $unitData = $this->buildUnits($lessons);
        $units = $unitData['units'];
        $unitIdByLessonId = [];

        foreach ($units as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $unitIdByLessonId[$member['id']] = $unitId;
            }
        }

        $unitId = $unitIdByLessonId[$lesson->id] ?? null;

        if ($unitId === null) {
            $reason = $unitData['unplaced'][$lesson->id]['reason'] ?? 'invalid_split_pattern';
            throw ValidationException::withMessages([
                'timetable_lesson_id' => $this->unplacedReasonMessage($reason),
            ]);
        }

        $unit = $units[$unitId];
        $blockIndex = $segmentNumber - 1;

        if (! array_key_exists($blockIndex, $unit['blocks'])) {
            throw ValidationException::withMessages([
                'segment_number' => 'Nomor blok tidak sesuai dengan pola pembagian JP mata pelajaran.',
            ]);
        }

        $periods = TimetablePeriod::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->orderBy('day_of_week')
            ->orderBy('slot_order')
            ->get();
        $periodsByDay = $this->periodsByDay($periods);
        $constraints = $this->constraintIndex(
            TimetableConstraint::query()
                ->where($scope)
                ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type']),
        );
        $domainState = [
            'deadline' => hrtime(true) + 2_000_000_000,
            'timed_out' => false,
        ];
        [$domains, $domainReasons] = $this->buildDomains(
            [$unitId => $unit],
            $periodsByDay,
            $constraints,
            $domainState,
        );
        $normalizedRoomName = $roomName === null || trim($roomName) === ''
            ? null
            : trim($roomName);
        $candidate = collect($domains[$unitId][$blockIndex] ?? [])
            ->first(fn (array $placement): bool => (
                (int) $placement['start_period_id'] === (int) $startPeriod->id
                && $placement['room_name'] === $normalizedRoomName
            ));

        if ($candidate === null) {
            $reason = $domainReasons[$unitId][$blockIndex] ?? 'forbidden_or_unavailable_slot';
            throw ValidationException::withMessages([
                'timetable_period_id' => $this->unplacedReasonMessage($reason),
            ]);
        }

        $entries = $run->entries()
            ->with([
                'timetableLesson.kelas:id,nama_kelas',
                'timetableLesson.guru:id,nama_lengkap',
                'timetableLesson.mataPelajaran:id,nama_mapel',
                'timetableLesson.mapelPesantren:id,nama_mapel',
                'timetablePeriod',
            ])
            ->lockForUpdate()
            ->get();
        $unitLessonIds = array_column($unit['members'], 'id');
        $targetEntries = $entries->filter(fn (ScheduleEntry $entry): bool => (
            in_array((int) $entry->timetable_lesson_id, $unitLessonIds, true)
            && (int) $entry->segment_number === $segmentNumber
        ));

        if ($targetEntries->contains(fn (ScheduleEntry $entry): bool => (bool) $entry->is_locked)) {
            throw ValidationException::withMessages([
                'schedule_run' => 'Blok yang terkunci tidak dapat dipindahkan.',
            ]);
        }

        $assignments = [];
        $occupancy = [];
        $processedBlocks = [];

        foreach ($entries as $entry) {
            $entryLesson = $entry->timetableLesson;

            if ($entryLesson === null) {
                continue;
            }

            $entryUnitId = $unitIdByLessonId[$entryLesson->id] ?? 'lesson:'.$entryLesson->id;
            $entryBlockIndex = (int) $entry->segment_number - 1;

            if ($entryUnitId === $unitId && $entryBlockIndex === $blockIndex) {
                continue;
            }

            $blockKey = $entryUnitId.':'.$entryBlockIndex;

            if (isset($processedBlocks[$blockKey])) {
                continue;
            }

            $entryUnit = $units[$entryUnitId] ?? $this->unitForLesson($entryLesson);
            $entryPlacement = $this->candidateFromEntry(
                $entry,
                $entryUnit,
                $periodsByDay,
                $constraints,
            );

            if ($entryPlacement === null) {
                continue;
            }

            $processedBlocks[$blockKey] = true;
            $this->applyPlacement($entryUnit, $entryPlacement, $occupancy);

            if (isset($units[$entryUnitId])) {
                $assignments[$entryUnitId][$entryBlockIndex] = $entryPlacement;
            }
        }

        $placedJp = array_sum(array_map(
            fn (array $placement): int => (int) $placement['duration_jp'],
            $assignments[$unitId] ?? [],
        ));
        $placementCheck = $this->canPlace($unit, $candidate, $occupancy, $placedJp, $blockIndex);
        $conflict = collect($placementCheck['violations'])
            ->first(fn (string $violation): bool => in_array($violation, [
                'teacher_conflict',
                'class_conflict',
                'room_conflict',
            ], true));

        if ($conflict !== null) {
            $hasRelevantEntry = $entries->contains(
                fn (ScheduleEntry $entry): bool => (
                    in_array((int) $entry->timetable_period_id, $candidate['period_ids'], true)
                    && $this->entryMatchesConflict($entry, $conflict, $unit, $candidate)
                ),
            );

            if (! $hasRelevantEntry) {
                $conflict = null;
            }
        }

        if ($conflict !== null) {
            $conflictingEntries = $entries->filter(fn (ScheduleEntry $entry): bool => (
                in_array((int) $entry->timetable_period_id, $candidate['period_ids'], true)
            ));
            $conflictDetails = $conflictingEntries
                ->filter(function (ScheduleEntry $entry) use ($conflict, $unit, $candidate): bool {
                    $entryLesson = $entry->timetableLesson;

                    if ($entryLesson === null) {
                        return false;
                    }

                    return match ($conflict) {
                        'teacher_conflict' => in_array(
                            (int) $entryLesson->guru_id,
                            $this->resourceIds($unit, 'teacher'),
                            true,
                        ),
                        'class_conflict' => in_array(
                            (int) $entryLesson->kelas_id,
                            $this->resourceIds($unit, 'class'),
                            true,
                        ),
                        'room_conflict' => $candidate['room_name'] !== null
                            && $this->roomKey($entry->room_name_snapshot) === $this->roomKey($candidate['room_name']),
                    };
                })
                ->map(function (ScheduleEntry $entry) use ($conflict): ?string {
                    $entryLesson = $entry->timetableLesson;

                    if ($entryLesson === null) {
                        return null;
                    }

                    $subject = $entryLesson->mataPelajaran?->nama_mapel
                        ?? $entryLesson->mapelPesantren?->nama_mapel
                        ?? 'mata pelajaran';
                    $teacher = $entryLesson->guru?->nama_lengkap ?? 'guru';
                    $class = $entryLesson->kelas?->nama_kelas ?? 'kelas';

                    return match ($conflict) {
                        'teacher_conflict' => "Guru {$teacher} sudah terjadwal pada {$subject}.",
                        'class_conflict' => "Kelas {$class} sudah terisi {$subject} oleh {$teacher}.",
                        'room_conflict' => "Ruang {$entry->room_name_snapshot} sudah digunakan untuk {$subject}.",
                    };
                })
                ->filter()
                ->unique()
                ->values()
                ->implode(' ');
            throw ValidationException::withMessages([
                'timetable_period_id' => (match ($conflict) {
                    'teacher_conflict' => 'Slot ini berbenturan dengan jadwal guru.',
                    'class_conflict' => 'Slot ini berbenturan dengan jadwal kelas.',
                    'room_conflict' => 'Ruang ini sudah digunakan pada slot tersebut.',
                }).($conflictDetails !== '' ? " {$conflictDetails}" : ''),
            ]);
        }

        if (! $placementCheck['allowed']) {
            $message = match ($placementCheck['violations'][0] ?? null) {
                'target_jp_violation' => 'Jumlah JP penugasan tidak boleh melebihi target JP per minggu.',
                default => 'Slot tidak aktif atau melanggar waktu kosong guru, kelas, maupun aturan penugasan.',
            };
            throw ValidationException::withMessages([
                'timetable_period_id' => $message,
            ]);
        }

        foreach ($unit['members'] as $member) {
            $entry = $entries->first(fn (ScheduleEntry $existingEntry): bool => (
                (int) $existingEntry->timetable_lesson_id === (int) $member['id']
                && (int) $existingEntry->segment_number === $segmentNumber
            ));
            $entryData = [
                ...$scope,
                'schedule_run_id' => $run->id,
                'timetable_lesson_id' => $member['id'],
                'timetable_period_id' => $candidate['start_period_id'],
                'room_group_id' => $candidate['room_group_id'],
                'legacy_jadwal_id' => null,
                'segment_number' => $segmentNumber,
                'duration_jp' => $candidate['duration_jp'],
                'room_name_snapshot' => $candidate['room_name'],
                'is_locked' => false,
            ];

            if ($entry) {
                $entry->update($entryData);
            } else {
                $run->entries()->create($entryData);
            }
        }

        $assignments[$unitId][$blockIndex] = $candidate;
        foreach ($assignments as &$plan) {
            ksort($plan);
        }
        unset($plan);

        $settings = TimetableRuleSetting::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->first();
        $score = $this->scoreAssignments(
            $assignments,
            $units,
            $periods,
            $periodsByDay,
            $settings,
        );
        $updatedEntries = $run->entries()->get([
            'timetable_lesson_id',
            'segment_number',
            'duration_jp',
        ]);
        $segmentsByLesson = $updatedEntries
            ->groupBy('timetable_lesson_id')
            ->map(fn (Collection $lessonEntries): array => $lessonEntries
                ->pluck('segment_number')
                ->map(fn (int $number): int => $number)
                ->unique()
                ->values()
                ->all());
        $existingReports = collect($run->diagnostics['unplaced_cards'] ?? [])
            ->keyBy(fn (array $report): int => (int) ($report['timetable_lesson_id'] ?? $report['id'] ?? 0));
        $unplacedCards = [];
        $placedCards = 0;

        foreach ($lessons as $termLesson) {
            $lessonId = (int) $termLesson->id;
            $lessonUnitId = $unitIdByLessonId[$lessonId] ?? null;
            $presentSegments = $segmentsByLesson->get($lessonId, []);

            if ($lessonUnitId === null) {
                $report = $unitData['unplaced'][$lessonId] ?? $existingReports->get($lessonId);

                if ($report !== null) {
                    $report['timetable_lesson_id'] = $lessonId;
                    $unplacedCards[] = $report;
                }

                continue;
            }

            $requiredBlocks = $units[$lessonUnitId]['blocks'];
            $missingSegments = array_values(array_diff(
                range(1, count($requiredBlocks)),
                $presentSegments,
            ));

            if ($missingSegments === []) {
                $placedCards++;

                continue;
            }

            $report = $existingReports->get($lessonId) ?? [
                'id' => $lessonId,
                'timetable_lesson_id' => $lessonId,
                'teacher_id' => $termLesson->guru_id,
                'class_id' => $termLesson->kelas_id,
                'teacher_name' => $termLesson->guru?->nama_lengkap,
                'class_name' => $termLesson->kelas?->nama_kelas,
                'subject_name' => $termLesson->mataPelajaran?->nama_mapel
                    ?? $termLesson->mapelPesantren?->nama_mapel,
                'reason' => 'resource_conflict',
                'blocks' => [],
            ];
            $blockReports = collect($report['blocks'] ?? [])
                ->filter(fn (array $block): bool => in_array(
                    (int) $block['block_number'],
                    $missingSegments,
                    true,
                ))
                ->values();

            if ($blockReports->isEmpty()) {
                $blockReports = collect($missingSegments)
                    ->map(fn (int $number): array => [
                        'block_number' => $number,
                        'duration_jp' => $requiredBlocks[$number - 1],
                        'reason' => $report['reason'] ?? 'resource_conflict',
                    ]);
            }

            $report['timetable_lesson_id'] = $lessonId;
            $report['blocks'] = $blockReports->all();
            $report['reason'] = $report['blocks'][0]['reason'] ?? $report['reason'];
            $unplacedCards[] = $report;
        }

        $diagnostics = $run->diagnostics ?? [];
        $summary = $diagnostics['summary'] ?? [];
        $totalJp = (int) $lessons->sum('jp_per_week');
        $placedJp = (int) $updatedEntries->sum('duration_jp');
        $summary = [
            ...$summary,
            'total_cards' => $lessons->count(),
            'placed_cards' => $placedCards,
            'unplaced_cards' => count($unplacedCards),
            'total_jp' => $totalJp,
            'placed_jp' => $placedJp,
            'unplaced_jp' => max(0, $totalJp - $placedJp),
            'placed_blocks' => $updatedEntries->count(),
            'penalty_score' => $score['total'],
            'penalties' => $score['penalties'],
        ];
        $diagnostics['summary'] = $summary;
        $diagnostics['unplaced_cards'] = $unplacedCards;
        $run->update([
            'score' => $score['total'],
            'diagnostics' => $diagnostics,
        ]);

        return $run->loadCount('entries');
    }

    /**
     * @return array{
     *     class_conflicts: int,
     *     teacher_conflicts: int,
     *     room_conflicts: int,
     *     blocked_slot_violations: int,
     *     target_jp_violations: int,
     *     unplaced_count: int
     * }
     */
    public function verifyDraft(ScheduleRun $run): array
    {
        $scope = [
            'academic_year_id' => (int) $run->academic_year_id,
            'semester' => (string) $run->semester,
        ];
        $lessons = TimetableLesson::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap',
                'mataPelajaran:id,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->orderBy('id')
            ->get();
        $unitData = $this->buildUnits($lessons);
        $units = $unitData['units'];
        $unitIdByLessonId = [];

        foreach ($units as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $unitIdByLessonId[(int) $member['id']] = $unitId;
            }
        }

        $periods = TimetablePeriod::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->orderBy('day_of_week')
            ->orderBy('slot_order')
            ->get();
        $periodsByDay = $this->periodsByDay($periods);
        $constraints = $this->constraintIndex(
            TimetableConstraint::query()
                ->where($scope)
                ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type']),
        );
        $entries = $run->entries()
            ->with(['timetableLesson', 'timetablePeriod'])
            ->get();
        $entriesByLesson = $entries->groupBy('timetable_lesson_id');
        $verification = [
            'class_conflicts' => 0,
            'teacher_conflicts' => 0,
            'room_conflicts' => 0,
            'blocked_slot_violations' => 0,
            'target_jp_violations' => 0,
            'unplaced_count' => 0,
        ];
        $unplacedLessonIds = array_fill_keys(array_map('intval', array_keys($unitData['unplaced'])), true);

        foreach ($entries as $entry) {
            if (! isset($unitIdByLessonId[(int) $entry->timetable_lesson_id])) {
                $unplacedLessonIds['entry:'.$entry->id] = true;
                $verification['blocked_slot_violations']++;
            }
        }

        $occupancy = [];
        $placedJpByUnit = [];

        foreach ($units as $unitId => $unit) {
            $lessonIds = array_map('intval', array_column($unit['members'], 'id'));

            foreach ($unit['blocks'] as $blockIndex => $duration) {
                $segmentNumber = $blockIndex + 1;
                $entriesByMember = collect($lessonIds)->mapWithKeys(fn (int $lessonId): array => [
                    $lessonId => $entriesByLesson
                        ->get($lessonId, collect())
                        ->where('segment_number', $segmentNumber)
                        ->values(),
                ]);
                $blockEntries = $entriesByMember->flatten(1);

                if ($blockEntries->isEmpty()) {
                    foreach ($lessonIds as $lessonId) {
                        $unplacedLessonIds[$lessonId] = true;
                    }

                    continue;
                }

                if ($entriesByMember->contains(fn (Collection $memberEntries): bool => $memberEntries->count() !== 1)) {
                    foreach ($lessonIds as $lessonId) {
                        $unplacedLessonIds[$lessonId] = true;
                    }
                    $verification['blocked_slot_violations']++;

                    continue;
                }

                $reference = $blockEntries->first();
                if ($blockEntries->contains(fn (ScheduleEntry $entry): bool => (
                    (int) $entry->timetable_period_id !== (int) $reference->timetable_period_id
                    || (int) $entry->duration_jp !== (int) $reference->duration_jp
                    || (int) $entry->room_group_id !== (int) $reference->room_group_id
                    || $entry->room_name_snapshot !== $reference->room_name_snapshot
                ))) {
                    foreach ($lessonIds as $lessonId) {
                        $unplacedLessonIds[$lessonId] = true;
                    }
                    $verification['blocked_slot_violations']++;

                    continue;
                }

                $candidate = $this->candidateFromEntry($reference, $unit, $periodsByDay, $constraints);
                if ($candidate === null) {
                    foreach ($lessonIds as $lessonId) {
                        $unplacedLessonIds[$lessonId] = true;
                    }
                    $verification['blocked_slot_violations']++;

                    continue;
                }

                $candidate['block_index'] = $blockIndex;
                $candidateRoomValid = (int) ($candidate['room_group_id'] ?? 0)
                    === (int) ($unit['room_group_id'] ?? 0)
                    && in_array($candidate['room_name'] ?? null, $unit['room_names'], true);
                $candidate['constraints_permitted'] = $candidate['constraints_permitted']
                    && $candidateRoomValid;

                $placementCheck = $this->canPlace(
                    $unit,
                    $candidate,
                    $occupancy,
                    (int) ($placedJpByUnit[$unitId] ?? 0),
                    $blockIndex,
                );
                foreach ($placementCheck['violations'] as $violation) {
                    match ($violation) {
                        'class_conflict' => $verification['class_conflicts']++,
                        'teacher_conflict' => $verification['teacher_conflicts']++,
                        'room_conflict' => $verification['room_conflicts']++,
                        'blocked_slot_violation' => $verification['blocked_slot_violations']++,
                        'target_jp_violation' => $verification['target_jp_violations']++,
                    };
                }

                if (! $placementCheck['allowed']) {
                    foreach ($lessonIds as $lessonId) {
                        $unplacedLessonIds[$lessonId] = true;
                    }

                    continue;
                }

                $this->applyPlacement($unit, $candidate, $occupancy);
                $placedJpByUnit[$unitId] = (int) ($placedJpByUnit[$unitId] ?? 0)
                    + (int) $candidate['duration_jp'];
            }
        }

        foreach ($entries as $entry) {
            $lesson = $entry->timetableLesson;
            $unitId = $lesson === null ? null : ($unitIdByLessonId[(int) $lesson->id] ?? null);
            $blockIndex = (int) $entry->segment_number - 1;

            if ($unitId !== null && ! array_key_exists($blockIndex, $units[$unitId]['blocks'])) {
                $unplacedLessonIds[(int) $lesson->id] = true;
                $verification['target_jp_violations']++;
            }
        }

        $verification['unplaced_count'] = count($unplacedLessonIds);

        return $verification;
    }

    public function validateDraftForPublish(ScheduleRun $run): void
    {
        if ($run->status !== 'draft') {
            throw ValidationException::withMessages([
                'schedule_run' => 'Hanya draft yang dapat diterbitkan.',
            ]);
        }

        $verification = $this->verifyDraft($run);
        $hardViolations = $verification['class_conflicts']
            + $verification['teacher_conflicts']
            + $verification['room_conflicts']
            + $verification['blocked_slot_violations']
            + $verification['target_jp_violations'];

        if ($hardViolations > 0) {
            throw ValidationException::withMessages([
                'schedule_run' => sprintf(
                    'Draft belum dapat diterapkan: %d konflik kelas, %d konflik guru, %d konflik ruang, %d pelanggaran slot, %d pelanggaran target JP, dan %d kartu belum lengkap.',
                    $verification['class_conflicts'],
                    $verification['teacher_conflicts'],
                    $verification['room_conflicts'],
                    $verification['blocked_slot_violations'],
                    $verification['target_jp_violations'],
                    $verification['unplaced_count'],
                ),
            ]);
        }
    }

    /**
     * @return array<string, array<int, array<string, array<int, true>>>>
     */
    private function constraintIndex(EloquentCollection $constraints): array
    {
        $index = [];

        foreach ($constraints as $constraint) {
            $index[$constraint->entity_type][(int) $constraint->entity_id][$constraint->constraint_type][
                (int) $constraint->timetable_period_id
            ] = true;
        }

        return $index;
    }

    /**
     * @return array<string, Collection<int, TimetablePeriod>>
     */
    private function periodsByDay(Collection $periods): array
    {
        $periodsByDay = [];

        foreach ($periods->groupBy('day_of_week') as $day => $dayPeriods) {
            $periodsByDay[$day] = $dayPeriods->values();
        }

        return $periodsByDay;
    }

    /**
     * @param  EloquentCollection<int, TimetableLesson>  $lessons
     * @param  EloquentCollection<int, TimetablePeriod>  $periods
     */
    private function assertWeeklyCapacity(EloquentCollection $lessons, EloquentCollection $periods): void
    {
        $availableSlots = $periods
            ->filter(fn (TimetablePeriod $period): bool => (
                $period->is_active
                && $period->slot_type === 'lesson'
                && $period->period_type === 'lesson'
            ))
            ->count();
        $targetsByClass = [];

        foreach ($lessons as $lesson) {
            $assignmentKey = $lesson->joint_group_type === 'team_teaching'
                && $lesson->joint_group_key !== null
                ? 'team:'.$lesson->joint_group_key.':'.$lesson->kelas_id
                : 'lesson:'.$lesson->id;
            $classId = (int) $lesson->kelas_id;
            $targetsByClass[$classId][$assignmentKey] = max(
                (int) ($targetsByClass[$classId][$assignmentKey] ?? 0),
                (int) $lesson->jp_per_week,
            );
        }

        $overCapacity = [];
        foreach ($targetsByClass as $classId => $targets) {
            $assignedJp = array_sum($targets);
            if ($assignedJp > $availableSlots) {
                $className = $lessons
                    ->first(fn (TimetableLesson $lesson): bool => (int) $lesson->kelas_id === (int) $classId)
                    ?->kelas?->nama_kelas ?? "Kelas {$classId}";
                $overCapacity[] = "{$className}: {$assignedJp} JP ditugaskan, tetapi hanya {$availableSlots} slot aktif tersedia per minggu.";
            }
        }

        if ($overCapacity !== []) {
            throw ValidationException::withMessages([
                'timetable_lesson' => $overCapacity,
            ]);
        }
    }

    /**
     * @return array{
     *     units: array<string, array<string, mixed>>,
     *     unplaced: array<int, array<string, mixed>>
     * }
     */
    private function buildUnits(EloquentCollection $lessons): array
    {
        $groups = $lessons->groupBy(fn (TimetableLesson $lesson): string => (
            $lesson->joint_group_key !== null && $lesson->joint_group_type !== null
                ? $lesson->joint_group_type.':'.$lesson->joint_group_key
                : 'lesson:'.$lesson->id
        ));
        $units = [];
        $unplaced = [];

        foreach ($groups as $groupKey => $groupLessons) {
            $members = $groupLessons->map(fn (TimetableLesson $lesson): array => [
                'id' => (int) $lesson->id,
                'timetable_lesson_id' => (int) $lesson->id,
                'teacher_id' => (int) $lesson->guru_id,
                'class_id' => (int) $lesson->kelas_id,
                'jp_per_week' => (int) $lesson->jp_per_week,
                'teacher_name' => $lesson->guru?->nama_lengkap,
                'class_name' => $lesson->kelas?->nama_kelas,
                'subject_name' => $lesson->mataPelajaran?->nama_mapel
                    ?? $lesson->mapelPesantren?->nama_mapel,
                'subject_key' => $this->subjectKeyFor($lesson),
                'joint_group_key' => $lesson->joint_group_key,
            ])->values()->all();
            $failureReason = null;
            $blocksByLesson = $groupLessons
                ->mapWithKeys(fn (TimetableLesson $lesson): array => [
                    $lesson->id => $this->lessonBlocks($lesson),
                ]);
            $invalidLesson = $blocksByLesson->contains(fn (?array $blocks): bool => $blocks === null);

            if ($invalidLesson) {
                $failureReason = 'invalid_split_pattern';
            }

            $blockPatterns = $blocksByLesson->filter()->values();

            if ($failureReason === null && $blockPatterns->unique(fn (array $blocks): string => implode('+', $blocks))->count() > 1) {
                $failureReason = 'joint_group_split_mismatch';
            }

            $jointType = $groupLessons->first()->joint_group_type;

            if ($failureReason === null && $groupLessons->count() > 1) {
                $teacherIds = $groupLessons->pluck('guru_id')->unique();
                $classIds = $groupLessons->pluck('kelas_id')->unique();

                if (
                    ($jointType === 'team_teaching' && $classIds->count() !== 1)
                    || ($jointType === 'joint_class' && $teacherIds->count() !== 1)
                    || ($jointType === 'joint_class' && $classIds->count() !== $groupLessons->count())
                ) {
                    $failureReason = 'joint_group_members_are_incompatible';
                }
            }

            $roomGroupIds = $groupLessons->pluck('required_room_group_id')
                ->map(fn ($id): string => $id === null ? 'none' : (string) $id)
                ->unique()
                ->values();

            if ($failureReason === null && $roomGroupIds->count() > 1) {
                $failureReason = 'joint_group_room_requirements_are_incompatible';
            }

            $roomGroup = $groupLessons->first()->requiredRoomGroup;
            $roomNames = $roomGroup?->room_names;
            $requiredRoomGroupId = $groupLessons->first()->required_room_group_id;

            if ($failureReason === null && $requiredRoomGroupId !== null) {
                if ($roomGroup === null || ! $roomGroup->is_active) {
                    $failureReason = 'required_room_group_unavailable';
                } elseif (! is_array($roomNames) || $roomNames === []) {
                    $failureReason = 'required_room_group_has_no_rooms';
                }
            }

            if ($failureReason !== null) {
                foreach ($members as $member) {
                    $unplaced[$member['id']] = [
                        ...$member,
                        'reason' => $failureReason,
                        'blocks' => [],
                    ];
                }

                continue;
            }

            $normalizedRoomNames = collect($roomNames ?? [])
                ->filter(fn ($name): bool => is_string($name) && trim($name) !== '')
                ->map(fn (string $name): string => trim($name))
                ->unique(fn (string $name): string => Str::lower($name))
                ->values()
                ->all();

            if ($requiredRoomGroupId !== null && $normalizedRoomNames === []) {
                foreach ($members as $member) {
                    $unplaced[$member['id']] = [
                        ...$member,
                        'reason' => 'required_room_group_has_no_rooms',
                        'blocks' => [],
                    ];
                }

                continue;
            }

            $unitId = (string) $groupKey;
            $units[$unitId] = [
                'id' => $unitId,
                'members' => $members,
                'blocks' => $blockPatterns->first() ?? [],
                'room_group_id' => $requiredRoomGroupId === null ? null : (int) $requiredRoomGroupId,
                'room_names' => $requiredRoomGroupId === null ? [null] : $normalizedRoomNames,
                'joint_group_key' => $groupLessons->first()->joint_group_key,
            ];
        }

        return [
            'units' => $units,
            'unplaced' => $unplaced,
        ];
    }

    /**
     * @return array<int, int>|null
     */
    private function lessonBlocks(TimetableLesson $lesson): ?array
    {
        $totalJp = (int) $lesson->jp_per_week;
        $minBlock = (int) $lesson->min_block;
        $maxBlock = (int) $lesson->max_block;
        $pattern = $lesson->split_pattern;

        if ($totalJp < 1 || $minBlock < 1 || $maxBlock < $minBlock) {
            return null;
        }

        if ($pattern === null) {
            $pattern = $this->defaultSplitPattern($totalJp, $minBlock, $maxBlock);
        }

        if (
            ! is_array($pattern)
            || $pattern === []
            || array_sum($pattern) !== $totalJp
            || collect($pattern)->contains(
                fn ($block): bool => ! is_numeric($block)
                    || (int) $block < $minBlock
                    || (int) $block > $maxBlock,
            )
        ) {
            return null;
        }

        return array_map('intval', array_values($pattern));
    }

    /**
     * @return array<int, int>|null
     */
    private function defaultSplitPattern(int $totalJp, int $minBlock, int $maxBlock): ?array
    {
        $blocks = [];
        $remaining = $totalJp;

        while ($remaining > 0) {
            $block = min($maxBlock, $remaining);
            $remainder = $remaining - $block;

            if ($remainder > 0 && $remainder < $minBlock) {
                $block -= $minBlock - $remainder;
                $remainder = $remaining - $block;
            }

            if ($block < $minBlock) {
                return null;
            }

            $blocks[] = $block;
            $remaining = $remainder;
        }

        return $blocks;
    }

    /**
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @param  array<string, array<int, array<string, array<int, true>>>>  $constraints
     * @param  array<string, mixed>  $state
     * @return array{array<string, array<int, array<string, mixed>>>, array<string, array<int, string>>}
     */
    private function buildDomains(
        array $units,
        array $periodsByDay,
        array $constraints,
        array &$state,
    ): array {
        $domains = [];
        $reasons = [];
        $lessonPeriodsByDay = [];

        foreach ($periodsByDay as $day => $periods) {
            $lessonPeriodsByDay[$day] = $periods
                ->filter(fn (TimetablePeriod $period): bool => (
                    $period->is_active
                    && $period->slot_type === 'lesson'
                    && $period->period_type === 'lesson'
                ))
                ->values();
        }

        foreach ($units as $unitId => $unit) {
            foreach ($unit['blocks'] as $blockIndex => $duration) {
                $candidates = [];
                $foundWindow = false;
                $foundAllowedWindow = false;

                foreach ($lessonPeriodsByDay as $day => $dayPeriods) {
                    for ($startIndex = 0; $startIndex <= $dayPeriods->count() - $duration; $startIndex++) {
                        if (! $this->hasTimeRemaining($state)) {
                            break 2;
                        }

                        $span = $dayPeriods->slice($startIndex, $duration)->values();

                        if (! $this->isContiguous($span, $duration)) {
                            continue;
                        }

                        $foundWindow = true;
                        $periodIds = $span->map(fn (TimetablePeriod $period): int => (int) $period->id)->all();
                        $avoidCount = 0;

                        if (! $this->constraintsPermit($unit, $periodIds, $constraints, $avoidCount)) {
                            continue;
                        }

                        $foundAllowedWindow = true;

                        foreach ($unit['room_names'] as $roomName) {
                            $candidates[] = [
                                'day' => $day,
                                'block_index' => (int) $blockIndex,
                                'start_period_id' => $periodIds[0],
                                'period_ids' => $periodIds,
                                'valid_slot' => true,
                                'constraints_permitted' => true,
                                'start_order' => (int) $span->first()->slot_order,
                                'end_order' => (int) $span->last()->slot_order,
                                'duration_jp' => (int) $duration,
                                'room_group_id' => $unit['room_group_id'],
                                'room_name' => $roomName,
                                'avoid_count' => $avoidCount,
                            ];
                        }
                    }
                }

                usort($candidates, fn (array $left, array $right): int => (
                    [$left['avoid_count'], self::DAY_ORDER[$left['day']] ?? 99, $left['start_order'], $left['room_name'] ?? '']
                    <=>
                    [$right['avoid_count'], self::DAY_ORDER[$right['day']] ?? 99, $right['start_order'], $right['room_name'] ?? '']
                ));
                $domains[$unitId][$blockIndex] = $candidates;

                if ($candidates === []) {
                    $reasons[$unitId][$blockIndex] = ! $foundWindow
                        ? 'no_contiguous_lesson_slot'
                        : (! $foundAllowedWindow ? 'forbidden_or_unavailable_slot' : 'no_room_candidate');
                }
            }
        }

        return [$domains, $reasons];
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $span
     */
    private function isContiguous(Collection $span, int $duration): bool
    {
        if ($span->count() !== $duration) {
            return false;
        }

        for ($index = 1; $index < $span->count(); $index++) {
            if ((int) $span[$index]->slot_order !== (int) $span[$index - 1]->slot_order + 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, array<int, array<string, array<int, true>>>>  $constraints
     */
    private function constraintsPermit(
        array $unit,
        array $periodIds,
        array $constraints,
        int &$avoidCount,
    ): bool {
        $entities = [
            'teacher' => array_unique(array_column($unit['members'], 'teacher_id')),
            'class' => array_unique(array_column($unit['members'], 'class_id')),
            'room' => $unit['room_group_id'] === null ? [] : [(int) $unit['room_group_id']],
        ];

        foreach ($entities as $type => $entityIds) {
            foreach ($entityIds as $entityId) {
                $entityConstraints = $constraints[$type][(int) $entityId] ?? [];
                $availablePeriods = $entityConstraints['available'] ?? [];
                $forbiddenPeriods = $entityConstraints['forbidden'] ?? [];
                $avoidPeriods = $entityConstraints['avoid'] ?? [];

                // Explicit available cells form a whitelist; no available cells leaves the entity unrestricted.
                foreach ($periodIds as $periodId) {
                    if (
                        isset($forbiddenPeriods[$periodId])
                        || ($availablePeriods !== [] && ! isset($availablePeriods[$periodId]))
                    ) {
                        return false;
                    }

                    if (isset($avoidPeriods[$periodId])) {
                        $avoidCount++;
                    }
                }
            }
        }

        return true;
    }

    /**
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<string, mixed>>>  $domains
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @param  array<string, mixed>  $state
     */
    private function search(
        array $remaining,
        array $assignments,
        array $occupancy,
        array $units,
        array $domains,
        Collection $periods,
        array $periodsByDay,
        ?TimetableRuleSetting $settings,
        array &$state,
    ): void {
        $this->recordBest($assignments, $units, $periods, $periodsByDay, $settings, $state);

        if ($remaining === [] || ! $this->hasSearchBudget($state)) {
            return;
        }

        $remainingCardCount = collect($remaining)
            ->sum(fn (string $unitId): int => count($units[$unitId]['members']));

        if ($this->placedCardCount($assignments, $units) + $remainingCardCount < $state['best_card_count']) {
            return;
        }

        $bigBlockRemaining = array_values(array_filter(
            $remaining,
            fn (string $unitId): bool => collect($units[$unitId]['blocks'])
                ->contains(fn (int $blockDuration): bool => $blockDuration >= 2),
        ));
        $threeBlockRemaining = array_values(array_filter(
            $bigBlockRemaining,
            fn (string $unitId): bool => collect($units[$unitId]['blocks'])
                ->contains(fn (int $blockDuration): bool => $blockDuration === 3),
        ));
        $twoBlockRemaining = array_values(array_filter(
            $bigBlockRemaining,
            fn (string $unitId): bool => (
                ! collect($units[$unitId]['blocks'])->contains(fn (int $blockDuration): bool => $blockDuration === 3)
                && collect($units[$unitId]['blocks'])->contains(fn (int $blockDuration): bool => $blockDuration === 2)
            ),
        ));
        $selectionRemaining = $threeBlockRemaining !== []
            ? $threeBlockRemaining
            : ($twoBlockRemaining !== [] ? $twoBlockRemaining : ($bigBlockRemaining !== [] ? $bigBlockRemaining : $remaining));

        $profileStart = hrtime(true);
        $unitId = $this->selectMostConstrainedUnit($selectionRemaining, $units, $domains, $occupancy, $state);
        $this->profileMs['mrv'] += (hrtime(true) - $profileStart) / 1_000_000;
        $nextRemaining = array_values(array_filter(
            $remaining,
            fn (string $remainingUnitId): bool => $remainingUnitId !== $unitId,
        ));
        $profileStart = hrtime(true);
        $plans = $this->enumerateUnitPlans(
            $units[$unitId],
            $domains[$unitId] ?? [],
            $occupancy,
            $state,
            self::MAX_PLANS_PER_BRANCH,
        );
        $this->profileMs['backtracking'] += (hrtime(true) - $profileStart) / 1_000_000;

        foreach ($plans as $plan) {
            if (! $this->consumeIteration($state)) {
                break;
            }

            $nextAssignments = $assignments;
            $nextAssignments[$unitId] = $plan;
            $nextOccupancy = $occupancy;

            foreach ($plan as $placement) {
                $this->applyPlacement($units[$unitId], $placement, $nextOccupancy);
            }

            $this->recordBest($nextAssignments, $units, $periods, $periodsByDay, $settings, $state);
            $this->search(
                $nextRemaining,
                $nextAssignments,
                $nextOccupancy,
                $units,
                $domains,
                $periods,
                $periodsByDay,
                $settings,
                $state,
            );
        }

        if ($this->consumeIteration($state)) {
            $this->search(
                $nextRemaining,
                $assignments,
                $occupancy,
                $units,
                $domains,
                $periods,
                $periodsByDay,
                $settings,
                $state,
            );
        }
    }

    /**
     * @param  array<int, string>  $remaining
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<string, mixed>>>  $domains
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     * @param  array<string, mixed>  $state
     */
    private function selectMostConstrainedUnit(
        array $remaining,
        array $units,
        array $domains,
        array $occupancy,
        array &$state,
    ): string {
        $selected = $remaining[0];
        $smallestDomain = PHP_INT_MAX;
        $longestUnit = -1;

        foreach ($remaining as $unitId) {
            $domainSize = 1;

            foreach (array_keys($units[$unitId]['blocks']) as $blockIndex) {
                $availableCount = 0;

                foreach ($domains[$unitId][$blockIndex] ?? [] as $candidate) {
                    if (! $this->hasTimeRemaining($state)) {
                        return $selected;
                    }

                    if ($this->isCompatible($units[$unitId], $candidate, $occupancy)) {
                        $availableCount++;
                    }
                }

                if ($availableCount === 0) {
                    $domainSize = 0;

                    break;
                }

                $domainSize = $domainSize > intdiv(PHP_INT_MAX, $availableCount)
                    ? PHP_INT_MAX
                    : $domainSize * $availableCount;
            }

            $totalJp = array_sum($units[$unitId]['blocks']);

            if ($domainSize < $smallestDomain || ($domainSize === $smallestDomain && $totalJp > $longestUnit)) {
                $selected = $unitId;
                $smallestDomain = $domainSize;
                $longestUnit = $totalJp;
            }
        }

        return $selected;
    }

    /**
     * @param  array<int, array<string, mixed>>  $blockDomains
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     * @param  array<string, mixed>  $state
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function enumerateUnitPlans(
        array $unit,
        array $blockDomains,
        array $occupancy,
        array &$state,
        int $maxPlans,
    ): array {
        $plans = [];
        $plan = [];
        $remainingBlocksForSearch = array_keys(array_filter(
            $unit['blocks'],
            fn (int $duration): bool => $duration >= 2,
        ));
        $search = function (array $remainingBlocks) use (
            &$search,
            &$plans,
            &$plan,
            $unit,
            $blockDomains,
            &$occupancy,
            &$state,
            $maxPlans,
        ): void {
            if (count($plans) >= $maxPlans || ! $this->hasSearchBudget($state)) {
                return;
            }

            if ($remainingBlocks === []) {
                ksort($plan);
                $plans[] = $plan;

                return;
            }

            $selectedBlock = null;
            $selectedCandidates = [];
            $smallestDomain = PHP_INT_MAX;

            foreach ($remainingBlocks as $blockIndex) {
                $feasibleCandidates = [];

                foreach ($blockDomains[$blockIndex] ?? [] as $candidate) {
                    if (! $this->hasTimeRemaining($state)) {
                        return;
                    }

                    if ($this->isCompatible(
                        $unit,
                        $candidate,
                        $occupancy,
                        array_sum(array_map(
                            fn (array $placement): int => (int) $placement['duration_jp'],
                            $plan,
                        )),
                    )) {
                        $feasibleCandidates[] = $candidate;

                        if (count($feasibleCandidates) >= $smallestDomain) {
                            break;
                        }
                    }
                }

                if (count($feasibleCandidates) < $smallestDomain) {
                    $selectedBlock = $blockIndex;
                    $selectedCandidates = $feasibleCandidates;
                    $smallestDomain = count($feasibleCandidates);
                }

                if ($smallestDomain === 0) {
                    break;
                }
            }

            if ($selectedBlock === null || $selectedCandidates === []) {
                return;
            }

            $nextRemaining = array_values(array_filter(
                $remainingBlocks,
                fn (int $blockIndex): bool => $blockIndex !== $selectedBlock,
            ));

            foreach ($selectedCandidates as $candidate) {
                if (! $this->hasTimeRemaining($state)) {
                    return;
                }

                $plan[$selectedBlock] = $candidate;
                $this->applyPlacement($unit, $candidate, $occupancy);
                $search($nextRemaining);
                $this->removePlacement($unit, $candidate, $occupancy);
                unset($plan[$selectedBlock]);

                if (count($plans) >= $maxPlans || ! $this->hasSearchBudget($state)) {
                    return;
                }
            }
        };

        $search($remainingBlocksForSearch);

        return $plans;
    }

    /**
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     * @return array{allowed: bool, violations: array<int, string>}
     */
    private function canPlace(
        array $unit,
        array $candidate,
        array $occupancy,
        int $placedJp = 0,
        ?int $blockIndex = null,
    ): array {
        $profileStart = hrtime(true);
        $violations = [];
        $periodIds = array_map('intval', $candidate['period_ids'] ?? []);

        if (
            $periodIds === []
            || ! ($candidate['valid_slot'] ?? false)
            || ! ($candidate['constraints_permitted'] ?? false)
        ) {
            $violations[] = 'blocked_slot_violation';
        }

        $blockIndex ??= isset($candidate['block_index']) ? (int) $candidate['block_index'] : null;
        $duration = (int) ($candidate['duration_jp'] ?? 0);
        $targetJp = min(array_map(
            fn (array $member): int => (int) ($member['jp_per_week'] ?? array_sum($unit['blocks'] ?? [])),
            $unit['members'],
        ));

        if (
            $blockIndex === null
            || ! array_key_exists($blockIndex, $unit['blocks'] ?? [])
            || $duration !== (int) ($unit['blocks'][$blockIndex] ?? 0)
            || $duration <= 0
            || $placedJp + $duration > $targetJp
        ) {
            $violations[] = 'target_jp_violation';
        }

        foreach ([
            'teacher' => 'teacher_conflict',
            'class' => 'class_conflict',
        ] as $resourceType => $violation) {
            foreach ($this->resourceIds($unit, $resourceType) as $resourceId) {
                foreach ($periodIds as $periodId) {
                    if (isset($occupancy[$resourceType][$resourceId][$periodId])) {
                        $violations[] = $violation;
                        break 2;
                    }
                }
            }
        }

        $roomKey = $this->roomKey($candidate['room_name'] ?? null);
        if ($roomKey !== null) {
            foreach ($periodIds as $periodId) {
                if (isset($occupancy['room'][$roomKey][$periodId])) {
                    $violations[] = 'room_conflict';

                    break;
                }
            }
        }

        $this->profileMs['placement_conflict'] = ($this->profileMs['placement_conflict'] ?? 0)
            + (hrtime(true) - $profileStart) / 1_000_000;
        $violations = array_values(array_unique($violations));

        return [
            'allowed' => $violations === [],
            'violations' => $violations,
        ];
    }

    /**
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     */
    private function isCompatible(array $unit, array $candidate, array $occupancy, int $placedJp = 0): bool
    {
        return $this->canPlace($unit, $candidate, $occupancy, $placedJp)['allowed'];
    }

    /**
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     */
    private function placementConflict(array $unit, array $candidate, array $occupancy): ?string
    {
        return collect($this->canPlace($unit, $candidate, $occupancy)['violations'])
            ->first(fn (string $violation): bool => in_array($violation, [
                'teacher_conflict',
                'class_conflict',
                'room_conflict',
            ], true));
    }

    /**
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @param  array<string, array<int, array<string, array<int, true>>>>  $constraints
     * @return array<string, mixed>|null
     */
    private function candidateFromEntry(
        ScheduleEntry $entry,
        array $unit,
        array $periodsByDay,
        array $constraints,
    ): ?array {
        $startPeriod = $entry->timetablePeriod;

        if ($startPeriod === null) {
            return null;
        }

        $dayPeriods = collect($periodsByDay[$startPeriod->day_of_week] ?? [])
            ->filter(fn (TimetablePeriod $period): bool => (
                $period->is_active
                && $period->slot_type === 'lesson'
                && $period->period_type === 'lesson'
            ))
            ->values();
        $startIndex = $dayPeriods->search(
            fn (TimetablePeriod $period): bool => (int) $period->id === (int) $startPeriod->id,
        );
        $span = $startIndex === false
            ? collect([$startPeriod])
            : $dayPeriods->slice($startIndex, (int) $entry->duration_jp)->values();

        if ($span->isEmpty()) {
            return null;
        }

        $periodIds = $span->map(fn (TimetablePeriod $period): int => (int) $period->id)->all();
        $avoidCount = 0;
        $constraintsPermitted = $this->constraintsPermit($unit, $periodIds, $constraints, $avoidCount);
        $validSlot = $startIndex !== false
            && $span->count() === (int) $entry->duration_jp
            && $this->isContiguous($span, (int) $entry->duration_jp);

        return [
            'day' => $startPeriod->day_of_week,
            'block_index' => (int) $entry->segment_number - 1,
            'start_period_id' => (int) $startPeriod->id,
            'period_ids' => $periodIds,
            'valid_slot' => $validSlot,
            'constraints_permitted' => $constraintsPermitted,
            'start_order' => (int) $span->first()->slot_order,
            'end_order' => (int) $span->last()->slot_order,
            'duration_jp' => (int) $entry->duration_jp,
            'room_group_id' => $entry->room_group_id === null ? null : (int) $entry->room_group_id,
            'room_name' => $entry->room_name_snapshot,
            'avoid_count' => $avoidCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function unitForLesson(TimetableLesson $lesson): array
    {
        return [
            'id' => 'lesson:'.$lesson->id,
            'members' => [[
                'id' => (int) $lesson->id,
                'teacher_id' => (int) $lesson->guru_id,
                'class_id' => (int) $lesson->kelas_id,
                'jp_per_week' => (int) $lesson->jp_per_week,
                'teacher_name' => $lesson->guru?->nama_lengkap,
                'class_name' => $lesson->kelas?->nama_kelas,
                'subject_name' => $lesson->mataPelajaran?->nama_mapel
                    ?? $lesson->mapelPesantren?->nama_mapel,
                'subject_key' => $this->subjectKeyFor($lesson),
                'joint_group_key' => $lesson->joint_group_key,
            ]],
            'blocks' => [],
            'room_group_id' => $lesson->required_room_group_id === null
                ? null
                : (int) $lesson->required_room_group_id,
            'room_names' => [],
            'joint_group_key' => $lesson->joint_group_key,
        ];
    }

    private function subjectKeyFor(TimetableLesson $lesson): string
    {
        if ($lesson->mapel_id !== null) {
            return 'mapel:'.$lesson->mapel_id;
        }

        if ($lesson->mapel_pesantren_id !== null) {
            return 'pesantren:'.$lesson->mapel_pesantren_id;
        }

        $subjectName = $lesson->mataPelajaran?->nama_mapel
            ?? $lesson->mapelPesantren?->nama_mapel;

        return $subjectName === null
            ? 'lesson:'.$lesson->id
            : 'name:'.Str::lower(trim($subjectName));
    }

    private function unplacedReasonMessage(string $reason): string
    {
        return match ($reason) {
            'invalid_split_pattern' => 'Pola pembagian JP tidak valid. Perbaiki kartu pada master penjadwalan.',
            'joint_group_split_mismatch' => 'Pola blok pada kelompok joint tidak sama.',
            'joint_group_members_are_incompatible' => 'Anggota kelompok joint tidak kompatibel.',
            'joint_group_room_requirements_are_incompatible' => 'Kebutuhan ruang pada kelompok joint tidak kompatibel.',
            'required_room_group_unavailable' => 'Kelompok ruang yang diwajibkan tidak aktif atau tidak tersedia.',
            'required_room_group_has_no_rooms' => 'Kelompok ruang yang diwajibkan belum memiliki nama ruang.',
            'no_contiguous_lesson_slot' => 'Tidak ada rentang slot pelajaran berurutan yang cukup untuk blok ini.',
            'forbidden_or_unavailable_slot' => 'Slot ini dilarang atau tidak termasuk waktu tersedia untuk kartu.',
            'no_room_candidate' => 'Tidak ada ruang yang sesuai pada slot ini.',
            'search_limit_reached' => 'Generate mencapai batas pencarian; coba slot lain secara manual.',
            'resource_conflict' => 'Slot berbenturan dengan guru, kelas, atau ruang lain.',
            default => 'Kartu tidak dapat ditempatkan pada slot yang dipilih.',
        };
    }

    /**
     * @return array<int, int>
     */
    private function resourceIds(array $unit, string $type): array
    {
        return array_values(array_unique(array_map(
            fn (array $member): int => (int) $member[$type.'_id'],
            $unit['members'],
        )));
    }

    /**
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     */
    private function applyPlacement(array $unit, array $candidate, array &$occupancy): void
    {
        foreach ($this->resourceIds($unit, 'teacher') as $teacherId) {
            foreach ($candidate['period_ids'] as $periodId) {
                $occupancy['teacher'][$teacherId][$periodId] = true;
            }
        }

        foreach ($this->resourceIds($unit, 'class') as $classId) {
            foreach ($candidate['period_ids'] as $periodId) {
                $occupancy['class'][$classId][$periodId] = true;
            }
        }

        $roomKey = $this->roomKey($candidate['room_name']);

        if ($roomKey !== null) {
            foreach ($candidate['period_ids'] as $periodId) {
                $occupancy['room'][$roomKey][$periodId] = true;
            }
        }
    }

    /**
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     */
    private function removePlacement(array $unit, array $candidate, array &$occupancy): void
    {
        foreach ($this->resourceIds($unit, 'teacher') as $teacherId) {
            foreach ($candidate['period_ids'] as $periodId) {
                unset($occupancy['teacher'][$teacherId][$periodId]);
            }
        }

        foreach ($this->resourceIds($unit, 'class') as $classId) {
            foreach ($candidate['period_ids'] as $periodId) {
                unset($occupancy['class'][$classId][$periodId]);
            }
        }

        $roomKey = $this->roomKey($candidate['room_name']);

        if ($roomKey !== null) {
            foreach ($candidate['period_ids'] as $periodId) {
                unset($occupancy['room'][$roomKey][$periodId]);
            }
        }
    }

    private function roomKey(?string $roomName): ?string
    {
        return $roomName === null ? null : Str::lower(trim($roomName));
    }

    /**
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function lockedAssignments(ScheduleRun $sourceRun, array $units, array $domains): array
    {
        $entries = $sourceRun->entries()
            ->with('timetablePeriod')
            ->get();
        $entriesByLessonId = $entries->groupBy('timetable_lesson_id');
        $unitIdByLessonId = [];

        foreach ($units as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $unitIdByLessonId[$member['id']] = $unitId;
            }
        }

        foreach ($entries->where('is_locked', true) as $entry) {
            if (! isset($unitIdByLessonId[(int) $entry->timetable_lesson_id])) {
                throw ValidationException::withMessages([
                    'schedule_run' => 'Draft memiliki kartu terkunci yang tidak lagi tersedia pada semester ini.',
                ]);
            }
        }

        $assignments = [];
        $occupancy = [];

        foreach ($units as $unitId => $unit) {
            $lessonIds = array_column($unit['members'], 'id');
            $unitEntries = collect($lessonIds)
                ->flatMap(fn (int $lessonId) => $entriesByLessonId->get($lessonId, collect()));

            if (! $unitEntries->contains(fn (ScheduleEntry $entry): bool => (bool) $entry->is_locked)) {
                continue;
            }

            if (
                $unitEntries->count() !== count($lessonIds) * count($unit['blocks'])
                || $unitEntries->contains(fn (ScheduleEntry $entry): bool => ! $entry->is_locked)
            ) {
                throw ValidationException::withMessages([
                    'schedule_run' => 'Semua blok kartu dan anggota grup joint harus dikunci bersama dan terpasang lengkap.',
                ]);
            }

            foreach ($unit['blocks'] as $blockIndex => $duration) {
                $blockEntries = collect($lessonIds)->map(function (int $lessonId) use (
                    $entriesByLessonId,
                    $blockIndex,
                ): ScheduleEntry {
                    $matches = $entriesByLessonId
                        ->get($lessonId, collect())
                        ->where('segment_number', $blockIndex + 1);

                    if ($matches->count() !== 1) {
                        throw ValidationException::withMessages([
                            'schedule_run' => 'Setiap blok kartu terkunci harus memiliki satu penempatan yang konsisten.',
                        ]);
                    }

                    return $matches->first();
                });
                $reference = $blockEntries->first();

                if ($blockEntries->contains(fn (ScheduleEntry $entry): bool => (
                    (int) $entry->timetable_period_id !== (int) $reference->timetable_period_id
                    || (int) $entry->duration_jp !== (int) $reference->duration_jp
                    || (int) $entry->room_group_id !== (int) $reference->room_group_id
                    || $entry->room_name_snapshot !== $reference->room_name_snapshot
                ))) {
                    throw ValidationException::withMessages([
                        'schedule_run' => 'Penempatan anggota grup joint yang terkunci tidak konsisten.',
                    ]);
                }

                if ((int) $reference->duration_jp !== (int) $duration) {
                    throw ValidationException::withMessages([
                        'schedule_run' => 'Durasi kartu terkunci tidak lagi sesuai dengan pola blok terbaru.',
                    ]);
                }

                $candidate = collect($domains[$unitId][$blockIndex] ?? [])
                    ->first(fn (array $placement): bool => (
                        (int) $placement['start_period_id'] === (int) $reference->timetable_period_id
                        && $placement['room_name'] === $reference->room_name_snapshot
                        && (int) $placement['room_group_id'] === (int) $reference->room_group_id
                    ));

                if ($candidate === null) {
                    throw ValidationException::withMessages([
                        'schedule_run' => 'Posisi kartu terkunci tidak lagi sesuai dengan slot, batasan, atau kebutuhan ruang saat ini.',
                    ]);
                }

                $conflict = $this->placementConflict($unit, $candidate, $occupancy);

                if ($conflict !== null) {
                    throw ValidationException::withMessages([
                        'schedule_run' => match ($conflict) {
                            'teacher_conflict' => 'Kartu terkunci berbenturan dengan jadwal guru lain.',
                            'class_conflict' => 'Kartu terkunci berbenturan dengan jadwal kelas lain.',
                            'room_conflict' => 'Kartu terkunci berbenturan dengan penggunaan ruang lain.',
                        },
                    ]);
                }

                $assignments[$unitId][$blockIndex] = $candidate;
                $this->applyPlacement($unit, $candidate, $occupancy);
            }
        }

        return $assignments;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @return array{total: int, penalties: array<string, int>}
     */
    private function scoreAssignments(
        array $assignments,
        array $units,
        Collection $periods,
        array $periodsByDay,
        ?TimetableRuleSetting $settings,
    ): array {
        $profileStart = hrtime(true);
        $cacheKey = hash('sha256', json_encode([
            'assignments' => array_map(
                fn (array $plan): array => array_map(
                    fn (array $placement): array => [
                        $placement['start_period_id'] ?? null,
                        $placement['room_name'] ?? null,
                    ],
                    $plan,
                ),
                $assignments,
            ),
        ], JSON_THROW_ON_ERROR));
        if (isset($this->scoreCache[$cacheKey])) {
            $this->profileMs['score'] += (hrtime(true) - $profileStart) / 1_000_000;

            return $this->scoreCache[$cacheKey];
        }
        $avoidPenalty = 0;
        $teacherPeriods = [];
        $teacherDailyJp = [];
        $subjectDays = [];
        $subjectJpByDay = [];
        $classPeriods = [];
        $teacherOverrides = collect($settings?->teacher_overrides ?? [])
            ->keyBy(fn (array $override): int => (int) ($override['guru_id'] ?? 0));
        $periodOrderById = $periods->mapWithKeys(fn (TimetablePeriod $period): array => [
            (int) $period->id => (int) $period->slot_order,
        ]);
        $breakOrders = $periods
            ->filter(fn (TimetablePeriod $period): bool => (
                ! $period->is_active
                || $period->slot_type !== 'lesson'
                || $period->period_type !== 'lesson'
            ))
            ->groupBy('day_of_week')
            ->map(fn (Collection $dayPeriods): array => $dayPeriods->pluck('slot_order')->map(
                fn ($order): int => (int) $order,
            )->all());
        $breakCuttingPenalty = 0;

        foreach ($assignments as $unitId => $plan) {
            $previousBlocks = [];

            foreach ($plan as $candidate) {
                $avoidPenalty += (int) $candidate['avoid_count'] * 100;

                foreach ($this->resourceIds($units[$unitId], 'teacher') as $teacherId) {
                    $teacherDailyJp[$teacherId][$candidate['day']] =
                        ($teacherDailyJp[$teacherId][$candidate['day']] ?? 0) + $candidate['duration_jp'];

                    foreach ($candidate['period_ids'] as $periodId) {
                        $teacherPeriods[$teacherId][$candidate['day']][$periodId] = true;
                    }
                }

                $classSubjectKeys = [];
                foreach ($units[$unitId]['members'] as $member) {
                    $subjectKey = $member['class_id'].'|'.$member['subject_key'];
                    $classSubjectKeys[$subjectKey] = true;
                }
                foreach (array_keys($classSubjectKeys) as $subjectKey) {
                    $subjectDays[$subjectKey][$candidate['day']] = true;
                    $subjectJpByDay[$subjectKey][$candidate['day']] =
                        ($subjectJpByDay[$subjectKey][$candidate['day']] ?? 0)
                        + (int) $candidate['duration_jp'];
                }

                foreach ($this->resourceIds($units[$unitId], 'class') as $classId) {
                    foreach ($candidate['period_ids'] as $periodId) {
                        $classPeriods[$classId][$candidate['day']][$periodId] = true;
                    }
                }

                foreach ($previousBlocks as $previous) {
                    if ($previous['day'] !== $candidate['day']) {
                        continue;
                    }

                    $earlierEnd = min($previous['end_order'], $candidate['end_order']);
                    $laterStart = max($previous['start_order'], $candidate['start_order']);
                    $hasBreakBetween = collect($breakOrders[$candidate['day']] ?? [])
                        ->contains(fn (int $order): bool => $order > $earlierEnd && $order < $laterStart);

                    if ($hasBreakBetween) {
                        $breakCuttingPenalty += (int) ($settings?->break_cutting_weight ?? 50);
                    }
                }

                $previousBlocks[] = $candidate;
            }
        }

        $productiveWeight = (int) ($settings?->productive_block_weight ?? 50);
        $gapPenalty = 0;
        $classGapPenalty = 0;
        $gapLimitPenalty = 0;
        $dailyJpLimitPenalty = 0;
        $teachingDaysPenalty = 0;
        $balancePenalty = 0;
        $consecutiveSubjectDaysPenalty = 0;
        $subjectDistributionPenalty = 0;

        foreach ($teacherPeriods as $teacherId => $days) {
            $teacherOverride = $teacherOverrides->get((int) $teacherId, []);

            foreach ($days as $day => $occupiedPeriods) {
                $occupiedOrders = collect($occupiedPeriods)
                    ->keys()
                    ->map(fn (int $periodId): int => $periodOrderById[$periodId] ?? 0)
                    ->sort()
                    ->values();

                if ($occupiedOrders->isNotEmpty()) {
                    $firstOrder = $occupiedOrders->first();
                    $lastOrder = $occupiedOrders->last();
                    $gaps = $periodsByDay[$day]
                        ->filter(fn (TimetablePeriod $period): bool => (
                            $period->is_active
                            && $period->slot_type === 'lesson'
                            && $period->period_type === 'lesson'
                            && (int) $period->slot_order > $firstOrder
                            && (int) $period->slot_order < $lastOrder
                            && ! isset($occupiedPeriods[$period->id])
                        ))
                        ->count();

                    $gapPenalty += $gaps * $productiveWeight;
                    $maxGaps = $settings?->max_teacher_gaps_per_day;

                    if ($maxGaps !== null) {
                        $gapLimitPenalty += max(0, $gaps - (int) $maxGaps) * $productiveWeight;
                    }
                }

                $maxJp = $teacherOverride['max_teacher_jp_per_day']
                    ?? $settings?->max_teacher_jp_per_day;
                $dailyJp = (int) ($teacherDailyJp[$teacherId][$day] ?? 0);

                if ($maxJp !== null) {
                    $dailyJpLimitPenalty += max(0, $dailyJp - (int) $maxJp) * $productiveWeight;
                }
            }

            $loads = array_values($teacherDailyJp[$teacherId] ?? []);
            $maxDays = $teacherOverride['max_teacher_teaching_days']
                ?? $settings?->max_teacher_teaching_days;

            if ($maxDays !== null) {
                $teachingDaysPenalty += max(0, count($loads) - (int) $maxDays) * $productiveWeight;
            }

            if (count($loads) > 1) {
                $totalLoad = array_sum($loads);
                $dayCount = count($loads);
                $imbalance = array_sum(array_map(
                    fn (int $load): int => abs(($load * $dayCount) - $totalLoad),
                    $loads,
                ));
                $balancePenalty += intdiv($imbalance * $productiveWeight, 100 * $dayCount);
            }
        }

        foreach ($classPeriods as $days) {
            foreach ($days as $day => $occupiedPeriods) {
                $occupiedOrders = collect(array_keys($occupiedPeriods))
                    ->map(fn (int $periodId): int => $periodOrderById[$periodId] ?? 0)
                    ->sort()
                    ->values();

                if ($occupiedOrders->isEmpty()) {
                    continue;
                }

                $firstOrder = $occupiedOrders->first();
                $lastOrder = $occupiedOrders->last();
                $gaps = ($periodsByDay[$day] ?? collect())
                    ->filter(fn (TimetablePeriod $period): bool => (
                        $period->is_active
                        && $period->slot_type === 'lesson'
                        && $period->period_type === 'lesson'
                        && (int) $period->slot_order > $firstOrder
                        && (int) $period->slot_order < $lastOrder
                        && ! isset($occupiedPeriods[$period->id])
                    ))
                    ->count();

                $classGapPenalty += $gaps * $productiveWeight;
            }
        }

        foreach ($subjectJpByDay as $dailyJp) {
            if (array_sum($dailyJp) >= 4 && count(array_filter($dailyJp)) < 2) {
                $subjectDistributionPenalty += $productiveWeight;
            }
        }

        foreach ($subjectDays as $days) {
            $dayOrders = collect(array_keys($days))
                ->map(fn (string $day): int => self::DAY_ORDER[$day] ?? 99)
                ->unique()
                ->sort()
                ->values();

            for ($index = 1; $index < $dayOrders->count(); $index++) {
                if ($dayOrders[$index] === $dayOrders[$index - 1] + 1) {
                    $consecutiveSubjectDaysPenalty += self::CONSECUTIVE_SUBJECT_DAYS_PENALTY;
                }
            }
        }

        $penalties = [
            'avoid' => $avoidPenalty,
            'teacher_gaps' => $gapPenalty,
            'class_gaps' => $classGapPenalty,
            'teacher_gap_limit' => $gapLimitPenalty,
            'teacher_daily_jp_limit' => $dailyJpLimitPenalty,
            'teacher_teaching_days_limit' => $teachingDaysPenalty,
            'daily_load_balance' => $balancePenalty,
            'break_cutting' => $breakCuttingPenalty,
            'consecutive_subject_days' => $consecutiveSubjectDaysPenalty,
            'subject_distribution' => $subjectDistributionPenalty,
        ];

        $result = [
            'total' => array_sum($penalties),
            'penalties' => $penalties,
        ];
        $this->profileMs['score'] += (hrtime(true) - $profileStart) / 1_000_000;
        $this->scoreCache[$cacheKey] = $result;

        return $result;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @param  array<string, mixed>  $state
     */
    private function recordBest(
        array $assignments,
        array $units,
        Collection $periods,
        array $periodsByDay,
        ?TimetableRuleSetting $settings,
        array &$state,
    ): void {
        $placedCards = $this->placedCardCount($assignments, $units);

        if ($placedCards < $state['best_card_count']) {
            return;
        }

        if ($placedCards > $state['best_card_count']) {
            $state['best_card_count'] = $placedCards;
            $state['best_score'] = PHP_INT_MAX;
            $state['best_assignments'] = $assignments;

            return;
        }
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     */
    private function placedCardCount(array $assignments, array $units): int
    {
        return collect(array_keys($assignments))
            ->sum(fn (string $unitId): int => count($units[$unitId]['members']));
    }

    /**
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<string, mixed>>>  $domains
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @param  array<string, mixed>  $state
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function improveAssignments(
        array $units,
        array $domains,
        Collection $periods,
        array $periodsByDay,
        ?TimetableRuleSetting $settings,
        array &$state,
        array $fixedUnitIds = [],
    ): array {
        $assignments = $state['best_assignments'];

        foreach (array_keys($units) as $unitId) {
            if (isset($assignments[$unitId])) {
                continue;
            }

            if (! collect($units[$unitId]['blocks'])
                ->contains(fn (int $duration): bool => $duration >= 2)) {
                continue;
            }

            if (! $this->hasSearchBudget($state)) {
                break;
            }

            if (! $this->consumeIteration($state)) {
                break;
            }

            $occupancy = $this->occupancyFor($assignments, $units);
            $plans = $this->enumerateUnitPlans(
                $units[$unitId],
                $domains[$unitId] ?? [],
                $occupancy,
                $state,
                1,
            );

            if ($plans !== []) {
                $assignments[$unitId] = $plans[0];
                $this->recordBest($assignments, $units, $periods, $periodsByDay, $settings, $state);
                $assignments = $state['best_assignments'];
            }
        }

        foreach (array_keys($assignments) as $unitId) {
            if (isset($fixedUnitIds[$unitId])) {
                continue;
            }

            if (! $this->consumeIteration($state)) {
                break;
            }

            $currentScore = $this->scoreAssignments(
                $assignments,
                $units,
                $periods,
                $periodsByDay,
                $settings,
            )['total'];
            $withoutCurrent = $assignments;
            unset($withoutCurrent[$unitId]);
            $occupancy = $this->occupancyFor($withoutCurrent, $units);
            $plans = $this->enumerateUnitPlans(
                $units[$unitId],
                $domains[$unitId] ?? [],
                $occupancy,
                $state,
                self::MAX_PLANS_PER_BRANCH,
            );

            foreach ($plans as $plan) {
                if ($this->planSignature($plan) === $this->planSignature($assignments[$unitId])) {
                    continue;
                }

                $candidateAssignments = $withoutCurrent;
                $candidateAssignments[$unitId] = $plan;
                $candidateScore = $this->scoreAssignments(
                    $candidateAssignments,
                    $units,
                    $periods,
                    $periodsByDay,
                    $settings,
                )['total'];

                if ($candidateScore < $currentScore) {
                    $assignments = $candidateAssignments;
                    $this->recordBest($assignments, $units, $periods, $periodsByDay, $settings, $state);
                    $assignments = $state['best_assignments'];

                    break;
                }
            }
        }

        return $state['best_assignments'];
    }

    /**
     * Fill remaining units without consuming the bounded global search budget. This is a
     * deliberately small best-effort pass so a difficult unit cannot prevent later units
     * from using otherwise valid slots.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function greedyFill(array $assignments, array $units, array $domains): array
    {
        $remaining = array_values(array_filter(
            array_keys($units),
            fn (string $unitId): bool => (
                ! isset($assignments[$unitId])
                && collect($units[$unitId]['blocks'])
                    ->contains(fn (int $duration): bool => $duration >= 2)
            ),
        ));

        usort($remaining, function (string $left, string $right) use ($units, $domains): int {
            $leftDomain = collect($domains[$left] ?? [])
                ->map(fn (array $candidates): int => count($candidates))
                ->sum();
            $rightDomain = collect($domains[$right] ?? [])
                ->map(fn (array $candidates): int => count($candidates))
                ->sum();

            return [$leftDomain, -array_sum($units[$left]['blocks'])]
                <=> [$rightDomain, -array_sum($units[$right]['blocks'])];
        });

        foreach ($remaining as $unitId) {
            $occupancy = $this->occupancyFor($assignments, $units);
            $bigBlockUnit = $units[$unitId];
            $bigBlockUnit['blocks'] = array_filter(
                $bigBlockUnit['blocks'],
                fn (int $duration): bool => $duration >= 2,
            );
            $plan = $this->greedyUnitPlan(
                $bigBlockUnit,
                $domains[$unitId] ?? [],
                $occupancy,
                500,
            );

            if ($plan !== null) {
                $assignments[$unitId] = $plan;
            }
        }

        return $assignments;
    }

    /**
     * @param  array<int, string>  $unitIds
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @return array<int, string>
     */
    private function prioritizeUnits(array $unitIds, array $units, array $domains): array
    {
        usort($unitIds, function (string $left, string $right) use ($units, $domains): int {
            $leftPriority = $this->unitPriority($units[$left], $domains[$left] ?? []);
            $rightPriority = $this->unitPriority($units[$right], $domains[$right] ?? []);

            return [$rightPriority['score'], $rightPriority['domain'], $rightPriority['duration']]
                <=> [$leftPriority['score'], $leftPriority['domain'], $leftPriority['duration']];
        });

        return $unitIds;
    }

    /**
     * @param  array<string, mixed>  $unit
     * @param  array<int, array<int, array<string, mixed>>>  $domains
     * @return array{score: int, domain: int, duration: int}
     */
    private function unitPriority(array $unit, array $domains): array
    {
        $duration = array_sum($unit['blocks']);
        $domainSize = collect($domains)
            ->map(fn (array $candidates): int => count($candidates))
            ->sum();
        $score = 0;

        if ($unit['joint_group_key'] !== null) {
            $score += 100000;
        }
        if ($unit['room_group_id'] !== null) {
            $score += 40000;
        }
        if ($duration >= 7) {
            $score += 50000;
        }
        foreach ($unit['blocks'] as $blockDuration) {
            if ((int) $blockDuration === 3) {
                $score += 30000;
            }
        }
        $score += min(4000, $duration * 1000);
        $score -= min(30000, $domainSize);

        return [
            'score' => $score,
            'domain' => $domainSize,
            'duration' => $duration,
        ];
    }

    /**
     * @param  array<int, string>  $unitIds
     * @return array<int, string>
     */
    private function seededTiebreak(array $unitIds, int $attempt): array
    {
        $ordered = $unitIds;
        $swapStride = 2 + (($attempt - 1) % 3);

        for ($index = 0; $index + $swapStride < count($ordered); $index += $swapStride) {
            [$ordered[$index], $ordered[$index + $swapStride]]
                = [$ordered[$index + $swapStride], $ordered[$index]];
        }

        return $ordered;
    }

    /**
     * Attempts a one-unit move: remove a single unlocked blocker, relocate that blocker
     * to a valid alternate plan, then place the previously unplaced unit.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @param  array<string, true>  $fixedUnitIds
     * @return array{assignments: array<string, array<int, array<string, mixed>>>, swaps: int}
     */
    private function autoRepair(
        array $assignments,
        array $units,
        array $domains,
        array $fixedUnitIds,
        array &$state,
    ): array {
        $swaps = 0;
        $repairDeadline = min(hrtime(true) + 10_000_000_000, $state['deadline']);
        $round = 0;
        do {
            $improved = false;
            $unplaced = array_values(array_filter(
                array_keys($units),
                fn (string $unitId): bool => ! isset($assignments[$unitId]),
            ));

            foreach ($unplaced as $unitId) {
                if (hrtime(true) >= $repairDeadline) {
                    break;
                }

                $baseOccupancy = $this->occupancyFor($assignments, $units);
                $directUnit = $units[$unitId];
                $directUnit['blocks'] = array_filter(
                    $directUnit['blocks'],
                    fn (int $duration): bool => $duration >= 2,
                );
                if ($directUnit['blocks'] === []) {
                    continue;
                }

                $directPlan = $this->greedyUnitPlan(
                    $directUnit,
                    $domains[$unitId] ?? [],
                    $baseOccupancy,
                    500,
                );
                if ($directPlan !== null) {
                    $assignments[$unitId] = $directPlan;
                    $swaps++;
                    $improved = true;

                    continue;
                }

                $owners = ['teacher' => [], 'class' => [], 'room' => []];
                foreach ($assignments as $assignedUnitId => $plan) {
                    if (isset($fixedUnitIds[$assignedUnitId])) {
                        continue;
                    }
                    $assignedUnit = $units[$assignedUnitId];
                    $tIds = $this->resourceIds($assignedUnit, 'teacher');
                    $cIds = $this->resourceIds($assignedUnit, 'class');
                    foreach ($plan as $placed) {
                        $rKey = $this->roomKey($placed['room_name'] ?? null);
                        foreach ($placed['period_ids'] as $pId) {
                            foreach ($tIds as $tId) {
                                $owners['teacher'][$tId][$pId][$assignedUnitId] = true;
                            }
                            foreach ($cIds as $cId) {
                                $owners['class'][$cId][$pId][$assignedUnitId] = true;
                            }
                            if ($rKey !== null) {
                                $owners['room'][$rKey][$pId][$assignedUnitId] = true;
                            }
                        }
                    }
                }

                $blockerHits = [];
                $uTeachers = $this->resourceIds($units[$unitId], 'teacher');
                $uClasses = $this->resourceIds($units[$unitId], 'class');
                foreach ($domains[$unitId] ?? [] as $candidates) {
                    foreach ($candidates as $candidate) {
                        $rKey = $this->roomKey($candidate['room_name'] ?? null);
                        foreach ($candidate['period_ids'] as $pId) {
                            foreach ($uTeachers as $tId) {
                                foreach (array_keys($owners['teacher'][$tId][$pId] ?? []) as $bid) {
                                    $blockerHits[$bid] = ($blockerHits[$bid] ?? 0) + 1;
                                }
                            }
                            foreach ($uClasses as $cId) {
                                foreach (array_keys($owners['class'][$cId][$pId] ?? []) as $bid) {
                                    $blockerHits[$bid] = ($blockerHits[$bid] ?? 0) + 1;
                                }
                            }
                            if ($rKey !== null) {
                                foreach (array_keys($owners['room'][$rKey][$pId] ?? []) as $bid) {
                                    $blockerHits[$bid] = ($blockerHits[$bid] ?? 0) + 1;
                                }
                            }
                        }
                    }
                }

                arsort($blockerHits);
                foreach (array_slice(array_keys($blockerHits), 0, 20) as $blockerUnitId) {
                    if (hrtime(true) >= $repairDeadline) {
                        break 2;
                    }

                    $blockerUnit = $units[$blockerUnitId];
                    $blockerUnit['blocks'] = array_filter(
                        $blockerUnit['blocks'],
                        fn (int $duration): bool => $duration >= 2,
                    );
                    if (
                        $blockerUnit['blocks'] === []
                        || count($blockerUnit['blocks']) !== count($units[$blockerUnitId]['blocks'])
                    ) {
                        continue;
                    }

                    $reducedAssignments = $assignments;
                    unset($reducedAssignments[$blockerUnitId]);
                    $reducedOccupancy = $this->occupancyFor($reducedAssignments, $units);

                    $failedUnit = $units[$unitId];
                    $failedUnit['blocks'] = array_filter(
                        $failedUnit['blocks'],
                        fn (int $duration): bool => $duration >= 2,
                    );
                    if ($failedUnit['blocks'] === []) {
                        continue;
                    }

                    $failedPlans = $this->enumerateUnitPlansWithoutState(
                        $failedUnit,
                        $domains[$unitId] ?? [],
                        $reducedOccupancy,
                        8,
                    );
                    if ($failedPlans === []) {
                        continue;
                    }

                    foreach ($failedPlans as $failedPlan) {
                        if (hrtime(true) >= $repairDeadline) {
                            break 3;
                        }
                        $withFailed = $reducedAssignments;
                        $withFailed[$unitId] = $failedPlan;
                        $withFailedOccupancy = $this->occupancyFor($withFailed, $units);

                        $blockerNewPlan = $this->greedyUnitPlan(
                            $blockerUnit,
                            $domains[$blockerUnitId] ?? [],
                            $withFailedOccupancy,
                            300,
                        );
                        if ($blockerNewPlan !== null) {
                            $withFailed[$blockerUnitId] = $blockerNewPlan;
                            $assignments = $withFailed;
                            $swaps++;
                            $improved = true;
                            break 2;
                        }
                    }
                }
            }

            $round++;
        } while ($improved && $round < 5 && hrtime(true) < $repairDeadline);

        return ['assignments' => $assignments, 'swaps' => $swaps];
    }

    /**
     * @param  array<string, mixed>  $unit
     * @param  array<int, array<int, array<string, mixed>>>  $blockDomains
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function enumerateUnitPlansWithoutState(
        array $unit,
        array $blockDomains,
        array $occupancy,
        int $maxPlans,
    ): array {
        $plans = [];
        $plan = [];
        $nodes = 0;
        $unit['blocks'] = array_filter(
            $unit['blocks'],
            fn (int $duration): bool => $duration >= 2,
        );

        $search = function (array $remaining) use (
            &$search,
            &$plans,
            &$plan,
            &$occupancy,
            &$nodes,
            $unit,
            $blockDomains,
            $maxPlans,
        ): void {
            if (count($plans) >= $maxPlans || $nodes++ >= 500) {
                return;
            }
            if ($remaining === []) {
                ksort($plan);
                $plans[] = $plan;

                return;
            }

            $blockIndex = $remaining[0];
            $nextRemaining = array_slice($remaining, 1);

            foreach ($blockDomains[$blockIndex] ?? [] as $candidate) {
                if (! $this->isCompatible(
                    $unit,
                    $candidate,
                    $occupancy,
                    array_sum(array_map(
                        fn (array $placement): int => (int) $placement['duration_jp'],
                        $plan,
                    )),
                )) {
                    continue;
                }

                $plan[$blockIndex] = $candidate;
                $this->applyPlacement($unit, $candidate, $occupancy);
                $search($nextRemaining);
                $this->removePlacement($unit, $candidate, $occupancy);
                unset($plan[$blockIndex]);

                if (count($plans) >= $maxPlans) {
                    return;
                }
            }
        };

        $search(array_keys($unit['blocks']));

        return $plans;
    }

    private function planIsCompatibleWithOccupancy(
        array $unit,
        array $plan,
        array $occupancy,
    ): bool {
        $trialOccupancy = $occupancy;

        $placedJp = 0;
        foreach ($plan as $blockIndex => $candidate) {
            if (! $this->isCompatible($unit, $candidate, $trialOccupancy, $placedJp)) {
                return false;
            }
            $this->applyPlacement($unit, $candidate, $trialOccupancy);
            $placedJp += (int) ($unit['blocks'][$blockIndex] ?? 0);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $unit
     * @param  array<int, array<int, array<string, mixed>>>  $blockDomains
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     * @return array<int, array<string, mixed>>|null
     */
    private function greedyUnitPlan(
        array $unit,
        array $blockDomains,
        array $occupancy,
        int $nodeLimit,
    ): ?array {
        $plan = [];
        $nodes = 0;
        $search = null;
        $search = function (array $remaining) use (
            &$search,
            &$plan,
            &$nodes,
            $unit,
            $blockDomains,
            &$occupancy,
            $nodeLimit,
        ): ?array {
            if (++$nodes > $nodeLimit) {
                return null;
            }

            if ($remaining === []) {
                ksort($plan);

                return $plan;
            }

            $selectedBlock = null;
            $selectedCandidates = [];
            $smallestDomain = PHP_INT_MAX;

            foreach ($remaining as $blockIndex) {
                $feasible = [];

                foreach ($blockDomains[$blockIndex] ?? [] as $candidate) {
                    if ($this->isCompatible(
                        $unit,
                        $candidate,
                        $occupancy,
                        array_sum(array_map(
                            fn (array $placement): int => (int) $placement['duration_jp'],
                            $plan,
                        )),
                    )) {
                        $feasible[] = $candidate;
                    }
                }

                if (count($feasible) < $smallestDomain) {
                    $selectedBlock = $blockIndex;
                    $selectedCandidates = $feasible;
                    $smallestDomain = count($feasible);
                }

                if ($smallestDomain === 0) {
                    break;
                }
            }

            if ($selectedBlock === null || $selectedCandidates === []) {
                return null;
            }

            $nextRemaining = array_values(array_filter(
                $remaining,
                fn (int $blockIndex): bool => $blockIndex !== $selectedBlock,
            ));

            foreach ($selectedCandidates as $candidate) {
                $plan[$selectedBlock] = $candidate;
                $this->applyPlacement($unit, $candidate, $occupancy);
                $result = $search($nextRemaining);
                $this->removePlacement($unit, $candidate, $occupancy);
                unset($plan[$selectedBlock]);

                if ($result !== null) {
                    return $result;
                }
            }

            return null;
        };

        return $search(array_keys($unit['blocks']));
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @return array<string, array<string, array<int, true>>>
     */
    private function occupancyFor(array $assignments, array $units): array
    {
        $profileStart = hrtime(true);
        $occupancy = [];

        foreach ($assignments as $unitId => $plan) {
            foreach ($plan as $placement) {
                $this->applyPlacement($units[$unitId], $placement, $occupancy);
            }
        }
        $this->profileMs['occupancy'] += (hrtime(true) - $profileStart) / 1_000_000;

        return $occupancy;
    }

    private function entryMatchesConflict(
        ScheduleEntry $entry,
        string $conflict,
        array $unit,
        array $candidate,
    ): bool {
        $entryLesson = $entry->timetableLesson;

        if ($entryLesson === null) {
            return false;
        }

        return match ($conflict) {
            'teacher_conflict' => in_array(
                (int) $entryLesson->guru_id,
                $this->resourceIds($unit, 'teacher'),
                true,
            ),
            'class_conflict' => in_array(
                (int) $entryLesson->kelas_id,
                $this->resourceIds($unit, 'class'),
                true,
            ),
            'room_conflict' => $candidate['room_name'] !== null
                && $this->roomKey($entry->room_name_snapshot) === $this->roomKey($candidate['room_name']),
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $plan
     */
    private function planSignature(array $plan): string
    {
        return json_encode(array_map(
            fn (array $candidate): array => [
                $candidate['start_period_id'],
                $candidate['room_name'],
            ],
            $plan,
        ), JSON_THROW_ON_ERROR);
    }

    /**
     * @param  EloquentCollection<int, TimetableLesson>  $lessons
     * @param  array{units: array<string, array<string, mixed>>, unplaced: array<int, array<string, mixed>>}  $unitData
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @param  array<string, array<int, string>>  $domainReasons
     * @param  array<string, mixed>  $state
     * @return array<int, array<string, mixed>>
     */
    private function unplacedCards(
        EloquentCollection $lessons,
        array $unitData,
        array $assignments,
        array $domains,
        array $domainReasons,
        array $state,
    ): array {
        $reports = $unitData['unplaced'];
        $occupancy = [];

        foreach ($assignments as $assignedUnitId => $plan) {
            foreach ($plan as $placement) {
                $this->applyPlacement($unitData['units'][$assignedUnitId], $placement, $occupancy);
            }
        }

        foreach ($unitData['units'] as $unitId => $unit) {
            if (isset($assignments[$unitId])) {
                $placedBlockIndexes = array_keys($assignments[$unitId]);
                $missingDeferredIndexes = array_values(array_filter(
                    array_keys($unit['blocks']),
                    fn (int $blockIndex): bool => (
                        (int) $unit['blocks'][$blockIndex] === 1
                        && ! in_array($blockIndex, $placedBlockIndexes, true)
                    ),
                ));
                if ($missingDeferredIndexes !== []) {
                    foreach ($unit['members'] as $member) {
                        $blockReports = [];
                        foreach ($missingDeferredIndexes as $blockIndex) {
                            $blockReports[] = [
                                'block_number' => $blockIndex + 1,
                                'duration_jp' => 1,
                                'reason' => 'deferred_1jp',
                            ];
                        }
                        $reports[$member['id']] = [
                            ...$member,
                            'reason' => 'deferred_1jp',
                            'blocks' => $blockReports,
                        ];
                    }
                }

                continue;
            }

            foreach ($unit['members'] as $member) {
                $blockReports = [];

                foreach ($unit['blocks'] as $blockIndex => $duration) {
                    if ($duration === 1) {
                        $blockReports[] = [
                            'block_number' => $blockIndex + 1,
                            'duration_jp' => 1,
                            'reason' => 'deferred_1jp',
                        ];

                        continue;
                    }
                    $domainReason = $domainReasons[$unitId][$blockIndex] ?? null;
                    $reason = $domainReason
                        ?? $this->unplacedConflictReason(
                            $unit,
                            $domains[$unitId][$blockIndex] ?? [],
                            $occupancy,
                        );

                    if (
                        $domainReason === null
                        && ($domains[$unitId][$blockIndex] ?? []) === []
                        && ($state['timed_out'] || $state['iteration_limit_reached'])
                    ) {
                        $reason = 'search_limit_reached';
                    }
                    $blockReports[] = [
                        'block_number' => $blockIndex + 1,
                        'duration_jp' => $duration,
                        'reason' => $reason,
                    ];
                }

                $reports[$member['id']] = [
                    ...$member,
                    'reason' => $this->cardFailureReason($blockReports),
                    'blocks' => $blockReports,
                ];
            }
        }

        return collect($lessons)
            ->map(fn (TimetableLesson $lesson): ?array => $reports[$lesson->id] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @param  array<string, array<string, array<int, true>>>  $occupancy
     */
    private function unplacedConflictReason(array $unit, array $candidates, array $occupancy): string
    {
        if ($candidates === []) {
            return 'resource_conflict';
        }

        $conflicts = [];

        foreach ($candidates as $candidate) {
            $conflict = $this->placementConflict($unit, $candidate, $occupancy);

            if ($conflict === null) {
                return 'resource_conflict';
            }

            $conflicts[$conflict] = true;
        }

        return count($conflicts) === 1
            ? array_key_first($conflicts)
            : 'multiple_resource_conflicts';
    }

    /**
     * @param  array<int, array<string, mixed>>  $blockReports
     */
    private function cardFailureReason(array $blockReports): string
    {
        foreach ($blockReports as $blockReport) {
            if ($blockReport['reason'] !== 'resource_conflict') {
                return $blockReport['reason'];
            }
        }

        return $blockReports[0]['reason'] ?? 'resource_conflict';
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function hasTimeRemaining(array &$state): bool
    {
        if ($state['timed_out']) {
            return false;
        }

        if (hrtime(true) >= $state['deadline']) {
            $state['timed_out'] = true;

            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function hasSearchBudget(array &$state): bool
    {
        if (! $this->hasTimeRemaining($state)) {
            return false;
        }

        if ($state['iterations'] >= $state['max_iterations']) {
            $state['iteration_limit_reached'] = true;

            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function consumeIteration(array &$state): bool
    {
        if (! $this->hasSearchBudget($state)) {
            return false;
        }

        $state['iterations']++;

        return true;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function terminationReason(array $state): string
    {
        if ($state['timed_out']) {
            return 'time_limit';
        }

        if ($state['iteration_limit_reached']) {
            return 'iteration_limit';
        }

        return 'search_exhausted';
    }

    private function requestedMaxSeconds(int $maxSeconds): int
    {
        return max(1, min(self::MAX_SECONDS, $maxSeconds));
    }
}
