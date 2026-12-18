<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetableScheduleRunControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_generate_list_inspect_clone_and_delete_draft_runs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $this->createLessonAndPeriod($term);

        $generated = $this->actingAs($admin)
            ->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertCreated()
            ->assertJsonPath('run.status', 'draft')
            ->assertJsonPath('run.version', 1)
            ->assertJsonPath('run.entries_count', 1);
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
        $this->assertDatabaseCount('schedule_entries', 1);
    }

    public function test_assistant_can_view_drafts_but_cannot_generate_clone_or_delete_them(): void
    {
        $assistant = User::factory()->create(['role' => 'asisten_kurikulum']);
        $term = $this->createTerm();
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

        $this->assertModelExists($run);
        $this->assertDatabaseCount('schedule_runs', 1);
    }

    public function test_published_term_blocks_generation_clone_and_deletion_without_changing_published_entries(): void
    {
        $waka = User::factory()->create(['role' => 'waka_kurikulum']);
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
            ->postJson(route('admin.timetable.runs.generate'), $this->termPayload($term))
            ->assertUnprocessable();
        $this->postJson(route('admin.timetable.runs.clone', $draftRun))
            ->assertUnprocessable();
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

    private function createTerm(string $semester = 'ganjil'): TahunAjaran
    {
        return TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => $semester,
            'is_aktif' => false,
        ]);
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
