<?php

namespace Tests\Feature\Dashboard;

use App\Models\BankSoal;
use App\Models\Guru;
use App\Models\HasilUjian;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\PendaftaranSpmb;
use App\Models\PengaturanSekolah;
use App\Models\PresensiKelas;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiswaDashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Sec-Fetch-Site', 'same-origin');
    }

    public function test_dashboard_summarizes_today_schedule_attendance_exams_and_bills(): void
    {
        $this->travelTo('2026-11-18 10:00:00');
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
        $siswaUser = User::factory()->create([
            'role' => 'siswa',
            'email' => null,
            'nik' => '1234567890123456',
        ]);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0000000001',
            'nama_lengkap' => 'Siswa Aktif',
            'status_siswa' => 'aktif',
        ]);
        $guru = Guru::create([
            'user_id' => User::factory()->create(['role' => 'guru'])->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Pengampu',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        $todaySchedule = $this->createSchedule($tahunAjaran, $kelas, $guru, $mapel, 'rabu');
        $this->createSchedule($tahunAjaran, $kelas, $guru, $mapel, 'kamis');
        PresensiKelas::create([
            'jadwal_id' => $todaySchedule->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-16',
            'status' => 'H',
        ]);
        PresensiKelas::create([
            'jadwal_id' => $todaySchedule->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-11-17',
            'status' => 'A',
        ]);
        $todayExam = $this->createExam($kelas, $guru, $mapel, '2026-11-18 10:30:00');
        HasilUjian::create([
            'ujian_id' => $todayExam->id,
            'siswa_id' => $siswa->id,
            'skor_akhir' => 87.5,
            'status_pengerjaan' => 'selesai',
        ]);
        $ongoingExam = $this->createExam($kelas, $guru, $mapel, '2026-11-18 09:30:00');
        BankSoal::create([
            'ujian_id' => $ongoingExam->id,
            'pertanyaan' => 'Berapa hasil 2 + 2?',
            'opsi_a' => '4',
            'opsi_b' => '3',
            'opsi_c' => '5',
            'opsi_d' => '6',
            'kunci_jawaban' => 'A',
        ]);
        $resumableExam = $this->createExam($kelas, $guru, $mapel, '2026-11-18 09:30:00');
        HasilUjian::create([
            'ujian_id' => $resumableExam->id,
            'siswa_id' => $siswa->id,
            'jawaban_json' => [],
            'status_pengerjaan' => 'sedang_mengerjakan',
        ]);
        $this->createExam($kelas, $guru, $mapel, '2026-11-18 08:00:00');
        $this->createExam($kelas, $guru, $mapel, '2026-11-19 10:30:00');
        Tagihan::create([
            'siswa_id' => $siswa->id,
            'judul_tagihan' => 'SPP November 2026',
            'nominal' => 250000,
            'jatuh_tempo' => '2026-11-30',
            'status_bayar' => 'belum_lunas',
        ]);
        Tagihan::create([
            'siswa_id' => $siswa->id,
            'judul_tagihan' => 'SPP Oktober 2026',
            'nominal' => 250000,
            'jatuh_tempo' => '2026-10-30',
            'status_bayar' => 'lunas',
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $siswa->id,
            'mapel_id' => $mapel->id,
            'nilai_akhir' => 88,
        ]);

        $this->actingAs($siswaUser)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Siswa')
                ->where('hariIni', 'Rabu')
                ->where('siswa.nik', '1234567890123456')
                ->has('jadwals', 1)
                ->where('jadwals.0.mata_pelajaran', 'Matematika')
                ->where('jadwals.0.ruang', 'Lab 1')
                ->where('attendance.total_sesi', 2)
                ->where('attendance.persentase_kehadiran', 50)
                ->has('ujians', 3)
                ->where('ujians.2.id', $todayExam->id)
                ->has('ujiansAktif', 2)
                ->where('ujiansAktif.0.id', $ongoingExam->id)
                ->where('ujiansAktif.0.dapat_dimulai', true)
                ->where('ujiansAktif.1.id', $resumableExam->id)
                ->where('ujiansAktif.1.dapat_dilanjutkan', true)
                ->where('hasilUjianTerakhir.ujian_id', $todayExam->id)
                ->where('hasilUjianTerakhir.judul', 'Ujian Harian')
                ->where('nilaiRataRata', fn ($value): bool => (float) $value === 88.0)
                ->where('tagihanSummary.belum_lunas', 1)
                ->where('tagihanSummary.lunas', 1));
    }

    public function test_newly_accepted_student_sees_the_reenrollment_card_until_acknowledged(): void
    {
        $studentUser = User::factory()->create(['role' => 'siswa']);
        $student = Siswa::create([
            'user_id' => $studentUser->id,
            'nisn' => '0000000099',
            'nama_lengkap' => 'Siswa Diterima',
            'status_siswa' => 'aktif',
            'tipe_program' => 'santri_internal',
            'kategori_daftar_ulang' => 'pondok_pesantren_al_fiel_kesugihan',
        ]);
        $registration = PendaftaranSpmb::create([
            'user_id' => $studentUser->id,
            'no_pendaftaran' => 'SPMB-2026-ABCD0099',
            'asal_sekolah' => 'SMP Negeri',
            'status_seleksi' => 'diterima',
            'kategori_daftar_ulang' => 'pondok_pesantren_al_fiel_kesugihan',
            'diterima_at' => now(),
            'notifikasi_penerimaan_dilihat' => false,
        ]);
        PengaturanSekolah::query()->findOrFail(1)->update([
            'nominal_daftar_ulang_reguler' => 1000000,
            'nominal_daftar_ulang_pondok' => 750000,
            'tarif_spp_reguler' => 250000,
        ]);

        $this->actingAs($studentUser)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendaftaran.status_seleksi', 'diterima')
                ->where('pendaftaran.kategori_daftar_ulang', 'pondok_pesantren_al_fiel_kesugihan')
                ->where('pendaftaran.notifikasi_penerimaan_dilihat', false)
                ->where('pendaftaran.nominal_daftar_ulang', 750000)
                ->where('spp.label', 'Bebas SPP sebagai santri Pondok Pesantren Al Fiel Kesugihan.')
                ->where('spp.potongan_program_persen', 100)
                ->where('spp.tarif_normal', 250000)
                ->where('spp.nominal_setelah_potongan', 0));

        $this->actingAs($studentUser)
            ->patch(route('siswa.spmb.acceptance-notification.seen'))
            ->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_spmbs', [
            'id' => $registration->id,
            'notifikasi_penerimaan_dilihat' => true,
        ]);
        $this->assertSame('aktif', $student->refresh()->status_siswa);
    }

    public function test_dashboard_lists_each_accepted_target_with_its_own_fee_and_notification_state(): void
    {
        $studentUser = User::factory()->create(['role' => 'siswa']);
        Siswa::create([
            'user_id' => $studentUser->id,
            'nama_lengkap' => 'Calon Multi Target',
            'status_siswa' => 'calon_spmb',
            'tipe_program' => 'santri_eksternal',
        ]);
        $registration = PendaftaranSpmb::create([
            'user_id' => $studentUser->id,
            'no_pendaftaran' => 'SPMB-2026-MULTI-02',
            'asal_sekolah' => 'SMP Negeri Multi',
            'status_seleksi' => 'diterima',
            'notifikasi_penerimaan_dilihat' => false,
        ]);
        $mtsTarget = $registration->targets()->create([
            'unit' => 'mts',
            'no_pendaftaran' => 'SPMB-2026-MTS-MULTI02',
            'status_seleksi' => 'diterima',
            'kategori_daftar_ulang' => 'reguler',
            'diterima_at' => now(),
            'notifikasi_penerimaan_dilihat' => false,
        ]);
        $ponpesTarget = $registration->targets()->create([
            'unit' => 'ponpes',
            'no_pendaftaran' => 'SPMB-2026-PONPES-MULTI02',
            'status_seleksi' => 'diterima',
            'kategori_daftar_ulang' => 'pondok_pesantren_al_fiel_kesugihan',
            'diterima_at' => now(),
            'notifikasi_penerimaan_dilihat' => false,
        ]);
        PengaturanSekolah::query()->findOrFail(1)->update([
            'nominal_daftar_ulang_reguler' => 1250000,
            'nominal_daftar_ulang_pondok' => 850000,
            'tarif_spp_reguler' => 250000,
        ]);

        $this->actingAs($studentUser)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('pendaftaran.targets', 2)
                ->where('pendaftaran.targets.0.unit', 'mts')
                ->where('pendaftaran.targets.0.nominal_daftar_ulang', 1250000)
                ->where('pendaftaran.targets.1.unit', 'ponpes')
                ->where('pendaftaran.targets.1.nominal_daftar_ulang', 850000)
                ->where('pendaftaran.targets.1.notifikasi_penerimaan_dilihat', false)
                ->where('spp.potongan_program_persen', 30)
                ->where('spp.tarif_normal', 250000)
                ->where('spp.potongan_program', 75000)
                ->where('spp.nominal_setelah_potongan', 175000));

        $this->actingAs($studentUser)
            ->patch(route('siswa.spmb.acceptance-notification.seen'))
            ->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_spmb_targets', [
            'id' => $mtsTarget->id,
            'notifikasi_penerimaan_dilihat' => true,
        ]);
        $this->assertDatabaseHas('pendaftaran_spmb_targets', [
            'id' => $ponpesTarget->id,
            'notifikasi_penerimaan_dilihat' => true,
        ]);
        $this->assertDatabaseHas('pendaftaran_spmbs', [
            'id' => $registration->id,
            'notifikasi_penerimaan_dilihat' => true,
        ]);
    }

    private function createSchedule(
        TahunAjaran $tahunAjaran,
        Kelas $kelas,
        Guru $guru,
        MataPelajaran $mapel,
        string $hari,
    ): Jadwal {
        return Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => $hari,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
            'ruang' => 'Lab 1',
        ]);
    }

    private function createExam(Kelas $kelas, Guru $guru, MataPelajaran $mapel, string $waktuMulai): Ujian
    {
        return Ujian::create([
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'judul_ujian' => 'Ujian Harian',
            'waktu_mulai' => $waktuMulai,
            'durasi_menit' => 60,
            'acak_soal' => false,
        ]);
    }
}
