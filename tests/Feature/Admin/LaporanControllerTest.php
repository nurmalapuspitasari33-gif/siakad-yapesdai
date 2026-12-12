<?php

namespace Tests\Feature\Admin;

use App\Models\BankSoal;
use App\Models\CatatanRapor;
use App\Models\Guru;
use App\Models\HasilUjian;
use App\Models\Jadwal;
use App\Models\KategoriBeasiswa;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiGuru;
use App\Models\NilaiPesantren;
use App\Models\NilaiPkl;
use App\Models\PenugasanGuruPesantren;
use App\Models\PengaturanBulanSholat;
use App\Models\ProgramKeahlian;
use App\Models\PresensiKelas;
use App\Models\RekapSholatBulanan;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_year_filtered_executive_reports_with_aggregated_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeYear = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $previousYear = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $concentration = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'kode_konsentrasi' => 'TKR',
            'nama_konsentrasi' => 'Teknik Kendaraan Ringan',
        ]);
        KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'kode_konsentrasi' => 'TSM',
            'nama_konsentrasi' => 'Teknik Sepeda Motor',
        ]);
        $scholarship = KategoriBeasiswa::create([
            'nama_beasiswa' => 'Afirmasi',
            'jenis_potongan' => 'persen',
            'nilai_potongan' => 100,
            'is_afirmasi' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $activeYear->id,
            'nama_kelas' => 'X TO 1',
            'tingkat' => 10,
        ]);
        $studentWithScholarship = $this->createStudent($kelas, '0000000001', 'Siswa Laki-laki', [
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'jenis_kelamin' => 'L',
            'tipe_program' => 'reguler',
            'kategori_beasiswa_id' => $scholarship->id,
        ]);
        $studentWithoutScholarship = $this->createStudent($kelas, '0000000002', 'Siswa Perempuan', [
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'jenis_kelamin' => 'P',
            'tipe_program' => 'santri_internal',
        ]);
        CatatanRapor::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $studentWithScholarship->id,
            'absensi_bk_diinput' => true,
            'sakit' => 1,
            'izin' => 2,
            'tanpa_keterangan' => 3,
            'presensi_manual_sakit' => 4,
            'kokurikuler_predikat' => 'Baik',
            'kokurikuler_deskripsi' => 'Aktif mengikuti projek.',
            'ekstra_1_nama' => 'Pramuka',
            'ekstra_1_ket' => 'Baik',
            'catatan_wali_kelas' => 'Pertahankan prestasi.',
            'status_kenaikan' => 'Naik',
            'naik_ke_kelas' => 'XI',
        ]);
        CatatanRapor::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $studentWithoutScholarship->id,
            'presensi_manual_sakit' => 8,
            'presensi_manual_izin' => 7,
            'presensi_manual_tanpa_keterangan' => 6,
        ]);
        Tagihan::create([
            'siswa_id' => $studentWithScholarship->id,
            'judul_tagihan' => 'SPP Oktober',
            'nominal' => 100000,
            'jatuh_tempo' => '2026-10-10',
            'status_bayar' => 'lunas',
        ]);
        Tagihan::create([
            'siswa_id' => $studentWithScholarship->id,
            'judul_tagihan' => 'Praktikum',
            'nominal' => 50000,
            'jatuh_tempo' => '2026-10-10',
            'status_bayar' => 'belum_lunas',
        ]);
        Tagihan::create([
            'siswa_id' => $studentWithoutScholarship->id,
            'judul_tagihan' => 'SPP Oktober',
            'nominal' => 50000,
            'jatuh_tempo' => '2026-10-10',
            'status_bayar' => 'belum_lunas',
        ]);

        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => 'GURU-001',
            'nama_lengkap' => 'Guru Otomotif',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'TO-001',
            'nama_mapel' => 'Dasar Otomotif',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
        ]);
        NilaiGuru::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $studentWithScholarship->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'nilai_akhir' => 80,
            'capaian_kompetensi' => 'Menguasai materi.',
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $studentWithScholarship->id,
            'mapel_id' => $subject->id,
            'nilai_tugas' => 80,
            'nilai_uts' => 80,
            'nilai_uas' => 80,
            'nilai_akhir' => 80,
        ]);

        $previousClass = Kelas::create([
            'tahun_ajaran_id' => $previousYear->id,
            'nama_kelas' => 'IX TO 1',
            'tingkat' => 9,
        ]);
        $this->createStudent($previousClass, '0000000003', 'Siswa Tahun Lalu');

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Laporan/Index')
                ->where('filters.tahun_ajaran_id', (string) $activeYear->id)
                ->has('laporanKeuangan', 1)
                ->where('laporanKeuangan.0.nama_kelas', 'X TO 1')
                ->where('laporanKeuangan.0.jumlah_siswa', 2)
                ->where('laporanKeuangan.0.total_tagihan', 200000)
                ->where('laporanKeuangan.0.total_terbayar', 100000)
                ->where('laporanKeuangan.0.total_tunggakan', 100000)
                ->where('laporanKeuangan.0.persentase_pelunasan', 50)
                ->has('demografiSiswa', 2)
                ->where('demografiSiswa.0.program_keahlian', 'Teknik Otomotif')
                ->where('demografiSiswa.0.konsentrasi_keahlian', 'Teknik Kendaraan Ringan')
                ->where('demografiSiswa.0.jumlah_aktif', 2)
                ->where('demografiSiswa.0.laki_laki', 1)
                ->where('demografiSiswa.0.perempuan', 1)
                ->where('demografiSiswa.0.reguler', 1)
                ->where('demografiSiswa.0.santri_internal', 1)
                ->where('demografiSiswa.0.beasiswa', 1)
                ->where('demografiSiswa.0.afirmasi', 1)
                ->where('demografiSiswa.1.konsentrasi_keahlian', 'Teknik Sepeda Motor')
                ->where('demografiSiswa.1.jumlah_aktif', 0)
                ->has('monitoringNilai', 1)
                ->where('monitoringNilai.0.nama_guru', 'Guru Otomotif')
                ->where('monitoringNilai.0.jumlah_nilai', 1)
                ->where('monitoringNilai.0.total_siswa', 2)
                ->has('monitoringRapor', 2)
                ->where('monitoringRapor.0.absensi_bk_diinput', true)
                ->where('monitoringRapor.0.sakit', 1)
                ->where('monitoringRapor.0.izin', 2)
                ->where('monitoringRapor.0.tanpa_keterangan', 3)
                ->where('monitoringRapor.0.ekstrakurikuler_diinput', true)
                ->where('monitoringRapor.0.ekstrakurikulers.0.nama', 'Pramuka')
                ->where('monitoringRapor.0.kokurikuler_diinput', true)
                ->where('monitoringRapor.0.catatan_wali_diinput', true)
                ->where('monitoringRapor.0.kenaikan_diinput', true)
                ->where('monitoringRapor.1.absensi_bk_diinput', false)
                ->where('monitoringRapor.1.sakit', null)
                ->where('monitoringRapor.1.izin', null)
                ->where('monitoringRapor.1.tanpa_keterangan', null)
                ->where('monitoringRapor.1.ekstrakurikuler_diinput', false));
    }

    public function test_admin_can_monitor_teacher_and_additional_academic_inputs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeYear = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $activeYear->id,
            'nama_kelas' => 'XII TKR 1',
            'tingkat' => 12,
        ]);
        $student = $this->createStudent($kelas, '0000000010', 'Siswa PKL');
        $teacherUser = User::factory()->create(['role' => 'guru', 'name' => 'Guru Pengampu']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => 'GURU-010',
            'nama_lengkap' => 'Guru Pengampu',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'PKL-001',
            'nama_mapel' => 'Produk Kreatif',
        ]);
        $publishedSchedule = Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'semester' => 'ganjil',
            'status' => 'published',
        ]);
        $draftSubject = MataPelajaran::create([
            'kode_mapel' => 'PKL-002',
            'nama_mapel' => 'Rencana Draft',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $draftSubject->id,
            'guru_id' => $teacher->id,
            'hari' => 'selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'semester' => 'ganjil',
            'status' => 'draft',
        ]);
        NilaiGuru::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'nilai_akhir' => 88,
        ]);
        PresensiKelas::create([
            'jadwal_id' => $publishedSchedule->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'siswa_id' => $student->id,
            'tanggal' => '2026-10-12',
            'status' => 'H',
            'materi_jurnal' => 'Pengenalan proyek.',
        ]);
        $pesantrenSubject = MapelPesantren::create([
            'nama_mapel' => 'Fiqih',
            'kode_mapel' => 'FIQ',
        ]);
        PenugasanGuruPesantren::create([
            'user_id' => $teacherUser->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => 'ganjil',
        ]);
        NilaiPesantren::create([
            'siswa_id' => $student->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => 'ganjil',
            'nilai_akhir' => 90,
        ]);
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => 'ganjil',
            'tempat_pkl' => 'Bengkel Utama',
            'tujuan_pembelajaran_pkl' => [
                ['tujuan' => 'TP satu', 'deskripsi' => 'Deskripsi satu'],
                ['tujuan' => 'TP dua', 'deskripsi' => 'Deskripsi dua'],
            ],
            'skor_tujuan_pembelajaran' => [80, 81],
            'catatan_pkl' => 'Disiplin.',
        ]);
        PengaturanBulanSholat::create([
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => 'ganjil',
            'bulan' => 10,
            'nama_bulan' => 'Oktober',
            'is_aktif' => true,
            'target_dhuha' => 20,
            'target_dhuhur' => 20,
        ]);
        RekapSholatBulanan::create([
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => 'ganjil',
            'bulan' => 10,
            'hadir_dhuha' => 18,
            'hadir_dhuhur' => 19,
        ]);
        $exam = Ujian::create([
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'kelas_id' => $kelas->id,
            'judul_ujian' => 'Asesmen Produk',
            'waktu_mulai' => '2026-10-13 08:00:00',
            'durasi_menit' => 60,
        ]);
        BankSoal::create([
            'ujian_id' => $exam->id,
            'pertanyaan' => 'Sebutkan tahapan proyek.',
            'opsi_a' => 'Tahap A',
            'opsi_b' => 'Tahap B',
            'opsi_c' => 'Tahap C',
            'opsi_d' => 'Tahap D',
            'opsi_e' => 'Tahap E',
            'kunci_jawaban' => 'A',
        ]);
        HasilUjian::create([
            'ujian_id' => $exam->id,
            'siswa_id' => $student->id,
            'jawaban_json' => ['1' => 'A'],
            'skor_akhir' => 95,
            'status_pengerjaan' => 'selesai',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('monitoringNilai', 1)
                ->where('monitoringNilai.0.jumlah_nilai', 1)
                ->has('monitoringNilaiPesantren', 1)
                ->where('monitoringNilaiPesantren.0.jumlah_nilai', 1)
                ->has('monitoringPresensiJurnal', 1)
                ->where('monitoringPresensiJurnal.0.jumlah_presensi', 1)
                ->where('monitoringPresensiJurnal.0.jumlah_jurnal', 1)
                ->where('monitoringPresensiJurnal.0.jumlah_hadir', 1)
                ->where('monitoringPresensiJurnal.0.total_siswa', 1)
                ->has('monitoringPkl', 1)
                ->where('monitoringPkl.0.jumlah_nilai_lengkap', 1)
                ->where('monitoringPkl.0.jumlah_tempat_pkl', 1)
                ->has('monitoringSholat', 1)
                ->where('monitoringSholat.0.jumlah_rekap', 1)
                ->has('monitoringUjian', 1)
                ->where('monitoringUjian.0.jumlah_soal', 1)
                ->where('monitoringUjian.0.jumlah_nilai', 1));
    }

    public function test_admin_can_filter_executive_reports_to_another_school_year(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeYear = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $previousYear = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $previousClass = Kelas::create([
            'tahun_ajaran_id' => $previousYear->id,
            'nama_kelas' => 'IX Akuntansi',
            'tingkat' => 9,
        ]);
        $student = $this->createStudent($previousClass, '0000000001', 'Siswa Tahun Lalu');
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => 'GURU-002',
            'nama_lengkap' => 'Guru Tahun Lalu',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'AK-001',
            'nama_mapel' => 'Akuntansi',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $previousYear->id,
            'kelas_id' => $previousClass->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'hari' => 'selasa',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
            'semester' => 'genap',
            'status' => 'published',
        ]);
        Tagihan::create([
            'siswa_id' => $student->id,
            'judul_tagihan' => 'SPP',
            'nominal' => 250000,
            'jatuh_tempo' => '2025-10-10',
            'status_bayar' => 'belum_lunas',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['tahun_ajaran_id' => $previousYear->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.tahun_ajaran_id', (string) $previousYear->id)
                ->has('laporanKeuangan', 1)
                ->where('laporanKeuangan.0.nama_kelas', 'IX Akuntansi')
                ->where('laporanKeuangan.0.total_tunggakan', 250000)
                ->has('demografiSiswa', 1)
                ->where('demografiSiswa.0.jumlah_aktif', 1)
                ->has('monitoringNilai', 1)
                ->where('monitoringNilai.0.nama_tahun', '2025/2026')
                ->where('monitoringNilai.0.jumlah_nilai', 0)
                ->where('monitoringNilai.0.total_siswa', 1));
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get(route('admin.laporan.index'))
            ->assertRedirect(route('login'));
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_roles_cannot_view_reports(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('admin.laporan.index'))
            ->assertForbidden();
    }

    public static function nonAdminRoles(): array
    {
        return [
            'guru' => ['guru'],
            'siswa' => ['siswa'],
        ];
    }

    public function test_nonexistent_school_year_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.laporan.index'))
            ->get(route('admin.laporan.index', ['tahun_ajaran_id' => 99999]))
            ->assertRedirect(route('admin.laporan.index'))
            ->assertSessionHasErrors('tahun_ajaran_id');
    }

    public function test_legacy_csv_report_route_is_not_available(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/admin/laporan/export/spmb')
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createStudent(Kelas $kelas, string $nisn, string $name, array $attributes = []): Siswa
    {
        $user = User::factory()->create(['role' => 'siswa']);

        return Siswa::create(array_merge([
            'user_id' => $user->id,
            'kelas_id' => $kelas->id,
            'nisn' => $nisn,
            'nama_lengkap' => $name,
            'status_siswa' => 'aktif',
        ], $attributes));
    }
}
