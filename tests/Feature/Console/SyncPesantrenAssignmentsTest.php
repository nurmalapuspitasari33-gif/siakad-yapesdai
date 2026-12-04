<?php

namespace Tests\Feature\Console;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncPesantrenAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_moves_pesantren_assignments_and_schedules_idempotently(): void
    {
        $year = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru BTQ',
            'kode_guru' => 'A1',
        ]);
        $firstSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ',
            'nama_mapel' => 'Baca Tulis Al-Quran',
        ]);
        $secondSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ-ALT',
            'nama_mapel' => 'BTQ',
        ]);
        $firstAssignment = $this->createAssignment($year, $class, $teacher, $firstSubject, 2);
        $secondAssignment = $this->createAssignment($year, $class, $teacher, $secondSubject, 3);
        $schedule = Jadwal::create([
            'tahun_ajaran_id' => $year->id,
            'tugas_mengajar_id' => $firstAssignment->id,
            'kelas_id' => $class->id,
            'mapel_id' => $firstSubject->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:20',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $year->id,
            'tugas_mengajar_id' => $secondAssignment->id,
            'kelas_id' => $class->id,
            'mapel_id' => $secondSubject->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 3,
            'hari' => 'senin',
            'jam_mulai' => '08:20',
            'jam_selesai' => '10:40',
        ]);

        $this->artisan('pesantren:sync-penugasan')->assertSuccessful();

        $subject = MapelPesantren::query()->where('nama_mapel', 'BTQ')->firstOrFail();
        $assignment = PenugasanGuruPesantren::query()->sole();

        $this->assertSame(5, $assignment->jp_per_minggu);
        $this->assertDatabaseCount('tugas_mengajars', 0);
        $this->assertDatabaseHas('jadwals', [
            'id' => $schedule->id,
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $assignment->id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $subject->id,
        ]);

        $this->artisan('pesantren:sync-penugasan')->assertSuccessful();

        $this->assertDatabaseCount('penugasan_guru_pesantrens', 1);
        $this->assertDatabaseCount('jadwals', 2);
    }

    public function test_command_keeps_the_highest_target_for_duplicate_assignments_without_schedules(): void
    {
        $year = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $teacher = $this->createTeacher('Guru BTQ', '19870003');
        $firstSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ',
            'nama_mapel' => 'Baca Tulis Al-Quran',
        ]);
        $secondSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ-ALT',
            'nama_mapel' => 'BTQ',
        ]);
        $this->createAssignment($year, $class, $teacher, $firstSubject, 2);
        $this->createAssignment($year, $class, $teacher, $secondSubject, 3);

        $this->artisan('pesantren:sync-penugasan')->assertSuccessful();

        $this->assertSame(
            3,
            PenugasanGuruPesantren::query()->sole()->jp_per_minggu,
        );
    }

    public function test_command_rolls_back_if_one_class_subject_has_multiple_teachers(): void
    {
        $year = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'IMP-NAHWU',
            'nama_mapel' => 'Nahwu',
        ]);
        $firstTeacher = $this->createTeacher('Guru Satu', '19870001');
        $secondTeacher = $this->createTeacher('Guru Dua', '19870002');
        $this->createAssignment($year, $class, $firstTeacher, $subject, 2);
        $this->createAssignment($year, $class, $secondTeacher, $subject, 2);

        $this->artisan('pesantren:sync-penugasan')->assertFailed();

        $this->assertDatabaseCount('tugas_mengajars', 2);
        $this->assertDatabaseCount('penugasan_guru_pesantrens', 0);
        $this->assertDatabaseCount('mapel_pesantrens', 0);
    }

    private function createTeacher(string $name, string $nip): Guru
    {
        return Guru::create([
            'user_id' => User::factory()->create(['role' => 'guru'])->id,
            'nip' => $nip,
            'nama_lengkap' => $name,
        ]);
    }

    private function createAssignment(
        TahunAjaran $year,
        Kelas $class,
        Guru $teacher,
        MataPelajaran $subject,
        int $target,
    ): TugasMengajar {
        return TugasMengajar::create([
            'tahun_ajaran_id' => $year->id,
            'guru_id' => $teacher->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => $target,
        ]);
    }
}
