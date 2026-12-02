<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\NilaiPesantren;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RaporPesantrenControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_roster_marks_students_complete_when_all_active_subject_scores_exist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $schoolYear = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $schoolYear->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $completeStudent = $this->createStudent($class, 'Siswa Lengkap', '0000000001');
        $incompleteStudent = $this->createStudent($class, 'Siswa Belum Lengkap', '0000000002');
        $firstSubject = $this->createSubject('Fiqih', 'FIQ');
        $secondSubject = $this->createSubject('Aqidah', 'AQD');

        foreach ([$completeStudent, $incompleteStudent] as $student) {
            NilaiPesantren::create([
                'siswa_id' => $student->id,
                'mapel_pesantren_id' => $firstSubject->id,
                'kelas_id' => $class->id,
                'tahun_ajaran_id' => $schoolYear->id,
                'semester' => 'ganjil',
                'nilai_akhir' => 80,
            ]);
        }

        NilaiPesantren::create([
            'siswa_id' => $completeStudent->id,
            'mapel_pesantren_id' => $secondSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $schoolYear->id,
            'semester' => 'ganjil',
            'nilai_akhir' => 90,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rapor-pesantren.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kepesantrenan/RaporIndex')
                ->where('siswas.0.id', $completeStudent->id)
                ->where('siswas.0.status_nilai_lengkap', true)
                ->where('siswas.1.id', $incompleteStudent->id)
                ->where('siswas.1.status_nilai_lengkap', false));
    }

    private function createStudent(Kelas $class, string $name, string $nisn): Siswa
    {
        return Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => $nisn,
            'nama_lengkap' => $name,
            'status_siswa' => 'aktif',
        ]);
    }

    private function createSubject(string $name, string $code): MapelPesantren
    {
        $subject = MapelPesantren::create([
            'nama_mapel' => $name,
            'kode_mapel' => $code,
        ]);

        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $subject->id,
            'tingkat' => 'X',
        ]);

        return $subject;
    }
}
