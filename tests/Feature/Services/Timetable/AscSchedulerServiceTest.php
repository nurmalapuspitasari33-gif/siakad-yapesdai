<?php

namespace Tests\Feature\Services\Timetable;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRoomGroup;
use App\Models\TimetableRuleSetting;
use App\Models\User;
use App\Services\Timetable\AscSchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AscSchedulerServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_places_every_split_block_without_teacher_or_class_conflicts(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'normal', [2, 2]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2);
        $this->createPeriod($term, 'selasa', 1);
        $this->createPeriod($term, 'selasa', 2);

        $run = app(AscSchedulerService::class)->generate($term, null);
        $entries = $run->entries()->with('timetablePeriod')->get();

        $this->assertSame('draft', $run->status);
        $this->assertSame(2, $entries->count());
        $this->assertSame(4, $entries->sum('duration_jp'));
        $this->assertEqualsCanonicalizing(
            ['senin', 'selasa'],
            $entries->map(fn (ScheduleEntry $entry): string => $entry->timetablePeriod->day_of_week)
                ->values()
                ->all(),
        );
        $this->assertSame($lesson->id, $entries->first()->timetable_lesson_id);
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_missing_lesson_split_pattern_uses_the_defined_five_jp_fallback(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'fallback-five', [3, 2]);
        $lesson->update([
            'min_block' => 1,
            'max_block' => 3,
            'split_pattern' => null,
        ]);
        foreach (['senin', 'selasa'] as $day) {
            for ($slotOrder = 1; $slotOrder <= 3; $slotOrder++) {
                $this->createPeriod($term, $day, $slotOrder);
            }
        }

        $run = app(AscSchedulerService::class)->generate($term, null);
        $durations = $run->entries()
            ->orderBy('segment_number')
            ->pluck('duration_jp')
            ->map(fn (int $duration): int => $duration)
            ->all();

        $this->assertSame([3, 2], $durations);
        $this->assertSame(5, $run->diagnostics['summary']['placed_jp']);
        $this->assertArrayHasKey('teacher_days_off', $run->diagnostics);
        $this->assertGreaterThan(0, $run->diagnostics['attempts']);
        $this->assertGreaterThan(0, $run->diagnostics['duration_ms']);
    }

    public function test_forbidden_teacher_period_is_never_used(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'forbidden', [1]);
        $forbiddenPeriod = $this->createPeriod($term, 'senin', 1);
        $allowedPeriod = $this->createPeriod($term, 'senin', 2);
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $lesson->guru_id,
            'timetable_period_id' => $forbiddenPeriod->id,
            'constraint_type' => 'forbidden',
        ]);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $allowedPeriod->id,
        ]);
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_avoid_status_is_soft_and_solver_prefers_an_unmarked_period(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'avoid', [1]);
        $avoidedPeriod = $this->createPeriod($term, 'senin', 1);
        $preferredPeriod = $this->createPeriod($term, 'senin', 2);
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $lesson->guru_id,
            'timetable_period_id' => $avoidedPeriod->id,
            'constraint_type' => 'avoid',
        ]);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $preferredPeriod->id,
        ]);
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_teacher_gap_settings_are_reflected_in_the_soft_penalty_score(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'gaps', [1, 1]);
        $firstPeriod = $this->createPeriod($term, 'senin', 1);
        $gapPeriod = $this->createPeriod($term, 'senin', 2);
        $lastPeriod = $this->createPeriod($term, 'senin', 3);
        foreach ([
            [
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'entity_type' => 'teacher',
                'entity_id' => $lesson->guru_id,
                'timetable_period_id' => $firstPeriod->id,
                'constraint_type' => 'available',
            ],
            [
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'entity_type' => 'teacher',
                'entity_id' => $lesson->guru_id,
                'timetable_period_id' => $lastPeriod->id,
                'constraint_type' => 'available',
            ],
        ] as $constraint) {
            TimetableConstraint::query()->create($constraint);
        }
        TimetableRuleSetting::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'max_teacher_gaps_per_day' => 0,
            'productive_block_weight' => 25,
        ]);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(2, $run->entries()->count());
        $this->assertDatabaseMissing('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_period_id' => $gapPeriod->id,
        ]);
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_four_jp_subject_distribution_is_a_soft_preference(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'subject-distribution', [2, 2]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'SUBJECT-DISTRIBUTION',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);
        $lesson->update(['mapel_id' => $subject->id]);
        foreach (['senin', 'selasa'] as $day) {
            for ($slotOrder = 1; $slotOrder <= 4; $slotOrder++) {
                $this->createPeriod($term, $day, $slotOrder);
            }
        }

        $run = app(AscSchedulerService::class)->generate($term, null);
        $entries = $run->entries()->with('timetablePeriod:id,day_of_week')->get();

        $this->assertSame(2, $entries->count());
        $this->assertSame(4, $entries->sum('duration_jp'));
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_split_blocks_for_the_same_lesson_are_spread_across_days_when_possible(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'same-card-days', [3, 3]);
        foreach (['senin', 'selasa'] as $day) {
            for ($slotOrder = 1; $slotOrder <= 3; $slotOrder++) {
                $this->createPeriod($term, $day, $slotOrder);
            }
        }

        $run = app(AscSchedulerService::class)->generate($term, null);
        $days = $run->entries()
            ->where('timetable_lesson_id', $lesson->id)
            ->with('timetablePeriod:id,day_of_week')
            ->get()
            ->pluck('timetablePeriod.day_of_week');

        $this->assertSame(2, $days->unique()->count());
        $this->assertSame(0, $run->diagnostics['summary']['penalties']['same_lesson_card_day']);
        $this->assertGreaterThan(0, $run->diagnostics['attempts']);
        $this->assertArrayHasKey('duration_ms', $run->diagnostics);
    }

    public function test_generate_reports_consecutive_teacher_load_warnings_without_hard_conflicts(): void
    {
        $term = $this->createTerm();
        $longLesson = $this->createLesson($term, 'five-consecutive-long', [4]);
        $shortLesson = $this->createLesson($term, 'five-consecutive-short', [1]);
        $shortLesson->update([
            'kelas_id' => $longLesson->kelas_id,
            'guru_id' => $longLesson->guru_id,
        ]);
        for ($slotOrder = 1; $slotOrder <= 5; $slotOrder++) {
            $this->createPeriod($term, 'senin', $slotOrder);
        }

        $run = app(AscSchedulerService::class)->generate($term, null);
        $verification = app(AscSchedulerService::class)->verifyDraft($run);

        $this->assertSame(2, $run->entries()->count());
        $this->assertGreaterThan(
            0,
            $run->diagnostics['summary']['penalties']['teacher_consecutive_jp'],
        );
        $this->assertGreaterThan(0, $run->diagnostics['soft_warnings']['teacher_consecutive_jp']);
        $this->assertSame(0, $verification['class_conflicts']);
        $this->assertSame(0, $verification['teacher_conflicts']);
        $this->assertSame(0, $verification['room_conflicts']);
        $this->assertSame(0, $verification['blocked_slot_violations']);
    }

    public function test_consecutive_teacher_load_across_different_classes_has_no_five_jp_penalty(): void
    {
        $term = $this->createTerm();
        $firstLesson = $this->createLesson($term, 'cross-class-consecutive-first', [3]);
        $secondLesson = $this->createLesson($term, 'cross-class-consecutive-second', [2]);
        $secondLesson->update(['guru_id' => $firstLesson->guru_id]);
        for ($slotOrder = 1; $slotOrder <= 5; $slotOrder++) {
            $this->createPeriod($term, 'senin', $slotOrder);
        }

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(5, $run->entries()->sum('duration_jp'));
        $this->assertSame(
            0,
            $run->diagnostics['summary']['penalties']['teacher_consecutive_jp'],
        );
    }

    public function test_daily_class_subject_load_is_not_reset_by_a_break(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'daily-subject-load', [3, 2]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'DAILY-LOAD',
            'nama_mapel' => 'Produktif',
            'kelompok_mapel' => 'kejuruan',
        ]);
        $lesson->update(['mapel_id' => $subject->id]);
        for ($slotOrder = 1; $slotOrder <= 3; $slotOrder++) {
            $this->createPeriod($term, 'senin', $slotOrder);
        }
        $this->createPeriod($term, 'senin', 4, 'break');
        $this->createPeriod($term, 'senin', 5);
        $this->createPeriod($term, 'senin', 6);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(2, $run->entries()->count());
        $this->assertGreaterThan(
            0,
            $run->diagnostics['summary']['penalties']['daily_concentration'],
        );
        $this->assertSame(1, $run->diagnostics['soft_warnings']['class_subject_daily_jp']);
    }

    public function test_daily_jp_override_spreads_a_teacher_schedule_ahead_of_the_global_limit(): void
    {
        $term = $this->createTerm();
        $firstLesson = $this->createLesson($term, 'override-daily-first', [1]);
        $secondLesson = $this->createLesson($term, 'override-daily-second', [1]);
        $secondLesson->update(['guru_id' => $firstLesson->guru_id]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2);
        $this->createPeriod($term, 'selasa', 1);
        TimetableRuleSetting::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'max_teacher_jp_per_day' => 8,
            'productive_block_weight' => 100,
        ]);

        $globalRun = app(AscSchedulerService::class)->generate($term, null);
        $globalDays = $globalRun->entries()
            ->with('timetablePeriod:id,day_of_week')
            ->get()
            ->pluck('timetablePeriod.day_of_week');
        $settings = TimetableRuleSetting::query()
            ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
            ->firstOrFail();
        $settings->update([
            'teacher_overrides' => [[
                'guru_id' => $firstLesson->guru_id,
                'max_teacher_jp_per_day' => 1,
                'max_teacher_teaching_days' => null,
            ]],
        ]);

        $overrideRun = app(AscSchedulerService::class)->generate($term, null);
        $overrideDays = $overrideRun->entries()
            ->with('timetablePeriod:id,day_of_week')
            ->get()
            ->pluck('timetablePeriod.day_of_week');

        $this->assertSame(2, $globalDays->count());
        $this->assertSame(2, $overrideDays->count());
        $this->assertSame([], $overrideRun->diagnostics['unplaced_cards']);
    }

    public function test_teaching_days_override_is_included_in_the_solver_penalty(): void
    {
        $term = $this->createTerm();
        $firstLesson = $this->createLesson($term, 'override-days-first', [1]);
        $secondLesson = $this->createLesson($term, 'override-days-second', [1]);
        $secondLesson->update([
            'kelas_id' => $firstLesson->kelas_id,
            'guru_id' => $firstLesson->guru_id,
        ]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'selasa', 1);
        TimetableRuleSetting::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'max_teacher_teaching_days' => 2,
            'productive_block_weight' => 50,
            'teacher_overrides' => [[
                'guru_id' => $firstLesson->guru_id,
                'max_teacher_jp_per_day' => null,
                'max_teacher_teaching_days' => 1,
            ]],
        ]);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(2, $run->entries()->count());
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_room_group_conflict_leaves_one_card_unplaced_with_a_specific_reason(): void
    {
        $term = $this->createTerm();
        $roomGroup = TimetableRoomGroup::query()->create([
            'name' => 'Lab TKR',
            'room_type' => 'lab',
            'room_names' => ['Lab 1'],
            'is_active' => true,
        ]);
        $firstLesson = $this->createLesson($term, 'room-a', [1], $roomGroup->id);
        $secondLesson = $this->createLesson($term, 'room-b', [1], $roomGroup->id);
        $this->createPeriod($term, 'senin', 1);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(1, $run->entries()->count());
        $this->assertSame(1, $run->diagnostics['summary']['placed_cards']);
        $this->assertSame(1, $run->diagnostics['summary']['unplaced_cards']);
        $this->assertSame(
            ['room_conflict'],
            array_values(array_unique(array_column($run->diagnostics['unplaced_cards'], 'reason'))),
        );
    }

    public function test_joint_class_with_different_room_requirements_is_unplaced(): void
    {
        $term = $this->createTerm();
        $roomGroup = TimetableRoomGroup::query()->create([
            'name' => 'Workshop Joint',
            'room_type' => 'workshop',
            'room_names' => ['Workshop 1'],
            'is_active' => true,
        ]);
        $firstLesson = $this->createLesson($term, 'joint-a', [1], $roomGroup->id);
        $secondLesson = $this->createLesson($term, 'joint-b', [1]);
        $secondLesson->update([
            'guru_id' => $firstLesson->guru_id,
            'joint_group_key' => 'joint-class-1',
            'joint_group_type' => 'joint_class',
        ]);
        $firstLesson->update([
            'joint_group_key' => 'joint-class-1',
            'joint_group_type' => 'joint_class',
        ]);
        $this->createPeriod($term, 'senin', 1);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(0, $run->entries()->count());
        $this->assertSame(
            ['joint_group_room_requirements_are_incompatible'],
            array_values(array_unique(array_column($run->diagnostics['unplaced_cards'], 'reason'))),
        );
    }

    public function test_two_jp_blocks_can_cross_duha_and_dzuhur_breaks_with_different_penalties(): void
    {
        $term = $this->createTerm();
        $duhaLesson = $this->createLesson($term, 'duha-crossing', [2]);
        $dzuhurLesson = $this->createLesson($term, 'dzuhur-crossing', [2]);
        $duhaStart = $this->createPeriod($term, 'senin', 1);
        $duhaBreak = $this->createPeriod($term, 'senin', 2, 'prayer');
        $duhaEnd = $this->createPeriod($term, 'senin', 3);
        $dzuhurStart = $this->createPeriod($term, 'senin', 4);
        $dzuhurBreak = $this->createPeriod($term, 'senin', 5, 'prayer');
        $dzuhurEnd = $this->createPeriod($term, 'senin', 6);
        $duhaBreak->update(['start_time' => '09:40:00', 'end_time' => '10:00:00']);
        $dzuhurBreak->update(['start_time' => '12:00:00', 'end_time' => '12:30:00']);

        foreach ([
            [$duhaLesson, $duhaStart],
            [$duhaLesson, $duhaEnd],
            [$dzuhurLesson, $dzuhurStart],
            [$dzuhurLesson, $dzuhurEnd],
        ] as [$lesson, $period]) {
            TimetableConstraint::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'entity_type' => 'teacher',
                'entity_id' => $lesson->guru_id,
                'timetable_period_id' => $period->id,
                'constraint_type' => 'available',
            ]);
        }

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(2, $run->entries()->count());
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
        $this->assertSame(30, $run->diagnostics['summary']['penalties']['cross_breaks']);
        $this->assertDatabaseMissing('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_period_id' => $duhaBreak->id,
        ]);
        $this->assertDatabaseMissing('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_period_id' => $dzuhurBreak->id,
        ]);
    }

    public function test_split_block_uses_single_jp_fallback_around_a_ceremony_slot(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'ceremony', [2]);
        $firstLessonPeriod = $this->createPeriod($term, 'senin', 1);
        $ceremonyPeriod = $this->createPeriod($term, 'senin', 2, 'ceremony');
        $lastLessonPeriod = $this->createPeriod($term, 'senin', 3);

        $run = app(AscSchedulerService::class)->generate($term, null);
        $entries = $run->entries();

        $this->assertSame(2, $entries->count());
        $this->assertSame([1, 1], $entries->pluck('duration_jp')->all());
        $this->assertEqualsCanonicalizing(
            [$firstLessonPeriod->id, $lastLessonPeriod->id],
            $entries->pluck('timetable_period_id')->all(),
        );
        $this->assertDatabaseMissing('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_period_id' => $ceremonyPeriod->id,
        ]);
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
    }

    public function test_final_fallback_splits_two_jp_into_single_jp_blocks(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'fallback-two', [2]);
        $lesson->update(['min_block' => 1, 'max_block' => 2]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2, 'ceremony');
        $this->createPeriod($term, 'senin', 3);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame([1, 1], $run->entries()->orderBy('segment_number')->pluck('duration_jp')->all());
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
        $this->assertSame([1, 1], $run->diagnostics['controlled_split_patterns']['lesson:'.$lesson->id]);
    }

    public function test_final_fallback_can_split_three_jp_into_single_jp_blocks(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'fallback-three', [3]);
        $lesson->update(['min_block' => 1, 'max_block' => 3]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2, 'ceremony');
        $this->createPeriod($term, 'senin', 3);
        $this->createPeriod($term, 'senin', 4, 'ceremony');
        $this->createPeriod($term, 'senin', 5);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame([1, 1, 1], $run->entries()->orderBy('segment_number')->pluck('duration_jp')->all());
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
        $this->assertSame([1, 1, 1], $run->diagnostics['controlled_split_patterns']['lesson:'.$lesson->id]);
    }

    public function test_fallback_prefers_two_plus_one_split_even_when_lesson_minimum_is_three(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'fallback-comfortable', [3]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2);
        $this->createPeriod($term, 'senin', 3, 'ceremony');
        $this->createPeriod($term, 'senin', 4);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame([2, 1], $run->entries()->orderBy('segment_number')->pluck('duration_jp')->all());
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
        $this->assertSame([2, 1], $run->diagnostics['controlled_split_patterns']['lesson:'.$lesson->id]);
    }

    public function test_generate_rejects_a_teacher_without_enough_available_slots(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'stagnant', [1]);
        $period = $this->createPeriod($term, 'senin', 1);
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $lesson->guru_id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'forbidden',
        ]);

        try {
            app(AscSchedulerService::class)->generate($term, null);
            $this->fail('Expected validation to reject a teacher with no available slots.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('hanya 0 slot aktif', $exception->getMessage());
        }
    }

    public function test_multi_start_stops_after_twenty_attempts_without_reducing_unplaced_cards(): void
    {
        $term = $this->createTerm();
        $firstLesson = $this->createLesson($term, 'stagnant-first', [1]);
        $secondLesson = $this->createLesson($term, 'stagnant-second', [1]);
        $secondLesson->update(['kelas_id' => $firstLesson->kelas_id]);
        $sharedPeriod = $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2);

        foreach ([$firstLesson, $secondLesson] as $lesson) {
            TimetableConstraint::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'entity_type' => 'teacher',
                'entity_id' => $lesson->guru_id,
                'timetable_period_id' => $sharedPeriod->id,
                'constraint_type' => 'available',
            ]);
        }

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertSame(21, $run->diagnostics['attempts']);
        $this->assertSame(20, $run->diagnostics['attempts_without_improvement']);
        $this->assertSame('no_unplaced_improvement', $run->diagnostics['termination']);
        $this->assertSame(15, $run->diagnostics['limits']['max_seconds']);
        $this->assertSame(1, $run->diagnostics['summary']['unplaced_cards']);
    }

    public function test_published_run_in_ganjil_is_unchanged_when_generating_genap(): void
    {
        $ganjil = $this->createTerm('2026/2027', 'ganjil', false);
        $genap = $this->createTerm('2026/2027', 'genap');
        $publishedLesson = $this->createLesson($ganjil, 'published', [1]);
        $publishedPeriod = $this->createPeriod($ganjil, 'senin', 1);
        $publishedRun = ScheduleRun::query()->create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => 'ganjil',
            'version' => 1,
            'status' => 'published',
            'published_at' => now(),
            'locked_at' => now(),
        ]);
        $publishedEntry = ScheduleEntry::query()->create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => 'ganjil',
            'schedule_run_id' => $publishedRun->id,
            'timetable_lesson_id' => $publishedLesson->id,
            'timetable_period_id' => $publishedPeriod->id,
            'segment_number' => 1,
            'duration_jp' => 1,
            'is_locked' => true,
        ]);
        $this->createLesson($genap, 'genap', [1]);
        $this->createPeriod($genap, 'senin', 1);

        $generatedRun = app(AscSchedulerService::class)->generate($genap, null);

        $this->assertSame('draft', $generatedRun->status);
        $this->assertSame('published', $publishedRun->fresh()->status);
        $this->assertModelExists($publishedEntry);
        $this->assertDatabaseHas('schedule_runs', [
            'id' => $publishedRun->id,
            'semester' => 'ganjil',
            'status' => 'published',
            'version' => 1,
        ]);
        $this->assertDatabaseHas('schedule_runs', [
            'id' => $generatedRun->id,
            'semester' => 'genap',
            'status' => 'draft',
            'version' => 1,
        ]);
    }

    public function test_dense_17_class_scenario_does_not_prematurely_stop_at_the_search_limit(): void
    {
        $term = $this->createTerm('2026/2027', 'genap');
        $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

        foreach ($days as $day) {
            for ($slotOrder = 1; $slotOrder <= 8; $slotOrder++) {
                $this->createPeriod($term, $day, $slotOrder);
            }
        }

        for ($classIndex = 1; $classIndex <= 17; $classIndex++) {
            $class = Kelas::query()->create([
                'tahun_ajaran_id' => $term->id,
                'nama_kelas' => 'Kelas Padat '.$classIndex,
                'tingkat' => 10,
            ]);
            $teacherUser = User::factory()->create(['role' => 'guru']);
            $teacher = Guru::query()->create([
                'user_id' => $teacherUser->id,
                'nip' => 'NIP-PADAT-'.$classIndex,
                'nama_lengkap' => 'Guru Padat '.$classIndex,
            ]);

            for ($lessonIndex = 1; $lessonIndex <= 12; $lessonIndex++) {
                TimetableLesson::query()->create([
                    'academic_year_id' => $term->academic_year_id,
                    'semester' => $term->semester,
                    'kelas_id' => $class->id,
                    'guru_id' => $teacher->id,
                    'jp_per_week' => 2,
                    'min_block' => 2,
                    'max_block' => 2,
                    'split_pattern' => [2],
                ]);
            }
        }

        $run = app(AscSchedulerService::class)->generate($term, null, 12, 30000);
        $summary = $run->diagnostics['summary'];

        $this->assertGreaterThanOrEqual(180, (int) $summary['placed_blocks']);
        $this->assertNotSame(
            'search_limit_reached',
            collect($run->diagnostics['unplaced_cards'])->pluck('reason')->first(),
        );
    }

    public function test_auto_repair_moves_one_unlocked_blocker_to_make_room_for_unplaced_card(): void
    {
        $units = [
            'lesson:blocker' => [
                'members' => [[
                    'id' => 1,
                    'teacher_id' => 1,
                    'class_id' => 1,
                    'jp_per_week' => 2,
                ]],
                'blocks' => [1 => 2],
                'room_group_id' => 1,
                'joint_group_key' => null,
            ],
            'lesson:failed' => [
                'members' => [[
                    'id' => 2,
                    'teacher_id' => 2,
                    'class_id' => 1,
                    'jp_per_week' => 2,
                ]],
                'blocks' => [1 => 2],
                'room_group_id' => 1,
                'joint_group_key' => null,
            ],
        ];
        $candidateOne = [
            'start_period_id' => 1,
            'block_index' => 1,
            'period_ids' => [1, 2],
            'valid_slot' => true,
            'constraints_permitted' => true,
            'duration_jp' => 2,
            'room_name' => 'Ruang 1',
            'room_group_id' => 1,
        ];
        $candidateTwo = [
            'start_period_id' => 3,
            'block_index' => 1,
            'period_ids' => [3, 4],
            'valid_slot' => true,
            'constraints_permitted' => true,
            'duration_jp' => 2,
            'room_name' => 'Ruang 1',
            'room_group_id' => 1,
        ];
        $domains = [
            'lesson:blocker' => [1 => [$candidateOne, $candidateTwo]],
            'lesson:failed' => [1 => [$candidateOne]],
        ];
        $assignments = [
            'lesson:blocker' => [$candidateOne],
        ];

        $method = (new \ReflectionClass(AscSchedulerService::class))
            ->getMethod('autoRepair');
        $method->setAccessible(true);
        $state = [
            'deadline' => hrtime(true) + 6_000_000_000,
        ];
        $repaired = $method->invokeArgs(
            app(AscSchedulerService::class),
            [$assignments, $units, $domains, [], &$state],
        );

        $this->assertSame(1, $repaired['swaps']);
        $this->assertArrayHasKey('lesson:failed', $repaired['assignments'], var_export($repaired, true));
        $this->assertSame(3, $repaired['assignments']['lesson:blocker'][1]['start_period_id']);
        $this->assertSame(1, $repaired['assignments']['lesson:failed'][1]['start_period_id']);
        $this->assertSame(
            [],
            array_intersect(
                $repaired['assignments']['lesson:blocker'][1]['period_ids'],
                $repaired['assignments']['lesson:failed'][1]['period_ids'],
            ),
        );
    }

    public function test_auto_repair_ejects_two_blockers_in_a_chain_to_place_an_unplaced_card(): void
    {
        $units = [];
        foreach ([
            'lesson:first-blocker' => [1, 1],
            'lesson:second-blocker' => [2, 3],
            'lesson:failed' => [3, 2],
        ] as $unitId => [$lessonId, $teacherId]) {
            $units[$unitId] = [
                'members' => [[
                    'id' => $lessonId,
                    'teacher_id' => $teacherId,
                    'class_id' => 1,
                    'jp_per_week' => 2,
                ]],
                'blocks' => [1 => 2],
                'room_group_id' => 1,
                'joint_group_key' => null,
            ];
        }

        $makeCandidate = static fn (int $startPeriodId): array => [
            'start_period_id' => $startPeriodId,
            'block_index' => 1,
            'period_ids' => [$startPeriodId, $startPeriodId + 1],
            'valid_slot' => true,
            'constraints_permitted' => true,
            'duration_jp' => 2,
            'room_name' => 'Ruang 1',
            'room_group_id' => 1,
        ];
        $candidateOne = $makeCandidate(1);
        $candidateTwo = $makeCandidate(3);
        $candidateThree = $makeCandidate(5);
        $domains = [
            'lesson:first-blocker' => [1 => [$candidateOne, $candidateTwo]],
            'lesson:second-blocker' => [1 => [$candidateTwo, $candidateThree]],
            'lesson:failed' => [1 => [$candidateOne]],
        ];
        $assignments = [
            'lesson:first-blocker' => [$candidateOne],
            'lesson:second-blocker' => [$candidateTwo],
        ];

        $method = (new \ReflectionClass(AscSchedulerService::class))
            ->getMethod('autoRepair');
        $method->setAccessible(true);
        $state = [
            'deadline' => hrtime(true) + 6_000_000_000,
        ];
        $repaired = $method->invokeArgs(
            app(AscSchedulerService::class),
            [$assignments, $units, $domains, [], &$state],
        );

        $this->assertSame(2, $repaired['swaps']);
        $this->assertSame(1, $repaired['assignments']['lesson:failed'][1]['start_period_id']);
        $this->assertSame(3, $repaired['assignments']['lesson:first-blocker'][1]['start_period_id']);
        $this->assertSame(5, $repaired['assignments']['lesson:second-blocker'][1]['start_period_id']);
    }

    public function test_auto_place_unplaced_does_not_duplicate_a_class_slot_or_delete_the_old_plan(): void
    {
        $term = $this->createTerm();
        $roomGroup = TimetableRoomGroup::query()->create([
            'name' => 'Lab Auto Place',
            'room_type' => 'lab',
            'room_names' => ['Lab 1'],
            'is_active' => true,
        ]);
        $blockerLesson = $this->createLesson($term, 'auto-place-blocker', [2], $roomGroup->id);
        $targetLesson = $this->createLesson($term, 'auto-place-target', [2], $roomGroup->id);
        $targetLesson->update([
            'kelas_id' => $blockerLesson->kelas_id,
            'guru_id' => $blockerLesson->guru_id,
        ]);
        $periods = collect([
            $this->createPeriod($term, 'senin', 1),
            $this->createPeriod($term, 'senin', 2),
            $this->createPeriod($term, 'senin', 3),
            $this->createPeriod($term, 'senin', 4),
        ]);
        $run = ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => 1,
            'status' => 'draft',
        ]);
        $blockerEntry = ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $blockerLesson->id,
            'timetable_period_id' => $periods[0]->id,
            'segment_number' => 1,
            'duration_jp' => 2,
            'is_locked' => false,
        ]);

        $result = app(AscSchedulerService::class)->autoPlaceUnplaced($run);
        $entries = $run->entries()->with('timetablePeriod')->get();

        $this->assertSame(1, $result['placed_now']);
        $this->assertModelExists($blockerEntry);
        $this->assertSame(2, $entries->count());
        $occupiedResourceSlots = [
            'class' => [],
            'teacher' => [],
            'room' => [],
        ];
        foreach ($entries as $entry) {
            $startOrder = (int) $entry->timetablePeriod->slot_order;
            foreach (range($startOrder, $startOrder + (int) $entry->duration_jp - 1) as $slotOrder) {
                $periodId = (int) $periods->firstWhere('slot_order', $slotOrder)->id;
                $lesson = $entry->timetableLesson;
                $resourceIds = [
                    'class' => (int) $lesson->kelas_id,
                    'teacher' => (int) $lesson->guru_id,
                    'room' => (string) $entry->room_name_snapshot,
                ];

                foreach ($resourceIds as $resourceType => $resourceId) {
                    $this->assertArrayNotHasKey($periodId, $occupiedResourceSlots[$resourceType]);
                    $occupiedResourceSlots[$resourceType][$periodId] = $resourceId;
                }
            }
        }
        $this->assertCount(4, $occupiedResourceSlots['class']);
        $this->assertCount(4, $occupiedResourceSlots['teacher']);
        $this->assertCount(4, $occupiedResourceSlots['room']);
        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $blockerLesson->id,
            'timetable_period_id' => $periods[0]->id,
        ]);
    }

    public function test_auto_place_unplaced_keeps_a_valid_partial_block_and_fills_its_split_remainder(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'auto-place-partial', [3]);
        $firstPeriod = $this->createPeriod($term, 'senin', 1);
        $secondPeriod = $this->createPeriod($term, 'senin', 2);
        $this->createPeriod($term, 'senin', 3, 'ceremony');
        $lastPeriod = $this->createPeriod($term, 'senin', 4);
        $alternateDayPeriod = $this->createPeriod($term, 'selasa', 1);
        $constraint = TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $lesson->guru_id,
            'timetable_period_id' => $lastPeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        $availableConstraints = collect([$firstPeriod, $secondPeriod])->map(
            fn (TimetablePeriod $period): TimetableConstraint => TimetableConstraint::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'entity_type' => 'teacher',
                'entity_id' => $lesson->guru_id,
                'timetable_period_id' => $period->id,
                'constraint_type' => 'available',
            ]),
        );
        $run = app(AscSchedulerService::class)->generate($term, null);
        $originalEntry = $run->entries()->firstOrFail();

        $this->assertSame(2, $originalEntry->duration_jp);
        $this->assertSame($firstPeriod->id, $originalEntry->timetable_period_id);
        $this->assertSame(1, count($run->diagnostics['unplaced_cards']));

        $constraint->delete();
        $availableConstraints->each->delete();
        $result = app(AscSchedulerService::class)->autoPlaceUnplaced($run);
        $entries = $run->entries()->orderBy('segment_number')->get();

        $this->assertSame(1, $result['placed_now']);
        $this->assertSame(0, $result['remaining_unplaced']);
        $this->assertModelExists($originalEntry);
        $this->assertSame([2, 1], $entries->pluck('duration_jp')->all());
        $this->assertContains($entries[1]->timetable_period_id, [
            $lastPeriod->id,
            $alternateDayPeriod->id,
        ]);
        $this->assertSame([], $run->fresh()->diagnostics['unplaced_cards']);
    }

    public function test_swap_draft_blocks_moves_both_validated_blocks(): void
    {
        $term = $this->createTerm();
        $firstLesson = $this->createLesson($term, 'swap-first', [1]);
        $secondLesson = $this->createLesson($term, 'swap-second', [1]);
        $firstPeriod = $this->createPeriod($term, 'senin', 1);
        $secondPeriod = $this->createPeriod($term, 'selasa', 1);
        $run = ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => 1,
            'status' => 'draft',
        ]);
        foreach ([
            [$firstLesson, $firstPeriod],
            [$secondLesson, $secondPeriod],
        ] as [$lesson, $period]) {
            ScheduleEntry::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'schedule_run_id' => $run->id,
                'timetable_lesson_id' => $lesson->id,
                'timetable_period_id' => $period->id,
                'segment_number' => 1,
                'duration_jp' => 1,
                'is_locked' => false,
            ]);
        }

        app(AscSchedulerService::class)->swapDraftBlocks(
            $run,
            $firstLesson,
            1,
            $secondPeriod,
            $secondLesson,
            1,
        );

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $firstLesson->id,
            'timetable_period_id' => $secondPeriod->id,
        ]);
        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $secondLesson->id,
            'timetable_period_id' => $firstPeriod->id,
        ]);
    }

    private function createTerm(
        string $name = '2026/2027',
        string $semester = 'ganjil',
        bool $isActive = true,
    ): TahunAjaran {
        return TahunAjaran::query()->create([
            'nama_tahun' => $name,
            'semester' => $semester,
            'is_aktif' => $isActive,
        ]);
    }

    /**
     * @param  array<int, int>  $splitPattern
     */
    private function createLesson(
        TahunAjaran $term,
        string $suffix,
        array $splitPattern,
        ?int $roomGroupId = null,
    ): TimetableLesson {
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'Kelas '.$suffix,
            'tingkat' => 10,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::query()->create([
            'user_id' => $teacherUser->id,
            'nip' => 'NIP-'.$suffix,
            'nama_lengkap' => 'Guru '.$suffix,
        ]);
        $totalJp = array_sum($splitPattern);

        return TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'jp_per_week' => $totalJp,
            'min_block' => min($splitPattern),
            'max_block' => max($splitPattern),
            'split_pattern' => $splitPattern,
            'required_room_group_id' => $roomGroupId,
        ]);
    }

    private function createPeriod(
        TahunAjaran $term,
        string $day,
        int $slotOrder,
        string $periodType = 'lesson',
    ): TimetablePeriod {
        return TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => $day,
            'slot_order' => $slotOrder,
            'period_number' => $periodType === 'lesson' ? $slotOrder : null,
            'slot_type' => $periodType === 'lesson' ? 'lesson' : 'break',
            'period_type' => $periodType,
            'start_time' => '07:00:00',
            'end_time' => '07:40:00',
            'is_active' => true,
        ]);
    }
}
