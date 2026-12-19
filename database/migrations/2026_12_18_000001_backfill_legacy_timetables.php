<?php

use App\Support\TimetablePeriodSchedule;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tahun_ajarans')
            ->orderBy('id')
            ->chunkById(100, function ($terms): void {
                foreach ($terms as $term) {
                    $schedules = DB::table('jadwals')
                        ->where('tahun_ajaran_id', $term->id)
                        ->where('semester', $term->semester)
                        ->orderBy('id')
                        ->get();

                    if ($schedules->isEmpty()) {
                        continue;
                    }

                    DB::transaction(function () use ($term, $schedules): void {
                        $isPublished = $schedules->every(
                            fn (object $schedule): bool => in_array(
                                strtolower((string) $schedule->status),
                                ['published', 'terbit'],
                                true,
                            ),
                        );
                        $now = now();
                        $status = $isPublished ? 'published' : 'draft';
                        $runId = DB::table('schedule_runs')->insertGetId([
                            'academic_year_id' => $term->academic_year_id,
                            'semester' => $term->semester,
                            'version' => 1,
                            'status' => $status,
                            'score' => null,
                            'diagnostics' => json_encode([
                                'source' => 'legacy_jadwals',
                                'legacy_jadwal_count' => $schedules->count(),
                            ], JSON_THROW_ON_ERROR),
                            'published_at' => $isPublished ? $now : null,
                            'locked_at' => $isPublished ? $now : null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);

                        $periodRowsByDay = [];
                        $periodIdsByDayAndStart = [];

                        foreach ($schedules->groupBy('hari') as $day => $daySchedules) {
                            $periodRowsByDay[$day] = $this->periodRowsForDay(
                                (string) $day,
                                $daySchedules,
                            );

                            foreach ($periodRowsByDay[$day] as $index => $period) {
                                $periodIdsByDayAndStart[$day][$period['start_time']] =
                                    DB::table('timetable_periods')->insertGetId([
                                        'academic_year_id' => $term->academic_year_id,
                                        'semester' => $term->semester,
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
                                    ]);
                            }
                        }

                        $periodIds = [];

                        foreach ($schedules as $schedule) {
                            $day = (string) $schedule->hari;
                            $periodIds[$this->slotKey($schedule)] = $this->periodIdForStart(
                                $day,
                                substr((string) $schedule->jam_mulai, 0, 5),
                                $periodRowsByDay[$day],
                                $periodIdsByDayAndStart[$day],
                            );
                        }

                        $assignments = DB::table('tugas_mengajars')
                            ->whereIn(
                                'id',
                                $schedules->pluck('tugas_mengajar_id')->filter()->unique()->all(),
                            )
                            ->get()
                            ->keyBy('id');
                        $lessonIds = [];
                        $segmentNumbers = [];

                        foreach ($schedules as $schedule) {
                            $taskId = $schedule->tugas_mengajar_id;
                            $lessonKey = $taskId === null
                                ? 'jadwal:'.$schedule->id
                                : 'tugas:'.$taskId;

                            if (! isset($lessonIds[$lessonKey])) {
                                $assignment = $taskId === null ? null : $assignments->get($taskId);
                                $jpPerWeek = max(
                                    1,
                                    (int) ($assignment?->jp_per_minggu ?? $schedule->jumlah_jp ?? 1),
                                );
                                $lessonIds[$lessonKey] = DB::table('timetable_lessons')
                                    ->insertGetId([
                                        'academic_year_id' => $term->academic_year_id,
                                        'semester' => $term->semester,
                                        'tugas_mengajar_id' => $taskId,
                                        'source_jadwal_id' => $taskId === null ? $schedule->id : null,
                                        'kelas_id' => $schedule->kelas_id,
                                        'guru_id' => $schedule->guru_id,
                                        'mapel_id' => $schedule->mapel_id,
                                        'mapel_pesantren_id' => $schedule->mapel_pesantren_id,
                                        'jp_per_week' => min($jpPerWeek, 255),
                                        'min_block' => 1,
                                        'max_block' => min($jpPerWeek, 255),
                                        'split_pattern' => null,
                                        'created_at' => $now,
                                        'updated_at' => $now,
                                    ]);
                            }

                            $lessonId = $lessonIds[$lessonKey];
                            $segmentNumbers[$lessonId] = ($segmentNumbers[$lessonId] ?? 0) + 1;

                            DB::table('schedule_entries')->insert([
                                'academic_year_id' => $term->academic_year_id,
                                'semester' => $term->semester,
                                'schedule_run_id' => $runId,
                                'timetable_lesson_id' => $lessonId,
                                'timetable_period_id' => $periodIds[$this->slotKey($schedule)],
                                'legacy_jadwal_id' => $schedule->id,
                                'segment_number' => min($segmentNumbers[$lessonId], 255),
                                'duration_jp' => max(1, (int) ($schedule->jumlah_jp ?? 1)),
                                'room_name_snapshot' => $schedule->ruang,
                                'is_locked' => $isPublished,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }
                    });
                }
            });
    }

    public function down(): void
    {
        DB::table('schedule_entries')->whereNotNull('legacy_jadwal_id')->delete();
        DB::table('schedule_runs')->where('diagnostics->source', 'legacy_jadwals')->delete();
        DB::table('timetable_lessons')->whereNotNull('source_jadwal_id')->delete();
        DB::table('timetable_periods')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('schedule_entries')
                    ->whereColumn('schedule_entries.timetable_period_id', 'timetable_periods.id');
            })
            ->delete();
    }

    /**
     * @param  Collection<int, object>  $schedules
     * @return array<int, array{
     *     start_time: string,
     *     end_time: string,
     *     slot_type: string,
     *     period_type: string,
     *     period_number: int|null
     * }>
     */
    private function periodRowsForDay(string $day, Collection $schedules): array
    {
        $maxEndTime = $schedules
            ->map(fn (object $schedule): string => substr((string) $schedule->jam_selesai, 0, 5))
            ->max();
        $projectedEndTime = $this->projectedEndTime($day, $schedules, $maxEndTime);
        $maxEndTime = max($maxEndTime, $projectedEndTime);
        $breakSlots = [];

        if (in_array($day, TimetablePeriodSchedule::ACTIVE_DAYS, true)) {
            foreach (TimetablePeriodSchedule::NON_KBM_PERIODS as $period) {
                if ($period['start_time'] === '07:00' || $maxEndTime >= $period['start_time']) {
                    $breakSlots[] = [
                        ...$period,
                        'slot_type' => 'break',
                        'period_number' => null,
                    ];
                }
            }
        }

        $lessonSlots = [];

        foreach ($schedules as $schedule) {
            $startTime = substr((string) $schedule->jam_mulai, 0, 5);
            $endTime = substr((string) $schedule->jam_selesai, 0, 5);
            $duration = max(1, (int) ($schedule->jumlah_jp ?? 1));

            if ($this->isContainedInBreak($startTime, $endTime, $breakSlots)) {
                continue;
            }

            $isSingle = $duration === 1
                && TimetablePeriodSchedule::durationMinutes($startTime, $endTime)
                    === TimetablePeriodSchedule::singlePeriodMinutes($day, $startTime)
                && ! $this->overlapsBreak($startTime, $endTime, $breakSlots);
            $cursor = $this->firstLessonStart($startTime, $breakSlots);

            for ($segment = 0; $segment < $duration && $cursor !== null; $segment++) {
                $slotEnd = $isSingle && $segment === 0
                    ? $endTime
                    : TimetablePeriodSchedule::periodEnd($day, $cursor);
                $overlappingBreak = $this->firstOverlappingBreak($cursor, $slotEnd, $breakSlots);

                if ($overlappingBreak !== null) {
                    $cursor = $overlappingBreak['end_time'];
                    $segment--;

                    continue;
                }

                $this->addLessonSlot(
                    $lessonSlots,
                    $day,
                    $cursor,
                    $slotEnd,
                    $isSingle && $segment === 0 ? 2 : 1,
                );
                $cursor = TimetablePeriodSchedule::nextLessonStart($day, $cursor);
            }
        }

        foreach ($lessonSlots as $slot) {
            $breakSlots[] = $slot;
        }

        usort($breakSlots, fn (array $left, array $right): int => (
            [$left['start_time'], $left['end_time']]
            <=> [$right['start_time'], $right['end_time']]
        ));

        return array_values($breakSlots);
    }

    /**
     * @param  Collection<int, object>  $schedules
     */
    private function projectedEndTime(string $day, Collection $schedules, string $maxEndTime): string
    {
        $fixedBreaks = array_map(
            fn (array $period): array => [
                ...$period,
                'slot_type' => 'break',
            ],
            TimetablePeriodSchedule::NON_KBM_PERIODS,
        );

        foreach ($schedules as $schedule) {
            $startTime = substr((string) $schedule->jam_mulai, 0, 5);
            $endTime = substr((string) $schedule->jam_selesai, 0, 5);

            if ($this->isContainedInBreak($startTime, $endTime, $fixedBreaks)) {
                continue;
            }

            $cursor = $this->firstLessonStart($startTime, $fixedBreaks);
            $duration = max(1, (int) ($schedule->jumlah_jp ?? 1));

            for ($segment = 0; $segment < $duration && $cursor !== null; $segment++) {
                $slotEnd = TimetablePeriodSchedule::periodEnd($day, $cursor);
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
     * @param  array<string, array{
     *     start_time: string,
     *     end_time: string,
     *     slot_type: string,
     *     period_type: string,
     *     period_number: int|null,
     *     priority: int
     * }>  $lessonSlots
     */
    private function addLessonSlot(
        array &$lessonSlots,
        string $day,
        string $startTime,
        string $endTime,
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
                'slot_type' => 'lesson',
                'period_type' => 'lesson',
                'period_number' => TimetablePeriodSchedule::periodNumber(
                    $startTime,
                    count($lessonSlots) + 1,
                ),
                'priority' => $priority,
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $breakSlots
     */
    private function firstLessonStart(string $startTime, array $breakSlots): ?string
    {
        foreach ($breakSlots as $breakSlot) {
            if (
                $breakSlot['slot_type'] === 'break'
                && $startTime >= $breakSlot['start_time']
                && $startTime < $breakSlot['end_time']
            ) {
                return $breakSlot['end_time'];
            }
        }

        return $startTime;
    }

    /**
     * @param  array<int, array<string, mixed>>  $breakSlots
     */
    private function isContainedInBreak(string $startTime, string $endTime, array $breakSlots): bool
    {
        foreach ($breakSlots as $breakSlot) {
            if (
                $breakSlot['slot_type'] === 'break'
                && $startTime >= $breakSlot['start_time']
                && $endTime <= $breakSlot['end_time']
            ) {
                return true;
            }
        }

        return false;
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
     * @return array<string, mixed>|null
     */
    private function firstOverlappingBreak(string $startTime, string $endTime, array $breakSlots): ?array
    {
        foreach ($breakSlots as $breakSlot) {
            if (
                $breakSlot['slot_type'] === 'break'
                && $startTime < $breakSlot['end_time']
                && $endTime > $breakSlot['start_time']
            ) {
                return $breakSlot;
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $periods
     * @param  array<string, int>  $periodIds
     */
    private function periodIdForStart(
        string $day,
        string $startTime,
        array $periods,
        array $periodIds,
    ): int {
        $target = collect($periods)->first(fn (array $period): bool => (
            $period['start_time'] === $startTime
        ));

        $target ??= collect($periods)->first(fn (array $period): bool => (
            $period['slot_type'] === 'break'
            && $startTime >= $period['start_time']
            && $startTime < $period['end_time']
        ));

        $target ??= collect($periods)
            ->where('slot_type', 'lesson')
            ->sortBy(fn (array $period): int => abs(
                TimetablePeriodSchedule::durationMinutes($startTime, $period['start_time']),
            ))
            ->first();

        if ($target === null || ! isset($periodIds[$target['start_time']])) {
            throw new RuntimeException("Tidak ada slot tujuan untuk jadwal {$day} {$startTime}.");
        }

        return $periodIds[$target['start_time']];
    }

    private function slotKey(object $schedule): string
    {
        return implode('|', [
            $schedule->hari,
            $schedule->jam_mulai,
            $schedule->jam_selesai,
        ]);
    }
};
