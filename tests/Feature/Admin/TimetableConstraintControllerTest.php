<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRoomGroup;
use App\Models\TimetableRuleSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TimetableConstraintControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_availability_persists_one_status_per_cell_in_the_selected_semester(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil');
        $genap = $this->createTerm('2026/2027', 'genap');
        $teacher = $this->createTeacher();
        $ganjilPeriod = $this->createPeriod($ganjil, 1, 1);
        $genapPeriodOne = $this->createPeriod($genap, 1, 1);
        $genapPeriodTwo = $this->createPeriod($genap, 2, 2);
        TimetableConstraint::query()->create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => 'ganjil',
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $ganjilPeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        $termPayload = $this->termPayload($genap);

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
                'constraints' => [
                    ['timetable_period_id' => $genapPeriodOne->id, 'constraint_type' => 'available'],
                    ['timetable_period_id' => $genapPeriodTwo->id, 'constraint_type' => 'avoid'],
                ],
            ])
            ->assertRedirect(route('admin.timetable.constraints.index', [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ], absolute: false));

        $this->assertDatabaseHas('timetable_constraints', [
            'academic_year_id' => $genap->academic_year_id,
            'semester' => 'genap',
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $genapPeriodOne->id,
            'constraint_type' => 'available',
        ]);
        $this->assertDatabaseHas('timetable_constraints', [
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => 'ganjil',
            'timetable_period_id' => $ganjilPeriod->id,
            'constraint_type' => 'forbidden',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
                'constraints' => [
                    ['timetable_period_id' => $genapPeriodOne->id, 'constraint_type' => 'forbidden'],
                    ['timetable_period_id' => $genapPeriodTwo->id, 'constraint_type' => null],
                ],
            ])
            ->assertRedirect(route('admin.timetable.constraints.index', [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ], absolute: false));

        $this->assertDatabaseHas('timetable_constraints', [
            'academic_year_id' => $genap->academic_year_id,
            'semester' => 'genap',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $genapPeriodOne->id,
            'constraint_type' => 'forbidden',
        ]);
        $this->assertDatabaseMissing('timetable_constraints', [
            'semester' => 'genap',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $genapPeriodTwo->id,
        ]);
        $this->assertDatabaseCount('timetable_constraints', 2);

        $this->actingAs($admin)
            ->delete(route('admin.timetable.constraints.destroy'), [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('timetable_constraints', [
            'semester' => 'genap',
            'entity_id' => $teacher->id,
        ]);
        $this->assertDatabaseHas('timetable_constraints', [
            'semester' => 'ganjil',
            'entity_id' => $teacher->id,
            'constraint_type' => 'forbidden',
        ]);
        $this->assertDatabaseCount('timetable_constraints', 1);
    }

    public function test_assistant_can_edit_draft_availability_but_cannot_change_rule_settings(): void
    {
        $assistant = User::factory()->create(['role' => 'asisten_kurikulum']);
        $term = $this->createTerm();
        $teacher = $this->createTeacher();
        $period = $this->createPeriod($term, 1, 1);
        $termPayload = $this->termPayload($term);

        $this->actingAs($assistant)
            ->get(route('admin.timetable.constraints.index', [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Timetable/Constraints/Index')
                ->where('permissions.manageAvailability', true)
                ->where('permissions.manageRules', false));

        $this->actingAs($assistant)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
                'constraints' => [
                    ['timetable_period_id' => $period->id, 'constraint_type' => 'avoid'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('timetable_constraints', [
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'avoid',
        ]);

        $this->actingAs($assistant)
            ->put(route('admin.timetable.constraints.rules.update'), [
                ...$termPayload,
                'max_teacher_jp_per_day' => 8,
                'max_teacher_gaps_per_day' => 2,
                'max_teacher_teaching_days' => 5,
                'break_cutting_weight' => 50,
                'productive_block_weight' => 75,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('timetable_rule_settings', 0);
    }

    public function test_regular_teacher_cannot_open_the_availability_matrix(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get(route('admin.timetable.constraints.index'))
            ->assertForbidden();
    }

    public function test_published_semester_rejects_availability_and_rule_changes(): void
    {
        $waka = User::factory()->create(['role' => 'waka_kurikulum']);
        $term = $this->createTerm();
        $teacher = $this->createTeacher();
        $period = $this->createPeriod($term, 1, 1);
        ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => 1,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $termPayload = $this->termPayload($term);

        $this->actingAs($waka)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
                'constraints' => [
                    ['timetable_period_id' => $period->id, 'constraint_type' => 'forbidden'],
                ],
            ])
            ->assertSessionHasErrors([
                'term' => 'Semester yang sudah terbit atau terkunci tidak dapat diubah.',
            ]);

        $this->actingAs($waka)
            ->put(route('admin.timetable.constraints.rules.update'), [
                ...$termPayload,
                'max_teacher_jp_per_day' => 8,
                'max_teacher_gaps_per_day' => 2,
                'max_teacher_teaching_days' => 5,
                'break_cutting_weight' => 50,
                'productive_block_weight' => 75,
            ])
            ->assertSessionHasErrors([
                'term' => 'Semester yang sudah terbit atau terkunci tidak dapat diubah.',
            ]);

        $this->assertDatabaseCount('timetable_constraints', 0);
        $this->assertDatabaseCount('timetable_rule_settings', 0);
    }

    public function test_locked_draft_rejects_resetting_availability(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $teacher = $this->createTeacher();
        $period = $this->createPeriod($term, 1, 1);
        ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => 1,
            'status' => 'draft',
            'locked_at' => now(),
        ]);
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'available',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.timetable.constraints.destroy'), [
                ...$this->termPayload($term),
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ])
            ->assertSessionHasErrors([
                'term' => 'Semester yang sudah terbit atau terkunci tidak dapat diubah.',
            ]);

        $this->assertDatabaseHas('timetable_constraints', [
            'entity_id' => $teacher->id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'available',
        ]);
    }

    public function test_rule_limits_and_penalties_are_saved_validated_and_resettable(): void
    {
        $waka = User::factory()->create(['role' => 'waka_kurikulum']);
        $term = $this->createTerm('2026/2027', 'ganjil');
        $otherTerm = $this->createTerm('2026/2027', 'genap');
        TimetableRuleSetting::query()->create([
            'academic_year_id' => $otherTerm->academic_year_id,
            'semester' => $otherTerm->semester,
            'max_teacher_jp_per_day' => 6,
            'max_teacher_gaps_per_day' => 3,
            'max_teacher_teaching_days' => 4,
            'break_cutting_weight' => 10,
            'productive_block_weight' => 20,
        ]);
        $payload = [
            ...$this->termPayload($term),
            'max_teacher_jp_per_day' => 8,
            'max_teacher_gaps_per_day' => 0,
            'max_teacher_teaching_days' => 5,
            'break_cutting_weight' => 25,
            'productive_block_weight' => 75,
        ];

        $this->actingAs($waka)
            ->put(route('admin.timetable.constraints.rules.update'), $payload)
            ->assertRedirect();

        $this->assertDatabaseHas('timetable_rule_settings', [
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'max_teacher_jp_per_day' => 8,
            'max_teacher_gaps_per_day' => 0,
            'max_teacher_teaching_days' => 5,
            'break_cutting_weight' => 25,
            'productive_block_weight' => 75,
        ]);
        $this->assertDatabaseHas('timetable_rule_settings', [
            'academic_year_id' => $otherTerm->academic_year_id,
            'semester' => $otherTerm->semester,
            'max_teacher_jp_per_day' => 6,
            'break_cutting_weight' => 10,
        ]);

        $this->actingAs($waka)
            ->put(route('admin.timetable.constraints.rules.update'), [
                ...$payload,
                'break_cutting_weight' => 101,
            ])
            ->assertSessionHasErrors('break_cutting_weight');

        $this->assertDatabaseHas('timetable_rule_settings', [
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'break_cutting_weight' => 25,
        ]);

        $this->actingAs($waka)
            ->delete(route('admin.timetable.constraints.rules.destroy'), $this->termPayload($term))
            ->assertRedirect();

        $this->assertDatabaseMissing('timetable_rule_settings', [
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
        ]);
        $this->assertDatabaseHas('timetable_rule_settings', [
            'academic_year_id' => $otherTerm->academic_year_id,
            'semester' => $otherTerm->semester,
            'max_teacher_jp_per_day' => 6,
        ]);
    }

    public function test_teacher_rule_overrides_are_saved_only_for_teachers_with_term_cards(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $teacher = $this->createTeacher();
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'Kelas Override',
            'tingkat' => 10,
        ]);
        TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'jp_per_week' => 8,
            'min_block' => 1,
            'max_block' => 3,
            'split_pattern' => [3, 3, 2],
        ]);
        $payload = [
            ...$this->termPayload($term),
            'max_teacher_jp_per_day' => 8,
            'max_teacher_gaps_per_day' => null,
            'max_teacher_teaching_days' => 5,
            'break_cutting_weight' => 50,
            'productive_block_weight' => 50,
            'teacher_override' => [
                'guru_id' => $teacher->id,
                'max_teacher_jp_per_day' => 6,
                'max_teacher_teaching_days' => 4,
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.rules.update'), $payload)
            ->assertRedirect();

        $settings = TimetableRuleSetting::query()
            ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
            ->firstOrFail();
        $this->assertSame([[
            'guru_id' => $teacher->id,
            'max_teacher_jp_per_day' => 6,
            'max_teacher_teaching_days' => 4,
        ]], $settings->teacher_overrides);

        $this->actingAs($admin)
            ->get(route('admin.timetable.constraints.index', [
                ...$this->termPayload($term),
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedTeacherName', $teacher->nama_lengkap)
                ->where('rules.teacher_override.guru_id', $teacher->id)
                ->where('rules.teacher_override.max_teacher_jp_per_day', 6)
                ->where('rules.teacher_override.max_teacher_teaching_days', 4));

        $unassignedTeacher = $this->createTeacher();
        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.rules.update'), [
                ...$payload,
                'teacher_override' => [
                    'guru_id' => $unassignedTeacher->id,
                    'max_teacher_jp_per_day' => 5,
                    'max_teacher_teaching_days' => null,
                ],
            ])
            ->assertSessionHasErrors('teacher_override.guru_id');

        $this->assertSame([[
            'guru_id' => $teacher->id,
            'max_teacher_jp_per_day' => 6,
            'max_teacher_teaching_days' => 4,
        ]], $settings->fresh()->teacher_overrides);
    }

    public function test_matrix_and_rule_settings_copy_between_semesters_without_reusing_period_ids(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil');
        $genap = $this->createTerm('2026/2027', 'genap');
        $teacher = $this->createTeacher();
        $sourcePeriod = $this->createPeriod($ganjil, 1, 1);
        $targetPeriod = $this->createPeriod($genap, 1, 1);
        TimetableConstraint::query()->create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => $ganjil->semester,
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $sourcePeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        TimetableConstraint::query()->create([
            'academic_year_id' => $genap->academic_year_id,
            'semester' => $genap->semester,
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $targetPeriod->id,
            'constraint_type' => 'avoid',
        ]);
        TimetableRuleSetting::query()->create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => $ganjil->semester,
            'max_teacher_jp_per_day' => 8,
            'max_teacher_gaps_per_day' => 1,
            'max_teacher_teaching_days' => 5,
            'break_cutting_weight' => 35,
            'productive_block_weight' => 80,
        ]);
        $targetPayload = $this->termPayload($genap);
        $entityPayload = [
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
        ];

        $this->actingAs($admin)
            ->post(route('admin.timetable.constraints.copy'), [
                ...$targetPayload,
                ...$entityPayload,
                'source_tahun_ajaran_id' => $ganjil->id,
            ])
            ->assertRedirect(route('admin.timetable.constraints.index', [
                ...$targetPayload,
                ...$entityPayload,
            ], absolute: false));

        $this->assertDatabaseHas('timetable_constraints', [
            'academic_year_id' => $genap->academic_year_id,
            'semester' => $genap->semester,
            'entity_id' => $teacher->id,
            'timetable_period_id' => $targetPeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        $this->assertDatabaseMissing('timetable_constraints', [
            'semester' => $genap->semester,
            'timetable_period_id' => $sourcePeriod->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.constraints.rules.copy'), [
                ...$targetPayload,
                ...$entityPayload,
                'source_tahun_ajaran_id' => $ganjil->id,
            ])
            ->assertRedirect(route('admin.timetable.constraints.index', [
                ...$targetPayload,
                ...$entityPayload,
            ], absolute: false));

        $this->assertDatabaseHas('timetable_rule_settings', [
            'academic_year_id' => $genap->academic_year_id,
            'semester' => $genap->semester,
            'max_teacher_jp_per_day' => 8,
            'max_teacher_gaps_per_day' => 1,
            'max_teacher_teaching_days' => 5,
            'break_cutting_weight' => 35,
            'productive_block_weight' => 80,
        ]);
    }

    public function test_class_and_room_group_constraints_are_supported_and_class_scope_is_enforced(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $foreignTerm = $this->createTerm('2025/2026', 'genap');
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $foreignClass = Kelas::query()->create([
            'tahun_ajaran_id' => $foreignTerm->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $roomGroup = TimetableRoomGroup::query()->create([
            'name' => 'Lab TKR',
            'room_type' => 'lab',
            'room_names' => ['Lab 1'],
            'description' => null,
            'is_active' => true,
        ]);
        $period = $this->createPeriod($term, 1, 1);
        $termPayload = $this->termPayload($term);

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'class',
                'entity_id' => $class->id,
                'constraints' => [
                    ['timetable_period_id' => $period->id, 'constraint_type' => 'available'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('timetable_constraints', [
            'entity_type' => 'class',
            'entity_id' => $class->id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'available',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'room',
                'entity_id' => $roomGroup->id,
                'constraints' => [
                    ['timetable_period_id' => $period->id, 'constraint_type' => 'avoid'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('timetable_constraints', [
            'entity_type' => 'room',
            'entity_id' => $roomGroup->id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'avoid',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.update'), [
                ...$termPayload,
                'entity_type' => 'class',
                'entity_id' => $foreignClass->id,
                'constraints' => [
                    ['timetable_period_id' => $period->id, 'constraint_type' => 'forbidden'],
                ],
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('timetable_constraints', [
            'entity_id' => $foreignClass->id,
            'constraint_type' => 'forbidden',
        ]);
    }

    public function test_matrix_rejects_a_period_from_another_semester(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil');
        $genap = $this->createTerm('2026/2027', 'genap');
        $teacher = $this->createTeacher();
        $foreignPeriod = $this->createPeriod($ganjil, 1, 1);

        $this->actingAs($admin)
            ->put(route('admin.timetable.constraints.update'), [
                ...$this->termPayload($genap),
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
                'constraints' => [
                    ['timetable_period_id' => $foreignPeriod->id, 'constraint_type' => 'forbidden'],
                ],
            ])
            ->assertSessionHasErrors('constraints.0.timetable_period_id');

        $this->assertDatabaseCount('timetable_constraints', 0);
    }

    public function test_availability_page_only_loads_selected_term_and_entity_configuration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil');
        $genap = $this->createTerm('2026/2027', 'genap');
        $teacher = $this->createTeacher();
        $ganjilPeriod = $this->createPeriod($ganjil, 1, 1);
        $genapPeriod = $this->createPeriod($genap, 1, 1);
        $genapPeriod->update(['end_time' => '09:40:00']);
        TimetableConstraint::query()->create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => $ganjil->semester,
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $ganjilPeriod->id,
            'constraint_type' => 'forbidden',
        ]);
        TimetableConstraint::query()->create([
            'academic_year_id' => $genap->academic_year_id,
            'semester' => $genap->semester,
            'entity_type' => 'teacher',
            'entity_id' => $teacher->id,
            'timetable_period_id' => $genapPeriod->id,
            'constraint_type' => 'available',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.timetable.constraints.index', [
                ...$this->termPayload($genap),
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Timetable/Constraints/Index')
                ->where('term.semester', 'genap')
                ->where("constraints.{$genapPeriod->id}", 'available')
                ->missing("constraints.{$ganjilPeriod->id}")
                ->where('periods.0.id', $genapPeriod->id)
                ->where('periods.0.start_time', '07:00')
                ->where('periods.0.end_time', '07:40'));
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

    private function createTerm(
        string $name = '2026/2027',
        string $semester = 'ganjil',
    ): TahunAjaran {
        return TahunAjaran::query()->create([
            'nama_tahun' => $name,
            'semester' => $semester,
            'is_aktif' => false,
        ]);
    }

    private function createTeacher(): Guru
    {
        $user = User::factory()->create(['role' => 'guru']);

        return Guru::query()->create([
            'user_id' => $user->id,
            'nip' => (string) fake()->unique()->numerify('1987######'),
            'nama_lengkap' => fake()->name(),
        ]);
    }

    private function createPeriod(TahunAjaran $term, int $slotOrder, int $periodNumber): TimetablePeriod
    {
        $startMinutes = (7 * 60) + (($slotOrder - 1) * 40);
        $endMinutes = $startMinutes + 40;

        return TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'senin',
            'slot_order' => $slotOrder,
            'period_number' => $periodNumber,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => sprintf('%02d:%02d', intdiv($startMinutes, 60), $startMinutes % 60),
            'end_time' => sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60),
            'is_active' => true,
        ]);
    }
}
