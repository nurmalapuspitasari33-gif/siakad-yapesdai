<?php

namespace App\Services\Timetable;

use App\Models\ScheduleEntry;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetablePeriod;
use App\Support\TimetablePeriodSchedule;
use App\Support\TimetableTermGuard;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TimetablePeriodNormalizer
{
    public function __construct(private TimetableTermGuard $termGuard) {}

    /**
     * @return array{
     *     scopes: array<int, array<string, int|string>>,
     *     totals: array<string, int>
     * }
     */
    public function normalize(
        bool $dryRun = false,
        ?int $academicYearId = null,
        ?string $semester = null,
    ): array {
        $operation = function () use ($dryRun, $academicYearId, $semester): array {
            $scopes = TimetablePeriod::query()
                ->select(['academic_year_id', 'semester'])
                ->when($academicYearId !== null, fn ($query) => $query->where('academic_year_id', $academicYearId))
                ->when($semester !== null, fn ($query) => $query->where('semester', $semester))
                ->distinct()
                ->orderBy('academic_year_id')
                ->orderBy('semester')
                ->get();
            $summaries = [];

            foreach ($scopes as $scope) {
                foreach (TimetablePeriodSchedule::ACTIVE_DAYS as $day) {
                    $query = TimetablePeriod::query()
                        ->forAcademicTerm((int) $scope->academic_year_id, (string) $scope->semester)
                        ->where('day_of_week', $day)
                        ->orderBy('slot_order')
                        ->orderBy('id');

                    if (! $dryRun) {
                        $query->lockForUpdate();
                    }

                    $periods = $query->get();

                    $plan = $this->buildPlan($scope, $day, $periods);

                    if (! $dryRun) {
                        $this->applyPlan($plan);
                    }

                    $summaries[] = $plan['summary'];
                }
            }

            return $this->summarize($summaries);
        };

        return $dryRun ? $operation() : DB::transaction($operation);
    }

    /**
     * @return array{
     *     scopes: array<int, array<string, int|string>>,
     *     totals: array<string, int>
     * }
     */
    public function initializeEmptyTerm(TahunAjaran $term, bool $dryRun = false): array
    {
        $operation = function () use ($term, $dryRun): array {
            $lockedTerm = $dryRun
                ? $term
                : $this->termGuard->lockForMutation($term);

            if ($dryRun && $this->termGuard->isLocked($lockedTerm)) {
                throw ValidationException::withMessages([
                    'term' => 'Semester yang sudah terbit atau terkunci tidak dapat diubah.',
                ]);
            }

            $academicYearId = (int) $lockedTerm->academic_year_id;
            $semester = (string) $lockedTerm->semester;
            $periodQuery = TimetablePeriod::query()
                ->forAcademicTerm($academicYearId, $semester);

            if (! $dryRun) {
                $periodQuery->lockForUpdate();
            }

            $existingCount = $periodQuery->count();

            if ($existingCount > 0) {
                throw ValidationException::withMessages([
                    'periods' => sprintf(
                        'Semester %s sudah memiliki %d slot. Pola standar hanya dapat diisi saat semester masih kosong.',
                        $semester,
                        $existingCount,
                    ),
                ]);
            }

            $now = now();
            $summaries = [];
            $periodRows = [];

            foreach (TimetablePeriodSchedule::ACTIVE_DAYS as $day) {
                $dailyPeriods = TimetablePeriodSchedule::dailyPeriods($day);

                foreach ($dailyPeriods as $index => $period) {
                    $periodRows[] = [
                        'academic_year_id' => $academicYearId,
                        'semester' => $semester,
                        'day_of_week' => $day,
                        'slot_order' => $index + 1,
                        'period_number' => $period['period_number'],
                        'slot_type' => $period['slot_type'],
                        'period_type' => $period['period_type'],
                        'start_time' => $period['start_time'],
                        'end_time' => $period['end_time'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $summaries[] = [
                    'academic_year_id' => $academicYearId,
                    'semester' => $semester,
                    'day' => $day,
                    'before' => 0,
                    'after' => count($dailyPeriods),
                    'added' => count($dailyPeriods),
                    'removed' => 0,
                    'lessons' => collect($dailyPeriods)->where('period_type', 'lesson')->count(),
                    'non_kbm' => collect($dailyPeriods)->where('period_type', '!=', 'lesson')->count(),
                    'constraints_remapped' => 0,
                    'entries_remapped' => 0,
                ];
            }

            if (! $dryRun) {
                TimetablePeriod::query()->insert($periodRows);
            }

            return $this->summarize($summaries);
        };

        return $dryRun ? $operation() : DB::transaction($operation);
    }

    /**
     * @param  object{academic_year_id: int, semester: string}  $scope
     * @param  Collection<int, TimetablePeriod>  $periods
     * @return array{
     *     periods: Collection<int, TimetablePeriod>,
     *     desired: array<int, array<string, mixed>>,
     *     period_map: array<int, string>,
     *     summary: array<string, int|string>
     * }
     */
    private function buildPlan(object $scope, string $day, Collection $periods): array
    {
        $periodIds = $periods->modelKeys();
        $entryDetails = ScheduleEntry::query()
            ->whereIn('timetable_period_id', $periodIds)
            ->selectRaw('timetable_period_id, COUNT(*) as entry_count, MAX(duration_jp) as max_duration')
            ->groupBy('timetable_period_id')
            ->get()
            ->keyBy('timetable_period_id');
        $constraintCounts = TimetableConstraint::query()
            ->whereIn('timetable_period_id', $periodIds)
            ->selectRaw('timetable_period_id, COUNT(*) as constraint_count')
            ->groupBy('timetable_period_id')
            ->pluck('constraint_count', 'timetable_period_id');
        $desired = $this->canonicalDesiredSlots($day, $periods);
        $this->assertNoOverlap($desired, $day);
        $desired = $this->assignExistingPeriods($desired, $periods, $entryDetails, $constraintCounts);
        $periodMap = $this->mapExistingPeriods($periods, $desired);
        $constraintRows = TimetableConstraint::query()
            ->whereIn('timetable_period_id', $periodIds)
            ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type']);
        $entryRows = ScheduleEntry::query()
            ->whereIn('timetable_period_id', $periodIds)
            ->get(['timetable_period_id']);
        $targetIds = collect($desired)->mapWithKeys(fn (array $slot): array => [
            $slot['key'] => $slot['id'],
        ]);
        $constraintsMoved = $constraintRows
            ->filter(fn (TimetableConstraint $constraint): bool => (
                $targetIds->get($periodMap[$constraint->timetable_period_id])
                    !== (int) $constraint->timetable_period_id
            ))
            ->count();
        $entriesMoved = $entryRows
            ->filter(fn (ScheduleEntry $entry): bool => (
                $targetIds->get($periodMap[$entry->timetable_period_id])
                    !== (int) $entry->timetable_period_id
            ))
            ->count();
        $constraintKeys = $constraintRows->map(fn (TimetableConstraint $constraint): string => implode('|', [
            $constraint->entity_type,
            $constraint->entity_id,
            $periodMap[$constraint->timetable_period_id],
            $constraint->constraint_type,
        ]));
        $mergedConstraints = $constraintKeys->count() - $constraintKeys->unique()->count();
        $reused = collect($desired)->whereNotNull('id')->count();

        return [
            'periods' => $periods,
            'desired' => $desired,
            'period_map' => $periodMap,
            'summary' => [
                'academic_year_id' => (int) $scope->academic_year_id,
                'semester' => (string) $scope->semester,
                'day' => $day,
                'before' => $periods->count(),
                'after' => count($desired),
                'added' => count($desired) - $reused,
                'removed' => $periods->count() - $reused,
                'lessons' => collect($desired)->where('period_type', 'lesson')->count(),
                'non_kbm' => collect($desired)->where('period_type', '!=', 'lesson')->count(),
                'constraints_remapped' => $constraintsMoved + $mergedConstraints,
                'entries_remapped' => $entriesMoved,
            ],
        ];
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  Collection<int, object>  $entryDetails
     */
    private function projectedEndTime(
        string $day,
        Collection $periods,
        Collection $entryDetails,
        string $maxEndTime,
    ): string {
        $fixedBreaks = array_map(
            fn (array $period): array => [
                ...$period,
                'is_active' => true,
            ],
            TimetablePeriodSchedule::nonKbmPeriods($day),
        );

        foreach ($periods as $period) {
            if ($period->slot_type !== 'lesson' || $period->period_type !== 'lesson') {
                continue;
            }

            $startTime = substr((string) $period->start_time, 0, 5);
            $endTime = substr((string) $period->end_time, 0, 5);

            if ($this->isContainedInBreak($startTime, $endTime, $fixedBreaks)) {
                continue;
            }

            $entryDuration = (int) ($entryDetails->get($period->id)?->max_duration ?? 0);
            $effectiveMinutes = $this->effectiveLessonMinutes($startTime, $endTime, $fixedBreaks);
            $estimatedDuration = $effectiveMinutes > 0
                ? (int) ceil($effectiveMinutes / 40)
                : 0;
            $isConfiguredSingle = $entryDuration <= 1
                && TimetablePeriodSchedule::durationMinutes($startTime, $endTime)
                    === TimetablePeriodSchedule::singlePeriodMinutes($day, $startTime)
                && ! $this->overlapsBreak($startTime, $endTime, $fixedBreaks);
            $duration = $isConfiguredSingle
                ? 1
                : max(1, $entryDuration, $estimatedDuration);
            $cursor = $this->firstLessonStart($startTime, $day, $fixedBreaks);

            for ($segment = 0; $segment < $duration && $cursor !== null; $segment++) {
                $slotEnd = $isConfiguredSingle && $segment === 0
                    ? $endTime
                    : TimetablePeriodSchedule::periodEnd($day, $cursor);
                $overlappingBreak = $this->firstOverlappingBreak($cursor, $slotEnd, $fixedBreaks);

                if ($overlappingBreak !== null) {
                    $cursor = $overlappingBreak['end_time'];
                    $segment--;

                    continue;
                }

                $maxEndTime = max($maxEndTime, $slotEnd);
                $cursor = TimetablePeriodSchedule::nextLessonStart($day, $cursor);
            }
        }

        return $maxEndTime;
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $periods
     * @return array<int, array{start_time: string, end_time: string, period_type: string, is_active: bool}>
     */
    private function breakSlots(Collection $periods, string $maxEndTime, string $day): array
    {
        $breakSlots = [];

        foreach (TimetablePeriodSchedule::nonKbmPeriods($day) as $period) {
            if ($period['start_time'] === '07:00' || $maxEndTime >= $period['start_time']) {
                $breakSlots[] = [
                    ...$period,
                    'is_active' => true,
                ];
            }
        }

        foreach ($periods as $period) {
            if ($period->slot_type === 'lesson' && $period->period_type === 'lesson') {
                continue;
            }

            $startTime = substr((string) $period->start_time, 0, 5);
            $endTime = substr((string) $period->end_time, 0, 5);

            if (TimetablePeriodSchedule::overlapsNonKbm($day, $startTime, $endTime)) {
                continue;
            }

            $breakSlots[] = [
                'start_time' => $startTime,
                'end_time' => $endTime,
                'period_type' => $period->period_type === 'lesson' ? 'break' : $period->period_type,
                'is_active' => (bool) $period->is_active,
            ];
        }

        usort($breakSlots, fn (array $left, array $right): int => (
            [$left['start_time'], $left['end_time']] <=> [$right['start_time'], $right['end_time']]
        ));

        $mergedBreaks = [];

        foreach ($breakSlots as $breakSlot) {
            $lastIndex = count($mergedBreaks) - 1;

            if (
                $lastIndex < 0
                || $breakSlot['start_time'] >= $mergedBreaks[$lastIndex]['end_time']
            ) {
                $mergedBreaks[] = $breakSlot;

                continue;
            }

            $mergedBreaks[$lastIndex]['end_time'] = max(
                $mergedBreaks[$lastIndex]['end_time'],
                $breakSlot['end_time'],
            );
            $mergedBreaks[$lastIndex]['is_active'] =
                $mergedBreaks[$lastIndex]['is_active'] || $breakSlot['is_active'];

            if (in_array($breakSlot['period_type'], ['ceremony', 'prayer'], true)) {
                $mergedBreaks[$lastIndex]['period_type'] = $breakSlot['period_type'];
            } elseif (! in_array($mergedBreaks[$lastIndex]['period_type'], ['ceremony', 'prayer'], true)) {
                $mergedBreaks[$lastIndex]['period_type'] = 'break';
            }
        }

        return $mergedBreaks;
    }

    /**
     * @param  array<int, array{start_time: string, end_time: string, period_type: string, is_active: bool}>  $breakSlots
     */
    private function isContainedInBreak(string $startTime, string $endTime, array $breakSlots): bool
    {
        foreach ($breakSlots as $breakSlot) {
            if ($startTime >= $breakSlot['start_time'] && $endTime <= $breakSlot['end_time']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{start_time: string, end_time: string, period_type: string, is_active: bool}>  $breakSlots
     */
    private function effectiveLessonMinutes(string $startTime, string $endTime, array $breakSlots): int
    {
        $minutes = TimetablePeriodSchedule::durationMinutes($startTime, $endTime);

        foreach ($breakSlots as $breakSlot) {
            $overlapStart = max($startTime, $breakSlot['start_time']);
            $overlapEnd = min($endTime, $breakSlot['end_time']);

            if ($overlapStart < $overlapEnd) {
                $minutes -= TimetablePeriodSchedule::durationMinutes($overlapStart, $overlapEnd);
            }
        }

        return max(0, $minutes);
    }

    /**
     * @param  array<int, array{start_time: string, end_time: string, period_type: string, is_active: bool}>  $breakSlots
     */
    private function firstLessonStart(string $startTime, string $day, array $breakSlots): ?string
    {
        foreach ($breakSlots as $breakSlot) {
            if ($startTime >= $breakSlot['start_time'] && $startTime < $breakSlot['end_time']) {
                return $breakSlot['end_time'];
            }
        }

        if ($day === 'jumat' && $startTime > '10:00') {
            return null;
        }

        return $startTime;
    }

    /**
     * @param  array<string, array{start_time: string, end_time: string, is_active: bool, priority: int}>  $lessonSlots
     */
    private function addLessonSlot(
        array &$lessonSlots,
        string $startTime,
        string $endTime,
        bool $isActive,
        int $priority,
    ): void {
        $current = $lessonSlots[$startTime] ?? null;

        if (
            $current === null
            || $priority > $current['priority']
            || ($priority === $current['priority'] && $endTime > $current['end_time'])
        ) {
            $lessonSlots[$startTime] = [
                'start_time' => $startTime,
                'end_time' => $endTime,
                'is_active' => $isActive || ($current['is_active'] ?? false),
                'priority' => $priority,
            ];

            return;
        }

        $lessonSlots[$startTime]['is_active'] = $current['is_active'] || $isActive;
    }

    /**
     * @param  array<string, array{start_time: string, end_time: string, is_active: bool, priority: int}>  $lessonSlots
     * @param  array<int, array{start_time: string, end_time: string, period_type: string, is_active: bool}>  $breakSlots
     * @return array<int, array{
     *     key: string,
     *     start_time: string,
     *     end_time: string,
     *     slot_type: string,
     *     period_type: string,
     *     period_number: int|null,
     *     is_active: bool,
     *     id: int|null
     * }>
     */
    private function makeDesiredSlots(array $lessonSlots, array $breakSlots): array
    {
        $lessonSlots = collect($lessonSlots)->sortKeys();
        $desired = [];

        foreach ($lessonSlots as $index => $slot) {
            $desired[] = $this->desiredSlot(
                $slot['start_time'],
                $slot['end_time'],
                'lesson',
                'lesson',
                TimetablePeriodSchedule::periodNumber($slot['start_time'], count($desired) + 1),
                $slot['is_active'],
            );
        }

        foreach ($breakSlots as $slot) {
            $desired[] = $this->desiredSlot(
                $slot['start_time'],
                $slot['end_time'],
                'break',
                $slot['period_type'],
                null,
                $slot['is_active'],
            );
        }

        usort($desired, fn (array $left, array $right): int => (
            [$left['start_time'], $left['end_time'], $left['slot_type']]
            <=> [$right['start_time'], $right['end_time'], $right['slot_type']]
        ));

        return $desired;
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $periods
     * @return array<int, array<string, mixed>>
     */
    private function canonicalDesiredSlots(string $day, Collection $periods): array
    {
        return collect(TimetablePeriodSchedule::dailyPeriods($day))
            ->map(function (array $period) use ($periods): array {
                $matchingPeriod = $periods->first(fn (TimetablePeriod $existing): bool => (
                    substr((string) $existing->start_time, 0, 5) === $period['start_time']
                    && $existing->slot_type === $period['slot_type']
                ));
                $isActive = $period['slot_type'] === 'break'
                    ? true
                    : (bool) ($matchingPeriod?->is_active ?? true);

                return $this->desiredSlot(
                    $period['start_time'],
                    $period['end_time'],
                    $period['slot_type'],
                    $period['period_type'],
                    $period['period_number'],
                    $isActive,
                );
            })
            ->all();
    }

    /**
     * @return array{
     *     key: string,
     *     start_time: string,
     *     end_time: string,
     *     slot_type: string,
     *     period_type: string,
     *     period_number: int|null,
     *     is_active: bool,
     *     id: int|null
     * }
     */
    private function desiredSlot(
        string $startTime,
        string $endTime,
        string $slotType,
        string $periodType,
        ?int $periodNumber,
        bool $isActive,
    ): array {
        return [
            'key' => implode('|', [$startTime, $endTime, $slotType, $periodType]),
            'start_time' => $startTime,
            'end_time' => $endTime,
            'slot_type' => $slotType,
            'period_type' => $periodType,
            'period_number' => $periodNumber,
            'is_active' => $isActive,
            'id' => null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $desired
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  Collection<int, object>  $entryDetails
     * @param  Collection<int, int>  $constraintCounts
     * @return array<int, array<string, mixed>>
     */
    private function assignExistingPeriods(
        array $desired,
        Collection $periods,
        Collection $entryDetails,
        Collection $constraintCounts,
    ): array {
        $usedIds = [];

        foreach ($desired as $index => $slot) {
            $candidate = $periods
                ->filter(fn (TimetablePeriod $period): bool => (
                    substr((string) $period->start_time, 0, 5) === $slot['start_time']
                ))
                ->reject(fn (TimetablePeriod $period): bool => in_array((int) $period->id, $usedIds, true))
                ->sortByDesc(function (TimetablePeriod $period) use ($slot, $entryDetails, $constraintCounts): int {
                    return
                        (substr((string) $period->end_time, 0, 5) === $slot['end_time'] ? 1000 : 0)
                        + ($period->slot_type === $slot['slot_type'] ? 100 : 0)
                        + ($period->period_type === $slot['period_type'] ? 10 : 0)
                        + (int) ($entryDetails->get($period->id)?->entry_count ?? 0)
                        + (int) ($constraintCounts->get($period->id) ?? 0);
                })
                ->first();

            if ($candidate instanceof TimetablePeriod) {
                $desired[$index]['id'] = (int) $candidate->id;
                $usedIds[] = (int) $candidate->id;
            }
        }

        return $desired;
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  array<int, array<string, mixed>>  $desired
     * @return array<int, string>
     */
    private function mapExistingPeriods(Collection $periods, array $desired): array
    {
        $periodMap = [];

        foreach ($periods as $period) {
            $startTime = substr((string) $period->start_time, 0, 5);
            $target = collect($desired)->first(fn (array $slot): bool => (
                $slot['slot_type'] === 'break'
                && $startTime >= $slot['start_time']
                && $startTime < $slot['end_time']
            ));

            $target ??= collect($desired)->first(fn (array $slot): bool => (
                $slot['slot_type'] === 'lesson'
                && $slot['start_time'] === $startTime
            ));

            $target ??= collect($desired)
                ->sortBy(fn (array $slot): int => abs(
                    TimetablePeriodSchedule::durationMinutes($startTime, $slot['start_time']),
                ))
                ->first();

            if ($target === null) {
                throw new RuntimeException("Tidak ada slot tujuan untuk periode {$period->id}.");
            }

            $periodMap[(int) $period->id] = $target['key'];
        }

        return $periodMap;
    }

    /**
     * @param  array<int, array<string, mixed>>  $desired
     */
    private function assertNoOverlap(array $desired, string $day): void
    {
        $previous = null;

        foreach ($desired as $slot) {
            if ($previous !== null && $slot['start_time'] < $previous['end_time']) {
                throw new RuntimeException(
                    "Slot {$day} {$slot['start_time']}–{$slot['end_time']} bertumpang tindih setelah normalisasi.",
                );
            }

            $previous = $slot;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $breakSlots
     */
    private function overlapsBreak(string $startTime, string $endTime, array $breakSlots): bool
    {
        return $this->firstOverlappingBreak($startTime, $endTime, $breakSlots) !== null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $breakSlots
     */
    private function firstOverlappingBreak(string $startTime, string $endTime, array $breakSlots): ?array
    {
        foreach ($breakSlots as $breakSlot) {
            if ($startTime < $breakSlot['end_time'] && $endTime > $breakSlot['start_time']) {
                return $breakSlot;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $plan
     */
    private function applyPlan(array $plan): void
    {
        /** @var Collection<int, TimetablePeriod> $periods */
        $periods = $plan['periods'];
        $desired = $plan['desired'];

        if ($this->planIsAlreadyNormalized($periods, $desired, $plan['period_map'])) {
            return;
        }

        $currentIds = $periods->modelKeys();
        $temporaryBase = (int) $periods->max('slot_order') + 1;
        $highestTemporaryOrder = $temporaryBase + $periods->count() + count($desired);

        if ($highestTemporaryOrder > 65535) {
            throw new RuntimeException('Slot urut melebihi batas database; normalisasi dibatalkan.');
        }

        foreach ($periods->values() as $index => $period) {
            $period->update([
                'slot_order' => $temporaryBase + $index,
                'updated_at' => now(),
            ]);
        }

        $targetIds = [];

        foreach ($desired as $index => $slot) {
            $attributes = [
                'slot_order' => $temporaryBase + $periods->count() + $index,
                'period_number' => $slot['period_number'],
                'slot_type' => $slot['slot_type'],
                'period_type' => $slot['period_type'],
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'is_active' => $slot['is_active'],
                'updated_at' => now(),
            ];

            if ($slot['id'] === null) {
                $target = TimetablePeriod::query()->create([
                    ...$attributes,
                    'academic_year_id' => $plan['summary']['academic_year_id'],
                    'semester' => $plan['summary']['semester'],
                    'day_of_week' => $plan['summary']['day'],
                ]);
            } else {
                $target = TimetablePeriod::query()->findOrFail($slot['id']);
                $target->update($attributes);
            }

            $targetIds[$slot['key']] = (int) $target->id;
        }

        $this->remapEntries($plan['period_map'], $targetIds);
        $this->remapConstraints($plan['period_map'], $targetIds);

        TimetablePeriod::query()
            ->whereIn('id', $currentIds)
            ->whereNotIn('id', array_values($targetIds))
            ->delete();

        foreach ($desired as $index => $slot) {
            TimetablePeriod::query()
                ->whereKey($targetIds[$slot['key']])
                ->update([
                    'slot_order' => $index + 1,
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * @param  Collection<int, TimetablePeriod>  $periods
     * @param  array<int, array<string, mixed>>  $desired
     * @param  array<int, string>  $periodMap
     */
    private function planIsAlreadyNormalized(
        Collection $periods,
        array $desired,
        array $periodMap,
    ): bool {
        if ($periods->count() !== count($desired)) {
            return false;
        }

        $periodsById = $periods->keyBy('id');
        $targetIds = [];

        foreach ($desired as $index => $slot) {
            if ($slot['id'] === null) {
                return false;
            }

            $period = $periodsById->get($slot['id']);

            if (
                ! $period instanceof TimetablePeriod
                || (int) $period->slot_order !== $index + 1
                || ($period->period_number === null ? null : (int) $period->period_number)
                    !== $slot['period_number']
                || $period->slot_type !== $slot['slot_type']
                || $period->period_type !== $slot['period_type']
                || substr((string) $period->start_time, 0, 5) !== $slot['start_time']
                || substr((string) $period->end_time, 0, 5) !== $slot['end_time']
                || (bool) $period->is_active !== $slot['is_active']
            ) {
                return false;
            }

            $targetIds[$slot['key']] = (int) $slot['id'];
        }

        foreach ($periodMap as $sourceId => $targetKey) {
            if (($targetIds[$targetKey] ?? null) !== (int) $sourceId) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $periodMap
     * @param  array<string, int>  $targetIds
     */
    private function remapEntries(array $periodMap, array $targetIds): void
    {
        foreach ($periodMap as $sourceId => $targetKey) {
            $targetId = $targetIds[$targetKey];

            if ($sourceId !== $targetId) {
                ScheduleEntry::query()
                    ->where('timetable_period_id', $sourceId)
                    ->update(['timetable_period_id' => $targetId]);
            }
        }
    }

    /**
     * @param  array<int, string>  $periodMap
     * @param  array<string, int>  $targetIds
     */
    private function remapConstraints(array $periodMap, array $targetIds): void
    {
        $constraints = TimetableConstraint::query()
            ->whereIn('timetable_period_id', array_keys($periodMap))
            ->orderBy('id')
            ->get();

        foreach ($constraints as $constraint) {
            $targetId = $targetIds[$periodMap[$constraint->timetable_period_id]];

            if ((int) $constraint->timetable_period_id === $targetId) {
                continue;
            }

            $existingConstraint = TimetableConstraint::query()
                ->where('academic_year_id', $constraint->academic_year_id)
                ->where('semester', $constraint->semester)
                ->where('entity_type', $constraint->entity_type)
                ->where('entity_id', $constraint->entity_id)
                ->where('timetable_period_id', $targetId)
                ->where('constraint_type', $constraint->constraint_type)
                ->first();

            if ($existingConstraint !== null) {
                $existingConstraint->update([
                    'notes' => $this->mergeNotes($existingConstraint->notes, $constraint->notes),
                ]);
                $constraint->delete();

                continue;
            }

            $constraint->update(['timetable_period_id' => $targetId]);
        }
    }

    private function mergeNotes(?string $first, ?string $second): ?string
    {
        $notes = collect([$first, $second])
            ->filter(fn (?string $note): bool => $note !== null && trim($note) !== '')
            ->map(fn (string $note): string => trim($note))
            ->unique()
            ->values();

        return $notes->isEmpty() ? null : $notes->implode("\n");
    }

    /**
     * @param  array<int, array<string, mixed>>  $summaries
     * @return array{
     *     scopes: array<int, array<string, int|string>>,
     *     totals: array<string, int>
     * }
     */
    private function summarize(array $summaries): array
    {
        return [
            'scopes' => $summaries,
            'totals' => [
                'before' => array_sum(array_column($summaries, 'before')),
                'after' => array_sum(array_column($summaries, 'after')),
                'added' => array_sum(array_column($summaries, 'added')),
                'removed' => array_sum(array_column($summaries, 'removed')),
                'lessons' => array_sum(array_column($summaries, 'lessons')),
                'non_kbm' => array_sum(array_column($summaries, 'non_kbm')),
                'constraints_remapped' => array_sum(array_column($summaries, 'constraints_remapped')),
                'entries_remapped' => array_sum(array_column($summaries, 'entries_remapped')),
            ],
        ];
    }
}
