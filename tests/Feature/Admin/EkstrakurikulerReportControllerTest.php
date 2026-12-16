<?php

namespace Tests\Feature\Admin;

use App\Models\CatatanRapor;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EkstrakurikulerReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_sees_participants_grouped_by_activity_for_the_active_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeYear = $this->createYear('2026/2027', 'ganjil', true);
        $previousYear = $this->createYear('2025/2026', 'genap', false);
        $activeClass = $this->createClass($activeYear, 'X RPL 1');
        $previousClass = $this->createClass($previousYear, 'IX RPL 1');
        $student = $this->createStudent($activeClass, '1000000001', 'Siswa Aktif');
        $anotherStudent = $this->createStudent($activeClass, '1000000003', 'Siswa Aktif Kedua');
        $previousStudent = $this->createStudent($previousClass, '1000000002', 'Siswa Tahun Lalu');

        foreach (['Bahasa Jepang', 'Bahasa Korea', 'Futsal'] as $name) {
            Ekstrakurikuler::create([
                'nama_ekstra' => $name,
                'is_aktif' => true,
            ]);
        }

        CatatanRapor::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $student->id,
            'ekstra_1_nama' => 'Bahasa Jepang',
            'ekstra_1_ket' => 'Baik',
            'ekstra_2_nama' => 'Bahasa Korea',
            'ekstra_2_ket' => 'Cukup',
        ]);
        CatatanRapor::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $anotherStudent->id,
            'ekstra_1_nama' => 'Bahasa Jepang',
            'ekstra_1_ket' => 'Sangat Baik',
        ]);
        CatatanRapor::create([
            'tahun_ajaran_id' => $previousYear->id,
            'siswa_id' => $previousStudent->id,
            'ekstra_1_nama' => 'Pramuka',
            'ekstra_1_ket' => 'Sangat Baik',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.ekstrakurikuler.rekap'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Ekstrakurikuler/Index')
                ->where('tahunAjaranAktif.nama_tahun', '2026/2027')
                ->where('summary.jumlah_kegiatan', 3)
                ->where('summary.jumlah_siswa', 2)
                ->where('summary.total_keikutsertaan', 3)
                ->has('activities', 3)
                ->where('activities.0.nama_ekstra', 'Bahasa Jepang')
                ->where('activities.0.jumlah_peserta', 2)
                ->where('activities.0.peserta.0.nama_lengkap', 'Siswa Aktif')
                ->where('activities.0.peserta.0.nisn', '1000000001')
                ->where('activities.0.peserta.0.nama_kelas', 'X RPL 1')
                ->where('activities.0.peserta.0.predikat', 'Baik')
                ->where('activities.0.peserta.1.nama_lengkap', 'Siswa Aktif Kedua')
                ->where('activities.0.peserta.1.predikat', 'Sangat Baik')
                ->where('activities.1.nama_ekstra', 'Bahasa Korea')
                ->where('activities.1.peserta.0.predikat', 'Cukup')
                ->where('activities.2.nama_ekstra', 'Futsal')
                ->where('activities.2.jumlah_peserta', 0));
    }

    public function test_non_admin_cannot_view_extracurricular_roster(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get(route('admin.ekstrakurikuler.rekap'))
            ->assertForbidden();
    }

    private function createYear(string $name, string $semester, bool $isActive): TahunAjaran
    {
        return TahunAjaran::create([
            'nama_tahun' => $name,
            'semester' => $semester,
            'is_aktif' => $isActive,
        ]);
    }

    private function createClass(TahunAjaran $tahunAjaran, string $name): Kelas
    {
        return Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => $name,
            'tingkat' => 10,
        ]);
    }

    private function createStudent(Kelas $kelas, string $nisn, string $name): Siswa
    {
        return Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => $nisn,
            'nama_lengkap' => $name,
            'status_siswa' => 'aktif',
        ]);
    }
}
