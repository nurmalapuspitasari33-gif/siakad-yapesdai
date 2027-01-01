<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\NilaiPkl;
use App\Models\PenugasanKaprogKonsentrasi;
use App\Models\ProgramKeahlian;
use App\Models\SertifikatPklSetting;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\PklLearningObjectives;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SertifikatPklControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_index_lists_students_alphabetically_and_assigns_numbers_only_to_complete_records(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $concentration->update(['kode_konsentrasi' => 'KK03']);
        $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $budi = $this->createStudent($class, $program->id, $concentration->id, 'Budi');
        $citra = $this->createStudent($class, $program->id, $concentration->id, 'Citra');
        $dedi = $this->createStudent($class, $program->id, $concentration->id, 'Dedi');
        $eko = $this->createStudent($class, $program->id, $concentration->id, 'Eko');
        $this->createNilaiPkl($budi, $class, $year, 59);
        $this->createNilaiPkl($citra, $class, $year, 60);
        $this->createNilaiPkl($dedi, $class, $year, 75);
        $this->createNilaiPkl($eko, $class, $year, 90);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '007',
            'tempat_terbit' => 'Cilacap',
            'tanggal_terbit' => '2026-12-20',
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/SertifikatPkl/Index')
                ->where('kelas.kode_sertifikat', 'AK')
                ->has('students', 5)
                ->where('students.0.nama_lengkap', 'Ayu')
                ->where('students.0.siap_cetak', false)
                ->where('students.0.nomor_sertifikat', null)
                ->where('students.1.nama_lengkap', 'Budi')
                ->where('students.1.rata_rata', 59)
                ->where('students.1.predikat', 'Kurang (K)')
                ->where('students.1.nomor_sertifikat', '007/PKL/AK/SMK.ALM./KSG/XII/2026')
                ->where('students.2.nama_lengkap', 'Citra')
                ->where('students.2.rata_rata', 60)
                ->where('students.2.predikat', 'Cukup (C)')
                ->where('students.2.nomor_sertifikat', '008/PKL/AK/SMK.ALM./KSG/XII/2026')
                ->where('students.3.predikat', 'Baik (B)')
                ->where('students.3.nomor_sertifikat', '009/PKL/AK/SMK.ALM./KSG/XII/2026')
                ->where('students.4.predikat', 'Sangat Baik (SB)')
                ->where('students.4.nomor_sertifikat', '010/PKL/AK/SMK.ALM./KSG/XII/2026')
                ->where('summary.jumlah_siswa', 5)
                ->where('summary.siap_cetak', 4));
    }

    public function test_admin_can_view_kaprog_scores_and_certificate_settings(): void
    {
        [, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $this->createNilaiPkl($student, $class, $year, 85);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '012',
            'tempat_terbit' => 'Cilacap',
            'tanggal_terbit' => '2026-12-20',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.sertifikat-pkl.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/SertifikatPkl/Index')
                ->where('isAdmin', true)
                ->where('settings.nomor_awal', '012')
                ->where('settings.tempat_terbit', 'Cilacap')
                ->where('students.0.nama_lengkap', 'Ayu')
                ->where('students.0.siap_cetak', true));
    }

    public function test_admin_cannot_list_or_print_pkl_certificates_when_genap_is_active(): void
    {
        [, $ganjilYear, $program, $concentration, $class] = $this->createKaprogFixture();
        $ganjilYear->update(['is_aktif' => false]);
        TahunAjaran::create([
            'nama_tahun' => $ganjilYear->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => true,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $this->createNilaiPkl($student, $class, $ganjilYear, 85);

        $this->actingAs($admin)
            ->get(route('admin.sertifikat-pkl.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/SertifikatPkl/Index')
                ->has('kelasOptions', 0)
                ->has('students', 0)
                ->where('tahunAjaran.semester', 'genap'));

        $this->actingAs($admin)
            ->get(route('admin.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'semua' => true,
            ]))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.sertifikat-pkl.pengaturan.update'), [
                'kelas_id' => $class->id,
                'nomor_awal' => '015',
                'tempat_terbit' => 'Kesugihan',
                'tanggal_terbit' => '2026-12-20',
            ])
            ->assertNotFound();
    }

    public function test_admin_can_print_certificates_from_kaprog_entered_scores(): void
    {
        [, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $this->createNilaiPkl($student, $class, $year, 85);

        $this->actingAs($admin)
            ->get(route('admin.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'semua' => true,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/SertifikatPkl/Print')
                ->where('certificates.0.nama_siswa', 'Ayu')
                ->where('certificates.0.rata_rata', 85));
    }

    public function test_certificate_print_maps_legacy_concentration_codes_to_abbreviations(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $this->createNilaiPkl($student, $class, $year, 85);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '001',
            'tanggal_terbit' => '2026-12-20',
        ]);

        foreach (['KK01' => 'TKR', 'KK02' => 'TSM', 'KK03' => 'AK', 'KK04' => 'FI'] as $code => $abbreviation) {
            $concentration->update(['kode_konsentrasi' => $code]);

            $this->actingAs($kaprogUser)
                ->get(route('guru.sertifikat-pkl.cetak', [
                    'kelas_id' => $class->id,
                    'semua' => true,
                ]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('certificates.0.nomor_sertifikat', "001/PKL/{$abbreviation}/SMK.ALM./KSG/XII/2026"));
        }
    }

    public function test_admin_can_update_certificate_settings_without_changing_pkl_scores(): void
    {
        [, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $record = $this->createNilaiPkl($student, $class, $year, 85);

        $this->actingAs($admin)
            ->post(route('admin.sertifikat-pkl.pengaturan.update'), [
                'kelas_id' => $class->id,
                'nomor_awal' => '015',
                'tempat_terbit' => 'Kesugihan',
                'tanggal_terbit' => '2026-12-20',
            ])
            ->assertRedirect(route('admin.sertifikat-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', 'Pengaturan sertifikat PKL berhasil disimpan.');

        $this->assertDatabaseHas('sertifikat_pkl_settings', [
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '015',
            'tempat_terbit' => 'Kesugihan',
        ]);
        $this->assertSame(85, $record->refresh()->tp1_skor);
    }

    public function test_admin_cannot_submit_pkl_scores_as_a_kaprog(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('guru.nilai-pkl.store'), [])
            ->assertForbidden();
    }

    public function test_bulk_print_keeps_the_alphabetical_certificate_number_order(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $zaki = $this->createStudent($class, $program->id, $concentration->id, 'Zaki');
        $andi = $this->createStudent($class, $program->id, $concentration->id, 'Andi');
        $this->createNilaiPkl($zaki, $class, $year, 75);
        $this->createNilaiPkl($andi, $class, $year, 90);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '004',
            'tempat_terbit' => 'Cilacap',
            'tanggal_terbit' => '2026-12-20',
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'semua' => true,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/SertifikatPkl/Print')
                ->has('certificates', 2)
                ->where('certificates.0.nama_siswa', 'Andi')
                ->where('certificates.0.nomor_sertifikat', '004/PKL/TKR/SMK.ALM./KSG/XII/2026')
                ->where('certificates.0.tanggal_sertifikat', '20 Desember 2026')
                ->where('certificates.0.rata_rata', 90)
                ->where('certificates.0.predikat', 'Sangat Baik (SB)')
                ->where('certificates.0.tujuan_pembelajaran.0.skor', 90)
                ->where('certificates.1.nama_siswa', 'Zaki')
                ->where('certificates.1.nomor_sertifikat', '005/PKL/TKR/SMK.ALM./KSG/XII/2026'));
    }

    public function test_certificate_print_includes_all_saved_dynamic_objectives_in_order(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $objectives = [
            ['tujuan' => 'Soft skill terbaru', 'deskripsi' => 'Deskripsi 1'],
            ['tujuan' => 'Norma kerja terbaru', 'deskripsi' => 'Deskripsi 2'],
            ['tujuan' => 'Kompetensi teknis terbaru', 'deskripsi' => 'Deskripsi 3'],
            ['tujuan' => 'Alur bisnis terbaru', 'deskripsi' => 'Deskripsi 4'],
            ['tujuan' => 'Tujuan tambahan terbaru', 'deskripsi' => 'Deskripsi 5'],
            ['tujuan' => 'Tujuan keenam terbaru', 'deskripsi' => 'Deskripsi 6'],
        ];
        $concentration->update(['tujuan_pembelajaran_pkl' => $objectives]);
        $record = $this->createNilaiPkl($student, $class, $year, 80);
        $record->update([
            'tujuan_pembelajaran_pkl' => $objectives,
            'skor_tujuan_pembelajaran' => [80, 82, 84, 86, 88, 100],
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'semua' => true,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('certificates.0.tujuan_pembelajaran', 6)
                ->where('certificates.0.tujuan_pembelajaran.0.tujuan', 'Soft skill terbaru')
                ->where('certificates.0.tujuan_pembelajaran.5.tujuan', 'Tujuan keenam terbaru')
                ->where('certificates.0.tujuan_pembelajaran.5.skor', 100)
                ->where('certificates.0.rata_rata', 86.67)
                ->where('certificates.0.predikat', 'Baik (B)'));
    }

    public function test_single_print_uses_the_students_existing_alphabetical_number(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $andi = $this->createStudent($class, $program->id, $concentration->id, 'Andi');
        $budi = $this->createStudent($class, $program->id, $concentration->id, 'Budi');
        $this->createNilaiPkl($andi, $class, $year, 80);
        $this->createNilaiPkl($budi, $class, $year, 80);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '001',
            'tempat_terbit' => 'Cilacap',
            'tanggal_terbit' => '2026-12-20',
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'siswa_id' => $budi->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/SertifikatPkl/Print')
                ->has('certificates', 1)
                ->where('certificates.0.nama_siswa', 'Budi')
                ->where('certificates.0.nomor_sertifikat', '002/PKL/TKR/SMK.ALM./KSG/XII/2026'));
    }

    public function test_unassigned_teacher_is_forbidden_from_the_certificate_page(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get(route('guru.sertifikat-pkl.index'))
            ->assertForbidden();
    }

    public function test_kaprog_cannot_open_an_unassigned_concentration_class(): void
    {
        [$kaprogUser, $year, $program] = $this->createKaprogFixture();
        $otherConcentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'AK',
            'nama_konsentrasi' => 'Akuntansi dan Keuangan Lembaga',
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nama_kelas' => 'XII AKL 1',
            'tingkat' => 12,
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.index', ['kelas_id' => $otherClass->id]))
            ->assertNotFound();

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.asset', ['kelasId' => $otherClass->id, 'asset' => 'depan']))
            ->assertNotFound();
    }

    public function test_certificate_settings_and_asset_urls_are_scoped_to_the_selected_concentration(): void
    {
        Storage::fake('public');
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $otherConcentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'AK',
            'nama_konsentrasi' => 'Akuntansi dan Keuangan Lembaga',
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nama_kelas' => 'XII AKL 1',
            'tingkat' => 12,
        ]);
        PenugasanKaprogKonsentrasi::create([
            'user_id' => $kaprogUser->id,
            'konsentrasi_keahlian_id' => $otherConcentration->id,
        ]);
        $otherBackgroundPath = UploadedFile::fake()
            ->image('other-background.png')
            ->store('sertifikat/konsentrasi_'.$otherConcentration->id, 'public');
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '003',
        ]);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nomor_awal' => '087',
            'bg_sertifikat_depan' => $otherBackgroundPath,
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.index', ['kelas_id' => $otherClass->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.nomor_awal', '087')
                ->where('settings.bg_sertifikat_depan_url', $this->certificateAssetUrl(
                    $otherClass->id,
                    'depan',
                    $otherBackgroundPath,
                )));

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.asset', ['kelasId' => $otherClass->id, 'asset' => 'depan']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->assertSame(2, SertifikatPklSetting::query()->count());
        $this->assertNull(SertifikatPklSetting::query()
            ->where('konsentrasi_keahlian_id', $concentration->id)
            ->value('bg_sertifikat_depan'));
    }

    public function test_index_creates_settings_only_for_the_selected_concentration(): void
    {
        [$kaprogUser, $year, $program, $concentration] = $this->createKaprogFixture();
        $otherConcentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'AK',
            'nama_konsentrasi' => 'Akuntansi dan Keuangan Lembaga',
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nama_kelas' => 'XII AKL 1',
            'tingkat' => 12,
        ]);
        PenugasanKaprogKonsentrasi::create([
            'user_id' => $kaprogUser->id,
            'konsentrasi_keahlian_id' => $otherConcentration->id,
        ]);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '031',
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.index', ['kelas_id' => $otherClass->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.nomor_awal', '001'));

        $this->assertDatabaseHas('sertifikat_pkl_settings', [
            'konsentrasi_keahlian_id' => $concentration->id,
            'nomor_awal' => '031',
        ]);
        $this->assertDatabaseHas('sertifikat_pkl_settings', [
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nomor_awal' => '001',
        ]);
    }

    public function test_kaprog_can_save_concentration_scoped_certificate_settings_and_backgrounds(): void
    {
        Storage::fake('public');
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $student = $this->createStudent($class, $program->id, $concentration->id, 'Ayu');
        $this->createNilaiPkl($student, $class, $year, 90);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'nama_kelas' => 'XII TKR 2',
            'tingkat' => 12,
        ]);
        $otherConcentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'AK',
            'nama_konsentrasi' => 'Akuntansi dan Keuangan Lembaga',
        ]);
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nomor_awal' => '087',
        ]);
        $oldFrontPath = UploadedFile::fake()
            ->image('old-front.png')
            ->store('sertifikat/konsentrasi_'.$concentration->id, 'public');
        SertifikatPklSetting::create([
            'konsentrasi_keahlian_id' => $concentration->id,
            'bg_sertifikat_depan' => $oldFrontPath,
        ]);
        $front = UploadedFile::fake()->image('front.png');
        $back = UploadedFile::fake()->image('back.png');
        $this->actingAs($kaprogUser)
            ->from(route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id]))
            ->post(route('guru.sertifikat-pkl.pengaturan.update'), [
                'kelas_id' => $class->id,
                'nomor_awal' => '015',
                'tempat_terbit' => 'Cilacap',
                'tanggal_terbit' => '2026-12-20',
                'bg_sertifikat_depan' => $front,
                'bg_sertifikat_belakang' => $back,
            ])
            ->assertRedirect(route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', 'Pengaturan sertifikat PKL berhasil disimpan.');

        $setting = SertifikatPklSetting::query()
            ->where('konsentrasi_keahlian_id', $concentration->id)
            ->sole();
        $oldFrontUrl = $this->certificateAssetUrl($class->id, 'depan', $oldFrontPath);
        $this->assertSame('015', $setting->nomor_awal);
        $this->assertSame('2026-12-20', $setting->tanggal_terbit?->format('Y-m-d'));
        $this->assertSame($concentration->id, $setting->konsentrasi_keahlian_id);
        $this->assertNull($setting->layout_depan);
        $this->assertNull($setting->layout_belakang);
        $this->assertStringStartsWith('sertifikat/konsentrasi_'.$concentration->id.'/', $setting->bg_sertifikat_depan);
        $this->assertStringStartsWith('sertifikat/konsentrasi_'.$concentration->id.'/', $setting->bg_sertifikat_belakang);
        $this->assertDatabaseHas('sertifikat_pkl_settings', [
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nomor_awal' => '087',
        ]);
        Storage::disk('public')->assertExists($setting->bg_sertifikat_depan);
        Storage::disk('public')->assertExists($setting->bg_sertifikat_belakang);
        Storage::disk('public')->assertMissing($oldFrontPath);

        $frontUrl = $this->certificateAssetUrl($class->id, 'depan', $setting->bg_sertifikat_depan);
        $backUrl = $this->certificateAssetUrl($class->id, 'belakang', $setting->bg_sertifikat_belakang);
        $this->assertNotSame($oldFrontUrl, $frontUrl);
        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.bg_sertifikat_depan_url', $frontUrl)
                ->where('settings.bg_sertifikat_belakang_url', $backUrl));

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.index', ['kelas_id' => $otherClass->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.bg_sertifikat_depan_url', $this->certificateAssetUrl(
                    $otherClass->id,
                    'depan',
                    $setting->bg_sertifikat_depan,
                ))
                ->where('settings.bg_sertifikat_belakang_url', $this->certificateAssetUrl(
                    $otherClass->id,
                    'belakang',
                    $setting->bg_sertifikat_belakang,
                )));

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'semua' => true,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('latar.depan', $frontUrl)
                ->where('latar.belakang', $backUrl));

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.cetak', [
                'kelas_id' => $class->id,
                'siswa_id' => $student->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('certificates.0.nama_siswa', 'Ayu'));

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.asset', ['kelasId' => $class->id, 'asset' => 'depan']))
            ->assertOk()
            ->assertStreamed()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($kaprogUser)
            ->get(route('guru.sertifikat-pkl.asset', ['kelasId' => $class->id, 'asset' => 'font']))
            ->assertNotFound();
    }

    public function test_invalid_certificate_number_and_upload_are_rejected_without_saving_settings(): void
    {
        Storage::fake('public');
        [$kaprogUser, , , , $class] = $this->createKaprogFixture();

        $this->actingAs($kaprogUser)
            ->from(route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id]))
            ->post(route('guru.sertifikat-pkl.pengaturan.update'), [
                'kelas_id' => $class->id,
                'nomor_awal' => 'A01',
                'tempat_terbit' => 'Cilacap',
                'tanggal_terbit' => '2026-12-20',
                'bg_sertifikat_depan' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
            ])
            ->assertRedirect(route('guru.sertifikat-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHasErrors(['nomor_awal', 'bg_sertifikat_depan']);

        $this->assertDatabaseCount('sertifikat_pkl_settings', 0);
    }

    private function certificateAssetUrl(int $classId, string $asset, string $path): string
    {
        return route('guru.sertifikat-pkl.asset', [
            'kelasId' => $classId,
            'asset' => $asset,
            'v' => hash('sha256', $path),
        ]);
    }

    /**
     * @return array{User, TahunAjaran, ProgramKeahlian, KonsentrasiKeahlian, Kelas}
     */
    private function createKaprogFixture(): array
    {
        $year = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'TKR',
            'nama_konsentrasi' => 'Teknik Kendaraan Ringan',
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'nama_kelas' => 'XII TKR 1',
            'tingkat' => 12,
        ]);
        $kaprogUser = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $kaprogUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Kaprog TKR',
            'is_wali_kelas' => false,
        ]);
        PenugasanKaprogKonsentrasi::create([
            'user_id' => $kaprogUser->id,
            'konsentrasi_keahlian_id' => $concentration->id,
        ]);

        return [$kaprogUser, $year, $program, $concentration, $class];
    }

    private function createStudent(
        Kelas $class,
        int $programId,
        int $concentrationId,
        string $name,
    ): Siswa {
        $studentUser = User::factory()->create(['role' => 'siswa']);

        return Siswa::create([
            'user_id' => $studentUser->id,
            'kelas_id' => $class->id,
            'program_keahlian_id' => $programId,
            'konsentrasi_keahlian_id' => $concentrationId,
            'nisn' => str_pad((string) (Siswa::query()->count() + 1), 10, '0', STR_PAD_LEFT),
            'nama_lengkap' => $name,
            'status_siswa' => 'aktif',
        ]);
    }

    private function createNilaiPkl(Siswa $student, Kelas $class, TahunAjaran $year, int $score): NilaiPkl
    {
        return NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => 'ganjil',
            'tujuan_pembelajaran_pkl' => PklLearningObjectives::DEFAULT_OBJECTIVES,
            'skor_tujuan_pembelajaran' => array_fill(0, 4, $score),
            'tempat_pkl' => 'PT Contoh',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-01',
            'nama_instruktur' => 'Instruktur Contoh',
        ]);
    }
}
