<?php

namespace Tests\Feature\Policies;

use App\Models\AcademicYear;
use App\Models\Guru;
use App\Models\ScheduleRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimetablePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_receive_only_their_timetable_capabilities(): void
    {
        $academicYear = AcademicYear::create(['name' => '2026/2027']);
        $admin = User::factory()->create(['role' => 'admin']);
        $waka = $this->createCurriculumUser('waka_kurikulum', '19870031');
        $assistant = $this->createCurriculumUser('asisten_waka_kurikulum', '19870032');
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        $draft = ScheduleRun::create([
            'academic_year_id' => $academicYear->id,
            'semester' => 'genap',
            'version' => 1,
            'status' => 'draft',
        ]);
        $published = ScheduleRun::create([
            'academic_year_id' => $academicYear->id,
            'semester' => 'genap',
            'version' => 2,
            'status' => 'published',
            'locked_at' => now(),
        ]);

        foreach ([$admin, $waka, $assistant] as $user) {
            $this->assertTrue($user->can('viewAny', ScheduleRun::class));
            $this->assertTrue($user->can('view', $draft));
            $this->assertTrue($user->can('manageCards', $draft));
            $this->assertTrue($user->can('manageAvailability', $draft));
        }

        foreach ([$admin, $waka] as $user) {
            $this->assertTrue($user->can('manageRules', $draft));
            $this->assertTrue($user->can('create', ScheduleRun::class));
            $this->assertTrue($user->can('generate', ScheduleRun::class));
            $this->assertTrue($user->can('updateDraft', $draft));
            $this->assertTrue($user->can('publish', $draft));
            $this->assertTrue($user->can('lock', $published));
            $this->assertTrue($user->can('unlock', $published));
        }

        $this->assertTrue($assistant->can('test', $draft));
        $this->assertFalse($assistant->can('manageRules', $draft));
        $this->assertFalse($assistant->can('create', ScheduleRun::class));
        $this->assertFalse($assistant->can('generate', ScheduleRun::class));
        $this->assertFalse($assistant->can('updateDraft', $draft));
        $this->assertFalse($assistant->can('publish', $draft));
        $this->assertFalse($assistant->can('lock', $published));
        $this->assertFalse($assistant->can('unlock', $published));
        $this->assertFalse($otherTeacher->can('viewAny', ScheduleRun::class));
        $this->assertFalse($assistant->can('test', $published));
    }

    private function createCurriculumUser(string $position, string $nip): User
    {
        $user = User::factory()->create(['role' => 'guru']);

        Guru::create([
            'user_id' => $user->id,
            'nip' => $nip,
            'nama_lengkap' => fake()->name(),
            'jabatan_kurikulum' => $position,
        ]);

        return $user;
    }
}
