<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\PresensiKelas;
use App\Models\ProgramKeahlian;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TimetableNonScheduledAssignment;
use App\Models\TimetablePeriod;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TugasMengajarControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesantren_assignments_are_managed_with_teaching_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$year, $class, $guru] = $this->createAssignmentData();
        $subject = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
            'kkm' => 75,
            'is_active' => true,
        ]);
        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $subject->id,
            'tingkat' => 'X',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TugasMengajar/Index')
                ->has('tugasMengajars.data', 0));

        $this->actingAs($admin)
            ->post(route('admin.kepesantrenan.penugasan.store'), [
                'user_id' => $guru->user_id,
                'kelas_id' => $class->id,
                'mapel_pesantren_id' => $subject->id,
                'jp_per_minggu' => 3,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $assignment = PenugasanGuruPesantren::query()->sole();
        $this->assertSame(3, $assignment->jp_per_minggu);
        $this->assertSame($year->id, $assignment->tahun_ajaran_id);

        $this->actingAs($admin)
            ->put(route('admin.kepesantrenan.penugasan.update', $assignment), [
                'user_id' => $guru->user_id,
                'kelas_id' => $class->id,
                'mapel_pesantren_id' => $subject->id,
                'jp_per_minggu' => 4,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseHas('penugasan_guru_pesantrens', [
            'id' => $assignment->id,
            'jp_per_minggu' => 4,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tugasMengajars.data', 1)
                ->where('tugasMengajars.total', 1)
                ->where('tugasMengajars.data.0.type', 'kepesantrenan')
                ->where('tugasMengajars.data.0.mata_pelajaran.nama_mapel', 'BTQ'));
    }

    public function test_general_and_pesantren_assignments_share_one_paginated_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        for ($index = 1; $index <= 14; $index++) {
            $additionalMapel = MataPelajaran::create([
                'kode_mapel' => 'TEST-'.$index,
                'nama_mapel' => 'A Mapel '.$index,
            ]);
            TugasMengajar::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $additionalMapel->id,
                'jp_per_minggu' => 1,
            ]);
        }
        $pesantrenMapel = MapelPesantren::create([
            'nama_mapel' => 'Nahwu',
            'kode_mapel' => 'NAHWU',
            'is_active' => true,
        ]);
        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'tingkat' => 'X',
        ]);
        PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'kelas_id' => $kelas->id,
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 3,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tugasMengajars.data', 15)
                ->where('tugasMengajars.total', 16)
                ->where('tugasMengajars.data.0.type', 'umum'));

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tugasMengajars.data', 1)
                ->where('tugasMengajars.total', 16)
                ->where('tugasMengajars.data.0.type', 'kepesantrenan')
                ->where('tugasMengajars.data.0.status', 'published'));
    }

    public function test_admin_can_create_update_and_delete_a_teaching_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TugasMengajar/Index')
                ->has('tugasMengajars.data', 0)
                ->has('guruOptions', 1)
                ->has('kelasOptions', 1)
                ->has('mapelOptions', 1));

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 4,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $tugasMengajar = TugasMengajar::query()->firstOrFail();
        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $tugasMengajar->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 4,
            ])
            ->assertSessionHasErrors([
                'mapel_id' => 'Kombinasi guru, kelas, dan mata pelajaran tersebut sudah terdaftar.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.tugas-mengajar.update', $tugasMengajar), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 6,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $tugasMengajar->id,
            'jp_per_minggu' => 6,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.tugas-mengajar.index'))
            ->delete(route('admin.tugas-mengajar.destroy', $tugasMengajar))
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertModelMissing($tugasMengajar);
    }

    public function test_admin_can_create_update_and_delete_non_scheduled_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, , $guru] = $this->createAssignmentData();

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.non-scheduled.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'teacher_id' => $guru->id,
                'label' => 'Kepala Sekolah',
                'jp' => 24,
                'sort_order' => 1,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $assignment = TimetableNonScheduledAssignment::query()->sole();
        $this->assertSame(24, $assignment->jp);
        $this->assertSame('Kepala Sekolah', $assignment->label);

        $this->actingAs($admin)
            ->put(route('admin.tugas-mengajar.non-scheduled.update', $assignment), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'teacher_id' => $guru->id,
                'label' => 'Guru Piket Produktif',
                'jp' => 20,
                'sort_order' => 2,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseHas('timetable_non_scheduled_assignments', [
            'id' => $assignment->id,
            'label' => 'Guru Piket Produktif',
            'jp' => 20,
            'sort_order' => 2,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tugas-mengajar.non-scheduled.destroy', $assignment), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseMissing('timetable_non_scheduled_assignments', [
            'id' => $assignment->id,
        ]);
    }

    public function test_admin_can_delete_all_visible_assignments_for_only_the_selected_term(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        $generalAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        $anotherMapel = MataPelajaran::create([
            'kode_mapel' => 'ENG-001',
            'nama_mapel' => 'Bahasa Inggris',
        ]);
        $anotherGeneralAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $anotherMapel->id,
            'jp_per_minggu' => 2,
        ]);
        $bkSubject = MataPelajaran::create([
            'kode_mapel' => 'BK',
            'nama_mapel' => 'Bimbingan dan Konseling',
        ]);
        $bkAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $bkSubject->id,
            'jp_per_minggu' => 2,
        ]);
        $pesantrenMapel = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
            'is_active' => true,
        ]);
        $pesantrenAssignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 1,
        ]);
        $otherYear = TahunAjaran::create([
            'nama_tahun' => '2027/2028',
            'semester' => 'ganjil',
            'is_aktif' => false,
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $otherYear->id,
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => 11,
        ]);
        $otherTermAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $otherYear->id,
            'guru_id' => $guru->id,
            'kelas_id' => $otherClass->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 2,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tugas-mengajar.destroy-all'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'confirmation' => 'HAPUS',
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index')
            ->assertSessionHas('deleted_count', 4);

        $this->assertModelMissing($generalAssignment);
        $this->assertModelMissing($anotherGeneralAssignment);
        $this->assertModelMissing($bkAssignment);
        $this->assertModelMissing($pesantrenAssignment);
        $this->assertModelExists($otherTermAssignment);
    }

    public function test_bulk_delete_requires_a_year_semester_and_typed_confirmation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran] = $this->createAssignmentData();

        $this->actingAs($admin)
            ->from(route('admin.tugas-mengajar.index'))
            ->delete(route('admin.tugas-mengajar.destroy-all'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'confirmation' => 'hapus',
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', absolute: false))
            ->assertSessionHasErrors([
                'confirmation' => 'Ketik HAPUS untuk mengonfirmasi penghapusan.',
            ]);

        $this->actingAs($admin)
            ->from(route('admin.tugas-mengajar.index'))
            ->delete(route('admin.tugas-mengajar.destroy-all'), [
                'confirmation' => 'HAPUS',
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', absolute: false))
            ->assertSessionHasErrors(['tahun_ajaran_id', 'semester']);

        $this->assertDatabaseCount('tugas_mengajars', 0);
    }

    public function test_bulk_delete_removes_related_schedules_attendance_and_cards_only_for_the_selected_term(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        $generalAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        $schedule = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $generalAssignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 2,
            'status' => 'published',
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:20',
        ]);
        $student = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0000000001',
            'nama_lengkap' => 'Siswa Uji',
            'status_siswa' => 'aktif',
        ]);
        PresensiKelas::create([
            'jadwal_id' => $schedule->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'siswa_id' => $student->id,
            'tanggal' => '2026-11-18',
            'status' => 'H',
        ]);
        $pesantrenMapel = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
            'is_active' => true,
        ]);
        $pesantrenAssignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 1,
        ]);
        $generalLesson = TimetableLesson::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'tugas_mengajar_id' => $generalAssignment->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_week' => 4,
        ]);
        $pesantrenLesson = TimetableLesson::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'penugasan_guru_pesantren_id' => $pesantrenAssignment->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'jp_per_week' => 1,
        ]);
        $manualLesson = TimetableLesson::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_week' => 1,
        ]);
        $period = TimetablePeriod::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'day_of_week' => 'senin',
            'slot_order' => 1,
            'period_number' => 1,
            'slot_type' => 'lesson',
            'start_time' => '07:00',
            'end_time' => '07:40',
        ]);
        $publishedRun = ScheduleRun::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'version' => 1,
            'status' => 'published',
        ]);
        $emptyDraftRun = ScheduleRun::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'version' => 2,
            'status' => 'draft',
        ]);
        $generalEntry = ScheduleEntry::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'schedule_run_id' => $publishedRun->id,
            'timetable_lesson_id' => $generalLesson->id,
            'timetable_period_id' => $period->id,
            'legacy_jadwal_id' => $schedule->id,
            'duration_jp' => 2,
        ]);
        $manualEntry = ScheduleEntry::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'schedule_run_id' => $publishedRun->id,
            'timetable_lesson_id' => $manualLesson->id,
            'timetable_period_id' => $period->id,
            'duration_jp' => 1,
        ]);
        $pesantrenEntry = ScheduleEntry::create([
            'academic_year_id' => $tahunAjaran->academic_year_id,
            'semester' => $tahunAjaran->semester,
            'schedule_run_id' => $emptyDraftRun->id,
            'timetable_lesson_id' => $pesantrenLesson->id,
            'timetable_period_id' => $period->id,
            'duration_jp' => 1,
        ]);
        $otherYear = TahunAjaran::create([
            'nama_tahun' => '2027/2028',
            'semester' => 'ganjil',
            'is_aktif' => false,
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $otherYear->id,
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => 11,
        ]);
        $otherTermAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $otherYear->id,
            'guru_id' => $guru->id,
            'kelas_id' => $otherClass->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 2,
        ]);
        $otherTermSchedule = Jadwal::create([
            'tahun_ajaran_id' => $otherYear->id,
            'tugas_mengajar_id' => $otherTermAssignment->id,
            'kelas_id' => $otherClass->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 2,
            'status' => 'published',
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:20',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.tugas-mengajar.index'))
            ->delete(route('admin.tugas-mengajar.destroy-all'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'confirmation' => 'HAPUS',
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', absolute: false))
            ->assertSessionHas('deleted_count', 2)
            ->assertSessionHas(
                'success',
                '2 penugasan berhasil dihapus. Data terkait ikut dihapus: 1 jadwal, 1 catatan presensi, 2 kartu jadwal, 2 entri jadwal.',
            );

        $this->assertModelMissing($generalAssignment);
        $this->assertModelMissing($pesantrenAssignment);
        $this->assertModelExists($otherTermAssignment);
        $this->assertModelMissing($schedule);
        $this->assertModelExists($otherTermSchedule);
        $this->assertDatabaseMissing('presensi_kelas', ['jadwal_id' => $schedule->id]);
        $this->assertModelMissing($generalLesson);
        $this->assertModelMissing($pesantrenLesson);
        $this->assertModelExists($manualLesson);
        $this->assertModelMissing($generalEntry);
        $this->assertModelMissing($pesantrenEntry);
        $this->assertModelExists($manualEntry);
        $this->assertModelExists($publishedRun);
        $this->assertModelMissing($emptyDraftRun);
    }

    public function test_bulk_delete_rejects_related_schedules_from_another_term_without_deleting_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        $assignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        $anotherAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => MataPelajaran::create([
                'kode_mapel' => 'ENG-001',
                'nama_mapel' => 'Bahasa Inggris',
            ])->id,
            'jp_per_minggu' => 2,
        ]);
        $otherYear = TahunAjaran::create([
            'nama_tahun' => '2027/2028',
            'semester' => 'ganjil',
            'is_aktif' => false,
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $otherYear->id,
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => 11,
        ]);
        $outOfTermSchedule = Jadwal::create([
            'tahun_ajaran_id' => $otherYear->id,
            'tugas_mengajar_id' => $assignment->id,
            'kelas_id' => $otherClass->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:20',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.tugas-mengajar.index'))
            ->delete(route('admin.tugas-mengajar.destroy-all'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'confirmation' => 'HAPUS',
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', absolute: false))
            ->assertSessionHasErrors([
                'assignments' => 'Sebagian jadwal atau kartu terkait tersimpan di tahun ajaran atau semester lain. Tidak ada data yang dihapus.',
            ]);

        $this->assertModelExists($assignment);
        $this->assertModelExists($anotherAssignment);
        $this->assertModelExists($outOfTermSchedule);
    }

    public function test_assignment_class_must_belong_to_the_active_academic_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, , $guru, $mapel] = $this->createAssignmentData();
        $tahunAjaranLain = TahunAjaran::create([
            'nama_tahun' => '2027/2028',
            'semester' => 'ganjil',
            'is_aktif' => false,
        ]);
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranLain->id,
            'nama_kelas' => 'XI IPA 1',
            'tingkat' => 11,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelasLain->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 4,
            ])
            ->assertSessionHasErrors([
                'kelas_id' => 'Pilih kelas pada tahun ajaran aktif.',
            ]);

        $this->assertDatabaseCount('tugas_mengajars', 0);
    }

    public function test_copying_assignments_to_genap_preserves_existing_assignments_and_ganjil_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru, $mapel] = $this->createAssignmentData();
        $sourceAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
            'guru_id' => $guru->id,
            'kelas_id' => $kelasGanjil->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        $mapelTambahan = MataPelajaran::create([
            'kode_mapel' => 'BIN-001',
            'nama_mapel' => 'Bahasa Indonesia',
        ]);
        TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
            'guru_id' => $guru->id,
            'kelas_id' => $kelasGanjil->id,
            'mapel_id' => $mapelTambahan->id,
            'jp_per_minggu' => 3,
        ]);
        $pesantrenMapel = MapelPesantren::create([
            'nama_mapel' => 'Akhlak',
            'kode_mapel' => 'AKHLAK',
            'is_active' => true,
        ]);
        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'tingkat' => 'X',
        ]);
        PenugasanGuruPesantren::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
            'user_id' => $guru->user_id,
            'kelas_id' => $kelasGanjil->id,
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'jp_per_minggu' => 2,
        ]);

        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $kelasGenap = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'nama_kelas' => $kelasGanjil->nama_kelas,
            'tingkat' => $kelasGanjil->tingkat,
        ]);
        $existingTargetAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'guru_id' => $guru->id,
            'kelas_id' => $kelasGenap->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 1,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.copy-semester'), [
                'tahun_ajaran_ganjil_id' => $tahunAjaranGanjil->id,
                'tahun_ajaran_genap_id' => $tahunAjaranGenap->id,
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false));

        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $sourceAssignment->id,
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
            'jp_per_minggu' => 4,
        ]);
        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $existingTargetAssignment->id,
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'jp_per_minggu' => 1,
        ]);
        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'guru_id' => $guru->id,
            'kelas_id' => $kelasGanjil->id,
            'mapel_id' => $mapelTambahan->id,
            'jp_per_minggu' => 3,
        ]);
        $this->assertDatabaseHas('penugasan_guru_pesantrens', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'user_id' => $guru->user_id,
            'kelas_id' => $kelasGenap->id,
            'mapel_pesantren_id' => $pesantrenMapel->id,
            'jp_per_minggu' => 2,
        ]);
    }

    public function test_genap_copy_reuses_the_ganjil_class_when_genap_has_no_class_record(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru, $mapel] = $this->createAssignmentData();
        $sourceAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
            'guru_id' => $guru->id,
            'kelas_id' => $kelasGanjil->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.copy-semester'), [
                'tahun_ajaran_ganjil_id' => $tahunAjaranGanjil->id,
                'tahun_ajaran_genap_id' => $tahunAjaranGenap->id,
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false))
            ->assertSessionHas('success', 'Penugasan Semester Ganjil disalin: 1 dibuat, 0 dilewati tanpa menimpa data Semester Genap.');

        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $sourceAssignment->id,
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
        ]);
        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'kelas_id' => $kelasGanjil->id,
            'mapel_id' => $mapel->id,
        ]);

        $this->get(route('admin.tugas-mengajar.index', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kelasOptions.0.id', $kelasGanjil->id)
                ->has('tugasMengajars.data', 1));
    }

    public function test_genap_assignment_can_use_the_matching_ganjil_class_without_changing_its_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru] = $this->createAssignmentData();
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'BIN-001',
            'nama_mapel' => 'Bahasa Indonesia',
        ]);
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
                'guru_id' => $guru->id,
                'kelas_id' => $kelasGanjil->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 3,
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false));

        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'kelas_id' => $kelasGanjil->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
        ]);
        $this->assertDatabaseHas('kelas', [
            'id' => $kelasGanjil->id,
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
        ]);
    }

    public function test_general_teaching_assignments_include_bk_and_pesantren_legacy_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $generalSubject] = $this->createAssignmentData();
        $pesantrenSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ',
            'nama_mapel' => 'BTQ',
        ]);
        $bkSubject = MataPelajaran::create([
            'kode_mapel' => 'BK',
            'nama_mapel' => 'Bimbingan dan Konseling',
        ]);

        foreach ([$generalSubject, $pesantrenSubject, $bkSubject] as $subject) {
            TugasMengajar::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $subject->id,
                'jp_per_minggu' => 2,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tugasMengajars.data', 3)
                ->where('tugasMengajars.data.0.mata_pelajaran.nama_mapel', 'BTQ')
                ->where('tugasMengajars.data.1.mata_pelajaran.nama_mapel', 'Bimbingan dan Konseling')
                ->where('tugasMengajars.data.2.mata_pelajaran.nama_mapel', 'Matematika')
                ->has('mapelOptions', 2));

        $legacyPesantrenAssignment = TugasMengajar::query()
            ->where('mapel_id', $pesantrenSubject->id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.tugas-mengajar.update', $legacyPesantrenAssignment), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $pesantrenSubject->id,
                'jp_per_minggu' => 3,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $legacyPesantrenAssignment->id,
            'jp_per_minggu' => 3,
        ]);

        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $otherClass->id,
                'mapel_id' => $pesantrenSubject->id,
                'jp_per_minggu' => 2,
            ])
            ->assertSessionHasErrors([
                'mapel_id' => 'Mapel kepesantrenan tidak dikelola sebagai penugasan umum.',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $otherClass->id,
                'mapel_id' => $bkSubject->id,
                'jp_per_minggu' => 2,
            ])
            ->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $otherClass->id,
            'guru_id' => $guru->id,
            'mapel_id' => $bkSubject->id,
            'jp_per_minggu' => 2,
        ]);
    }

    public function test_admin_can_download_the_teaching_assignment_template(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.template'))
            ->assertOk()
            ->assertDownload('template-penugasan-mengajar.xlsx')
            ->assertStreamed();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'template-tugas-mengajar-');
        file_put_contents($temporaryFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($temporaryFile);

            $this->assertSame([
                'Kelas',
                'Kode Guru',
                'Nama Guru (Akun Website)',
                'Username Website',
                'Mata Pelajaran',
                'Target JP / Minggu',
            ], $spreadsheet->getActiveSheet()->toArray()[0]);
            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_import_matches_teachers_and_classes_and_updates_assignments_idempotently(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'P001',
            'nama_jurusan' => 'Teknik Kendaraan Ringan',
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'program_keahlian_id' => $program->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $guruUser = User::factory()->create([
            'role' => 'guru',
            'username' => 'siti.guru',
        ]);
        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nip' => '19870011',
            'nama_lengkap' => 'Siti Guru',
            'kode_guru' => 'OLD11',
        ]);
        $headers = [
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ];
        $file = $this->xlsxUpload($headers, [
            ['X TKR 1', 'OLD11', 'Nama Tidak Cocok', 'tidak.dikenal', 'Perawatan Mesin', '5'],
            [' x tkr 1 ', '', 'Siti Guru', '', ' perawatan mesin ', '6'],
            ['X TKR 1', 'GR-11', 'Nama Tidak Cocok', 'SITI.GURU', 'PERAWATAN MESIN', '7'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.tugas-mengajar.index')
            ->assertSessionHas('importSummary', ['imported' => 3, 'skipped' => []]);

        $mapel = MataPelajaran::query()->where('nama_mapel', 'Perawatan Mesin')->firstOrFail();
        $this->assertDatabaseHas('gurus', ['id' => $guru->id, 'kode_guru' => 'GR-11']);
        $this->assertDatabaseCount('mata_pelajarans', 1);
        $this->assertDatabaseHas('program_keahlian_mata_pelajaran_kelas_x', [
            'program_keahlian_id' => $program->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);
        $this->assertDatabaseCount('tugas_mengajars', 1);
        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 7,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.importSummary.imported', 3)
                ->where('flash.importSummary.skipped', []));
    }

    public function test_imported_bk_assignment_appears_in_the_teaching_assignment_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru] = $this->createAssignmentData();
        $file = $this->xlsxUpload([
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ], [
            ['X IPA 1', '', 'Guru Matematika', '', 'Bimbingan dan Konseling', '2'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.tugas-mengajar.index')
            ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);

        $bkSubject = MataPelajaran::query()
            ->where('nama_mapel', 'Bimbingan dan Konseling')
            ->firstOrFail();
        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $bkSubject->id,
            'jp_per_minggu' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tugasMengajars.total', 1)
                ->where('tugasMengajars.data.0.mata_pelajaran.nama_mapel', 'Bimbingan dan Konseling')
                ->where('mapelOptions.0.nama_mapel', 'Bimbingan dan Konseling'));
    }

    public function test_importing_genap_assignments_uses_the_ganjil_class_and_genap_term_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru, $mapel] = $this->createAssignmentData();
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $file = $this->xlsxUpload([
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ], [
            [$kelasGanjil->nama_kelas, '', $guru->nama_lengkap, '', $mapel->nama_mapel, '4'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), [
                'file' => $file,
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ])
            ->assertRedirect(route('admin.tugas-mengajar.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false))
            ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);

        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'kelas_id' => $kelasGanjil->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        $this->assertDatabaseMissing('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'genap',
        ]);
    }

    public function test_import_reuses_curriculum_subject_for_an_acronym_name(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        $mapel->update([
            'kode_mapel' => 'KJ05.b',
            'nama_mapel' => 'Dasar-Dasar Akuntansi dan Keuangan Lembaga',
        ]);
        $file = $this->xlsxUpload([
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ], [[
            $kelas->nama_kelas,
            '',
            $guru->nama_lengkap,
            $guru->user->username,
            'Dasar-dasar AKL',
            '4',
        ]]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.tugas-mengajar.index')
            ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);

        $this->assertDatabaseCount('mata_pelajarans', 1);
        $this->assertDatabaseHas('tugas_mengajars', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
    }

    public function test_import_saves_pesantren_assignments_without_creating_general_subjects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru] = $this->createAssignmentData();
        $akhlak = MataPelajaran::create([
            'nama_mapel' => 'Akhlak',
            'kode_mapel' => 'AKHLAK',
            'kelompok_mapel' => 'kepesantrenan',
        ]);
        $file = $this->xlsxUpload([
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ], [
            [
                $kelas->nama_kelas,
                'G-10',
                $guru->nama_lengkap,
                $guru->user->username,
                "Baca Tulis Al-Qur'an",
                '2',
            ],
            [
                $kelas->nama_kelas,
                'G-10',
                $guru->nama_lengkap,
                $guru->user->username,
                'Akhlak',
                '1',
            ],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.tugas-mengajar.index')
            ->assertSessionHas('importSummary', ['imported' => 2, 'skipped' => []]);

        $subject = MapelPesantren::query()->where('nama_mapel', 'BTQ')->firstOrFail();
        $akhlakSubject = MapelPesantren::query()->where('nama_mapel', 'Akhlak')->firstOrFail();
        $this->assertDatabaseCount('mata_pelajarans', 2);
        $this->assertDatabaseCount('tugas_mengajars', 0);
        $this->assertDatabaseHas('penugasan_guru_pesantrens', [
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'user_id' => $guru->user_id,
            'jp_per_minggu' => 2,
        ]);
        $this->assertDatabaseHas('penugasan_guru_pesantrens', [
            'mapel_pesantren_id' => $akhlakSubject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'user_id' => $guru->user_id,
            'jp_per_minggu' => 1,
        ]);
        $this->assertDatabaseHas('gurus', ['id' => $guru->id, 'kode_guru' => 'G-10']);
    }

    public function test_import_reports_skipped_rows_without_creating_partial_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, $kelas, $guru] = $this->createAssignmentData();
        $file = $this->xlsxUpload([
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ], [
            ['X TKR 1', '', $guru->nama_lengkap, $guru->user->username, 'Mapel Baru', '4'],
            [$kelas->nama_kelas, '', $guru->nama_lengkap, $guru->user->username, 'Mapel Baru', '0'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.tugas-mengajar.index')
            ->assertSessionHas('importSummary', [
                'imported' => 0,
                'skipped' => [
                    ['row' => 2, 'reason' => 'Kelas tidak ditemukan pada tahun ajaran aktif.'],
                    ['row' => 3, 'reason' => 'Target JP/Minggu harus antara 1 dan 255.'],
                ],
            ]);

        $this->assertDatabaseCount('tugas_mengajars', 0);
        $this->assertDatabaseCount('mata_pelajarans', 1);
        $this->assertDatabaseMissing('mata_pelajarans', ['nama_mapel' => 'Mapel Baru']);
    }

    public function test_import_does_not_reduce_target_below_scheduled_hours(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        $assignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $assignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 3,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ]);
        $file = $this->xlsxUpload([
            'Kelas',
            'Kode Guru',
            'Nama Guru (Akun Website)',
            'Username Website',
            'Mata Pelajaran',
            'Target JP / Minggu',
        ], [[
            $kelas->nama_kelas,
            'GR-12',
            $guru->nama_lengkap,
            $guru->user->username,
            $mapel->nama_mapel,
            '2',
        ]]);

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.import'), ['file' => $file])
            ->assertSessionHas('importSummary', [
                'imported' => 0,
                'skipped' => [[
                    'row' => 2,
                    'reason' => 'Target JP lebih kecil daripada JP yang sudah dijadwalkan.',
                ]],
            ]);

        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $assignment->id,
            'jp_per_minggu' => 4,
        ]);
        $this->assertDatabaseHas('gurus', [
            'id' => $guru->id,
            'kode_guru' => null,
        ]);
    }

    public function test_weekly_target_must_be_at_least_one(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, $kelas, $guru, $mapel] = $this->createAssignmentData();

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 0,
            ])
            ->assertSessionHasErrors([
                'jp_per_minggu' => 'Target JP minimal satu.',
            ]);

        $this->assertDatabaseCount('tugas_mengajars', 0);
    }

    public function test_weekly_target_must_not_exceed_255(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [, $kelas, $guru, $mapel] = $this->createAssignmentData();

        $this->actingAs($admin)
            ->post(route('admin.tugas-mengajar.store'), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 256,
            ])
            ->assertSessionHasErrors([
                'jp_per_minggu' => 'Target JP maksimal 255.',
            ]);

        $this->assertDatabaseCount('tugas_mengajars', 0);
    }

    public function test_scheduled_assignment_cannot_be_reassigned_reduced_below_scheduled_jp_or_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createAssignmentData();
        $tugasMengajar = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $tugasMengajar->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:20',
        ]);
        $anotherGuruUser = User::factory()->create(['role' => 'guru']);
        $anotherGuru = Guru::create([
            'user_id' => $anotherGuruUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Pengganti',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.tugas-mengajar.update', $tugasMengajar), [
                'guru_id' => $anotherGuru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 4,
            ])
            ->assertSessionHasErrors([
                'kelas_id' => 'Guru, kelas, dan mata pelajaran tidak dapat diubah setelah penugasan dipakai pada jadwal.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.tugas-mengajar.update', $tugasMengajar), [
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'jp_per_minggu' => 1,
            ])
            ->assertSessionHasErrors([
                'jp_per_minggu' => 'Target JP tidak boleh lebih kecil dari JP yang sudah dijadwalkan.',
            ]);

        $this->actingAs($admin)
            ->from(route('admin.tugas-mengajar.index'))
            ->delete(route('admin.tugas-mengajar.destroy', $tugasMengajar))
            ->assertRedirect(route('admin.tugas-mengajar.index', absolute: false))
            ->assertSessionHas('error', 'Penugasan tidak dapat dihapus karena sudah digunakan oleh jadwal.');

        $this->assertModelExists($tugasMengajar);
    }

    public function test_non_admin_cannot_manage_teaching_assignments(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->post(route('admin.tugas-mengajar.import'))
            ->assertForbidden();
    }

    public function test_curriculum_manager_cannot_bulk_delete_assignments(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $user->id,
            'nip' => '19870013',
            'nama_lengkap' => 'Guru Kurikulum',
            'jabatan_kurikulum' => 'waka_kurikulum',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.tugas-mengajar.destroy-all'), [
                'tahun_ajaran_id' => 1,
                'semester' => 'ganjil',
                'confirmation' => 'HAPUS',
            ])
            ->assertForbidden();
    }

    #[DataProvider('curriculumAppointments')]
    public function test_curriculum_appointments_can_manage_curriculum_without_admin_access(
        string $appointment,
        string $nip,
    ): void {
        $user = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $user->id,
            'nip' => $nip,
            'nama_lengkap' => 'Guru Kurikulum',
            'jabatan_kurikulum' => $appointment,
        ]);

        $this->actingAs($user)
            ->get(route('admin.tugas-mengajar.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('admin.guru.index'))
            ->assertForbidden();
    }

    public static function curriculumAppointments(): array
    {
        return [
            'waka kurikulum' => ['waka_kurikulum', '19870011'],
            'asisten waka kurikulum' => ['asisten_waka_kurikulum', '19870012'],
        ];
    }

    /**
     * @return array{TahunAjaran, Kelas, Guru, MataPelajaran}
     */
    private function createAssignmentData(): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $guruUser = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Matematika',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);

        return [$tahunAjaran, $kelas, $guru, $mapel];
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function xlsxUpload(array $headers, array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');

        foreach ($rows as $index => $row) {
            $sheet->fromArray($row, null, 'A'.($index + 2));
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return UploadedFile::fake()
            ->createWithContent('penugasan.xlsx', $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
