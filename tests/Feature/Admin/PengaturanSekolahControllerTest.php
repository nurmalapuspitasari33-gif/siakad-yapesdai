<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PengaturanSekolahControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_school_identity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/PengaturanSekolah/Index')
                ->where('pengaturanSekolah.nama_sekolah', 'Nama Sekolah')
                ->where('pengaturanSekolah.status_rilis_rapor', 'otomatis'));

        $this->post(route('admin.pengaturan.update'), [
            '_method' => 'put',
            'nama_sekolah' => 'SMA Negeri 1 Contoh',
            'npsn' => '12345678',
            'alamat' => 'Jl. Pendidikan No. 1',
            'tempat_rapor' => 'Kesugihan',
            'tanggal_rapor' => '2026-11-16',
            'tanggal_diterima_default' => '2025-07-14',
            'tanggal_ttd_identitas' => '2025-07-15',
            'terapkan_tanggal_diterima' => false,
            'target_tanggal_diterima' => 'semua_aktif',
            'timpa_tanggal_diterima' => false,
            'status_rilis_rapor' => 'buka',
            'telepon' => '021123456',
            'email' => 'info@sekolah.sch.id',
            'kepala_sekolah' => 'Dewi Puspita',
            'niky_kepala_sekolah' => 'NIKY-001',
            'tarif_spp_reguler' => 250000,
            'tarif_praktikum' => 150000,
            'nominal_daftar_ulang_reguler' => 1250000,
            'nominal_daftar_ulang_pondok' => 850000,
        ])->assertRedirectToRoute('admin.pengaturan.index');

        $settings = PengaturanSekolah::query()->findOrFail(1);

        $this->assertSame('SMA Negeri 1 Contoh', $settings->nama_sekolah);
        $this->assertSame('Kesugihan', $settings->tempat_rapor);
        $this->assertSame('2026-11-16', $settings->tanggal_rapor->toDateString());
        $this->assertSame('2025-07-14', $settings->tanggal_diterima_default->toDateString());
        $this->assertSame('2025-07-15', $settings->tanggal_ttd_identitas->toDateString());
        $this->assertSame('buka', $settings->status_rilis_rapor);
        $this->assertSame('NIKY-001', $settings->niky_kepala_sekolah);
        $this->assertSame('250000.00', $settings->tarif_spp_reguler);
        $this->assertSame('150000.00', $settings->tarif_praktikum);
        $this->assertSame('1250000.00', $settings->nominal_daftar_ulang_reguler);
        $this->assertSame('850000.00', $settings->nominal_daftar_ulang_pondok);
    }

    public function test_admin_can_apply_default_admission_date_only_to_empty_students_in_selected_grade(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $schoolYear = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $gradeTen = Kelas::create([
            'tahun_ajaran_id' => $schoolYear->id,
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 10,
        ]);
        $gradeEleven = Kelas::create([
            'tahun_ajaran_id' => $schoolYear->id,
            'nama_kelas' => 'XI RPL 1',
            'tingkat' => 11,
        ]);
        $emptyGradeTenStudent = $this->createStudent($gradeTen->id, 'aktif', null);
        $existingGradeTenStudent = $this->createStudent($gradeTen->id, 'aktif', '2024-07-14');
        $emptyGradeElevenStudent = $this->createStudent($gradeEleven->id, 'aktif', null);
        $inactiveGradeTenStudent = $this->createStudent($gradeTen->id, 'lulus', null);

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_sekolah' => 'Nama Sekolah',
                'tarif_spp_reguler' => 0,
                'tarif_praktikum' => 0,
                'tanggal_diterima_default' => '2025-07-14',
                'tanggal_ttd_identitas' => '2025-07-15',
                'terapkan_tanggal_diterima' => true,
                'target_tanggal_diterima' => '10',
                'timpa_tanggal_diterima' => false,
            ])
            ->assertRedirectToRoute('admin.pengaturan.index');

        $this->assertSame('2025-07-14', $emptyGradeTenStudent->fresh()->tanggal_diterima->toDateString());
        $this->assertSame('2024-07-14', $existingGradeTenStudent->fresh()->tanggal_diterima->toDateString());
        $this->assertNull($emptyGradeElevenStudent->fresh()->tanggal_diterima);
        $this->assertNull($inactiveGradeTenStudent->fresh()->tanggal_diterima);
        $this->assertSame('2025-07-14', PengaturanSekolah::query()->findOrFail(1)->tanggal_diterima_default->toDateString());
    }

    public function test_admin_can_overwrite_existing_admission_dates_for_selected_active_students(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent(null, 'aktif', '2024-07-14');

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_sekolah' => 'Nama Sekolah',
                'tarif_spp_reguler' => 0,
                'tarif_praktikum' => 0,
                'tanggal_diterima_default' => '2025-07-14',
                'tanggal_ttd_identitas' => null,
                'terapkan_tanggal_diterima' => true,
                'target_tanggal_diterima' => 'semua_aktif',
                'timpa_tanggal_diterima' => true,
            ])
            ->assertRedirectToRoute('admin.pengaturan.index');

        $this->assertSame('2025-07-14', $student->fresh()->tanggal_diterima->toDateString());
    }

    public function test_admin_cannot_apply_a_missing_admission_date_to_students(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent(null, 'aktif', null);

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_sekolah' => 'Nama Sekolah',
                'tarif_spp_reguler' => 0,
                'tarif_praktikum' => 0,
                'tanggal_diterima_default' => null,
                'terapkan_tanggal_diterima' => true,
                'target_tanggal_diterima' => 'semua_aktif',
                'timpa_tanggal_diterima' => true,
            ])
            ->assertSessionHasErrors('tanggal_diterima_default');

        $this->assertNull($student->fresh()->tanggal_diterima);
        $this->assertNull(PengaturanSekolah::query()->findOrFail(1)->tanggal_diterima_default);
    }

    public function test_logo_upload_does_not_change_the_static_school_logo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = PengaturanSekolah::query()->findOrFail(1);
        $settings->update(['logo_path' => 'identitas-sekolah/logo-lama.png']);

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_sekolah' => $settings->nama_sekolah,
                'tarif_spp_reguler' => $settings->tarif_spp_reguler,
                'tarif_praktikum' => $settings->tarif_praktikum,
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirectToRoute('admin.pengaturan.index');

        $this->assertSame('identitas-sekolah/logo-lama.png', $settings->fresh()->logo_path);
    }

    public function test_admin_can_upload_and_replace_the_global_cover_logo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = PengaturanSekolah::query()->findOrFail(1);
        $oldPath = 'logo-cover-rapor/logo-lama.webp';
        $staticLogoPath = 'identitas-sekolah/logo-lama.png';
        Storage::fake('public');
        Storage::disk('public')->put($oldPath, 'old logo');
        $settings->update([
            'logo_path' => $staticLogoPath,
            'logo_cover_rapor_path' => $oldPath,
        ]);
        $upload = UploadedFile::fake()->image('tutwuri.png');

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin']);

        $this->actingAs($admin)
            ->post(route('admin.pengaturan.logo-cover.update'), [
                'logo_cover_rapor' => $upload,
            ])
            ->assertRedirectToRoute('admin.pengaturan.index');

        $this->assertSame(
            'Logo cover rapor berhasil disimpan dan akan digunakan semua wali kelas.',
            session('success'),
        );

        $newPath = $settings->fresh()->logo_cover_rapor_path;
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing($oldPath);
        $this->assertSame($staticLogoPath, $settings->fresh()->logo_path);

        $this->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengaturanSekolah.logo_cover_rapor_url', Storage::disk('public')->url($newPath)));
    }

    public function test_admin_cannot_replace_the_global_cover_logo_with_a_non_image(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = PengaturanSekolah::query()->findOrFail(1);
        $oldPath = 'logo-cover-rapor/logo-lama.webp';
        Storage::fake('public');
        Storage::disk('public')->put($oldPath, 'old logo');
        $settings->update(['logo_cover_rapor_path' => $oldPath]);

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin']);

        $this->actingAs($admin)
            ->post(route('admin.pengaturan.logo-cover.update'), [
                'logo_cover_rapor' => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'logo_cover_rapor' => 'Logo cover rapor harus berupa gambar.',
            ]);

        $this->assertSame($oldPath, $settings->fresh()->logo_cover_rapor_path);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_non_admin_cannot_upload_the_global_cover_logo(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        Storage::fake('public');

        $this->withHeaders(['Sec-Fetch-Site' => 'same-origin']);

        $this->actingAs($guru)
            ->post(route('admin.pengaturan.logo-cover.update'), [
                'logo_cover_rapor' => UploadedFile::fake()->image('tutwuri.png'),
            ])
            ->assertForbidden();

        Storage::disk('public')->assertEmpty();
    }

    public function test_admin_cannot_save_an_invalid_report_release_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = PengaturanSekolah::query()->findOrFail(1);

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_sekolah' => $settings->nama_sekolah,
                'tarif_spp_reguler' => $settings->tarif_spp_reguler,
                'tarif_praktikum' => $settings->tarif_praktikum,
                'status_rilis_rapor' => 'rilis',
            ])
            ->assertSessionHasErrors([
                'status_rilis_rapor' => 'Pilihan kontrol rilis rapor tidak valid.',
            ]);

        $this->assertSame('otomatis', $settings->fresh()->status_rilis_rapor);
    }

    public function test_non_admin_cannot_access_school_settings(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.pengaturan.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_school_settings(): void
    {
        $this->get(route('admin.pengaturan.index'))
            ->assertRedirectToRoute('login');
    }

    public function test_school_identity_is_shared_with_the_login_page_and_student_report(): void
    {
        PengaturanSekolah::query()->findOrFail(1)->update([
            'nama_sekolah' => 'SMA Negeri 1 Contoh',
            'alamat' => 'Jl. Pendidikan No. 1',
            'tempat_rapor' => 'Kesugihan',
            'tanggal_rapor' => '2026-11-16',
            'tanggal_diterima_default' => '2025-07-14',
            'tanggal_ttd_identitas' => '2025-07-15',
            'status_rilis_rapor' => 'otomatis',
            'kepala_sekolah' => 'Dewi Puspita',
            'niky_kepala_sekolah' => 'NIKY-001',
        ]);
        $student = User::factory()->create(['role' => 'siswa']);
        Siswa::create([
            'user_id' => $student->id,
            'nisn' => '1234567890',
            'nama_lengkap' => 'Siswa Contoh',
            'status_siswa' => 'aktif',
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('pengaturanSekolah.nama_sekolah', 'SMA Negeri 1 Contoh')
                ->where('pengaturanSekolah.alamat', 'Jl. Pendidikan No. 1')
                ->where('pengaturanSekolah.tempat_rapor', 'Kesugihan')
                ->where('pengaturanSekolah.tanggal_rapor', '2026-11-16')
                ->where('pengaturanSekolah.tanggal_diterima_default', '2025-07-14')
                ->where('pengaturanSekolah.tanggal_ttd_identitas', '2025-07-15'));

        $this->actingAs($student)
            ->get(route('siswa.rapor.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Siswa/Rapor/Index')
                ->where('pengaturanSekolah.nama_sekolah', 'SMA Negeri 1 Contoh')
                ->where('pengaturanSekolah.alamat', 'Jl. Pendidikan No. 1')
                ->where('pengaturanSekolah.kepala_sekolah', 'Dewi Puspita')
                ->where('pengaturanSekolah.niky_kepala_sekolah', 'NIKY-001')
                ->where('pengaturanSekolah.tempat_rapor', 'Kesugihan')
                ->where('pengaturanSekolah.tanggal_rapor', '2026-11-16')
                ->where('pengaturanSekolah.tanggal_diterima_default', '2025-07-14')
                ->where('pengaturanSekolah.tanggal_ttd_identitas', '2025-07-15')
                ->where('pengaturanSekolah.status_rilis_rapor', 'otomatis'));
    }

    private function createStudent(?int $classId, string $status, ?string $admissionDate): Siswa
    {
        $user = User::factory()->create(['role' => 'siswa']);

        return Siswa::create([
            'user_id' => $user->id,
            'kelas_id' => $classId,
            'nisn' => fake()->unique()->numerify('##########'),
            'nama_lengkap' => fake()->name(),
            'status_siswa' => $status,
            'tanggal_diterima' => $admissionDate,
        ]);
    }
}
