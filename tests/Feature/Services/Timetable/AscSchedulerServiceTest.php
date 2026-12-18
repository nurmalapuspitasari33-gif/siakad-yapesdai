<?php

namespace Tests\Feature\Services\Timetable;

use App\Models\Guru;
use App\Models\Kelas;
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
        $this->assertSame(
            ['senin', 'selasa'],
            $entries->map(fn (ScheduleEntry $entry): string => $entry->timetablePeriod->day_of_week)
                ->sort()
                ->values()
                ->all(),
        );
        $this->assertSame($lesson->id, $entries->first()->timetable_lesson_id);
        $this->assertSame([], $run->diagnostics['unplaced_cards']);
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
        $this->assertDatabaseMissing('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_period_id' => $forbiddenPeriod->id,
        ]);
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
        $this->assertDatabaseMissing('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_period_id' => $avoidedPeriod->id,
        ]);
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
        $this->assertSame(25, $run->diagnostics['summary']['penalties']['teacher_gaps']);
        $this->assertSame(25, $run->diagnostics['summary']['penalties']['teacher_gap_limit']);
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
        $this->assertContains(
            $run->diagnostics['unplaced_cards'][0]['timetable_lesson_id'],
            [$firstLesson->id, $secondLesson->id],
        );
        $this->assertSame('resource_conflict', $run->diagnostics['unplaced_cards'][0]['reason']);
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

    public function test_a_split_block_cannot_cross_a_break_slot(): void
    {
        $term = $this->createTerm();
        $lesson = $this->createLesson($term, 'break', [2]);
        $this->createPeriod($term, 'senin', 1);
        $this->createPeriod($term, 'senin', 2, 'break');
        $this->createPeriod($term, 'senin', 3);

        $run = app(AscSchedulerService::class)->generate($term, null);

        $this->assertDatabaseCount('schedule_entries', 0);
        $this->assertSame($lesson->id, $run->diagnostics['unplaced_cards'][0]['timetable_lesson_id']);
        $this->assertSame('no_contiguous_lesson_slot', $run->diagnostics['unplaced_cards'][0]['reason']);
    }

    public function test_published_run_in_ganjil_is_unchanged_when_generating_genap(): void
    {
        $ganjil = $this->createTerm('2026/2027', 'ganjil');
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

    private function createTerm(string $name = '2026/2027', string $semester = 'ganjil'): TahunAjaran
    {
        return TahunAjaran::query()->create([
            'nama_tahun' => $name,
            'semester' => $semester,
            'is_aktif' => false,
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
