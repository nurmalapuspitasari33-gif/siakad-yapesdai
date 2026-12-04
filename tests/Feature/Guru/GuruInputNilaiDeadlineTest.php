<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\NilaiGuru;
use App\Models\NilaiPesantren;
use App\Models\PengaturanSekolah;
use App\Models\PenugasanGuruPesantren;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruInputNilaiDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_receives_h_minus_two_deadline_and_combined_grade_progress(): void
    {
        $this->travelTo('2026-12-10 12:00:00+07:00');
        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Pengampu',
        ]);
        $activeYear = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $activeYear->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $firstStudent = $this->createActiveStudent($class, '0000000001', 'Siswa Pertama');
        $secondStudent = $this->createActiveStudent($class, '0000000002', 'Siswa Kedua');
        $inactiveStudent = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => '0000000003',
            'nama_lengkap' => 'Siswa Lulus',
            'status_siswa' => 'lulus',
        ]);
        $generalSubject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $class->id,
            'mapel_id' => $generalSubject->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);
        $pesantrenSubject = MapelPesantren::create([
            'nama_mapel' => 'Fiqih',
            'kode_mapel' => 'FIQ',
        ]);
        PenugasanGuruPesantren::create([
            'user_id' => $teacher->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
        ]);

        foreach ([$firstStudent, $secondStudent] as $student) {
            NilaiGuru::create([
                'tahun_ajaran_id' => $activeYear->id,
                'siswa_id' => $student->id,
                'kelas_id' => $class->id,
                'mapel_id' => $generalSubject->id,
                'guru_id' => $guru->id,
                'nilai_akhir' => 80,
            ]);
        }

        NilaiPesantren::create([
            'siswa_id' => $firstStudent->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
            'nilai_akhir' => 85,
        ]);
        NilaiPesantren::create([
            'siswa_id' => $inactiveStudent->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
            'nilai_akhir' => 90,
        ]);
        PengaturanSekolah::query()->findOrFail(1)->update([
            'tanggal_rapor' => '2026-12-18',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruInputNilaiDeadline.tanggal_cetak_rapor', '2026-12-18')
                ->where('guruInputNilaiDeadline.deadline_input_nilai', '2026-12-16T23:59:59+07:00')
                ->where('guruInputNilaiDeadline.is_overdue', false)
                ->where('guruInputNilaiDeadline.progress.completed_assignments', 1)
                ->where('guruInputNilaiDeadline.progress.total_assignments', 2)
                ->where('guruInputNilaiDeadline.progress.is_complete', false));

        $this->actingAs($teacher)
            ->get(route('guru.nilai.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruInputNilaiDeadline.deadline_input_nilai', '2026-12-16T23:59:59+07:00'));

        $this->actingAs($teacher)
            ->get(route('guru.nilai-pesantren.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruInputNilaiDeadline.deadline_input_nilai', '2026-12-16T23:59:59+07:00'));

        NilaiPesantren::create([
            'siswa_id' => $secondStudent->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
            'nilai_akhir' => 90,
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruInputNilaiDeadline.progress.completed_assignments', 2)
                ->where('guruInputNilaiDeadline.progress.is_complete', true));
    }

    public function test_teacher_receives_overdue_status_and_missing_report_date_hides_deadline(): void
    {
        $this->travelTo('2026-12-17 00:00:00+07:00');
        $teacher = User::factory()->create(['role' => 'guru']);
        TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        PengaturanSekolah::query()->findOrFail(1)->update([
            'tanggal_rapor' => '2026-12-18',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruInputNilaiDeadline.is_overdue', true)
                ->where('guruInputNilaiDeadline.progress.is_complete', false));

        PengaturanSekolah::query()->findOrFail(1)->update([
            'tanggal_rapor' => null,
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.nilai.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruInputNilaiDeadline.tanggal_cetak_rapor', null)
                ->where('guruInputNilaiDeadline.deadline_input_nilai', null)
                ->where('guruInputNilaiDeadline.progress.total_assignments', 0));
    }

    private function createActiveStudent(Kelas $class, string $nisn, string $name): Siswa
    {
        return Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => $nisn,
            'nama_lengkap' => $name,
            'status_siswa' => 'aktif',
        ]);
    }
}
