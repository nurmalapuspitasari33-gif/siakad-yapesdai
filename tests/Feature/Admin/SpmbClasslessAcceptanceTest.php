<?php

namespace Tests\Feature\Admin;

use App\Models\GelombangSpmb;
use App\Models\PendaftaranSpmb;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SpmbClasslessAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
    }

    public function test_admin_can_accept_a_candidate_without_a_class_and_records_the_wave_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $candidate = User::factory()->create(['role' => 'siswa']);
        $student = Siswa::create([
            'user_id' => $candidate->id,
            'nisn' => '2000000043',
            'nama_lengkap' => 'Calon Siswa Tanpa Kelas',
            'status_siswa' => 'calon_spmb',
        ]);
        $wave = GelombangSpmb::create([
            'nama_gelombang' => 'Gelombang Tahun Depan',
            'tahun_ajaran' => '2027/2028',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2027-06-30',
            'kuota' => 100,
        ]);
        $registration = PendaftaranSpmb::create([
            'user_id' => $candidate->id,
            'gelombang_spmb_id' => $wave->id,
            'no_pendaftaran' => 'SPMB-2027-0043',
            'asal_sekolah' => 'SMP Negeri',
            'status_seleksi' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.spmb.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Spmb/Index')
                ->where('pendaftarans.data.0.gelombang_spmb.tahun_ajaran', '2027/2028'));

        $this->actingAs($admin)
            ->patch(route('admin.spmb.accept', $registration), ['kelas_id' => ''])
            ->assertRedirect(route('admin.spmb.index', absolute: false));

        $this->assertDatabaseHas('siswas', [
            'id' => $student->id,
            'status_siswa' => 'aktif',
            'kelas_id' => null,
            'tahun_ajaran_masuk' => '2027/2028',
            'diterima_di_kelas' => null,
        ]);
        $this->assertDatabaseHas('pendaftaran_spmbs', [
            'id' => $registration->id,
            'status_seleksi' => 'diterima',
            'diterima_di_kelas' => null,
        ]);
        $this->assertDatabaseHas('pendaftaran_spmb_targets', [
            'pendaftaran_spmb_id' => $registration->id,
            'status_seleksi' => 'diterima',
            'kelas_id' => null,
        ]);
    }

    public function test_admin_can_accept_smk_target_without_a_class_when_no_academic_year_is_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $candidate = User::factory()->create(['role' => 'siswa']);
        $student = Siswa::create([
            'user_id' => $candidate->id,
            'nisn' => '2000000044',
            'nama_lengkap' => 'Calon Target Tanpa Kelas',
            'status_siswa' => 'calon_spmb',
        ]);
        $wave = GelombangSpmb::create([
            'nama_gelombang' => 'Gelombang Tahun Depan',
            'tahun_ajaran' => '2027/2028',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2027-06-30',
            'kuota' => 100,
        ]);
        $registration = PendaftaranSpmb::create([
            'user_id' => $candidate->id,
            'gelombang_spmb_id' => $wave->id,
            'no_pendaftaran' => 'SPMB-2027-0044',
            'asal_sekolah' => 'SMP Negeri',
            'status_seleksi' => 'pending',
        ]);
        $target = $registration->targets()->create([
            'unit' => 'smk',
            'no_pendaftaran' => 'SPMB-2027-SMK-0044',
            'status_seleksi' => 'pending',
            'kategori_daftar_ulang' => 'reguler',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.spmb.targets.accept', [
                'spmb' => $registration->id,
                'target' => $target->id,
            ]), [
                'kelas_id' => '',
                'kategori_daftar_ulang' => 'reguler',
            ])
            ->assertRedirect(route('admin.spmb.index', absolute: false));

        $this->assertDatabaseHas('siswas', [
            'id' => $student->id,
            'status_siswa' => 'aktif',
            'kelas_id' => null,
            'tahun_ajaran_masuk' => '2027/2028',
            'diterima_di_kelas' => null,
        ]);
        $this->assertDatabaseHas('pendaftaran_spmbs', [
            'id' => $registration->id,
            'diterima_di_kelas' => null,
        ]);
        $this->assertDatabaseHas('pendaftaran_spmb_targets', [
            'id' => $target->id,
            'status_seleksi' => 'diterima',
            'kelas_id' => null,
        ]);
    }

    public function test_admin_can_accept_smk_target_without_a_wave_and_entry_year_remains_null(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $candidate = User::factory()->create(['role' => 'siswa']);
        $student = Siswa::create([
            'user_id' => $candidate->id,
            'nisn' => '2000000045',
            'nama_lengkap' => 'Calon Tanpa Gelombang',
            'status_siswa' => 'calon_spmb',
        ]);
        $registration = PendaftaranSpmb::create([
            'user_id' => $candidate->id,
            'no_pendaftaran' => 'SPMB-2027-0045',
            'asal_sekolah' => 'SMP Negeri',
            'status_seleksi' => 'pending',
        ]);
        $target = $registration->targets()->create([
            'unit' => 'smk',
            'no_pendaftaran' => 'SPMB-2027-SMK-0045',
            'status_seleksi' => 'pending',
            'kategori_daftar_ulang' => 'reguler',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.spmb.targets.accept', [
                'spmb' => $registration->id,
                'target' => $target->id,
            ]), [
                'kelas_id' => '',
                'kategori_daftar_ulang' => 'reguler',
            ])
            ->assertRedirect(route('admin.spmb.index', absolute: false));

        $this->assertDatabaseHas('siswas', [
            'id' => $student->id,
            'status_siswa' => 'aktif',
            'kelas_id' => null,
            'tahun_ajaran_masuk' => null,
        ]);
    }
}
