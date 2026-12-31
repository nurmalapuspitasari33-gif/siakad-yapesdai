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

    private const DEFAULT_MAX_SECONDS = 20;

    private const MAX_SECONDS = 20;

    private const MAX_ATTEMPTS = 40;

    private const DEFAULT_MAX_ITERATIONS = 12000;

    private const MAX_ITERATIONS = 30000;

    private const MAX_PLANS_PER_BRANCH = 8;

    private const CONSECUTIVE_SUBJECT_DAYS_PENALTY = 10;

    private const DUHA_CROSSING_PENALTY = 10;

    private const DZUHUR_CROSSING_PENALTY = 20;

    private const ISOLATED_GAP_PENALTY = 5;

    private const TEACHER_CONSECUTIVE_SAME_CLASS_PENALTY = 10_000;

    private const TEACHER_DAILY_SAME_CLASS_PENALTY = 3_000;

    private const MAX_STAGNANT_ATTEMPTS = 40;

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
        $generationStartedAt = hrtime(true);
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
        $maxDurationNs = $maxSeconds * 1_000_000_000;
        $repairReserveNs = min(8_000_000_000, (int) ($maxDurationNs * 0.4));
        $fillReserveNs = min(2_000_000_000, (int) ($maxDurationNs * 0.1));
        $overallDeadline = $generationStartedAt + $maxDurationNs;
        $multiStartDeadline = $generationStartedAt + min(
            (int) ($maxDurationNs * 0.7),
            $maxDurationNs - $repairReserveNs - $fillReserveNs,
        );
        $state = [
            'deadline' => $multiStartDeadline,
            'iterations' => 0,
            'max_iterations' => $maxIterations,
            'timed_out' => false,
            'iteration_limit_reached' => false,
            'best_assignments' => [],
            'best_card_count' => -1,
            'best_score' => PHP_INT_MAX,
            'score_samples' => 0,
            'attempts_without_improvement' => 0,
            'early_stopped' => false,
        ];

        $generateInMemory = function () use (
            $term,
            $createdBy,
            $maxSeconds,
            $maxIterations,
            $sourceRun,
            $generationStartedAt,
            $overallDeadline,
            &$state,
        ): ScheduleRun {
            $term = TahunAjaran::query()->findOrFail($term->id);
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
            $controlledSplitPatterns = $sourceRun?->diagnostics['controlled_split_patterns'] ?? [];
            $state['controlled_split_patterns'] = $controlledSplitPatterns;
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
            $unitData = $this->buildUnits($lessons, $controlledSplitPatterns);
            $this->assertTeacherWeeklyCapacity($unitData['units'], $periods, $constraints);
            [$domains, $domainReasons] = $this->buildDomains(
                $unitData['units'],
                $periodsByDay,
                $constraints,
                $state,
            );
            $this->assertValidBlockDomains(
                $unitData['units'],
                $domains,
            );
            $state['unit_priority_metrics'] = $this->unitPriorityMetrics(
                $unitData['units'],
                $domains,
                $constraints,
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
            $remaining = $this->prioritizeUnits($remaining, $state['unit_priority_metrics']);
            $attemptCount = self::MAX_ATTEMPTS;
            $state['attempts'] = 0;
            $state['best_assignments'] = $fixedAssignments;
            $state['best_card_count'] = $this->placedCardCount($fixedAssignments, $unitData['units']);
            $state['best_score'] = PHP_INT_MAX;
            $bestPlacedCards = $this->placedCardCount($fixedAssignments, $unitData['units']);
            $bestScore = PHP_INT_MAX;
            $bestAssignments = $fixedAssignments;
            $totalIterations = 0;

            for ($attempt = 1; $attempt <= $attemptCount; $attempt++) {
                $remainingSeconds = ($state['deadline'] - hrtime(true)) / 1_000_000_000;
                if ($remainingSeconds <= 0.05) {
                    break;
                }
                $attemptState = $state;
                $attemptsRemaining = $attemptCount - $attempt + 1;
                $attemptDeadline = min(
                    $state['deadline'],
                    hrtime(true) + (int) (($remainingSeconds / $attemptsRemaining) * 1_000_000_000),
                );
                $attemptState['deadline'] = $attemptDeadline;
                $attemptState['attempt_seed'] = $attempt * 104729;
                $attemptState['iterations'] = 0;
                $attemptState['timed_out'] = false;
                $attemptState['iteration_limit_reached'] = false;
                $attemptState['max_iterations'] = max(1500, (int) ceil($maxIterations / 8));
                $attemptState['best_assignments'] = $fixedAssignments;
                $attemptState['best_card_count'] = $this->placedCardCount($fixedAssignments, $unitData['units']);
                $attemptState['best_score'] = PHP_INT_MAX;
                $attemptRemaining = $this->seededTiebreak(
                    $remaining,
                    $attemptState['attempt_seed'],
                    $state['unit_priority_metrics'],
                );
                $attemptDomains = $this->seededDomainOrder($domains, $attemptState['attempt_seed']);
                $state['attempts']++;

                $this->search(
                    $attemptRemaining,
                    $fixedAssignments,
                    $fixedOccupancy,
                    $unitData['units'],
                    $attemptDomains,
                    $periods,
                    $periodsByDay,
                    $settings,
                    $attemptState,
                );
                $attemptState['best_assignments'] = $this->greedyFill(
                    $attemptState['best_assignments'],
                    $unitData['units'],
                    $attemptDomains,
                    $constraints,
                    $attemptState['deadline'],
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
                $state['iteration_limit_reached'] = $state['iteration_limit_reached']
                    || $attemptState['iteration_limit_reached'];

                $placedCardCountImproved = $attemptPlacedCards > $bestPlacedCards;
                if (
                    $placedCardCountImproved
                    || ($attemptPlacedCards === $bestPlacedCards && $attemptScore < $bestScore)
                ) {
                    $bestPlacedCards = $attemptPlacedCards;
                    $bestScore = $attemptScore;
                    $bestAssignments = $attemptState['best_assignments'];
                    $state['timed_out'] = $attemptState['timed_out'];
                    $state['iteration_limit_reached'] = $attemptState['iteration_limit_reached'];
                }

                if ($bestPlacedCards >= count($unitData['units'])) {
                    break;
                }

                $state['attempts_without_improvement'] = $placedCardCountImproved
                    ? 0
                    : $state['attempts_without_improvement'] + 1;
                if ($state['attempts_without_improvement'] >= self::MAX_STAGNANT_ATTEMPTS) {
                    $state['early_stopped'] = true;
                    break;
                }
            }

            $state['iterations'] = $totalIterations;
            $remainingRepairFillNs = max(0, $overallDeadline - hrtime(true));
            $fillReserveNs = min(2_000_000_000, (int) ($remainingRepairFillNs * 0.2));
            $repairState = $state;
            $repairState['deadline'] = min(
                $overallDeadline,
                hrtime(true) + min(
                    8_000_000_000,
                    max(0, $remainingRepairFillNs - $fillReserveNs),
                ),
            );
            $repairState['timed_out'] = false;
            $repairResult = $this->autoRepair(
                $bestAssignments,
                $unitData['units'],
                $domains,
                $fixedUnitIds,
                $repairState,
                $periods,
                $periodsByDay,
                $settings,
            );
            $repairState['best_assignments'] = $repairResult['assignments'];
            $state['auto_repair_swaps'] = $repairResult['swaps'];
            $assignments = $this->improveAssignments(
                $unitData['units'],
                $domains,
                $periods,
                $periodsByDay,
                $settings,
                $repairState,
                $fixedUnitIds,
            );
            $fillState = $state;
            $fillState['deadline'] = $overallDeadline;
            $fillState['timed_out'] = false;
            $fillResult = $this->fillRemainingBlocks(
                $assignments,
                $unitData['units'],
                $domains,
                $periodsByDay,
                $constraints,
                $domainReasons,
                $state['controlled_split_patterns'],
                $fixedUnitIds,
                $fillState,
            );
            $assignments = $fillResult['assignments'];
            $unitData['units'] = $fillResult['units'];
            $domains = $fillResult['domains'];
            $domainReasons = $fillResult['reasons'];
            $state['controlled_split_patterns'] = $fillResult['patterns'];
            $state['iterations'] = $totalIterations;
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
            $teacherDaysOff = $this->teacherDaysOff($assignments, $unitData['units'], $periods);
            $diagnostics = [
                'solver' => 'asc-mrv-forward-check-local-search',
                'termination' => $this->terminationReason($state),
                'duration_ms' => (int) ((hrtime(true) - $generationStartedAt) / 1_000_000),
                'limits' => [
                    'max_seconds' => $this->requestedMaxSeconds($maxSeconds),
                    'max_iterations' => $state['max_iterations'],
                ],
                'attempts' => $state['attempts'],
                'attempts_without_improvement' => $state['attempts_without_improvement'],
                'teacher_days_off' => $teacherDaysOff,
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
                    'teacher_conflicts' => 0,
                    'placed_blocks' => $placedBlocks,
                    'locked_blocks' => collect($fixedAssignments)->sum(fn (array $plan): int => count($plan)),
                    'penalty_score' => $score['total'],
                    'score_direction' => 'lower_is_better',
                    'penalties' => $score['penalties'],
                ],
                'verification' => [
                    'total_jp_filled' => $placedJp,
                    'teacher_conflicts' => 0,
                    'unplaced_count' => count($unplacedCards),
                ],
                'unplaced_cards' => $unplacedCards,
                'controlled_split_patterns' => $state['controlled_split_patterns'],
                'soft_warnings' => $this->schedulingWarnings(
                    $assignments,
                    $unitData['units'],
                    $periods,
                ),
            ];
            $entryRows = [];
            foreach ($assignments as $unitId => $plan) {
                foreach ($plan as $blockIndex => $placement) {
                    foreach ($unitData['units'][$unitId]['members'] as $member) {
                        $entryRows[] = [
                            ...$scope,
                            'timetable_lesson_id' => $member['id'],
                            'timetable_period_id' => $placement['start_period_id'],
                            'room_group_id' => $placement['room_group_id'],
                            'legacy_jadwal_id' => null,
                            'segment_number' => $blockIndex + 1,
                            'duration_jp' => $placement['duration_jp'],
                            'room_name_snapshot' => $placement['room_name'],
                            'is_locked' => isset($fixedUnitIds[$unitId]),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }

            $run = DB::transaction(function () use ($scope, $term, $sourceRun, $createdBy, $score, $diagnostics, &$entryRows): ScheduleRun {
                $lockedTerm = $this->termGuard->lockForMutation($term);
                if (! $lockedTerm->is_aktif) {
                    throw ValidationException::withMessages([
                        'tahun_ajaran_id' => 'Generate jadwal hanya tersedia untuk tahun ajaran dan semester yang aktif.',
                    ]);
                }

                if ($sourceRun !== null) {
                    $lockedSourceRun = ScheduleRun::query()
                        ->whereKey($sourceRun->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($lockedSourceRun->status !== 'draft') {
                        throw ValidationException::withMessages([
                            'schedule_run' => 'Generate ulang hanya dapat memakai draft yang masih aktif.',
                        ]);
                    }
                    if (
                        (int) $lockedSourceRun->academic_year_id !== $scope['academic_year_id']
                        || $lockedSourceRun->semester !== $scope['semester']
                    ) {
                        throw ValidationException::withMessages([
                            'schedule_run' => 'Draft sumber tidak cocok dengan semester yang dipilih.',
                        ]);
                    }
                }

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

                if ($entryRows !== []) {
                    foreach ($entryRows as &$entryRow) {
                        $entryRow['schedule_run_id'] = $run->id;
                    }
                    unset($entryRow);
                    ScheduleEntry::query()->insert($entryRows);
                }

                return $run->loadCount('entries');
            });

            return $run;
        };

        return $generateInMemory();
    }

    /**
     * @return array<string, mixed>
     */
    public function solverSnapshot(TahunAjaran $term): array
    {
        $freshTerm = TahunAjaran::query()->findOrFail($term->id);
        $this->assertSolverTermScope($term, $freshTerm);

        if (! $freshTerm->is_aktif) {
            throw ValidationException::withMessages([
                'tahun_ajaran_id' => 'Generate jadwal hanya tersedia untuk tahun ajaran dan semester yang aktif.',
            ]);
        }

        return $this->solverProblem($freshTerm)['snapshot'];
    }

    /**
     * @param  array<int, array{unit_id: string, block_index: int, start_period_id: int, room_name: string|null}>  $placements
     * @param  array<string, mixed>  $solver
     */
    public function createSolverDraft(
        TahunAjaran $term,
        int $createdBy,
        array $placements,
        array $solver,
    ): ScheduleRun {
        return DB::transaction(function () use ($term, $createdBy, $placements, $solver): ScheduleRun {
            $lockedTerm = $this->termGuard->lockForMutation($term);
            $this->assertSolverTermScope($term, $lockedTerm);

            if (! $lockedTerm->is_aktif) {
                throw ValidationException::withMessages([
                    'tahun_ajaran_id' => 'Generate jadwal hanya tersedia untuk tahun ajaran dan semester yang aktif.',
                ]);
            }

            $problem = $this->solverProblem($lockedTerm);
            $units = $problem['units'];
            $placementMap = [];

            foreach ($placements as $placement) {
                $unitId = (string) $placement['unit_id'];
                $blockIndex = (int) $placement['block_index'];

                if (
                    ! isset($units[$unitId])
                    || ! array_key_exists($blockIndex, $units[$unitId]['blocks'])
                    || isset($placementMap[$unitId][$blockIndex])
                ) {
                    throw ValidationException::withMessages([
                        'placements' => 'Hasil solver berisi blok yang tidak dikenal atau duplikat.',
                    ]);
                }

                $placementMap[$unitId][$blockIndex] = $placement;
            }

            $expectedBlockCount = collect($units)->sum(
                fn (array $unit): int => count($unit['blocks']),
            );

            if ($expectedBlockCount === 0 || count($placements) !== $expectedBlockCount) {
                throw ValidationException::withMessages([
                    'placements' => 'Solver harus menempatkan seluruh blok jadwal secara utuh.',
                ]);
            }

            $occupancy = [];
            $assignments = [];
            $entries = [];
            $placedJp = 0;
            $placedBlocks = 0;
            $scope = $problem['scope'];
            $now = now();

            foreach ($units as $unitId => $unit) {
                $placedJpForUnit = 0;

                foreach ($unit['blocks'] as $blockIndex => $duration) {
                    $submittedPlacement = $placementMap[$unitId][$blockIndex] ?? null;

                    if ($submittedPlacement === null) {
                        throw ValidationException::withMessages([
                            'placements' => 'Solver belum menempatkan seluruh blok jadwal.',
                        ]);
                    }

                    $candidate = collect($problem['domains'][$unitId][$blockIndex] ?? [])
                        ->first(fn (array $domain): bool => (
                            (int) $domain['start_period_id'] === (int) $submittedPlacement['start_period_id']
                            && $this->roomKey($domain['room_name'] ?? null)
                                === $this->roomKey($submittedPlacement['room_name'] ?? null)
                        ));

                    if ($candidate === null) {
                        throw ValidationException::withMessages([
                            'placements' => 'Penempatan solver tidak lagi sesuai dengan slot, ruang, atau batasan jadwal terbaru.',
                        ]);
                    }

                    $validation = $this->canPlace(
                        $unit,
                        $candidate,
                        $occupancy,
                        $placedJpForUnit,
                        (int) $blockIndex,
                    );

                    if (! $validation['allowed']) {
                        throw ValidationException::withMessages([
                            'placements' => 'Penempatan solver berbenturan dengan guru, kelas, ruang, atau aturan slot.',
                        ]);
                    }

                    $assignments[$unitId][$blockIndex] = $candidate;
                    $this->applyPlacement($unit, $candidate, $occupancy);
                    $placedJpForUnit += (int) $candidate['duration_jp'];
                    $placedJp += (int) $candidate['duration_jp'] * count($unit['members']);
                    $placedBlocks += count($unit['members']);

                    foreach ($unit['members'] as $member) {
                        $entries[] = [
                            ...$scope,
                            'timetable_lesson_id' => $member['id'],
                            'timetable_period_id' => $candidate['start_period_id'],
                            'room_group_id' => $candidate['room_group_id'],
                            'legacy_jadwal_id' => null,
                            'segment_number' => $blockIndex + 1,
                            'duration_jp' => $candidate['duration_jp'],
                            'room_name_snapshot' => $candidate['room_name'],
                            'is_locked' => false,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            $penalties = [];
            foreach ([
                'same_lesson_card_day',
                'class_subject_daily_jp',
                'class_teacher_daily_jp',
                'distribution_balance',
                'avoid_slots',
                'cross_breaks',
            ] as $penaltyName) {
                $penalties[$penaltyName] = max(0, (int) ($solver['penalties'][$penaltyName] ?? 0));
            }

            $score = max(0, (int) round((float) ($solver['objective_value'] ?? 0)));
            $totalJp = (int) $problem['lessons']->sum('jp_per_week');
            $diagnostics = [
                'solver' => 'ortools-cp-sat-local',
                'termination' => $solver['status'],
                'duration_ms' => (int) round((float) $solver['wall_time_seconds'] * 1000),
                'limits' => [
                    'max_seconds' => (float) ($solver['max_seconds'] ?? 30),
                ],
                'attempts' => 1,
                'iterations' => 0,
                'teacher_days_off' => [],
                'summary' => [
                    'total_cards' => $problem['lessons']->count(),
                    'placed_cards' => $problem['lessons']->count(),
                    'unplaced_cards' => 0,
                    'total_jp' => $totalJp,
                    'placed_jp' => $placedJp,
                    'unplaced_jp' => 0,
                    'teacher_conflicts' => 0,
                    'placed_blocks' => $placedBlocks,
                    'penalty_score' => $score,
                    'score_direction' => 'lower_is_better',
                    'penalties' => $penalties,
                ],
                'verification' => [
                    'total_jp_filled' => $placedJp,
                    'teacher_conflicts' => 0,
                    'unplaced_count' => 0,
                ],
                'unplaced_cards' => [],
                'controlled_split_patterns' => [],
                'soft_warnings' => $this->schedulingWarnings(
                    $assignments,
                    $units,
                    $problem['periods'],
                ),
            ];
            $version = ((int) ScheduleRun::query()
                ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
                ->lockForUpdate()
                ->max('version')) + 1;
            $run = ScheduleRun::query()->create([
                ...$scope,
                'version' => $version,
                'status' => 'draft',
                'score' => $score,
                'diagnostics' => $diagnostics,
                'created_by' => $createdBy,
            ]);

            if ($entries !== []) {
                foreach ($entries as &$entry) {
                    $entry['schedule_run_id'] = $run->id;
                }
                unset($entry);
                ScheduleEntry::query()->insert($entries);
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
        $unitData = $this->buildUnits(
            $lessons,
            $run->diagnostics['controlled_split_patterns'] ?? [],
        );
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
        $deadline = hrtime(true) + (max(1, min(self::MAX_SECONDS, $maxSeconds)) * 1_000_000_000);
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
        $controlledSplitPatterns = $run->diagnostics['controlled_split_patterns'] ?? [];
        $unitData = $this->buildUnits($lessons, $controlledSplitPatterns);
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

        $initialAssignments = $assignments;
        $placedBefore = count($this->fullyPlacedLessonIds($initialAssignments, $units));
        $fillState = [
            'deadline' => $deadline,
            'timed_out' => false,
        ];
        $fillResult = $this->fillRemainingBlocks(
            $assignments,
            $units,
            $domains,
            $periodsByDay,
            $constraints,
            $domainReasons,
            $controlledSplitPatterns,
            $lockedUnitIds,
            $fillState,
        );
        $assignments = $fillResult['assignments'];
        $units = $fillResult['units'];
        $domains = $fillResult['domains'];
        $domainReasons = $fillResult['reasons'];
        $controlledSplitPatterns = $fillResult['patterns'];
        $unitData['units'] = $units;

        $placedBlocksNow = 0;
        foreach ($assignments as $unitId => $plan) {
            foreach ($plan as $blockIndex => $placement) {
                if (! isset($initialAssignments[$unitId][$blockIndex])) {
                    $this->persistUnitEntries($run, $units[$unitId], [$blockIndex => $placement], $scope);
                    $placedBlocksNow += count($units[$unitId]['members']);
                }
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
        $placedLessonIds = $this->fullyPlacedLessonIds($assignments, $units);
        $placedBlocks = 0;
        $placedJp = 0;
        foreach ($assignments as $unitId => $plan) {
            $placedBlocks += count($plan) * count($units[$unitId]['members']);
            $placedJp += array_sum(array_column($plan, 'duration_jp'))
                * count($units[$unitId]['members']);
        }
        $improved = max(0, count($placedLessonIds) - $placedBefore);
        $diagnostics = $run->diagnostics ?? [];
        $diagnostics['summary'] = [
            ...($diagnostics['summary'] ?? []),
            'placed_cards' => count($placedLessonIds),
            'unplaced_cards' => count($unplacedCards),
            'placed_blocks' => $placedBlocks,
            'placed_jp' => $placedJp,
            'unplaced_jp' => max(0, (int) ($diagnostics['summary']['total_jp'] ?? $placedJp) - $placedJp),
        ];
        $diagnostics['unplaced_cards'] = $unplacedCards;
        $diagnostics['controlled_split_patterns'] = $controlledSplitPatterns;
        $diagnostics['verification'] = [
            ...($diagnostics['verification'] ?? []),
            'total_jp_filled' => $placedJp,
            'unplaced_count' => count($unplacedCards),
        ];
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
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @param  array<string, array<string, array<int, true>>>  $constraints
     * @param  array<string, array<int, string>>  $reasons
     * @param  array<string, array<int, int>>  $patterns
     * @param  array<string, true>  $fixedUnitIds
     * @param  array<string, mixed>  $state
     * @return array{
     *     assignments: array<string, array<int, array<string, mixed>>>,
     *     units: array<string, array<string, mixed>>,
     *     domains: array<string, array<int, array<int, array<string, mixed>>>>,
     *     reasons: array<string, array<int, string>>,
     *     patterns: array<string, array<int, int>>
     * }
     */
    private function fillRemainingBlocks(
        array $assignments,
        array $units,
        array $domains,
        array $periodsByDay,
        array $constraints,
        array $reasons,
        array $patterns,
        array $fixedUnitIds,
        array &$state,
    ): array {
        $metrics = $this->unitPriorityMetrics($units, $domains, $constraints);
        $orderedUnitIds = $this->prioritizeUnits(array_keys($units), $metrics);
        $prioritizeCandidates = function (
            array $candidates,
            string $unitId,
            array $currentAssignments,
            array $currentUnits,
        ): array {
            $unitSubjectKeys = [];
            foreach ($currentUnits[$unitId]['members'] as $member) {
                $unitSubjectKeys[$member['class_id'].'|'.$member['subject_key']] = true;
            }

            $dailySubjectJp = [];
            foreach ($currentAssignments as $assignedUnitId => $plan) {
                $assignedSubjectKeys = [];
                foreach ($currentUnits[$assignedUnitId]['members'] as $member) {
                    $subjectKey = $member['class_id'].'|'.$member['subject_key'];
                    if (isset($unitSubjectKeys[$subjectKey])) {
                        $assignedSubjectKeys[$subjectKey] = true;
                    }
                }

                foreach ($plan as $placement) {
                    if (! isset($placement['day'])) {
                        continue;
                    }

                    foreach (array_keys($assignedSubjectKeys) as $subjectKey) {
                        $dailySubjectJp[$subjectKey][$placement['day']] =
                            ($dailySubjectJp[$subjectKey][$placement['day']] ?? 0)
                            + (int) $placement['duration_jp'];
                    }
                }
            }

            $unitDays = [];
            foreach ($currentAssignments[$unitId] ?? [] as $placement) {
                if (isset($placement['day'])) {
                    $unitDays[$placement['day']] = true;
                }
            }

            $rankedCandidates = [];
            foreach ($candidates as $index => $candidate) {
                $candidateDay = $candidate['day'] ?? null;
                $alreadyScheduled = $candidateDay !== null && isset($unitDays[$candidateDay]);
                $reachesDailyLimit = false;
                foreach (array_keys($unitSubjectKeys) as $subjectKey) {
                    $dailyJp = $candidateDay === null
                        ? 0
                        : (int) ($dailySubjectJp[$subjectKey][$candidateDay] ?? 0);
                    $alreadyScheduled = $alreadyScheduled || $dailyJp > 0;
                    $reachesDailyLimit = $reachesDailyLimit
                        || $dailyJp + (int) $candidate['duration_jp'] >= 5;
                }

                $rankedCandidates[] = [
                    'candidate' => $candidate,
                    'priority' => [
                        $reachesDailyLimit ? 1 : 0,
                        $alreadyScheduled ? 1 : 0,
                        $index,
                    ],
                ];
            }

            usort(
                $rankedCandidates,
                fn (array $left, array $right): int => $left['priority'] <=> $right['priority'],
            );

            return array_column($rankedCandidates, 'candidate');
        };

        foreach ($orderedUnitIds as $unitId) {
            if (isset($fixedUnitIds[$unitId]) || hrtime(true) >= $state['deadline']) {
                continue;
            }

            foreach (array_keys($units[$unitId]['blocks']) as $blockIndex) {
                if (isset($assignments[$unitId][$blockIndex]) || hrtime(true) >= $state['deadline']) {
                    continue;
                }

                $occupancy = $this->occupancyFor($assignments, $units);
                $placedJp = array_sum(array_column($assignments[$unitId] ?? [], 'duration_jp'));
                $candidates = $prioritizeCandidates(
                    $domains[$unitId][$blockIndex] ?? [],
                    $unitId,
                    $assignments,
                    $units,
                );
                foreach ($candidates as $candidate) {
                    if (hrtime(true) >= $state['deadline']) {
                        break;
                    }

                    if (! $this->canPlace($units[$unitId], $candidate, $occupancy, $placedJp, $blockIndex)['allowed']) {
                        continue;
                    }

                    $this->applyPlacement($units[$unitId], $candidate, $occupancy);
                    $assignments[$unitId][$blockIndex] = $candidate;

                    break;
                }
            }

        }

        return [
            'assignments' => $assignments,
            'units' => $units,
            'domains' => $domains,
            'reasons' => $reasons,
            'patterns' => $patterns,
        ];
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @return array<int, int>
     */
    private function fullyPlacedLessonIds(array $assignments, array $units): array
    {
        $lessonIds = [];
        foreach ($units as $unitId => $unit) {
            if (count(array_intersect_key($assignments[$unitId] ?? [], $unit['blocks'])) !== count($unit['blocks'])) {
                continue;
            }

            array_push($lessonIds, ...array_column($unit['members'], 'id'));
        }

        return array_values(array_unique($lessonIds));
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
        $lessons = $this->lessonsForTouchedUnits($scope, [$lesson]);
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

        $unitLessonIds = array_column($unit['members'], 'id');
        $collisionPeriodIds = $this->potentiallyOverlappingPeriodIds([$candidate], $periodsByDay);
        $entries = $run->entries()
            ->where(function ($query) use ($unitLessonIds, $collisionPeriodIds): void {
                $query->whereIn('timetable_lesson_id', $unitLessonIds)
                    ->orWhereIn('timetable_period_id', $collisionPeriodIds);
            })
            ->with([
                'timetableLesson.kelas:id,nama_kelas',
                'timetableLesson.guru:id,nama_lengkap',
                'timetableLesson.mataPelajaran:id,nama_mapel',
                'timetableLesson.mapelPesantren:id,nama_mapel',
                'timetablePeriod',
            ])
            ->lockForUpdate()
            ->get();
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

        $newEntryCount = 0;
        $newJpCount = 0;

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
                $newEntryCount++;
                $newJpCount += (int) $candidate['duration_jp'];
            }
        }

        $diagnostics = $run->diagnostics ?? [];
        $summary = $diagnostics['summary'] ?? [];
        $reportsByLesson = collect($diagnostics['unplaced_cards'] ?? [])
            ->keyBy(fn (array $report): int => (int) ($report['timetable_lesson_id'] ?? $report['id'] ?? 0));
        $resolvedCardIds = [];

        foreach ($unit['members'] as $member) {
            $lessonId = (int) $member['id'];
            $report = $reportsByLesson->get($lessonId);
            if ($report === null) {
                continue;
            }

            $presentSegments = $entries
                ->where('timetable_lesson_id', $lessonId)
                ->pluck('segment_number')
                ->map(fn (int $number): int => $number)
                ->push($segmentNumber)
                ->unique()
                ->values()
                ->all();
            $missingSegments = array_values(array_diff(
                range(1, count($unit['blocks'])),
                $presentSegments,
            ));

            if ($missingSegments === []) {
                $reportsByLesson->forget($lessonId);
                $resolvedCardIds[] = $lessonId;

                continue;
            }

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
                        'duration_jp' => $unit['blocks'][$number - 1],
                        'reason' => $report['reason'] ?? 'resource_conflict',
                    ]);
            }

            $report['blocks'] = $blockReports->all();
            $report['reason'] = $report['blocks'][0]['reason'] ?? $report['reason'];
            $reportsByLesson->put($lessonId, $report);
        }

        $summary['placed_cards'] = (int) ($summary['placed_cards'] ?? 0) + count($resolvedCardIds);
        $summary['unplaced_cards'] = $reportsByLesson->count();
        $summary['placed_blocks'] = (int) ($summary['placed_blocks'] ?? 0) + $newEntryCount;
        $summary['placed_jp'] = (int) ($summary['placed_jp'] ?? 0) + $newJpCount;
        $summary['unplaced_jp'] = max(0, (int) ($summary['unplaced_jp'] ?? 0) - $newJpCount);
        $diagnostics['summary'] = $summary;
        $diagnostics['unplaced_cards'] = $reportsByLesson->values()->all();
        $diagnostics['schedule_metrics_stale'] = true;
        $run->update(['diagnostics' => $diagnostics]);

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
    public function swapDraftBlocks(
        ScheduleRun $run,
        TimetableLesson $firstLesson,
        int $firstSegment,
        TimetablePeriod $targetPeriod,
        TimetableLesson $secondLesson,
        int $secondSegment,
    ): ScheduleRun {
        if ($run->status !== 'draft' || $firstLesson->is($secondLesson) && $firstSegment === $secondSegment) {
            throw ValidationException::withMessages([
                'schedule_run' => 'Pilih dua blok draft yang berbeda untuk ditukar.',
            ]);
        }

        $scope = [
            'academic_year_id' => (int) $run->academic_year_id,
            'semester' => (string) $run->semester,
        ];
        $lessons = $this->lessonsForTouchedUnits($scope, [$firstLesson, $secondLesson]);
        $unitData = $this->buildUnits($lessons);
        $units = $unitData['units'];
        $unitIdByLessonId = [];
        foreach ($units as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $unitIdByLessonId[(int) $member['id']] = $unitId;
            }
        }
        $firstUnitId = $unitIdByLessonId[(int) $firstLesson->id] ?? null;
        $secondUnitId = $unitIdByLessonId[(int) $secondLesson->id] ?? null;
        $firstBlockIndex = $firstSegment - 1;
        $secondBlockIndex = $secondSegment - 1;

        if (
            $firstUnitId === null
            || $secondUnitId === null
            || ! array_key_exists($firstBlockIndex, $units[$firstUnitId]['blocks'] ?? [])
            || ! array_key_exists($secondBlockIndex, $units[$secondUnitId]['blocks'] ?? [])
        ) {
            throw ValidationException::withMessages([
                'segment_number' => 'Pola blok tidak cocok dengan data lesson card.',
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
        [$domains] = $this->buildDomains($units, $periodsByDay, $constraints, $domainState);
        $unitLessonIds = array_values(array_unique([
            ...array_map('intval', array_column($units[$firstUnitId]['members'], 'id')),
            ...array_map('intval', array_column($units[$secondUnitId]['members'], 'id')),
        ]));
        $entries = $run->entries()
            ->whereIn('timetable_lesson_id', $unitLessonIds)
            ->with([
                'timetableLesson',
                'timetablePeriod',
                'timetableLesson.kelas:id,nama_kelas',
                'timetableLesson.guru:id,nama_lengkap',
                'timetableLesson.mataPelajaran:id,nama_mapel',
                'timetableLesson.mapelPesantren:id,nama_mapel',
            ])
            ->lockForUpdate()
            ->get();
        $firstMemberIds = array_map('intval', array_column($units[$firstUnitId]['members'], 'id'));
        $secondMemberIds = array_map('intval', array_column($units[$secondUnitId]['members'], 'id'));
        $firstEntries = $entries->filter(fn (ScheduleEntry $entry): bool => (
            in_array((int) $entry->timetable_lesson_id, $firstMemberIds, true)
            && (int) $entry->segment_number === $firstSegment
        ));
        $secondEntries = $entries->filter(fn (ScheduleEntry $entry): bool => (
            in_array((int) $entry->timetable_lesson_id, $secondMemberIds, true)
            && (int) $entry->segment_number === $secondSegment
        ));

        if (
            $firstEntries->count() !== count($firstMemberIds)
            || $secondEntries->count() !== count($secondMemberIds)
            || $firstEntries->contains(fn (ScheduleEntry $entry): bool => (bool) $entry->is_locked)
            || $secondEntries->contains(fn (ScheduleEntry $entry): bool => (bool) $entry->is_locked)
        ) {
            throw ValidationException::withMessages([
                'schedule_run' => 'Kedua blok harus sudah terpasang lengkap dan tidak terkunci untuk ditukar.',
            ]);
        }

        $firstReference = $firstEntries->first();
        $secondReference = $secondEntries->first();
        if ((int) $secondReference->timetable_period_id !== (int) $targetPeriod->id) {
            throw ValidationException::withMessages([
                'timetable_period_id' => 'Slot tujuan harus sesuai dengan blok yang akan ditukar.',
            ]);
        }

        $firstCandidate = $this->swapCandidate(
            $domains[$firstUnitId][$firstBlockIndex] ?? [],
            (int) $secondReference->timetable_period_id,
            $secondReference->room_name_snapshot,
        );
        $secondCandidate = $this->swapCandidate(
            $domains[$secondUnitId][$secondBlockIndex] ?? [],
            (int) $firstReference->timetable_period_id,
            $firstReference->room_name_snapshot,
        );

        if ($firstCandidate === null || $secondCandidate === null) {
            throw ValidationException::withMessages([
                'timetable_period_id' => 'Kedua blok tidak memiliki ruang dan slot yang cocok untuk ditukar.',
            ]);
        }

        $collisionPeriodIds = $this->potentiallyOverlappingPeriodIds(
            [$firstCandidate, $secondCandidate],
            $periodsByDay,
        );
        $entries = $entries->merge($run->entries()
            ->whereIn('timetable_period_id', $collisionPeriodIds)
            ->with([
                'timetableLesson',
                'timetablePeriod',
                'timetableLesson.kelas:id,nama_kelas',
                'timetableLesson.guru:id,nama_lengkap',
                'timetableLesson.mataPelajaran:id,nama_mapel',
                'timetableLesson.mapelPesantren:id,nama_mapel',
            ])
            ->lockForUpdate()
            ->get())
            ->unique('id')
            ->values();

        $excludedBlocks = [
            $firstUnitId.':'.$firstBlockIndex => true,
            $secondUnitId.':'.$secondBlockIndex => true,
        ];
        $assignments = [];
        $occupancy = [];
        $processed = [];
        foreach ($entries as $entry) {
            $entryLesson = $entry->timetableLesson;
            if ($entryLesson === null) {
                continue;
            }

            $entryUnitId = $unitIdByLessonId[(int) $entryLesson->id] ?? 'lesson:'.$entryLesson->id;
            $entryBlockIndex = (int) $entry->segment_number - 1;
            $blockKey = $entryUnitId.':'.$entryBlockIndex;
            if (isset($excludedBlocks[$blockKey]) || isset($processed[$blockKey])) {
                continue;
            }
            $entryUnit = $units[$entryUnitId] ?? $this->unitForLesson($entryLesson);
            $placement = $this->candidateFromEntry($entry, $entryUnit, $periodsByDay, $constraints);
            if ($placement === null) {
                continue;
            }

            $processed[$blockKey] = true;
            $this->applyPlacement($entryUnit, $placement, $occupancy);
            if (isset($units[$entryUnitId])) {
                $assignments[$entryUnitId][$entryBlockIndex] = $placement;
            }
        }

        $firstPlacedJp = array_sum(array_map(
            fn (array $placement): int => (int) $placement['duration_jp'],
            $assignments[$firstUnitId] ?? [],
        ));
        $firstCheck = $this->canPlace(
            $units[$firstUnitId],
            $firstCandidate,
            $occupancy,
            $firstPlacedJp,
            $firstBlockIndex,
        );
        if (! $firstCheck['allowed']) {
            throw ValidationException::withMessages([
                'timetable_period_id' => $this->unplacedReasonMessage($firstCheck['violations'][0]),
            ]);
        }
        $this->applyPlacement($units[$firstUnitId], $firstCandidate, $occupancy);
        $assignments[$firstUnitId][$firstBlockIndex] = $firstCandidate;

        $secondPlacedJp = array_sum(array_map(
            fn (array $placement): int => (int) $placement['duration_jp'],
            $assignments[$secondUnitId] ?? [],
        ));
        $secondCheck = $this->canPlace(
            $units[$secondUnitId],
            $secondCandidate,
            $occupancy,
            $secondPlacedJp,
            $secondBlockIndex,
        );
        if (! $secondCheck['allowed']) {
            throw ValidationException::withMessages([
                'timetable_period_id' => $this->unplacedReasonMessage($secondCheck['violations'][0]),
            ]);
        }
        $this->applyPlacement($units[$secondUnitId], $secondCandidate, $occupancy);
        $assignments[$secondUnitId][$secondBlockIndex] = $secondCandidate;

        foreach ([
            [$firstEntries, $firstCandidate],
            [$secondEntries, $secondCandidate],
        ] as [$blockEntries, $candidate]) {
            foreach ($blockEntries as $entry) {
                $entry->update([
                    'timetable_period_id' => $candidate['start_period_id'],
                    'room_group_id' => $candidate['room_group_id'],
                    'room_name_snapshot' => $candidate['room_name'],
                ]);
            }
        }

        $diagnostics = $run->diagnostics ?? [];
        $diagnostics['schedule_metrics_stale'] = true;
        $run->update(['diagnostics' => $diagnostics]);

        return $run->loadCount('entries');
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array<string, mixed>|null
     */
    private function swapCandidate(array $candidates, int $periodId, ?string $roomName): ?array
    {
        return collect($candidates)->first(fn (array $candidate): bool => (
            (int) $candidate['start_period_id'] === $periodId
            && ($candidate['room_name'] ?? null) === $roomName
        )) ?? collect($candidates)->first(fn (array $candidate): bool => (
            (int) $candidate['start_period_id'] === $periodId
        ));
    }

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
        $unitData = $this->buildUnits(
            $lessons,
            $run->diagnostics['controlled_split_patterns'] ?? [],
        );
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
     * @return array<string, mixed>
     */
    private function solverProblem(TahunAjaran $term): array
    {
        $scope = [
            'academic_year_id' => (int) $term->academic_year_id,
            'semester' => (string) $term->semester,
        ];
        $periods = TimetablePeriod::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->orderByRaw("CASE day_of_week WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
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
            ->get();
        $this->assertWeeklyCapacity($lessons, $periods);
        $constraints = $this->constraintIndex(
            TimetableConstraint::query()
                ->where($scope)
                ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type']),
        );
        $periodsByDay = $this->periodsByDay($periods);
        $unitData = $this->buildUnits($lessons);
        $this->assertTeacherWeeklyCapacity($unitData['units'], $periods, $constraints);
        $state = [
            'deadline' => hrtime(true) + 60_000_000_000,
            'timed_out' => false,
        ];
        [$domains, $domainReasons] = $this->buildDomains(
            $unitData['units'],
            $periodsByDay,
            $constraints,
            $state,
        );

        if ($state['timed_out']) {
            throw ValidationException::withMessages([
                'solver_snapshot' => 'Pembuatan snapshot jadwal melewati batas waktu. Coba lagi.',
            ]);
        }

        $periodData = $periods->map(fn (TimetablePeriod $period): array => [
            'id' => (int) $period->id,
            'day_of_week' => (string) $period->day_of_week,
            'slot_order' => (int) $period->slot_order,
            'period_number' => (int) ($period->period_number ?? $period->slot_order),
            'start_time' => substr((string) $period->start_time, 0, 5),
            'end_time' => substr((string) $period->end_time, 0, 5),
            'slot_type' => (string) $period->slot_type,
            'period_type' => (string) $period->period_type,
            'is_active' => (bool) $period->is_active,
        ])->values()->all();
        $constraintData = [];

        foreach ($constraints as $entityType => $entities) {
            foreach ($entities as $entityId => $types) {
                foreach ($types as $constraintType => $periodIds) {
                    $constraintData[] = [
                        'entity_type' => (string) $entityType,
                        'entity_id' => (int) $entityId,
                        'constraint_type' => (string) $constraintType,
                        'period_ids' => array_map('intval', array_keys($periodIds)),
                    ];
                }
            }
        }

        $publicUnits = [];
        $memberByLessonId = [];
        $lessonBlocksById = [];
        $roomNames = [];

        foreach ($unitData['units'] as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $memberByLessonId[$member['id']] = $member;
                $lessonBlocksById[$member['id']] = $unit['blocks'];
            }

            foreach ($unit['room_names'] as $roomName) {
                if (is_string($roomName) && trim($roomName) !== '') {
                    $roomNames[Str::lower(trim($roomName))] = trim($roomName);
                }
            }

            $publicBlocks = [];
            foreach ($unit['blocks'] as $blockIndex => $duration) {
                $candidates = array_map(
                    fn (array $candidate, int $candidateIndex): array => [
                        ...$candidate,
                        'candidate_index' => $candidateIndex,
                    ],
                    $domains[$unitId][$blockIndex] ?? [],
                    array_keys($domains[$unitId][$blockIndex] ?? []),
                );
                $publicBlocks[] = [
                    'block_index' => (int) $blockIndex,
                    'duration_jp' => (int) $duration,
                    'candidates' => $candidates,
                    'domain_failure' => $domainReasons[$unitId][$blockIndex] ?? null,
                ];
            }

            $publicUnits[] = [
                'unit_id' => (string) $unitId,
                'members' => $unit['members'],
                'room_group_id' => $unit['room_group_id'],
                'blocks' => $publicBlocks,
            ];
        }

        $unplacedByLessonId = collect($unitData['unplaced'])->keyBy('id');
        $lessonCards = $lessons->map(function (TimetableLesson $lesson) use (
            $memberByLessonId,
            $lessonBlocksById,
            $unplacedByLessonId,
        ): array {
            $member = $memberByLessonId[$lesson->id] ?? null;
            $unplaced = $unplacedByLessonId->get($lesson->id);

            return [
                'id' => (int) $lesson->id,
                'teacher_id' => (int) $lesson->guru_id,
                'teacher_name' => $lesson->guru?->nama_lengkap,
                'class_id' => (int) $lesson->kelas_id,
                'class_name' => $lesson->kelas?->nama_kelas,
                'subject_key' => $member['subject_key'] ?? $this->subjectKeyFor($lesson),
                'subject_name' => $member['subject_name']
                    ?? $lesson->mataPelajaran?->nama_mapel
                    ?? $lesson->mapelPesantren?->nama_mapel,
                'weekly_jp' => (int) $lesson->jp_per_week,
                'blocks' => $lessonBlocksById[$lesson->id] ?? [],
                'required_room_group_id' => $lesson->required_room_group_id === null
                    ? null
                    : (int) $lesson->required_room_group_id,
                'unplaced_reason' => $unplaced['reason'] ?? null,
            ];
        })->values()->all();
        $unplacedCards = collect($unitData['unplaced'])
            ->map(fn (array $card): array => [
                'timetable_lesson_id' => (int) $card['id'],
                'class_name' => $card['class_name'],
                'teacher_name' => $card['teacher_name'],
                'subject_name' => $card['subject_name'],
                'reason' => $card['reason'],
                'message' => $this->unplacedReasonMessage($card['reason']),
            ])
            ->values()
            ->all();
        $classes = collect($lessonCards)
            ->map(fn (array $card): array => [
                'id' => $card['class_id'],
                'name' => $card['class_name'],
            ])
            ->unique('id')
            ->values()
            ->all();
        $teachers = collect($lessonCards)
            ->map(fn (array $card): array => [
                'id' => $card['teacher_id'],
                'name' => $card['teacher_name'],
            ])
            ->unique('id')
            ->values()
            ->all();
        $subjects = collect($lessonCards)
            ->map(fn (array $card): array => [
                'key' => $card['subject_key'],
                'name' => $card['subject_name'],
            ])
            ->unique('key')
            ->values()
            ->all();
        $snapshot = [
            'schema_version' => 1,
            'term' => [
                'tahun_ajaran_id' => (int) $term->id,
                ...$scope,
            ],
            'classes' => $classes,
            'teachers' => $teachers,
            'subjects' => $subjects,
            'rooms' => array_values($roomNames),
            'lesson_cards' => $lessonCards,
            'units' => $publicUnits,
            'periods' => $periodData,
            'active_slots' => array_values(array_filter(
                $periodData,
                fn (array $period): bool => (
                    $period['is_active']
                    && $period['slot_type'] === 'lesson'
                    && $period['period_type'] === 'lesson'
                ),
            )),
            'forbidden_slots' => array_values(array_filter(
                $constraintData,
                fn (array $constraint): bool => $constraint['constraint_type'] === 'forbidden',
            )),
            'constraints' => $constraintData,
            'ceremony' => array_values(array_filter(
                $periodData,
                fn (array $period): bool => in_array(
                    strtolower($period['period_type']),
                    ['ceremony', 'upacara', 'apel'],
                    true,
                ),
            )),
            'unplaced_cards' => $unplacedCards,
            'total_jp' => (int) $lessons->sum('jp_per_week'),
        ];

        return [
            'scope' => $scope,
            'lessons' => $lessons,
            'periods' => $periods,
            'units' => $unitData['units'],
            'domains' => $domains,
            'snapshot' => $snapshot,
        ];
    }

    private function assertSolverTermScope(TahunAjaran $requestedTerm, TahunAjaran $currentTerm): void
    {
        if (
            (int) $requestedTerm->academic_year_id !== (int) $currentTerm->academic_year_id
            || $requestedTerm->semester !== $currentTerm->semester
        ) {
            throw ValidationException::withMessages([
                'tahun_ajaran_id' => 'Tahun ajaran atau semester berubah. Muat ulang halaman lalu coba lagi.',
            ]);
        }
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
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<string, array<int, true>>>  $constraints
     */
    private function assertTeacherWeeklyCapacity(array $units, Collection $periods, array $constraints): void
    {
        $activePeriodIds = $periods
            ->filter(fn (TimetablePeriod $period): bool => (
                $period->is_active
                && $period->slot_type === 'lesson'
                && $period->period_type === 'lesson'
            ))
            ->map(fn (TimetablePeriod $period): int => (int) $period->id)
            ->all();
        $weeklyJpByTeacher = [];
        $teacherNames = [];

        foreach ($units as $unit) {
            $unitJp = (int) collect($unit['members'])->max('jp_per_week');
            foreach ($this->resourceIds($unit, 'teacher') as $teacherId) {
                $weeklyJpByTeacher[$teacherId] = ($weeklyJpByTeacher[$teacherId] ?? 0) + $unitJp;

                foreach ($unit['members'] as $member) {
                    if ((int) $member['teacher_id'] === $teacherId) {
                        $teacherNames[$teacherId] = $member['teacher_name'] ?? "Guru {$teacherId}";
                        break;
                    }
                }
            }
        }

        $overCapacity = [];
        foreach ($weeklyJpByTeacher as $teacherId => $weeklyJp) {
            $forbiddenPeriods = $constraints['teacher'][$teacherId]['forbidden'] ?? [];
            $availableSlots = count(array_filter(
                $activePeriodIds,
                fn (int $periodId): bool => ! isset($forbiddenPeriods[$periodId]),
            ));

            if ($weeklyJp > $availableSlots) {
                $overCapacity[] = sprintf(
                    '%s: %d JP mingguan, tetapi hanya %d slot aktif yang tidak diblokir.',
                    $teacherNames[$teacherId] ?? "Guru {$teacherId}",
                    $weeklyJp,
                    $availableSlots,
                );
            }
        }

        if ($overCapacity !== []) {
            throw ValidationException::withMessages([
                'timetable_lesson' => $overCapacity,
            ]);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     */
    private function assertValidBlockDomains(array $units, array $domains): void
    {
        $invalidBlocks = [];
        foreach ($units as $unitId => $unit) {
            foreach ($unit['blocks'] as $blockIndex => $duration) {
                if (! array_key_exists($blockIndex, $domains[$unitId] ?? [])) {
                    return;
                }

                if (($domains[$unitId][$blockIndex] ?? []) !== []) {
                    continue;
                }

                $members = collect($unit['members']);
                $classNames = $members->pluck('class_name')->filter()->unique()->implode(', ');
                $subjectNames = $members->pluck('subject_name')->filter()->unique()->implode(', ');
                $teacherNames = $members->pluck('teacher_name')->filter()->unique()->implode(', ');
                $invalidBlocks[] = sprintf(
                    '%s / %s / %s: blok penugasan %d JP tidak memiliki rentang slot utuh yang valid.',
                    $classNames !== '' ? $classNames : 'Kelas tidak diketahui',
                    $subjectNames !== '' ? $subjectNames : 'Mapel tidak diketahui',
                    $teacherNames !== '' ? $teacherNames : 'Guru tidak diketahui',
                    $duration,
                );
            }
        }

        if ($invalidBlocks !== []) {
            throw ValidationException::withMessages([
                'timetable_lesson' => $invalidBlocks,
            ]);
        }
    }

    /**
     * @return array{
     *     units: array<string, array<string, mixed>>,
     *     unplaced: array<int, array<string, mixed>>
     * }
     */
    private function buildUnits(EloquentCollection $lessons, array $controlledSplitPatterns = []): array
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
                'min_block' => (int) $lesson->min_block,
                'max_block' => (int) $lesson->max_block,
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
            $blocks = $blockPatterns->first() ?? [];
            $controlledBlocks = $controlledSplitPatterns[$unitId] ?? null;

            if (
                is_array($controlledBlocks)
                && $controlledBlocks !== []
                && array_sum($controlledBlocks) === (int) collect($members)->first()['jp_per_week']
                && collect($controlledBlocks)->every(
                    fn ($duration): bool => is_numeric($duration) && (int) $duration > 0,
                )
            ) {
                $blocks = array_map('intval', array_values($controlledBlocks));
            }
            $units[$unitId] = [
                'id' => $unitId,
                'members' => $members,
                'blocks' => $blocks,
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
            $pattern = $this->fallbackSplitPattern($totalJp)
                ?? $this->defaultSplitPattern($totalJp, $minBlock, $maxBlock);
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
    private function fallbackSplitPattern(int $totalJp): ?array
    {
        return match ($totalJp) {
            1 => [1],
            2 => [2],
            3 => [3],
            4 => [2, 2],
            5 => [3, 2],
            6 => [3, 3],
            7 => [3, 2, 2],
            8 => [3, 3, 2],
            9 => [3, 3, 3],
            default => null,
        };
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
        foreach ($units as $unitId => $unit) {
            foreach ($unit['blocks'] as $blockIndex => $duration) {
                $candidates = [];
                $foundWindow = false;
                $foundAllowedWindow = false;

                foreach ($periodsByDay as $day => $dayPeriods) {
                    for ($startIndex = 0; $startIndex < $dayPeriods->count(); $startIndex++) {
                        if (! $this->hasTimeRemaining($state)) {
                            break 2;
                        }

                        $spanData = $this->lessonSpanAcrossBreaks($dayPeriods, $startIndex, $duration);
                        if ($spanData === null) {
                            continue;
                        }

                        $span = $spanData['periods'];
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
                                'cross_break_penalty' => $this->crossBreakPenalty($spanData['breaks']),
                            ];
                        }
                    }
                }

                usort($candidates, fn (array $left, array $right): int => (
                    [
                        $left['avoid_count'],
                        $left['cross_break_penalty'],
                        self::DAY_ORDER[$left['day']] ?? 99,
                        $left['start_order'],
                        $left['room_name'] ?? '',
                    ]
                    <=>
                    [
                        $right['avoid_count'],
                        $right['cross_break_penalty'],
                        self::DAY_ORDER[$right['day']] ?? 99,
                        $right['start_order'],
                        $right['room_name'] ?? '',
                    ]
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
     * @param  Collection<int, TimetablePeriod>  $dayPeriods
     * @return array{periods: Collection<int, TimetablePeriod>, breaks: Collection<int, TimetablePeriod>}|null
     */
    private function lessonSpanAcrossBreaks(Collection $dayPeriods, int $startIndex, int $duration): ?array
    {
        $startPeriod = $dayPeriods->get($startIndex);
        if (! $startPeriod instanceof TimetablePeriod || ! $this->isActiveLessonPeriod($startPeriod)) {
            return null;
        }

        $lessonPeriods = collect();
        $crossedBreaks = collect();
        $previousOrder = null;

        foreach ($dayPeriods->slice($startIndex) as $period) {
            $currentOrder = (int) $period->slot_order;
            if ($previousOrder !== null && $currentOrder !== $previousOrder + 1) {
                return null;
            }

            if ($this->isActiveLessonPeriod($period)) {
                $lessonPeriods->push($period);
            } elseif ($this->isCrossableBreak($period)) {
                $crossedBreaks->push($period);
            } else {
                return null;
            }

            $previousOrder = $currentOrder;
            if ($lessonPeriods->count() === $duration) {
                return [
                    'periods' => $lessonPeriods,
                    'breaks' => $crossedBreaks,
                ];
            }
        }

        return null;
    }

    private function isActiveLessonPeriod(TimetablePeriod $period): bool
    {
        return $period->is_active
            && $period->slot_type === 'lesson'
            && $period->period_type === 'lesson';
    }

    private function isCrossableBreak(TimetablePeriod $period): bool
    {
        return $period->slot_type === 'break'
            && in_array(strtolower((string) $period->period_type), ['break', 'prayer', 'rest', 'istirahat', 'duha', 'dzuhur'], true);
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $breaks
     */
    private function crossBreakPenalty(Collection $breaks): int
    {
        return $breaks->sum(function (TimetablePeriod $period): int {
            $periodType = strtolower((string) $period->period_type);
            $startMinute = $this->minutesOfDay($period->start_time);
            $endMinute = $this->minutesOfDay($period->end_time);
            $isLongBreak = $endMinute - $startMinute > 20;
            $isDzuhur = in_array($periodType, ['dzuhur'], true)
                || ($periodType === 'prayer' && $startMinute >= 11 * 60)
                || $isLongBreak;

            return $isDzuhur ? self::DZUHUR_CROSSING_PENALTY : self::DUHA_CROSSING_PENALTY;
        });
    }

    private function minutesOfDay(mixed $time): int
    {
        $parts = explode(':', substr((string) $time, 0, 5));
        if (count($parts) !== 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return 0;
        }

        return ((int) $parts[0] * 60) + (int) $parts[1];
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

        $profileStart = hrtime(true);
        $unitId = $this->selectMostConstrainedUnit($remaining, $units, $domains, $occupancy, $state);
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
        $selectedHasTeacherDayRestriction = false;
        $selectedIsSingleJpOnly = true;

        foreach ($remaining as $unitId) {
            $hasTeacherDayRestriction = $state['unit_priority_metrics'][$unitId]['teacher_day_restricted'] ?? false;
            $isSingleJpOnly = $state['unit_priority_metrics'][$unitId]['single_jp_only']
                ?? (max($units[$unitId]['blocks']) === 1);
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

            if (
                ($hasTeacherDayRestriction && ! $selectedHasTeacherDayRestriction)
                || (
                    $hasTeacherDayRestriction === $selectedHasTeacherDayRestriction
                    && (
                        (! $isSingleJpOnly && $selectedIsSingleJpOnly)
                        || (
                            $isSingleJpOnly === $selectedIsSingleJpOnly
                            && (
                                $totalJp > $longestUnit
                                || ($totalJp === $longestUnit && $domainSize < $smallestDomain)
                            )
                        )
                    )
                )
            ) {
                $selected = $unitId;
                $smallestDomain = $domainSize;
                $longestUnit = $totalJp;
                $selectedHasTeacherDayRestriction = $hasTeacherDayRestriction;
                $selectedIsSingleJpOnly = $isSingleJpOnly;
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
        $remainingBlocksForSearch = array_keys($unit['blocks']);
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

        $dayPeriods = collect($periodsByDay[$startPeriod->day_of_week] ?? []);
        $startIndex = $dayPeriods->search(
            fn (TimetablePeriod $period): bool => (int) $period->id === (int) $startPeriod->id,
        );
        $spanData = $startIndex === false
            ? null
            : $this->lessonSpanAcrossBreaks($dayPeriods, $startIndex, (int) $entry->duration_jp);
        $span = $spanData['periods'] ?? collect([$startPeriod]);

        if ($span->isEmpty()) {
            return null;
        }

        $periodIds = $span->map(fn (TimetablePeriod $period): int => (int) $period->id)->all();
        $avoidCount = 0;
        $constraintsPermitted = $this->constraintsPermit($unit, $periodIds, $constraints, $avoidCount);
        $validSlot = $spanData !== null;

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
            'cross_break_penalty' => $spanData === null ? 0 : $this->crossBreakPenalty($spanData['breaks']),
        ];
    }

    /**
     * @param  array<string, mixed>  $scope
     * @param  array<int, TimetableLesson>  $touchedLessons
     * @return EloquentCollection<int, TimetableLesson>
     */
    private function lessonsForTouchedUnits(array $scope, array $touchedLessons): EloquentCollection
    {
        $lessonIds = collect($touchedLessons)
            ->map(fn (TimetableLesson $lesson): int => (int) $lesson->id)
            ->all();
        $jointGroupKeys = collect($touchedLessons)
            ->pluck('joint_group_key')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return TimetableLesson::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->where(function ($query) use ($lessonIds, $jointGroupKeys): void {
                $query->whereIn('id', $lessonIds);

                if ($jointGroupKeys !== []) {
                    $query->orWhereIn('joint_group_key', $jointGroupKeys);
                }
            })
            ->with([
                'guru:id,nama_lengkap',
                'kelas:id,nama_kelas',
                'mataPelajaran:id,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @param  array<string, Collection<int, TimetablePeriod>>  $periodsByDay
     * @return array<int>
     */
    private function potentiallyOverlappingPeriodIds(array $candidates, array $periodsByDay): array
    {
        $targetDays = collect($candidates)
            ->pluck('day')
            ->filter()
            ->unique()
            ->all();

        return collect($targetDays)
            ->flatMap(fn (string $day): Collection => $periodsByDay[$day] ?? collect())
            ->pluck('id')
            ->map(fn (int $id): int => $id)
            ->all();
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
                        $placement['duration_jp'] ?? null,
                        $placement['period_ids'] ?? [],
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
        $teacherWeeklyJp = [];
        $subjectDays = [];
        $subjectJpByDay = [];
        $classPeriods = [];
        $classTeacherJpByDay = [];
        $classTeacherPeriods = [];
        $cardBlocksByDay = [];
        $crossBreakPenalty = 0;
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
                $crossBreakPenalty += (int) ($candidate['cross_break_penalty'] ?? 0);
                $cardBlocksByDay[$unitId][$candidate['day']] =
                    ($cardBlocksByDay[$unitId][$candidate['day']] ?? 0) + 1;

                foreach ($this->resourceIds($units[$unitId], 'teacher') as $teacherId) {
                    $teacherDailyJp[$teacherId][$candidate['day']] =
                        ($teacherDailyJp[$teacherId][$candidate['day']] ?? 0) + $candidate['duration_jp'];
                    $teacherWeeklyJp[$teacherId] = max(
                        $teacherWeeklyJp[$teacherId] ?? 0,
                        (int) collect($units[$unitId]['members'])->max('jp_per_week'),
                    );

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

                foreach ($units[$unitId]['members'] as $member) {
                    $classTeacherJpByDay[$member['class_id']][$member['teacher_id']][$candidate['day']] =
                        ($classTeacherJpByDay[$member['class_id']][$member['teacher_id']][$candidate['day']] ?? 0)
                        + (int) $candidate['duration_jp'];

                    foreach ($candidate['period_ids'] as $periodId) {
                        $classTeacherPeriods[$member['teacher_id']][$member['class_id']][$candidate['day']][$periodId] = true;
                    }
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
        $isolatedGapPenalty = 0;
        $gapLimitPenalty = 0;
        $dailyJpLimitPenalty = 0;
        $teachingDaysPenalty = 0;
        $noDayOffPenalty = 0;
        $balancePenalty = 0;
        $consecutiveSubjectDaysPenalty = 0;
        $subjectDistributionPenalty = 0;
        $teacherConsecutivePenalty = 0;
        $dailyConcentrationPenalty = 0;
        $sameCardDayPenalty = 0;

        $activeDayCount = $periods
            ->filter(fn (TimetablePeriod $period): bool => (
                $period->is_active
                && $period->slot_type === 'lesson'
                && $period->period_type === 'lesson'
            ))
            ->pluck('day_of_week')
            ->unique()
            ->count();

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

                    $consecutiveCount = 0;
                    $previousOrder = null;
                    $longestConsecutive = 0;

                    foreach ($occupiedOrders as $order) {
                        $hasBreak = $previousOrder !== null
                            && collect($breakOrders[$day] ?? [])
                                ->contains(fn (int $breakOrder): bool => (
                                    $breakOrder > $previousOrder && $breakOrder < $order
                                ));
                        if ($previousOrder === null || $order !== $previousOrder + 1 || $hasBreak) {
                            $consecutiveCount = 0;
                        }
                        $consecutiveCount++;
                        $longestConsecutive = max($longestConsecutive, $consecutiveCount);
                        $previousOrder = $order;
                    }

                    $maxConsecutive = (int) ($teacherOverride['max_consecutive_teacher_jp'] ?? 4);
                    $longestClassConsecutive = 0;
                    if ($longestConsecutive >= 5) {
                        foreach ($classTeacherPeriods[$teacherId] ?? [] as $classPeriodsByDay) {
                            $classPeriodIds = $classPeriodsByDay[$day] ?? [];
                            $classOrders = collect($classPeriodIds)
                                ->keys()
                                ->map(fn (int $periodId): int => $periodOrderById[$periodId] ?? 0)
                                ->sort()
                                ->values();
                            $classConsecutiveCount = 0;
                            $classPreviousOrder = null;
                            $classLongestConsecutive = 0;

                            foreach ($classOrders as $order) {
                                $hasBreak = $classPreviousOrder !== null
                                    && collect($breakOrders[$day] ?? [])
                                        ->contains(fn (int $breakOrder): bool => (
                                            $breakOrder > $classPreviousOrder && $breakOrder < $order
                                        ));
                                if ($classPreviousOrder === null || $order !== $classPreviousOrder + 1 || $hasBreak) {
                                    $classConsecutiveCount = 0;
                                }
                                $classConsecutiveCount++;
                                $classLongestConsecutive = max($classLongestConsecutive, $classConsecutiveCount);
                                $classPreviousOrder = $order;
                            }

                            $longestClassConsecutive = max($longestClassConsecutive, $classLongestConsecutive);
                        }

                        if ($longestClassConsecutive >= 5) {
                            $teacherConsecutivePenalty += self::TEACHER_CONSECUTIVE_SAME_CLASS_PENALTY
                                + (($longestClassConsecutive - 5) * 2_500);
                        }
                    } elseif ($longestConsecutive === 4) {
                        $teacherConsecutivePenalty += 30;
                    } elseif ($longestConsecutive === 3) {
                        $teacherConsecutivePenalty += 10;
                    }
                    if (
                        $maxConsecutive < 4
                        && ($longestConsecutive < 5
                            ? $longestConsecutive > $maxConsecutive
                            : $longestClassConsecutive > $maxConsecutive)
                    ) {
                        $penaltyConsecutiveCount = $longestConsecutive < 5
                            ? $longestConsecutive
                            : $longestClassConsecutive;
                        $teacherConsecutivePenalty += ($penaltyConsecutiveCount - $maxConsecutive) * 25;
                    }
                }

                $maxJp = $teacherOverride['max_teacher_jp_per_day']
                    ?? $settings?->max_teacher_jp_per_day
                    ?? max(6, (int) ceil(
                        ($teacherWeeklyJp[$teacherId] ?? 0) / max(1, count($periodsByDay)),
                    ));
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
            if ($activeDayCount > 1 && count($loads) >= $activeDayCount) {
                $noDayOffPenalty += $productiveWeight * 10;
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
                $isolatedGapPenalty += $this->isolatedLessonGapCount(
                    $periodsByDay[$day] ?? collect(),
                    $occupiedPeriods,
                ) * self::ISOLATED_GAP_PENALTY;
            }
        }

        foreach ($subjectJpByDay as $dailyJp) {
            if (array_sum($dailyJp) >= 4 && count(array_filter($dailyJp)) < 2) {
                $subjectDistributionPenalty += $productiveWeight;
            }
        }

        foreach ($subjectJpByDay as $dailyJp) {
            foreach ($dailyJp as $jp) {
                if ($jp > 4) {
                    $dailyConcentrationPenalty += 80 + (($jp - 5) * 20);
                } elseif ($jp > 3) {
                    $dailyConcentrationPenalty += 20;
                }
            }
        }

        foreach ($classTeacherJpByDay as $teachers) {
            foreach ($teachers as $dailyLoads) {
                foreach ($dailyLoads as $jp) {
                    if ($jp >= 5) {
                        $dailyConcentrationPenalty += self::TEACHER_DAILY_SAME_CLASS_PENALTY
                            + (($jp - 5) * 1_000);
                    }
                }
            }
        }

        foreach ($cardBlocksByDay as $dailyBlocks) {
            foreach ($dailyBlocks as $blockCount) {
                if ($blockCount >= 2) {
                    $sameCardDayPenalty += 50 * ($blockCount - 1);
                }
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
            'teacher_no_day_off' => $noDayOffPenalty,
            'daily_load_balance' => $balancePenalty,
            'break_cutting' => $breakCuttingPenalty,
            'cross_breaks' => $crossBreakPenalty,
            'isolated_class_gaps' => $isolatedGapPenalty,
            'consecutive_subject_days' => $consecutiveSubjectDaysPenalty,
            'subject_distribution' => $subjectDistributionPenalty,
            'teacher_consecutive_jp' => $teacherConsecutivePenalty,
            'daily_concentration' => $dailyConcentrationPenalty,
            'same_lesson_card_day' => $sameCardDayPenalty,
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
     * @param  Collection<int, TimetablePeriod>  $dayPeriods
     * @param  array<int, true>  $occupiedPeriods
     */
    private function isolatedLessonGapCount(Collection $dayPeriods, array $occupiedPeriods): int
    {
        $orderedPeriods = $dayPeriods->values();
        $occupiedOrders = $orderedPeriods
            ->filter(fn (TimetablePeriod $period): bool => isset($occupiedPeriods[$period->id]))
            ->map(fn (TimetablePeriod $period): int => (int) $period->slot_order)
            ->values();

        if ($occupiedOrders->count() < 2) {
            return 0;
        }

        $firstOrder = $occupiedOrders->min();
        $lastOrder = $occupiedOrders->max();
        $isolatedGaps = 0;

        foreach ($orderedPeriods as $index => $period) {
            $order = (int) $period->slot_order;
            if (
                ! $this->isActiveLessonPeriod($period)
                || isset($occupiedPeriods[$period->id])
                || $order <= $firstOrder
                || $order >= $lastOrder
            ) {
                continue;
            }

            $previous = $orderedPeriods->get($index - 1);
            $next = $orderedPeriods->get($index + 1);
            $previousOccupied = $previous instanceof TimetablePeriod
                && $this->isActiveLessonPeriod($previous)
                && isset($occupiedPeriods[$previous->id]);
            $nextOccupied = $next instanceof TimetablePeriod
                && $this->isActiveLessonPeriod($next)
                && isset($occupiedPeriods[$next->id]);
            $previousIsBreak = $previous instanceof TimetablePeriod && $this->isCrossableBreak($previous);
            $nextIsBreak = $next instanceof TimetablePeriod && $this->isCrossableBreak($next);

            if (
                ($previousOccupied && $nextOccupied)
                || ($previousOccupied && $nextIsBreak)
                || ($previousIsBreak && $nextOccupied)
            ) {
                $isolatedGaps++;
            }
        }

        return $isolatedGaps;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @return array<string, int>
     */
    private function schedulingWarnings(
        array $assignments,
        array $units,
        Collection $periods,
    ): array {
        $cardDays = [];
        $teacherPeriods = [];
        $subjectJpByDay = [];
        $classTeacherJpByDay = [];
        $periodOrders = $periods->mapWithKeys(fn (TimetablePeriod $period): array => [
            (int) $period->id => (int) $period->slot_order,
        ]);
        $breakOrders = $periods
            ->filter(fn (TimetablePeriod $period): bool => (
                ! $period->is_active
                || $period->slot_type !== 'lesson'
                || $period->period_type !== 'lesson'
            ))
            ->groupBy('day_of_week')
            ->map(fn (Collection $dayPeriods): array => $dayPeriods->pluck('slot_order')
                ->map(fn ($order): int => (int) $order)
                ->all());

        foreach ($assignments as $unitId => $plan) {
            foreach ($plan as $candidate) {
                $cardDays[$unitId][$candidate['day']] =
                    ($cardDays[$unitId][$candidate['day']] ?? 0) + 1;

                foreach ($this->resourceIds($units[$unitId], 'teacher') as $teacherId) {
                    foreach ($candidate['period_ids'] as $periodId) {
                        $teacherPeriods[$teacherId][$candidate['day']][$periodId] = true;
                    }
                }

                $subjectKeys = [];
                $classTeacherKeys = [];
                foreach ($units[$unitId]['members'] as $member) {
                    $subjectKeys[$member['class_id'].'|'.$member['subject_key']] = $member;
                    $classTeacherKeys[$member['class_id'].'|'.$member['teacher_id']] = $member;
                }

                foreach ($subjectKeys as $key => $member) {
                    $subjectJpByDay[$key][$candidate['day']] =
                        ($subjectJpByDay[$key][$candidate['day']] ?? 0) + (int) $candidate['duration_jp'];
                }
                foreach ($classTeacherKeys as $key => $member) {
                    $classTeacherJpByDay[$key][$candidate['day']] =
                        ($classTeacherJpByDay[$key][$candidate['day']] ?? 0) + (int) $candidate['duration_jp'];
                }
            }
        }

        $warnings = [
            'same_lesson_card_day' => 0,
            'teacher_consecutive_jp' => 0,
            'class_subject_daily_jp' => 0,
            'class_teacher_daily_jp' => 0,
        ];

        foreach ($cardDays as $days) {
            foreach ($days as $blockCount) {
                if ($blockCount >= 2) {
                    $warnings['same_lesson_card_day']++;
                }
            }
        }

        foreach ($teacherPeriods as $days) {
            foreach ($days as $day => $occupiedPeriods) {
                $orders = collect(array_keys($occupiedPeriods))
                    ->map(fn (int $periodId): int => $periodOrders[$periodId] ?? 0)
                    ->sort()
                    ->values();
                $runLength = 0;
                $previousOrder = null;
                foreach ($orders as $order) {
                    $hasBreak = $previousOrder !== null
                        && collect($breakOrders[$day] ?? [])
                            ->contains(fn (int $breakOrder): bool => (
                                $breakOrder > $previousOrder && $breakOrder < $order
                            ));
                    $runLength = $previousOrder === null || $order !== $previousOrder + 1 || $hasBreak
                        ? 1
                        : $runLength + 1;
                    if ($runLength >= 5) {
                        $warnings['teacher_consecutive_jp']++;
                        break;
                    }
                    $previousOrder = $order;
                }
            }
        }

        foreach ($subjectJpByDay as $days) {
            foreach ($days as $jp) {
                if ($jp >= 5) {
                    $warnings['class_subject_daily_jp']++;
                }
            }
        }
        foreach ($classTeacherJpByDay as $days) {
            foreach ($days as $jp) {
                if ($jp >= 5) {
                    $warnings['class_teacher_daily_jp']++;
                }
            }
        }

        return array_filter($warnings, fn (int $count): bool => $count > 0);
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  Collection<int, TimetablePeriod>  $periods
     * @return array<int, array{name: string, days_off: array<int, string>}>
     */
    private function teacherDaysOff(array $assignments, array $units, Collection $periods): array
    {
        $activeDays = $periods
            ->filter(fn (TimetablePeriod $period): bool => (
                $period->is_active
                && $period->slot_type === 'lesson'
                && $period->period_type === 'lesson'
            ))
            ->pluck('day_of_week')
            ->unique()
            ->sortBy(fn (string $day): int => self::DAY_ORDER[$day] ?? 99)
            ->values()
            ->all();
        $teacherNames = [];
        $workedDays = [];

        foreach ($units as $unitId => $unit) {
            foreach ($unit['members'] as $member) {
                $teacherNames[(int) $member['teacher_id']] = (string) ($member['teacher_name'] ?? 'Guru');
            }

            foreach ($assignments[$unitId] ?? [] as $placement) {
                foreach ($this->resourceIds($unit, 'teacher') as $teacherId) {
                    $workedDays[$teacherId][$placement['day']] = true;
                }
            }
        }

        $daysOff = [];
        foreach ($teacherNames as $teacherId => $teacherName) {
            $daysOff[$teacherId] = [
                'name' => $teacherName,
                'days_off' => array_values(array_filter(
                    $activeDays,
                    fn (string $day): bool => ! isset($workedDays[$teacherId][$day]),
                )),
            ];
        }

        return $daysOff;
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
        }

        $score = $this->scoreAssignments(
            $assignments,
            $units,
            $periods,
            $periodsByDay,
            $settings,
        )['total'];

        if ($score < $state['best_score']) {
            $state['best_score'] = $score;
            $state['best_assignments'] = $assignments;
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
        $unitPriorityMetrics = $state['unit_priority_metrics']
            ?? $this->unitPriorityMetrics($units, $domains, []);
        $unitIds = $this->prioritizeUnits(array_keys($units), $unitPriorityMetrics);

        foreach ($unitIds as $unitId) {
            if (isset($assignments[$unitId])) {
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

        foreach ($this->prioritizeUnits(array_keys($assignments), $unitPriorityMetrics) as $unitId) {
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
    private function greedyFill(
        array $assignments,
        array $units,
        array $domains,
        array $constraints,
        int $deadline,
    ): array {
        $remaining = array_values(array_filter(
            array_keys($units),
            fn (string $unitId): bool => ! isset($assignments[$unitId]),
        ));

        $metrics = $this->unitPriorityMetrics($units, $domains, $constraints);
        $remaining = $this->prioritizeUnits($remaining, $metrics);

        foreach ($remaining as $unitId) {
            if (hrtime(true) >= $deadline) {
                break;
            }

            $occupancy = $this->occupancyFor($assignments, $units);
            $plan = $this->greedyUnitPlan(
                $units[$unitId],
                $domains[$unitId] ?? [],
                $occupancy,
                500,
                $deadline,
            );

            if ($plan !== null) {
                $assignments[$unitId] = $plan;
            }
        }

        return $assignments;
    }

    /**
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @return array<string, array{
     *     teacher_day_restricted: bool,
     *     single_jp_only: bool,
     *     available_days: int,
     *     candidate_count: int,
     *     max_block: int,
     *     total_jp: int,
     *     teacher_load: int,
     *     teacher_slots: int,
     *     special_room: int
     * }>
     */
    private function unitPriorityMetrics(array $units, array $domains, array $constraints): array
    {
        $teacherLoads = [];
        $teacherAvailableSlots = [];

        foreach ($units as $unitId => $unit) {
            foreach ($this->resourceIds($unit, 'teacher') as $teacherId) {
                $teacherLoads[$teacherId] = ($teacherLoads[$teacherId] ?? 0)
                    + (int) collect($unit['members'])->max('jp_per_week');

                foreach ($domains[$unitId] ?? [] as $candidates) {
                    foreach ($candidates as $candidate) {
                        foreach ($candidate['period_ids'] as $periodId) {
                            $teacherAvailableSlots[$teacherId][$periodId] = true;
                        }
                    }
                }
            }
        }

        $metrics = [];
        foreach ($units as $unitId => $unit) {
            $teacherIds = $this->resourceIds($unit, 'teacher');
            $teacherLoad = 0;
            $teacherSlots = PHP_INT_MAX;
            $teacherDayRestricted = false;

            foreach ($teacherIds as $teacherId) {
                $teacherLoad = max($teacherLoad, (int) ($teacherLoads[$teacherId] ?? 0));
                $teacherSlots = min($teacherSlots, count($teacherAvailableSlots[$teacherId] ?? []));
                $teacherDayRestricted = $teacherDayRestricted
                    || isset($constraints['teacher'][$teacherId]['available'])
                    || isset($constraints['teacher'][$teacherId]['forbidden']);
            }

            $metrics[$unitId] = [
                'teacher_day_restricted' => $teacherDayRestricted,
                'single_jp_only' => max($unit['blocks']) === 1,
                'available_days' => count(collect($domains[$unitId] ?? [])
                    ->flatten(1)
                    ->pluck('day')
                    ->unique()),
                'candidate_count' => array_sum(array_map('count', $domains[$unitId] ?? [])),
                'max_block' => max($unit['blocks']),
                'total_jp' => array_sum($unit['blocks']),
                'teacher_load' => $teacherLoad,
                'teacher_slots' => $teacherSlots === PHP_INT_MAX ? 0 : $teacherSlots,
                'special_room' => $unit['room_group_id'] === null ? 0 : 1,
            ];
        }

        return $metrics;
    }

    /**
     * @param  array<int, string>  $unitIds
     * @param  array<string, array<string, mixed>>  $metrics
     * @return array<int, string>
     */
    private function prioritizeUnits(array $unitIds, array $metrics): array
    {
        usort($unitIds, function (string $left, string $right) use ($metrics): int {
            $leftMetrics = $metrics[$left];
            $rightMetrics = $metrics[$right];

            return [
                $leftMetrics['teacher_day_restricted'] ? 0 : 1,
                $leftMetrics['single_jp_only'] ? 1 : 0,
                -$leftMetrics['total_jp'],
                -$leftMetrics['max_block'],
                $leftMetrics['available_days'],
                $leftMetrics['candidate_count'],
                -$leftMetrics['teacher_load'],
                $leftMetrics['teacher_slots'],
                -$leftMetrics['special_room'],
            ] <=> [
                $rightMetrics['teacher_day_restricted'] ? 0 : 1,
                $rightMetrics['single_jp_only'] ? 1 : 0,
                -$rightMetrics['total_jp'],
                -$rightMetrics['max_block'],
                $rightMetrics['available_days'],
                $rightMetrics['candidate_count'],
                -$rightMetrics['teacher_load'],
                $rightMetrics['teacher_slots'],
                -$rightMetrics['special_room'],
            ];
        });

        return $unitIds;
    }

    /**
     * @param  array<int, string>  $unitIds
     * @param  array<string, array<string, mixed>>  $metrics
     * @return array<int, string>
     */
    private function seededTiebreak(array $unitIds, int $seed, array $metrics): array
    {
        $groups = [];

        foreach ($unitIds as $unitId) {
            $priority = $metrics[$unitId];
            $key = implode(':', [
                $priority['teacher_day_restricted'] ? 1 : 0,
                $priority['single_jp_only'] ? 1 : 0,
                $priority['available_days'],
                $priority['candidate_count'],
                $priority['max_block'],
                $priority['teacher_load'],
                $priority['teacher_slots'],
                $priority['special_room'],
                $priority['total_jp'],
            ]);
            $groups[$key][] = $unitId;
        }

        $ordered = [];
        foreach ($groups as $group) {
            usort($group, fn (string $left, string $right): int => crc32($seed.':'.$left) <=> crc32($seed.':'.$right));
            array_push($ordered, ...$group);
        }

        return $ordered;
    }

    /**
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @return array<string, array<int, array<int, array<string, mixed>>>>
     */
    private function seededDomainOrder(array $domains, int $seed): array
    {
        foreach ($domains as $unitId => $blockDomains) {
            foreach ($blockDomains as $blockIndex => $candidates) {
                usort($candidates, fn (array $left, array $right): int => [
                    (int) ($left['avoid_count'] ?? 0),
                    (int) ($left['cross_break_penalty'] ?? 0),
                    hash('sha256', implode('|', [
                        $seed,
                        $unitId,
                        $blockIndex,
                        $left['start_period_id'] ?? 0,
                        $left['room_name'] ?? '',
                    ])),
                ] <=> [
                    (int) ($right['avoid_count'] ?? 0),
                    (int) ($right['cross_break_penalty'] ?? 0),
                    hash('sha256', implode('|', [
                        $seed,
                        $unitId,
                        $blockIndex,
                        $right['start_period_id'] ?? 0,
                        $right['room_name'] ?? '',
                    ])),
                ]);
                $domains[$unitId][$blockIndex] = $candidates;
            }
        }

        return $domains;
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
        ?Collection $periods = null,
        array $periodsByDay = [],
        ?TimetableRuleSetting $settings = null,
    ): array {
        $swaps = 0;
        $repairDeadline = min(hrtime(true) + 10_000_000_000, $state['deadline']);
        $singleUnitRepairDeadline = hrtime(true) + (int) (
            max(0, $repairDeadline - hrtime(true)) * 0.5
        );
        $findBlockerIds = function (
            array $candidateUnit,
            array $candidateDomains,
            array $currentAssignments,
            array $visitedUnitIds,
        ) use ($units, $fixedUnitIds, $repairDeadline): array {
            $excludedUnitIds = array_fill_keys(
                array_merge(array_keys($fixedUnitIds), $visitedUnitIds),
                true,
            );
            $owners = ['teacher' => [], 'class' => [], 'room' => []];
            foreach ($currentAssignments as $assignedUnitId => $plan) {
                if (isset($excludedUnitIds[$assignedUnitId]) || ! isset($units[$assignedUnitId])) {
                    continue;
                }

                $assignedUnit = $units[$assignedUnitId];
                $teacherIds = $this->resourceIds($assignedUnit, 'teacher');
                $classIds = $this->resourceIds($assignedUnit, 'class');
                foreach ($plan as $placement) {
                    $roomKey = $this->roomKey($placement['room_name'] ?? null);
                    foreach ($placement['period_ids'] as $periodId) {
                        foreach ($teacherIds as $teacherId) {
                            $owners['teacher'][$teacherId][$periodId][$assignedUnitId] = true;
                        }
                        foreach ($classIds as $classId) {
                            $owners['class'][$classId][$periodId][$assignedUnitId] = true;
                        }
                        if ($roomKey !== null) {
                            $owners['room'][$roomKey][$periodId][$assignedUnitId] = true;
                        }
                    }
                }
            }

            $hits = [];
            $teacherIds = $this->resourceIds($candidateUnit, 'teacher');
            $classIds = $this->resourceIds($candidateUnit, 'class');
            foreach ($candidateDomains as $candidates) {
                foreach ($candidates as $candidate) {
                    if (hrtime(true) >= $repairDeadline) {
                        break 2;
                    }

                    $roomKey = $this->roomKey($candidate['room_name'] ?? null);
                    foreach ($candidate['period_ids'] as $periodId) {
                        foreach ($teacherIds as $teacherId) {
                            foreach (array_keys($owners['teacher'][$teacherId][$periodId] ?? []) as $blockerId) {
                                $hits[$blockerId] = ($hits[$blockerId] ?? 0) + 1;
                            }
                        }
                        foreach ($classIds as $classId) {
                            foreach (array_keys($owners['class'][$classId][$periodId] ?? []) as $blockerId) {
                                $hits[$blockerId] = ($hits[$blockerId] ?? 0) + 1;
                            }
                        }
                        if ($roomKey !== null) {
                            foreach (array_keys($owners['room'][$roomKey][$periodId] ?? []) as $blockerId) {
                                $hits[$blockerId] = ($hits[$blockerId] ?? 0) + 1;
                            }
                        }
                    }
                }
            }

            arsort($hits);

            return array_slice(array_keys($hits), 0, 20);
        };
        $metrics = $state['unit_priority_metrics']
            ?? $this->unitPriorityMetrics($units, $domains, []);
        $round = 0;
        do {
            $improved = false;
            $unplaced = array_values(array_filter(
                array_keys($units),
                fn (string $unitId): bool => ! isset($assignments[$unitId]),
            ));
            $unplaced = $this->prioritizeUnits($unplaced, $metrics);

            foreach ($unplaced as $unitId) {
                if (hrtime(true) >= $singleUnitRepairDeadline) {
                    break;
                }

                $baseOccupancy = $this->occupancyFor($assignments, $units);
                $directPlan = $this->greedyUnitPlan(
                    $units[$unitId],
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

                $blockerUnitIds = $findBlockerIds(
                    $units[$unitId],
                    $domains[$unitId] ?? [],
                    $assignments,
                    [$unitId],
                );
                foreach ($blockerUnitIds as $blockerUnitId) {
                    if (hrtime(true) >= $singleUnitRepairDeadline) {
                        break 2;
                    }

                    $blockerUnit = $units[$blockerUnitId];

                    $reducedAssignments = $assignments;
                    unset($reducedAssignments[$blockerUnitId]);
                    $reducedOccupancy = $this->occupancyFor($reducedAssignments, $units);

                    $failedPlans = $this->enumerateUnitPlansWithoutState(
                        $units[$unitId],
                        $domains[$unitId] ?? [],
                        $reducedOccupancy,
                        8,
                    );
                    if ($failedPlans === []) {
                        continue;
                    }

                    foreach ($failedPlans as $failedPlan) {
                        if (hrtime(true) >= $singleUnitRepairDeadline) {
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

                        $visitedUnitIds = [
                            $unitId => true,
                            $blockerUnitId => true,
                        ];
                        $secondBlockerIds = $findBlockerIds(
                            $blockerUnit,
                            $domains[$blockerUnitId] ?? [],
                            $withFailed,
                            array_keys($visitedUnitIds),
                        );
                        foreach ($secondBlockerIds as $secondBlockerId) {
                            if (
                                isset($visitedUnitIds[$secondBlockerId])
                                || hrtime(true) >= $singleUnitRepairDeadline
                            ) {
                                break 4;
                            }

                            $visitedUnitIds[$secondBlockerId] = true;
                            $withoutSecondBlocker = $withFailed;
                            unset($withoutSecondBlocker[$secondBlockerId]);
                            $secondBlockerOccupancy = $this->occupancyFor($withoutSecondBlocker, $units);
                            $blockerPlans = $this->enumerateUnitPlansWithoutState(
                                $blockerUnit,
                                $domains[$blockerUnitId] ?? [],
                                $secondBlockerOccupancy,
                                8,
                            );

                            foreach ($blockerPlans as $blockerPlan) {
                                if (hrtime(true) >= $singleUnitRepairDeadline) {
                                    break 5;
                                }

                                $withFirstBlocker = $withoutSecondBlocker;
                                $withFirstBlocker[$blockerUnitId] = $blockerPlan;
                                $secondBlockerOccupancy = $this->occupancyFor($withFirstBlocker, $units);
                                $secondBlockerPlan = $this->greedyUnitPlan(
                                    $units[$secondBlockerId],
                                    $domains[$secondBlockerId] ?? [],
                                    $secondBlockerOccupancy,
                                    300,
                                );
                                if ($secondBlockerPlan === null) {
                                    continue;
                                }

                                $withFirstBlocker[$secondBlockerId] = $secondBlockerPlan;
                                $assignments = $withFirstBlocker;
                                $swaps += 2;
                                $improved = true;
                                break 4;
                            }
                        }
                    }
                }
            }

            $round++;
        } while ($improved && $round < 5 && hrtime(true) < $singleUnitRepairDeadline);

        $partialRepairUnits = array_values(array_filter(
            array_keys($units),
            fn (string $unitId): bool => (
                ! isset($fixedUnitIds[$unitId])
                && count($assignments[$unitId] ?? []) < count($units[$unitId]['blocks'])
            ),
        ));
        $partialRepairUnits = $this->prioritizeUnits($partialRepairUnits, $metrics);

        foreach ($partialRepairUnits as $unitId) {
            if (hrtime(true) >= $repairDeadline) {
                break;
            }

            $occupancy = $this->occupancyFor($assignments, $units);
            $placedJp = array_sum(array_column($assignments[$unitId] ?? [], 'duration_jp'));

            foreach (array_keys($units[$unitId]['blocks']) as $blockIndex) {
                if (isset($assignments[$unitId][$blockIndex])) {
                    continue;
                }

                foreach ($domains[$unitId][$blockIndex] ?? [] as $candidate) {
                    if (hrtime(true) >= $repairDeadline) {
                        break 2;
                    }

                    if (! $this->canPlace(
                        $units[$unitId],
                        $candidate,
                        $occupancy,
                        $placedJp,
                        $blockIndex,
                    )['allowed']) {
                        continue;
                    }

                    $this->applyPlacement($units[$unitId], $candidate, $occupancy);
                    $assignments[$unitId][$blockIndex] = $candidate;
                    $placedJp += (int) $candidate['duration_jp'];
                    $swaps++;

                    break;
                }
            }
        }

        if ($periods !== null) {
            $assignments = $this->balanceAssignments(
                $assignments,
                $units,
                $domains,
                $fixedUnitIds,
                $periods,
                $periodsByDay,
                $settings,
                $repairDeadline,
            );
        }

        return ['assignments' => $assignments, 'swaps' => $swaps];
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $assignments
     * @param  array<string, array<string, mixed>>  $units
     * @param  array<string, array<int, array<int, array<string, mixed>>>>  $domains
     * @param  array<string, true>  $fixedUnitIds
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function balanceAssignments(
        array $assignments,
        array $units,
        array $domains,
        array $fixedUnitIds,
        Collection $periods,
        array $periodsByDay,
        ?TimetableRuleSetting $settings,
        int $deadline,
    ): array {
        foreach (array_keys($assignments) as $unitId) {
            if (isset($fixedUnitIds[$unitId]) || hrtime(true) >= $deadline) {
                continue;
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
            $plans = $this->enumerateUnitPlansWithoutState(
                $units[$unitId],
                $domains[$unitId] ?? [],
                $occupancy,
                12,
            );

            foreach ($plans as $plan) {
                if ($this->planSignature($plan) === $this->planSignature($assignments[$unitId])) {
                    continue;
                }

                $candidateAssignments = $withoutCurrent;
                $candidateAssignments[$unitId] = $plan;
                if ($this->scoreAssignments(
                    $candidateAssignments,
                    $units,
                    $periods,
                    $periodsByDay,
                    $settings,
                )['total'] < $currentScore) {
                    $assignments = $candidateAssignments;

                    break;
                }
            }
        }

        return $assignments;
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
        ?int $deadline = null,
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
            $deadline,
        ): ?array {
            if (++$nodes > $nodeLimit || ($deadline !== null && hrtime(true) >= $deadline)) {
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
            $usedDays = array_fill_keys(array_column($plan, 'day'), true);
            $selectedCandidates = array_merge(
                array_values(array_filter(
                    $selectedCandidates,
                    fn (array $candidate): bool => ! isset($candidate['day'])
                        || ! isset($usedDays[$candidate['day']]),
                )),
                array_values(array_filter(
                    $selectedCandidates,
                    fn (array $candidate): bool => isset($candidate['day'], $usedDays[$candidate['day']]),
                )),
            );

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
            $placedBlockIndexes = array_keys($assignments[$unitId] ?? []);
            $missingIndexes = array_values(array_filter(
                array_keys($unit['blocks']),
                fn (int $blockIndex): bool => ! in_array($blockIndex, $placedBlockIndexes, true),
            ));
            if ($missingIndexes === []) {
                continue;
            }

            foreach ($unit['members'] as $member) {
                $blockReports = [];

                foreach ($missingIndexes as $blockIndex) {
                    $duration = (int) $unit['blocks'][$blockIndex];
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

        if ($state['early_stopped']) {
            return 'no_unplaced_improvement';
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
