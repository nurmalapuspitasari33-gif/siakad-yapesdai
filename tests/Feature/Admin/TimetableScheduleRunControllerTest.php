<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRoomGroup;
use App\Models\TugasMengajar;
use App\Models\User;
use App\Services\Timetable\AscSchedulerService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TimetableScheduleRunControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_saved_draft_entries_without_publishing_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
        ]);
        Jadwal::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $lesson->kelas_id,
            'guru_id' => $lesson->guru_id,
            'hari' => 'selasa',
            'jam_mulai' => '07:40:00',
            'jam_selesai' => '08:20:00',
            'jumlah_jp' => 1,
            'status' => 'published',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.timetable.runs.preview', $run))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Jadwal/Print')
                ->where('preview', true)
                ->where('draftInfo.version', 1)
                ->where('draftInfo.status', 'draft')
                ->where('draftInfo.placed_blocks', 1)
                ->has('jadwals', 1)
                ->where('jadwals.0.hari', 'senin')
                ->where('jadwals.0.jam_ke_mulai', 1)
                ->where('jadwals.0.kelas_id', $lesson->kelas_id));

        $this->assertDatabaseCount('jadwals', 1);
        $this->assertDatabaseHas('schedule_runs', [
            'id' => $run->id,
            'status' => 'draft',
        ]);
    }

    public function test_teacher_cannot_preview_a_schedule_run(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $term = $this->createTerm();
        $run = $this->createRun($term, 1, 'draft');

        $this->actingAs($teacher)
            ->get(route('admin.timetable.runs.preview', $run))
            ->assertForbidden();
    }

    public function test_draft_review_includes_inactive_periods_and_resource_constraints_for_block_placement(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $lessonPeriod] = $this->createLessonAndPeriod($term);
        $breakPeriod = TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => 2,
            'period_number' => null,
            'slot_type' => 'break',
            'period_type' => 'break',
            'start_time' => '07:40:00',
            'end_time' => '08:00:00',
            'is_active' => false,
        ]);
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $lesson->guru_id,
            'timetable_period_id' => $lessonPeriod->id,
            'constraint_type' => 'available',
        ]);
        $run = $this->createRun($term, 1, 'draft');

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('period_options.0.slot_type', 'lesson')
            ->assertJsonPath('period_options.1.id', $breakPeriod->id)
            ->assertJsonPath('period_options.1.is_active', false)
            ->assertJsonPath('constraints.0.entity_type', 'teacher')
            ->assertJsonPath('constraints.0.entity_id', $lesson->guru_id);
    }

    public function test_admin_can_auto_place_unplaced_cards_without_moving_locked_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lockedLesson, $lockedPeriod] = $this->createLessonAndPeriod($term);
        $freePeriod = $this->createAdditionalPeriod($term, 'selasa', 1);
        $unplacedClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X AKL',
            'tingkat' => 10,
        ]);
        $unplacedTeacherUser = User::factory()->create(['role' => 'guru']);
        $unplacedTeacher = Guru::query()->create([
            'user_id' => $unplacedTeacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru AKL',
        ]);
        $unplacedLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $unplacedClass->id,
            'guru_id' => $unplacedTeacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lockedLesson->id,
            'timetable_period_id' => $lockedPeriod->id,
            'segment_number' => 1,
            'duration_jp' => 1,
            'is_locked' => true,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.auto-place-unplaced', $run))
            ->assertOk()
            ->assertJsonPath('placed_now', 1);

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lockedLesson->id,
            'timetable_period_id' => $lockedPeriod->id,
            'is_locked' => true,
        ]);
        $unplacedEntry = ScheduleEntry::query()
            ->where('schedule_run_id', $run->id)
            ->where('timetable_lesson_id', $unplacedLesson->id)
            ->where('is_locked', false)
            ->sole();
        $this->assertNotNull($unplacedEntry->timetable_period_id);
    }

    public function test_admin_can_generate_list_inspect_clone_and_delete_draft_runs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        $this->createAdditionalPeriod($term, 'senin', 2);

        $generated = $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertCreated()
            ->assertJsonPath('run.status', 'draft')
            ->assertJsonPath('run.version', 1)
            ->assertJsonPath('run.entries_count', 1)
            ->assertJsonPath('run.diagnostics.attempts', 1)
            ->assertJsonPath('run.diagnostics.limits.max_seconds', 20)
            ->assertJsonStructure(['run' => ['diagnostics' => ['duration_ms']]]);
        $runId = $generated->json('run.id');

        $this->getJson(route('admin.timetable.runs.index', $this->termPayload($term)))
            ->assertOk()
            ->assertJsonCount(1, 'runs')
            ->assertJsonPath('runs.0.id', $runId);

        $this->getJson(route('admin.timetable.runs.show', $runId))
            ->assertOk()
            ->assertJsonPath('run.id', $runId)
            ->assertJsonCount(1, 'run.entries');

        $cloned = $this->postJson(route('admin.timetable.runs.clone', $runId))
            ->assertCreated()
            ->assertJsonPath('run.status', 'draft')
            ->assertJsonPath('run.version', 2)
            ->assertJsonPath('run.entries_count', 1);
        $cloneId = $cloned->json('run.id');

        $this->deleteJson(route('admin.timetable.runs.destroy', $cloneId))
            ->assertNoContent();

        $this->assertDatabaseHas('schedule_runs', [
            'id' => $runId,
            'semester' => $term->semester,
            'status' => 'draft',
            'version' => 1,
        ]);
        $this->assertDatabaseMissing('schedule_runs', ['id' => $cloneId]);
    }

    public function test_admin_solver_snapshot_contains_whole_block_candidates_across_duha(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $firstPeriod] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => 2,
            'period_number' => 0,
            'slot_type' => 'break',
            'period_type' => 'duha',
            'start_time' => '07:40:00',
            'end_time' => '08:20:00',
            'is_active' => false,
        ]);
        $lastPeriod = $this->createAdditionalPeriod($term, 'senin', 3);

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.solver.snapshot', $this->termPayload($term)))
            ->assertOk()
            ->assertJsonPath('snapshot.units.0.blocks.0.duration_jp', 2)
            ->assertJsonPath('snapshot.units.0.blocks.0.candidates.0.period_ids.0', $firstPeriod->id)
            ->assertJsonPath('snapshot.units.0.blocks.0.candidates.0.period_ids.1', $lastPeriod->id)
            ->assertJsonCount(2, 'snapshot.units.0.blocks.0.candidates.0.period_ids');
    }

    public function test_admin_can_save_a_fully_validated_local_solver_result_as_a_draft(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);

        $snapshot = $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.solver.snapshot', $this->termPayload($term)))
            ->assertOk()
            ->json('snapshot');
        $unit = collect($snapshot['units'])->first();
        $candidate = $unit['blocks'][0]['candidates'][0];

        $this->postJson(route('admin.timetable.runs.solver.store'), [
            ...$this->termPayload($term),
            'placements' => [[
                'unit_id' => $unit['unit_id'],
                'block_index' => 0,
                'start_period_id' => $candidate['start_period_id'],
                'room_name' => $candidate['room_name'],
            ]],
            'solver' => [
                'status' => 'OPTIMAL',
                'wall_time_seconds' => 0.01,
                'max_seconds' => 30,
                'objective_value' => 0,
                'penalties' => [],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('run.status', 'draft')
            ->assertJsonPath('run.diagnostics.solver', 'ortools-cp-sat-local')
            ->assertJsonPath('run.diagnostics.verification.unplaced_count', 0);

        $this->assertDatabaseHas('schedule_entries', [
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'duration_jp' => 1,
        ]);
        $this->assertDatabaseCount('schedule_runs', 1);
    }

    public function test_admin_solver_result_is_rejected_when_teacher_or_class_slots_overlap(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $firstPeriod] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'SOLVER-SECOND',
            'nama_mapel' => 'Mapel Kedua',
            'kelompok_mapel' => 'umum',
        ]);
        $lesson->update(['mapel_id' => $subject->id]);
        $this->createAdditionalPeriod($term, 'senin', 2);
        TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $lesson->kelas_id,
            'guru_id' => $lesson->guru_id,
            'mapel_id' => MataPelajaran::query()->create([
                'kode_mapel' => 'SOLVER-THIRD',
                'nama_mapel' => 'Mapel Ketiga',
                'kelompok_mapel' => 'umum',
            ])->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $snapshot = $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.solver.snapshot', $this->termPayload($term)))
            ->assertOk()
            ->json('snapshot');
        $placements = collect($snapshot['units'])
            ->map(fn (array $unit): array => [
                'unit_id' => $unit['unit_id'],
                'block_index' => 0,
                'start_period_id' => $firstPeriod->id,
                'room_name' => null,
            ])
            ->all();

        $this->postJson(route('admin.timetable.runs.solver.store'), [
            ...$this->termPayload($term),
            'placements' => $placements,
            'solver' => [
                'status' => 'FEASIBLE',
                'wall_time_seconds' => 0.1,
                'objective_value' => 0,
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('placements');

        $this->assertDatabaseCount('schedule_runs', 0);
        $this->assertDatabaseCount('schedule_entries', 0);
    }

    public function test_admin_cannot_generate_a_draft_for_an_inactive_term(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm('ganjil', false);
        $this->createLessonAndPeriod($term);

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tahun_ajaran_id')
            ->assertJsonPath(
                'errors.tahun_ajaran_id.0',
                'Generate jadwal hanya tersedia untuk tahun ajaran dan semester yang aktif.',
            );

        $this->assertDatabaseCount('schedule_runs', 0);
    }

    public function test_admin_cannot_generate_a_draft_when_class_jp_exceeds_weekly_slots(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('timetable_lesson')
            ->assertJsonPath(
                'errors.timetable_lesson.0',
                'X TKR 1: 2 JP ditugaskan, tetapi hanya 1 slot aktif tersedia per minggu.',
            );

        $this->assertDatabaseCount('schedule_runs', 0);
    }

    public function test_database_rejects_a_duplicate_published_slot_for_one_assignment(): void
    {
        $term = $this->createTerm();
        [$lesson] = $this->createLessonAndPeriod($term);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'UNIQUE-SLOT',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);
        $assignment = TugasMengajar::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'guru_id' => $lesson->guru_id,
            'kelas_id' => $lesson->kelas_id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => 1,
        ]);
        $scheduleData = [
            'academic_year_id' => $term->academic_year_id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'tugas_mengajar_id' => $assignment->id,
            'kelas_id' => $lesson->kelas_id,
            'mapel_id' => $subject->id,
            'guru_id' => $lesson->guru_id,
            'hari' => 'senin',
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '07:40:00',
            'jumlah_jp' => 1,
        ];
        Jadwal::query()->create($scheduleData);

        $this->expectException(QueryException::class);

        Jadwal::query()->create($scheduleData);
    }

    public function test_database_rejects_a_duplicate_draft_segment_for_the_same_lesson(): void
    {
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $run = $this->createRun($term, 1, 'draft');
        $entryData = [
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
        ];
        ScheduleEntry::query()->create($entryData);

        $this->expectException(QueryException::class);

        ScheduleEntry::query()->create($entryData);
    }

    public function test_review_reports_each_hard_conflict_and_publish_refuses_the_draft(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$firstLesson, $period] = $this->createLessonAndPeriod($term);
        $roomGroup = TimetableRoomGroup::query()->create([
            'name' => 'Lab Jadwal Uji',
            'room_type' => 'lab',
            'room_names' => ['Lab 1'],
            'is_active' => true,
        ]);
        $firstLesson->update(['required_room_group_id' => $roomGroup->id]);
        $secondTeacherUser = User::factory()->create(['role' => 'guru']);
        $secondTeacher = Guru::query()->create([
            'user_id' => $secondTeacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Bentrok Kelas',
        ]);
        $secondLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $firstLesson->kelas_id,
            'guru_id' => $secondTeacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $thirdClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 2',
            'tingkat' => 10,
        ]);
        $thirdLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $thirdClass->id,
            'guru_id' => $firstLesson->guru_id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
            'required_room_group_id' => $roomGroup->id,
        ]);
        $run = $this->createRun($term, 1, 'draft');

        foreach ([
            [$firstLesson, 'Lab 1'],
            [$secondLesson, null],
            [$thirdLesson, 'Lab 1'],
        ] as [$lesson, $roomName]) {
            ScheduleEntry::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'schedule_run_id' => $run->id,
                'timetable_lesson_id' => $lesson->id,
                'timetable_period_id' => $period->id,
                'room_group_id' => $lesson->required_room_group_id,
                'room_name_snapshot' => $roomName,
                'segment_number' => 1,
                'duration_jp' => 1,
            ]);
        }

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('verification.class_conflicts', 1)
            ->assertJsonPath('verification.teacher_conflicts', 1)
            ->assertJsonPath('verification.room_conflicts', 1)
            ->assertJsonPath('verification.blocked_slot_violations', 0)
            ->assertJsonPath('verification.target_jp_violations', 0)
            ->assertJsonPath('verification.unplaced_count', 2);

        $this->postJson(route('admin.timetable.runs.publish', $run))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_run');

        $this->assertDatabaseCount('jadwals', 0);
        $this->assertDatabaseCount('schedule_entries', 3);
    }

    public function test_assistant_can_view_drafts_but_cannot_generate_clone_or_delete_them(): void
    {
        $assistant = $this->createCurriculumStaffUser(
            'asisten_waka_kurikulum',
            'TEST-ASISTEN',
            'Asisten Kurikulum',
        );
        $term = $this->createTerm();
        [$lesson] = $this->createLessonAndPeriod($term);
        $run = $this->createRun($term, 1, 'draft');

        $this->actingAs($assistant)
            ->getJson(route('admin.timetable.runs.index', $this->termPayload($term)))
            ->assertOk()
            ->assertJsonCount(1, 'runs');
        $this->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('run.status', 'draft');

        $this->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertForbidden();
        $this->postJson(route('admin.timetable.runs.clone', $run))
            ->assertForbidden();
        $this->deleteJson(route('admin.timetable.runs.destroy', $run))
            ->assertForbidden();
        $this->patchJson(route('admin.timetable.runs.blocks.move', $run), [])
            ->assertForbidden();
        $this->patchJson(route('admin.timetable.runs.cards.lock', [
            $run->id,
            TimetableLesson::query()->first()->id,
        ]), ['is_locked' => true])->assertForbidden();
        $this->postJson(route('admin.timetable.runs.regenerate', $run))
            ->assertForbidden();

        $this->assertModelExists($run);
        $this->assertDatabaseCount('schedule_runs', 1);
    }

    public function test_published_term_blocks_generation_clone_and_deletion_without_changing_published_entries(): void
    {
        $waka = $this->createCurriculumStaffUser(
            'waka_kurikulum',
            'TEST-WAKA-PUBLISHED',
            'Waka Kurikulum',
        );
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $publishedRun = $this->createRun($term, 1, 'published');
        $publishedEntry = ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $publishedRun->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
            'is_locked' => true,
        ]);
        $draftRun = $this->createRun($term, 2, 'draft');

        $this->actingAs($waka)
            ->getJson(route('admin.timetable.runs.index', $this->termPayload($term)))
            ->assertOk()
            ->assertJsonCount(1, 'runs')
            ->assertJsonPath('runs.0.id', $draftRun->id)
            ->assertJsonPath('term.is_locked', true);
        $this->patchJson(route('admin.timetable.runs.blocks.move', $draftRun), [
            'timetable_lesson_id' => $lesson->id,
            'segment_number' => 1,
            'timetable_period_id' => $period->id,
        ])->assertUnprocessable();

        $this->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertUnprocessable();
        $this->postJson(route('admin.timetable.runs.clone', $draftRun))
            ->assertUnprocessable();
        $this->postJson(route('admin.timetable.runs.regenerate', $draftRun))
            ->assertUnprocessable();
        $this->patchJson(route('admin.timetable.runs.cards.lock', [
            $draftRun->id,
            $lesson->id,
        ]), ['is_locked' => true])->assertUnprocessable();
        $this->deleteJson(route('admin.timetable.runs.destroy', $draftRun))
            ->assertUnprocessable();

        $this->assertModelExists($publishedEntry);
        $this->assertDatabaseHas('schedule_runs', [
            'id' => $publishedRun->id,
            'status' => 'published',
        ]);
        $this->assertModelExists($draftRun);
        $this->assertDatabaseCount('schedule_runs', 2);
    }

    public function test_admin_can_lock_a_card_and_regenerate_without_moving_it_or_colliding(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lockedLesson] = $this->createLessonAndPeriod($term);
        $lockedLesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        $otherLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $lockedLesson->kelas_id,
            'guru_id' => $lockedLesson->guru_id,
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        $this->createAdditionalPeriod($term, 'senin', 2);
        $secondPeriod = $this->createAdditionalPeriod($term, 'senin', 3);
        $this->createAdditionalPeriod($term, 'senin', 4);
        $run = app(AscSchedulerService::class)->generate($term, $admin->id);
        $fixedPeriod = $this->createAdditionalPeriod($term, 'senin', 5);
        $this->createAdditionalPeriod($term, 'senin', 6);

        $this->actingAs($admin)
            ->patchJson(route('admin.timetable.runs.blocks.move', $run), [
                'timetable_lesson_id' => $lockedLesson->id,
                'segment_number' => 1,
                'timetable_period_id' => $fixedPeriod->id,
            ])
            ->assertOk();

        $this->patchJson(route('admin.timetable.runs.cards.lock', [
            $run->id,
            $lockedLesson->id,
        ]), ['is_locked' => true])
            ->assertOk()
            ->assertJsonPath('message', 'Seluruh blok kartu berhasil dikunci.');

        $otherLessonPeriodBeforeRegeneration = $run->entries()
            ->where('timetable_lesson_id', $otherLesson->id)
            ->value('timetable_period_id');
        $regenerated = $this->postJson(route('admin.timetable.runs.regenerate', $run))
            ->assertCreated()
            ->assertJsonPath('run.status', 'draft')
            ->assertJsonPath('run.version', 2)
            ->assertJsonPath('run.diagnostics.limits.max_seconds', 20);
        $regeneratedRunId = (int) $regenerated->json('run.id');
        $entries = ScheduleEntry::query()
            ->where('schedule_run_id', $regeneratedRunId)
            ->get();

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $regeneratedRunId,
            'timetable_lesson_id' => $lockedLesson->id,
            'timetable_period_id' => $fixedPeriod->id,
            'is_locked' => true,
        ]);
        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $regeneratedRunId,
            'timetable_lesson_id' => $otherLesson->id,
        ]);
        $this->assertSame(2, $entries->count());
        $otherEntry = $entries->firstWhere('timetable_lesson_id', $otherLesson->id);
        $this->assertNotNull($otherEntry);
        $this->assertNotSame(
            $fixedPeriod->id,
            $otherEntry->timetable_period_id,
        );
        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lockedLesson->id,
            'timetable_period_id' => $fixedPeriod->id,
            'is_locked' => true,
        ]);
        $this->assertSame($otherLessonPeriodBeforeRegeneration, $run->fresh()->entries()
            ->where('timetable_lesson_id', $otherLesson->id)
            ->value('timetable_period_id'));
    }

    public function test_draft_review_reports_assignment_and_scheduled_class_loads(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $generalSubject = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT-LOAD',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);
        $pesantrenSubject = MapelPesantren::query()->create([
            'nama_mapel' => 'Fiqih',
            'kode_mapel' => 'FIQ-LOAD',
        ]);
        TugasMengajar::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'guru_id' => $lesson->guru_id,
            'kelas_id' => $lesson->kelas_id,
            'mapel_id' => $generalSubject->id,
            'jp_per_minggu' => 3,
        ]);
        PenugasanGuruPesantren::query()->create([
            'user_id' => $lesson->guru()->value('user_id'),
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $lesson->kelas_id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'jp_per_minggu' => 2,
        ]);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('class_load_summary.available_slots_per_week', 1)
            ->assertJsonPath('class_load_summary.classes.0.class_id', $lesson->kelas_id)
            ->assertJsonPath('class_load_summary.classes.0.assigned_jp', 5)
            ->assertJsonPath('class_load_summary.classes.0.scheduled_jp', 1)
            ->assertJsonPath('class_load_summary.classes.0.difference', 4)
            ->assertJsonPath('class_load_summary.classes.0.status', 'kelebihan');
    }

    public function test_admin_can_publish_a_draft_without_changing_the_other_semester(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $pairedTerm = $this->createTerm('genap', false);
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 3,
            'min_block' => 3,
            'max_block' => 3,
            'split_pattern' => [3],
        ]);
        $period->update([
            'start_time' => '08:20:00',
            'end_time' => '09:40:00',
        ]);
        TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => 2,
            'period_number' => 2,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => '09:00:00',
            'end_time' => '09:40:00',
            'is_active' => true,
        ]);
        TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => 3,
            'period_number' => 3,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => '10:00:00',
            'end_time' => '10:40:00',
            'is_active' => true,
        ]);
        $pairedClass = Kelas::query()->create([
            'tahun_ajaran_id' => $pairedTerm->id,
            'nama_kelas' => 'X TKR 2',
            'tingkat' => 10,
        ]);
        $pairedSchedule = Jadwal::query()->create([
            'tahun_ajaran_id' => $pairedTerm->id,
            'kelas_id' => $pairedClass->id,
            'guru_id' => $lesson->guru_id,
            'hari' => 'selasa',
            'jam_mulai' => '08:00',
            'jam_selesai' => '08:40',
        ]);
        $run = app(AscSchedulerService::class)->generate($term, $admin->id);

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.publish', $run))
            ->assertOk()
            ->assertJsonPath('run.status', 'published');

        $this->assertDatabaseHas('schedule_runs', [
            'id' => $run->id,
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'status' => 'published',
        ]);
        $draftEntry = $run->entries()
            ->with('timetablePeriod')
            ->firstOrFail();
        $publishedSchedule = Jadwal::query()
            ->where('tahun_ajaran_id', $term->id)
            ->where('semester', $term->semester)
            ->where('status', 'published')
            ->firstOrFail();
        $startTime = substr((string) $draftEntry->timetablePeriod->start_time, 0, 8);
        $expectedEndTimes = [
            '08:20:00' => '10:40',
            '09:00:00' => '11:20',
            '10:00:00' => '12:00',
        ];
        $this->assertArrayHasKey($startTime, $expectedEndTimes);
        $this->assertSame($startTime, substr((string) $publishedSchedule->jam_mulai, 0, 8));
        $this->assertSame(
            $expectedEndTimes[$startTime],
            substr((string) $publishedSchedule->jam_selesai, 0, 5),
        );
        $this->assertModelExists($pairedSchedule);
        $this->assertDatabaseHas('jadwals', [
            'id' => $pairedSchedule->id,
            'tahun_ajaran_id' => $pairedTerm->id,
            'semester' => 'genap',
            'status' => 'published',
        ]);
    }

    public function test_publishing_a_genap_draft_uses_the_genap_tahun_ajaran_id_for_schedules(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm('genap');
        [$lesson] = $this->createLessonAndPeriod($term);
        $run = app(AscSchedulerService::class)->generate($term, $admin->id);

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.publish', $run))
            ->assertOk()
            ->assertJsonPath('run.status', 'published')
            ->assertJsonPath('run.semester', 'genap');

        $this->assertDatabaseHas('schedule_runs', [
            'id' => $run->id,
            'academic_year_id' => $term->academic_year_id,
            'semester' => 'genap',
            'status' => 'published',
        ]);
        $this->assertDatabaseHas('jadwals', [
            'academic_year_id' => $term->academic_year_id,
            'tahun_ajaran_id' => $term->id,
            'semester' => 'genap',
            'kelas_id' => $lesson->kelas_id,
            'status' => 'published',
        ]);
    }

    public function test_publish_rejects_a_locked_term_without_replacing_official_schedules(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $this->createLessonAndPeriod($term);
        $this->createRun($term, 1, 'published');
        $draftRun = $this->createRun($term, 2, 'draft');

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.publish', $draftRun))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('term');

        $this->assertDatabaseHas('schedule_runs', [
            'id' => $draftRun->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_review_reports_target_jp_exceeded_by_a_draft_block(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('verification.target_jp_violations', 1)
            ->assertJsonPath('verification.blocked_slot_violations', 0);
    }

    public function test_review_reports_a_non_active_period_as_a_blocked_slot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $period] = $this->createLessonAndPeriod($term);
        $period->update(['is_active' => false]);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('verification.blocked_slot_violations', 1)
            ->assertJsonPath('verification.target_jp_violations', 0);
    }

    public function test_publish_rejects_conflicting_draft_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$firstLesson, $period] = $this->createLessonAndPeriod($term);
        $conflictingLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $firstLesson->kelas_id,
            'guru_id' => $firstLesson->guru_id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $this->createAdditionalPeriod($term, 'selasa', 1);
        $run = $this->createRun($term, 1, 'draft');
        foreach ([$firstLesson, $conflictingLesson] as $lesson) {
            ScheduleEntry::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'schedule_run_id' => $run->id,
                'timetable_lesson_id' => $lesson->id,
                'timetable_period_id' => $period->id,
                'segment_number' => 1,
                'duration_jp' => 1,
            ]);
        }

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.publish', $run))
            ->assertUnprocessable();

        $this->assertDatabaseHas('schedule_runs', [
            'id' => $run->id,
            'status' => 'draft',
        ]);
        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_only_admin_can_unpublish_a_draft_and_reopen_its_term(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $waka = $this->createCurriculumStaffUser(
            'waka_kurikulum',
            'TEST-WAKA-UNPUBLISH',
            'Waka Kurikulum',
        );
        $term = $this->createTerm();
        [$lesson] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        $this->createAdditionalPeriod($term, 'senin', 2);
        $run = app(AscSchedulerService::class)->generate($term, $admin->id);
        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.publish', $run))
            ->assertOk();

        $this->actingAs($waka)
            ->postJson(route('admin.timetable.runs.unpublish', $run))
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.unpublish', $run))
            ->assertOk()
            ->assertJsonPath('run.status', 'draft');

        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('schedule_runs', [
            'id' => $run->id,
            'status' => 'draft',
            'locked_at' => null,
        ]);
    }

    public function test_admin_can_place_an_unplaced_draft_block_after_conflict_and_constraint_checks(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$firstLesson, $firstPeriod] = $this->createLessonAndPeriod($term);
        $firstLesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $firstLesson->kelas_id,
            'guru_id' => $firstLesson->guru_id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $this->createAdditionalPeriod($term, 'senin', 2);
        $secondPeriod = $this->createAdditionalPeriod($term, 'selasa', 1);
        $classBlockedPeriod = $this->createAdditionalPeriod($term, 'rabu', 1);
        $blockedTeacherPeriod = TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $firstLesson->guru_id,
            'timetable_period_id' => $secondPeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'class',
            'entity_id' => $firstLesson->kelas_id,
            'timetable_period_id' => $classBlockedPeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        $run = app(AscSchedulerService::class)->generate($term, $admin->id);
        $unplacedLessonId = (int) $run->diagnostics['unplaced_cards'][0]['timetable_lesson_id'];

        $this->actingAs($admin)
            ->getJson(route('admin.timetable.runs.show', $run))
            ->assertOk()
            ->assertJsonPath('run.diagnostics.unplaced_cards.0.timetable_lesson_id', $unplacedLessonId)
            ->assertJsonFragment([
                'timetable_lesson_id' => $unplacedLessonId,
                'teacher_id' => TimetableLesson::query()->findOrFail($unplacedLessonId)->guru_id,
                'class_id' => TimetableLesson::query()->findOrFail($unplacedLessonId)->kelas_id,
            ])
            ->assertJsonCount(4, 'period_options');

        $blockedTeacherPeriod->delete();
        $this->patchJson(route('admin.timetable.runs.blocks.move', $run), [
            'timetable_lesson_id' => $unplacedLessonId,
            'segment_number' => 1,
            'timetable_period_id' => $firstPeriod->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('timetable_period_id');

        $constraint = TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'class',
            'entity_id' => $firstLesson->kelas_id,
            'timetable_period_id' => $secondPeriod->id,
            'constraint_type' => 'forbidden',
        ]);

        $this->patchJson(route('admin.timetable.runs.blocks.move', $run), [
            'timetable_lesson_id' => $unplacedLessonId,
            'segment_number' => 1,
            'timetable_period_id' => $secondPeriod->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('timetable_period_id');

        $constraint->delete();

        $this->patchJson(route('admin.timetable.runs.blocks.move', $run), [
            'timetable_lesson_id' => $unplacedLessonId,
            'segment_number' => 1,
            'timetable_period_id' => $secondPeriod->id,
        ])->assertOk()
            ->assertJsonPath('run.diagnostics.summary.placed_blocks', 2)
            ->assertJsonPath('run.diagnostics.summary.unplaced_cards', 0);

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $unplacedLessonId,
            'timetable_period_id' => $secondPeriod->id,
            'segment_number' => 1,
            'duration_jp' => 1,
        ]);
        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $firstLesson->id,
            'timetable_period_id' => $firstPeriod->id,
        ]);
    }

    public function test_admin_can_place_a_two_jp_block_across_a_prayer_break(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$lesson, $startPeriod] = $this->createLessonAndPeriod($term);
        $lesson->update([
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => 2,
            'period_number' => null,
            'slot_type' => 'break',
            'period_type' => 'prayer',
            'start_time' => '09:40:00',
            'end_time' => '10:00:00',
            'is_active' => false,
        ]);
        $this->createAdditionalPeriod($term, 'senin', 3);
        $run = $this->createRun($term, 1, 'draft');

        $this->actingAs($admin)
            ->patchJson(route('admin.timetable.runs.blocks.move', $run), [
                'timetable_lesson_id' => $lesson->id,
                'segment_number' => 1,
                'timetable_period_id' => $startPeriod->id,
            ])
            ->assertOk()
            ->assertJsonPath('run.diagnostics.summary.placed_jp', 2)
            ->assertJsonPath('run.diagnostics.summary.unplaced_cards', 0)
            ->assertJsonCount(1, 'blocks')
            ->assertJsonMissingPath('run.diagnostics.unplaced_cards');

        $this->assertDatabaseHas('schedule_entries', [
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $startPeriod->id,
            'duration_jp' => 2,
        ]);
    }

    public function test_admin_can_swap_two_placed_draft_blocks(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));

        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$firstLesson, $firstPeriod] = $this->createLessonAndPeriod($term);
        $secondClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 2',
            'tingkat' => 10,
        ]);
        $secondTeacherUser = User::factory()->create(['role' => 'guru']);
        $secondTeacher = Guru::query()->create([
            'user_id' => $secondTeacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Pengujian 2',
        ]);
        $secondLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $secondClass->id,
            'guru_id' => $secondTeacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $secondPeriod = $this->createAdditionalPeriod($term, 'selasa', 1);
        $run = $this->createRun($term, 1, 'draft');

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

        $this->actingAs($admin)
            ->patchJson(route('admin.timetable.runs.blocks.move', $run), [
                'timetable_lesson_id' => $firstLesson->id,
                'segment_number' => 1,
                'timetable_period_id' => $secondPeriod->id,
                'swap_timetable_lesson_id' => $secondLesson->id,
                'swap_segment_number' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Penempatan draft berhasil diperbarui.')
            ->assertJsonCount(2, 'blocks')
            ->assertJsonMissingPath('run.diagnostics.unplaced_cards');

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

    public function test_manual_two_jp_placement_checks_the_entire_contiguous_span(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$occupiedLesson, $firstPeriod] = $this->createLessonAndPeriod($term);
        $secondPeriod = $this->createAdditionalPeriod($term, 'senin', 2);
        $targetTeacherUser = User::factory()->create(['role' => 'guru']);
        $targetTeacher = Guru::query()->create([
            'user_id' => $targetTeacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Target',
        ]);
        $targetLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $occupiedLesson->kelas_id,
            'guru_id' => $targetTeacher->id,
            'jp_per_week' => 2,
            'min_block' => 2,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $occupiedLesson->id,
            'timetable_period_id' => $secondPeriod->id,
            'segment_number' => 1,
            'duration_jp' => 1,
            'is_locked' => false,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.timetable.runs.blocks.move', $run), [
                'timetable_lesson_id' => $targetLesson->id,
                'segment_number' => 1,
                'timetable_period_id' => $firstPeriod->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('timetable_period_id');
    }

    public function test_manual_placement_allows_different_class_at_the_same_slot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$occupiedLesson, $occupiedPeriod] = $this->createLessonAndPeriod($term);
        $otherClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X AKL',
            'tingkat' => 10,
        ]);
        $targetTeacherUser = User::factory()->create(['role' => 'guru']);
        $targetTeacher = Guru::query()->create([
            'user_id' => $targetTeacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru X AKL',
        ]);
        $targetLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $otherClass->id,
            'guru_id' => $targetTeacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $run = $this->createRun($term, 1, 'draft');
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $occupiedLesson->id,
            'timetable_period_id' => $occupiedPeriod->id,
            'segment_number' => 1,
            'duration_jp' => 1,
            'is_locked' => false,
        ]);

        $this->actingAs($admin)
            ->patchJson(route('admin.timetable.runs.blocks.move', $run), [
                'timetable_lesson_id' => $targetLesson->id,
                'segment_number' => 1,
                'timetable_period_id' => $occupiedPeriod->id,
            ])
            ->assertOk();
    }

    public function test_class_conflict_details_only_include_entries_from_the_same_class(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$occupiedLesson, $period] = $this->createLessonAndPeriod($term);
        $targetTeacherUser = User::factory()->create(['role' => 'guru']);
        $targetTeacher = Guru::query()->create([
            'user_id' => $targetTeacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Target',
        ]);
        $targetLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $occupiedLesson->kelas_id,
            'guru_id' => $targetTeacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $otherClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'Kelas Lain',
            'tingkat' => 10,
        ]);
        $otherTeacherUser = User::factory()->create(['role' => 'guru']);
        $otherTeacher = Guru::query()->create([
            'user_id' => $otherTeacherUser->id,
            'nip' => '19870003',
            'nama_lengkap' => 'Guru Lain',
        ]);
        $otherLesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $otherClass->id,
            'guru_id' => $otherTeacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $run = $this->createRun($term, 1, 'draft');

        foreach ([$occupiedLesson, $otherLesson] as $entryLesson) {
            ScheduleEntry::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'schedule_run_id' => $run->id,
                'timetable_lesson_id' => $entryLesson->id,
                'timetable_period_id' => $period->id,
                'segment_number' => 1,
                'duration_jp' => 1,
                'is_locked' => false,
            ]);
        }

        $this->actingAs($admin)
            ->patchJson(route('admin.timetable.runs.blocks.move', $run), [
                'timetable_lesson_id' => $targetLesson->id,
                'segment_number' => 1,
                'timetable_period_id' => $period->id,
            ])
            ->assertUnprocessable()
            ->assertSee('X TKR 1')
            ->assertDontSee('Kelas Lain');
    }

    private function createTerm(string $semester = 'ganjil', bool $isActive = true): TahunAjaran
    {
        return TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => $semester,
            'is_aktif' => $isActive,
        ]);
    }

    private function createCurriculumStaffUser(
        string $position,
        string $nip,
        string $name,
    ): User {
        $user = User::factory()->create(['role' => 'guru']);

        Guru::query()->create([
            'user_id' => $user->id,
            'nip' => $nip,
            'nama_lengkap' => $name,
            'jabatan_kurikulum' => $position,
        ]);

        return $user;
    }

    /**
     * @return array{TimetableLesson, TimetablePeriod}
     */
    private function createLessonAndPeriod(TahunAjaran $term): array
    {
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::query()->create([
            'user_id' => $teacherUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Pengujian',
        ]);
        $lesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'jp_per_week' => 1,
            'min_block' => 1,
            'max_block' => 1,
            'split_pattern' => [1],
        ]);
        $period = TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => 1,
            'period_number' => 1,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => '07:00:00',
            'end_time' => '07:40:00',
            'is_active' => true,
        ]);

        return [$lesson, $period];
    }

    private function createRun(TahunAjaran $term, int $version, string $status): ScheduleRun
    {
        return ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => $version,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
            'locked_at' => $status === 'published' ? now() : null,
        ]);
    }

    private function createAdditionalPeriod(
        TahunAjaran $term,
        string $day,
        int $slotOrder,
    ): TimetablePeriod {
        $startMinutes = (7 * 60) + (($slotOrder - 1) * 40);

        return TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => $day,
            'slot_order' => $slotOrder,
            'period_number' => $slotOrder,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => sprintf('%02d:%02d', intdiv($startMinutes, 60), $startMinutes % 60),
            'end_time' => sprintf('%02d:%02d', intdiv($startMinutes + 40, 60), ($startMinutes + 40) % 60),
            'is_active' => true,
        ]);
    }

    /**
     * @return array{tahun_ajaran_id: int, semester: string}
     */
    private function termPayload(TahunAjaran $term): array
    {
        return [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
        ];
    }
}
