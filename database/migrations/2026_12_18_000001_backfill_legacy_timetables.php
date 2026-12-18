<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $dayOrder = [
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            'sabtu' => 6,
            'minggu' => 7,
        ];

        DB::table('tahun_ajarans')
            ->orderBy('id')
            ->chunkById(100, function ($terms) use ($dayOrder): void {
                foreach ($terms as $term) {
                    $schedules = DB::table('jadwals')
                        ->where('tahun_ajaran_id', $term->id)
                        ->where('semester', $term->semester)
                        ->orderBy('id')
                        ->get();

                    if ($schedules->isEmpty()) {
                        continue;
                    }

                    DB::transaction(function () use ($term, $schedules, $dayOrder): void {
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

                        $slots = $this->orderedSlots($schedules, $dayOrder);
                        $periodIds = [];
                        $slotOrderByDay = [];
                        $periodNumberByDayAndStart = [];

                        foreach ($slots as $slot) {
                            $day = (string) $slot->hari;
                            $slotOrderByDay[$day] = ($slotOrderByDay[$day] ?? 0) + 1;
                            $periodNumberByDayAndStart[$day] ??= [];
                            $periodNumberByDayAndStart[$day][(string) $slot->jam_mulai] ??=
                                count($periodNumberByDayAndStart[$day]) + 1;

                            $periodIds[$this->slotKey($slot)] = DB::table('timetable_periods')
                                ->insertGetId([
                                    'academic_year_id' => $term->academic_year_id,
                                    'semester' => $term->semester,
                                    'day_of_week' => $day,
                                    'slot_order' => $slotOrderByDay[$day],
                                    'period_number' => $periodNumberByDayAndStart[$day][(string) $slot->jam_mulai],
                                    'slot_type' => 'lesson',
                                    'start_time' => $slot->jam_mulai,
                                    'end_time' => $slot->jam_selesai,
                                    'is_active' => true,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ]);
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
     * @param  array<string, int>  $dayOrder
     * @return Collection<int, object>
     */
    private function orderedSlots(Collection $schedules, array $dayOrder): Collection
    {
        return $schedules
            ->unique(fn (object $schedule): string => $this->slotKey($schedule))
            ->sortBy(fn (object $schedule): string => sprintf(
                '%02d|%s|%s',
                $dayOrder[(string) $schedule->hari] ?? 99,
                $schedule->jam_mulai,
                $schedule->jam_selesai,
            ))
            ->values();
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
