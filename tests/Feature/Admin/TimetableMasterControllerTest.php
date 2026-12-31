<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TimetableMasterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_page_only_shows_periods_and_cards_for_the_selected_semester(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil', true);
        $genap = $this->createTerm('2026/2027', 'genap', false);
        [$kelas, $guru, $mapel] = $this->createPeople($ganjil);
        $ganjilAssignment = $this->createAssignment($ganjil, $kelas, $guru, $mapel, 4);
        $genapAssignment = $this->createAssignment($genap, $kelas, $guru, $mapel, 3);
        $this->createLesson($ganjil, $ganjilAssignment, $kelas, $guru, $mapel);
        $this->createLesson($genap, $genapAssignment, $kelas, $guru, $mapel, 3, [3]);
        $this->createPeriod($ganjil, 'senin', 1, 1, '07:00', '07:40');
        $this->createPeriod($genap, 'senin', 2, 1, '07:50', '08:30');

        $this->actingAs($admin)
            ->get(route('admin.timetable.master.index', [
                'tahun_ajaran_id' => $genap->id,
                'semester' => 'genap',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Timetable/Masters/Index')
                ->where('term.id', $genap->id)
                ->where('term.semester', 'genap')
                ->where('periodCount', 1)
                ->has('periodsByDay.senin', 1)
                ->where('periodsByDay.senin.0.start_time', '07:50')
                ->has('lessons', 1)
                ->where('lessons.0.total_jp', 3)
                ->where('lessons.0.expected_jp', 3));
    }

    public function test_admin_can_initialize_standard_periods_for_an_empty_semester_without_changing_its_pair(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil', true);
        $genap = $this->createTerm('2026/2027', 'genap', false);
        $existingGanjilPeriod = $this->createPeriod($ganjil, 'senin', 1, 1, '07:00', '07:40');
        $termPayload = ['tahun_ajaran_id' => $genap->id, 'semester' => 'genap'];

        $this->actingAs($admin)
            ->get(route('admin.timetable.master.index', [...$termPayload, 'tab' => 'periods']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periodCount', 0)
                ->where('permissions.manageRules', true));

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.initialize'), $termPayload)
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false))
            ->assertSessionHas(
                'success',
                'Pola standar berhasil diisi: 61 slot (48 JP KBM dan 13 non-KBM).',
            );

        $this->assertSame(
            61,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->count(),
        );
        $this->assertSame(
            48,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->where('period_type', 'lesson')
                ->count(),
        );
        $this->assertSame(
            13,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->where('slot_type', 'break')
                ->count(),
        );
        $this->assertModelExists($existingGanjilPeriod);
        $this->assertSame(
            1,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $ganjil->academic_year_id, 'ganjil')
                ->count(),
        );
    }

    public function test_admin_cannot_initialize_standard_periods_when_the_semester_is_not_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm('2026/2027', 'genap', false);
        $period = $this->createPeriod($term, 'senin', 1, 1, '07:00', '07:40');

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.initialize'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ])
            ->assertSessionHasErrors([
                'periods' => 'Semester genap sudah memiliki 1 slot. Pola standar hanya dapat diisi saat semester masih kosong.',
            ]);

        $this->assertDatabaseCount('timetable_periods', 1);
        $this->assertModelExists($period);
    }

    public function test_admin_cannot_initialize_standard_periods_when_the_semester_is_locked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm('2026/2027', 'genap', false);
        ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => 1,
            'status' => 'published',
            'published_at' => now(),
            'locked_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.initialize'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ])
            ->assertSessionHasErrors([
                'term' => 'Semester yang sudah terbit atau terkunci tidak dapat diubah.',
            ]);

        $this->assertDatabaseCount('timetable_periods', 0);
    }

    public function test_admin_can_create_update_and_delete_a_period_and_overlaps_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $termPayload = ['tahun_ajaran_id' => $term->id, 'semester' => $term->semester];

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 1,
                'period_number' => 1,
                'period_type' => 'prayer',
                'start_time' => '07:00',
                'end_time' => '07:30',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false));

        $period = TimetablePeriod::query()->sole();
        $this->assertSame('prayer', $period->period_type);
        $this->assertSame('break', $period->slot_type);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'selasa',
                'slot_order' => 1,
                'period_number' => 1,
                'period_type' => 'lesson',
                'start_time' => '07:00',
                'end_time' => '07:40',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false));

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 3,
                'period_number' => 1,
                'period_type' => 'lesson',
                'start_time' => '07:00',
                'end_time' => '07:40',
                'is_active' => true,
            ])
            ->assertSessionHasErrors([
                'end_time' => 'Slot pelajaran hanya boleh memuat satu JP dan tidak boleh melewati waktu non-KBM.',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 2,
                'period_number' => 2,
                'period_type' => 'lesson',
                'start_time' => '07:40',
                'end_time' => '09:00',
                'is_active' => true,
            ])
            ->assertSessionHasErrors([
                'end_time' => 'Slot pelajaran hanya boleh memuat satu JP dan tidak boleh melewati waktu non-KBM.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.periods.update', $period), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 2,
                'period_number' => 2,
                'period_type' => 'lesson',
                'start_time' => '07:40',
                'end_time' => '08:20',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false));

        $this->assertDatabaseHas('timetable_periods', [
            'id' => $period->id,
            'slot_order' => 2,
            'period_type' => 'lesson',
            'start_time' => '07:40',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 3,
                'period_number' => 2,
                'period_type' => 'lesson',
                'start_time' => '07:40',
                'end_time' => '08:20',
                'is_active' => true,
            ])
            ->assertSessionHasErrors([
                'start_time' => 'Rentang waktu slot bertabrakan dengan slot lain pada hari tersebut.',
            ]);

        $this->actingAs($admin)
            ->delete(route('admin.timetable.master.periods.destroy', $period), $termPayload)
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false));

        $this->assertDatabaseMissing('timetable_periods', ['id' => $period->id]);
    }

    public function test_friday_jam_5_can_change_to_40_minutes_and_custom_ceremony_label_is_saved(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        $termPayload = ['tahun_ajaran_id' => $term->id, 'semester' => $term->semester];
        $period = TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => 'jumat',
            'slot_order' => 6,
            'period_number' => 5,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.periods.update', $period), [
                ...$termPayload,
                'day_of_week' => 'jumat',
                'slot_order' => 6,
                'period_number' => 5,
                'period_type' => 'lesson',
                'start_time' => '10:00',
                'end_time' => '10:40',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false));

        $this->assertDatabaseHas('timetable_periods', [
            'id' => $period->id,
            'start_time' => '10:00',
            'end_time' => '10:40',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'jumat',
                'slot_order' => 7,
                'period_number' => null,
                'period_type' => 'ceremony',
                'label' => 'Literasi / Pembinaan Wali Kelas',
                'start_time' => '10:40',
                'end_time' => '11:00',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'periods',
            ], absolute: false));

        $this->assertDatabaseHas('timetable_periods', [
            'day_of_week' => 'jumat',
            'slot_order' => 7,
            'period_type' => 'ceremony',
            'label' => 'Literasi / Pembinaan Wali Kelas',
            'start_time' => '10:40',
            'end_time' => '11:00',
        ]);
    }

    public function test_admin_can_manage_room_groups_and_configure_a_lesson_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$kelas, $guru, $mapel] = $this->createPeople($term);
        $assignment = $this->createAssignment($term, $kelas, $guru, $mapel, 4);
        $lesson = $this->createLesson($term, $assignment, $kelas, $guru, $mapel);
        $termPayload = ['tahun_ajaran_id' => $term->id, 'semester' => $term->semester];

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.room-groups.store'), [
                ...$termPayload,
                'name' => 'Bengkel TKR',
                'room_type' => 'workshop',
                'room_names' => ['Bengkel TKR 1', 'Bengkel TKR 2'],
                'description' => 'Bengkel utama',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'room-groups',
            ], absolute: false));

        $roomGroup = TimetableRoomGroup::query()->sole();
        $this->assertSame(['Bengkel TKR 1', 'Bengkel TKR 2'], $roomGroup->room_names);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.room-groups.update', $roomGroup), [
                ...$termPayload,
                'name' => 'Bengkel TKR Terpadu',
                'room_type' => 'workshop',
                'room_names' => ['Bengkel TKR 1'],
                'description' => 'Bengkel utama',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'room-groups',
            ], absolute: false));

        $this->assertDatabaseHas('timetable_room_groups', [
            'id' => $roomGroup->id,
            'name' => 'Bengkel TKR Terpadu',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.lessons.update', $lesson), [
                ...$termPayload,
                'min_block' => 2,
                'max_block' => 2,
                'split_pattern' => '2+2',
                'required_room_group_id' => $roomGroup->id,
                'joint_group_key' => 'XI-TKR-A',
                'joint_group_type' => 'team_teaching',
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'lessons',
            ], absolute: false));

        $this->assertDatabaseHas('timetable_lessons', [
            'id' => $lesson->id,
            'required_room_group_id' => $roomGroup->id,
            'joint_group_key' => 'XI-TKR-A',
            'joint_group_type' => 'team_teaching',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.timetable.master.room-groups.destroy', $roomGroup), $termPayload)
            ->assertSessionHasErrors([
                'room_group' => 'Grup ruang yang sudah menjadi kebutuhan kartu atau hasil jadwal tidak dapat dihapus.',
            ]);

        $unusedRoomGroup = TimetableRoomGroup::query()->create([
            'name' => 'Ruang teori sementara',
            'room_type' => 'theory',
            'room_names' => ['Ruang teori 1'],
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->delete(route('admin.timetable.master.room-groups.destroy', $unusedRoomGroup), $termPayload)
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'room-groups',
            ], absolute: false));
        $this->assertDatabaseMissing('timetable_room_groups', ['id' => $unusedRoomGroup->id]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.lessons.update', $lesson), [
                ...$termPayload,
                'min_block' => 2,
                'max_block' => 2,
                'split_pattern' => '2+1',
                'required_room_group_id' => $roomGroup->id,
                'joint_group_key' => '',
                'joint_group_type' => '',
            ])
            ->assertSessionHasErrors([
                'split_pattern' => 'Pola blok harus berjumlah 4 JP dan setiap blok berada dalam rentang minimum-maksimum.',
            ]);
    }

    public function test_lesson_sync_is_idempotent_and_does_not_cross_semester_boundaries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil', true);
        $genap = $this->createTerm('2026/2027', 'genap', false);
        [$kelas, $guru, $mapel] = $this->createPeople($ganjil);
        $ganjilAssignment = $this->createAssignment($ganjil, $kelas, $guru, $mapel, 4);
        $genapAssignment = $this->createAssignment($genap, $kelas, $guru, $mapel, 6);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.lessons.sync'), [
                'tahun_ajaran_id' => $genap->id,
                'semester' => 'genap',
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                'tahun_ajaran_id' => $genap->id,
                'semester' => 'genap',
                'tab' => 'lessons',
            ], absolute: false));

        $lesson = TimetableLesson::query()->sole();
        $this->assertSame($genapAssignment->id, $lesson->tugas_mengajar_id);
        $this->assertSame([3, 3], $lesson->split_pattern);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.lessons.sync'), [
                'tahun_ajaran_id' => $genap->id,
                'semester' => 'genap',
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                'tahun_ajaran_id' => $genap->id,
                'semester' => 'genap',
                'tab' => 'lessons',
            ], absolute: false));

        $this->assertDatabaseCount('timetable_lessons', 1);
        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $ganjilAssignment->id,
            'semester' => 'ganjil',
            'jp_per_minggu' => 4,
        ]);
        $this->assertDatabaseMissing('timetable_lessons', [
            'tugas_mengajar_id' => $ganjilAssignment->id,
        ]);
    }

    public function test_lesson_sync_creates_pesantren_cards_in_the_same_semester_scope(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$class, $teacher, $subject] = $this->createPeople($term);
        $generalAssignment = $this->createAssignment($term, $class, $teacher, $subject, 4);
        $pesantrenSubject = MapelPesantren::create([
            'kode_mapel' => 'BTQ',
            'nama_mapel' => 'BTQ',
        ]);
        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'tingkat' => 'X',
        ]);
        $pesantrenAssignment = PenugasanGuruPesantren::create([
            'user_id' => $teacher->user_id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'jp_per_minggu' => 2,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.lessons.sync'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'tab' => 'lessons',
            ], absolute: false));

        $this->assertDatabaseCount('timetable_lessons', 2);
        $this->assertDatabaseHas('timetable_lessons', [
            'tugas_mengajar_id' => $generalAssignment->id,
            'penugasan_guru_pesantren_id' => null,
            'mapel_id' => $subject->id,
            'mapel_pesantren_id' => null,
        ]);
        $this->assertDatabaseHas('timetable_lessons', [
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $pesantrenAssignment->id,
            'guru_id' => $teacher->id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'jp_per_week' => 2,
        ]);

        $this->get(route('admin.timetable.master.index', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'tab' => 'lessons',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lessons.1.mata_pelajaran', 'BTQ')
                ->where('lessons.1.expected_jp', 2)
                ->where('lessons.1.validation_status', 'valid'));

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.lessons.sync'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ]);

        $this->assertDatabaseCount('timetable_lessons', 2);
    }

    public function test_lesson_sync_reuses_an_unlinked_legacy_pesantren_card(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$class, $teacher] = $this->createPeople($term);
        $legacySubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ',
            'nama_mapel' => 'BTQ',
            'kelompok_mapel' => 'kepesantrenan',
        ]);
        $pesantrenSubject = MapelPesantren::create([
            'kode_mapel' => 'BTQ',
            'nama_mapel' => 'BTQ',
        ]);
        $assignment = PenugasanGuruPesantren::create([
            'user_id' => $teacher->user_id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'jp_per_minggu' => 2,
        ]);
        $legacyLesson = TimetableLesson::create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'tugas_mengajar_id' => null,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'mapel_id' => $legacySubject->id,
            'jp_per_week' => 2,
            'min_block' => 1,
            'max_block' => 2,
            'split_pattern' => [2],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.lessons.sync'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ])
            ->assertRedirect(route('admin.timetable.master.index', [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'tab' => 'lessons',
            ], absolute: false));

        $this->assertDatabaseCount('timetable_lessons', 1);
        $this->assertDatabaseHas('timetable_lessons', [
            'id' => $legacyLesson->id,
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $assignment->id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $pesantrenSubject->id,
        ]);
    }

    public function test_assistant_can_manage_cards_but_cannot_manage_period_rules(): void
    {
        $assistant = User::factory()->create(['role' => 'asisten_kurikulum']);
        $term = $this->createTerm();
        [$kelas, $guru, $mapel] = $this->createPeople($term);
        $this->createAssignment($term, $kelas, $guru, $mapel, 2);
        $termPayload = ['tahun_ajaran_id' => $term->id, 'semester' => $term->semester];

        $this->actingAs($assistant)
            ->get(route('admin.timetable.master.index', $termPayload))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('permissions.manageCards', true)
                ->where('permissions.manageRules', false));

        $this->actingAs($assistant)
            ->post(route('admin.timetable.master.lessons.sync'), $termPayload)
            ->assertRedirect(route('admin.timetable.master.index', [
                ...$termPayload,
                'tab' => 'lessons',
            ], absolute: false));

        $this->assertDatabaseCount('timetable_lessons', 1);

        $this->actingAs($assistant)
            ->post(route('admin.timetable.master.periods.store'), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 1,
                'period_number' => 1,
                'period_type' => 'lesson',
                'start_time' => '07:00',
                'end_time' => '07:40',
                'is_active' => true,
            ])
            ->assertForbidden();

        $this->actingAs($assistant)
            ->post(route('admin.timetable.master.periods.initialize'), $termPayload)
            ->assertForbidden();

        $this->assertDatabaseCount('timetable_periods', 0);
    }

    public function test_period_from_another_semester_returns_not_found_on_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ganjil = $this->createTerm('2026/2027', 'ganjil', true);
        $genap = $this->createTerm('2026/2027', 'genap', false);
        $period = $this->createPeriod($ganjil, 'senin', 1, 1, '07:00', '07:40');

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.periods.update', $period), [
                'tahun_ajaran_id' => $genap->id,
                'semester' => 'genap',
                'day_of_week' => 'senin',
                'slot_order' => 2,
                'period_number' => 2,
                'period_type' => 'lesson',
                'start_time' => '07:50',
                'end_time' => '08:30',
                'is_active' => true,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('timetable_periods', [
            'id' => $period->id,
            'semester' => 'ganjil',
            'slot_order' => 1,
        ]);
    }

    public function test_published_semester_rejects_changes_to_cards_and_used_periods(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [$kelas, $guru, $mapel] = $this->createPeople($term);
        $assignment = $this->createAssignment($term, $kelas, $guru, $mapel, 6);
        $lesson = $this->createLesson($term, $assignment, $kelas, $guru, $mapel);
        $period = $this->createPeriod($term, 'senin', 1, 1, '07:00', '07:40');
        $scheduleRun = ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'version' => 1,
            'status' => 'published',
            'published_at' => now(),
            'locked_at' => now(),
        ]);
        ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'schedule_run_id' => $scheduleRun->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'segment_number' => 1,
            'duration_jp' => 1,
            'is_locked' => true,
        ]);
        $termPayload = ['tahun_ajaran_id' => $term->id, 'semester' => $term->semester];

        $this->actingAs($admin)
            ->post(route('admin.timetable.master.lessons.sync'), [
                ...$termPayload,
            ])
            ->assertSessionHasErrors([
                'timetable_lessons' => 'Kartu pada semester yang sudah terbit atau terkunci tidak dapat disinkronkan.',
            ]);

        $this->assertDatabaseHas('timetable_lessons', [
            'id' => $lesson->id,
            'jp_per_week' => 4,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.lessons.update', $lesson), [
                ...$termPayload,
                'min_block' => 2,
                'max_block' => 2,
                'split_pattern' => '2+2',
                'required_room_group_id' => '',
                'joint_group_key' => '',
                'joint_group_type' => '',
            ])
            ->assertSessionHasErrors([
                'timetable_lesson' => 'Kartu yang telah masuk jadwal terbit atau terkunci tidak dapat diubah.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.periods.update', $period), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 2,
                'period_number' => 2,
                'period_type' => 'lesson',
                'start_time' => '07:50',
                'end_time' => '08:30',
                'is_active' => true,
            ])
            ->assertSessionHasErrors([
                'period' => 'Slot yang digunakan pada jadwal terbit atau terkunci tidak dapat diubah.',
            ]);
    }

    public function test_period_with_availability_constraints_cannot_be_deactivated_or_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $term = $this->createTerm();
        [, $guru] = $this->createPeople($term);
        $period = $this->createPeriod($term, 'senin', 1, 1, '07:00', '07:40');
        TimetableConstraint::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'entity_type' => 'teacher',
            'entity_id' => $guru->id,
            'timetable_period_id' => $period->id,
            'constraint_type' => 'forbidden',
        ]);
        $termPayload = ['tahun_ajaran_id' => $term->id, 'semester' => $term->semester];

        $this->actingAs($admin)
            ->put(route('admin.timetable.master.periods.update', $period), [
                ...$termPayload,
                'day_of_week' => 'senin',
                'slot_order' => 1,
                'period_number' => 1,
                'period_type' => 'prayer',
                'start_time' => '07:00',
                'end_time' => '07:40',
                'is_active' => false,
            ])
            ->assertSessionHasErrors([
                'period_type' => 'Slot yang memiliki aturan ketersediaan tidak dapat dinonaktifkan atau diubah menjadi non-pelajaran. Reset matriks terkait terlebih dahulu.',
            ]);

        $this->actingAs($admin)
            ->delete(route('admin.timetable.master.periods.destroy', $period), $termPayload)
            ->assertSessionHasErrors([
                'period' => 'Slot yang memiliki aturan ketersediaan tidak dapat dihapus. Reset matriks terkait terlebih dahulu.',
            ]);

        $this->assertModelExists($period);
    }

    private function createTerm(
        string $name = '2026/2027',
        string $semester = 'ganjil',
        bool $isActive = true,
    ): TahunAjaran {
        return TahunAjaran::create([
            'nama_tahun' => $name,
            'semester' => $semester,
            'is_aktif' => $isActive,
        ]);
    }

    /**
     * @return array{Kelas, Guru, MataPelajaran}
     */
    private function createPeople(TahunAjaran $term): array
    {
        $class = Kelas::create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Matematika',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);

        return [$class, $teacher, $subject];
    }

    private function createAssignment(
        TahunAjaran $term,
        Kelas $class,
        Guru $teacher,
        MataPelajaran $subject,
        int $weeklyJp,
    ): TugasMengajar {
        return TugasMengajar::create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => $weeklyJp,
        ]);
    }

    /**
     * @param  array<int, int>|null  $splitPattern
     */
    private function createLesson(
        TahunAjaran $term,
        TugasMengajar $assignment,
        Kelas $class,
        Guru $teacher,
        MataPelajaran $subject,
        int $weeklyJp = 4,
        ?array $splitPattern = null,
    ): TimetableLesson {
        return TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'tugas_mengajar_id' => $assignment->id,
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'mapel_id' => $subject->id,
            'jp_per_week' => $weeklyJp,
            'min_block' => 1,
            'max_block' => min(3, $weeklyJp),
            'split_pattern' => $splitPattern ?? [2, 2],
        ]);
    }

    private function createPeriod(
        TahunAjaran $term,
        string $day,
        int $slotOrder,
        int $periodNumber,
        string $startTime,
        string $endTime,
    ): TimetablePeriod {
        return TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
            'day_of_week' => $day,
            'slot_order' => $slotOrder,
            'period_number' => $periodNumber,
            'slot_type' => 'lesson',
            'period_type' => 'lesson',
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_active' => true,
        ]);
    }
}
