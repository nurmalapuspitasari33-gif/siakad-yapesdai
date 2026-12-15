<?php

namespace Tests\Feature\Guru;

use App\Models\CatatanRapor;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiGuru;
use App\Models\PengaturanSekolah;
use App\Models\PresensiKelas;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RaporWaliControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_teacher_receives_the_globally_configured_cover_logo(): void
    {
        [$waliUser] = $this->createWaliClass();
        $path = 'logo-cover-rapor/tutwuri.webp';
        Storage::fake('public');
        Storage::disk('public')->put($path, 'logo');
        PengaturanSekolah::query()->findOrFail(1)->update([
            'logo_cover_rapor_path' => $path,
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengaturanSekolah.logo_cover_rapor_url', Storage::disk('public')->url($path)));
    }

    public function test_wali_teacher_uses_only_bk_attendance_for_report_totals(): void
    {
        [$waliUser, $wali, $tahunAjaran, $kelas, $student, $mapel] = $this->createWaliClass();
        $secondStudent = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0000000002',
            'nama_lengkap' => 'Siswa Kedua',
            'status_siswa' => 'aktif',
        ]);
        $secondMapel = MataPelajaran::create([
            'kode_mapel' => 'PRA-001',
            'nama_mapel' => 'Prakarya',
        ]);
        $firstSchedule = Jadwal::query()
            ->where('kelas_id', $kelas->id)
            ->where('mapel_id', $mapel->id)
            ->firstOrFail();
        $secondSchedule = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $secondMapel->id,
            'guru_id' => $wali->id,
            'hari' => 'selasa',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'mapel_id' => $mapel->id,
            'nilai_tugas' => 80,
            'nilai_uts' => 80,
            'nilai_uas' => 80,
            'nilai_akhir' => 80,
        ]);
        foreach ([
            [$firstSchedule, $student, '2026-11-18', 'S'],
            [$secondSchedule, $student, '2026-11-18', 'S'],
            [$firstSchedule, $student, '2026-11-19', 'I'],
            [$firstSchedule, $student, '2026-11-20', 'A'],
            [$firstSchedule, $secondStudent, '2026-11-18', 'A'],
        ] as [$schedule, $siswa, $date, $status]) {
            PresensiKelas::create([
                'jadwal_id' => $schedule->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $schedule->mapel_id,
                'guru_id' => $wali->id,
                'siswa_id' => $siswa->id,
                'tanggal' => $date,
                'status' => $status,
            ]);
        }
        CatatanRapor::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $secondStudent->id,
            'presensi_manual_sakit' => 6,
            'presensi_manual_izin' => 5,
            'presensi_manual_tanpa_keterangan' => 4,
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('monitoringNilai', 2)
                ->where('monitoringNilai.0.nama_mapel', 'Matematika')
                ->where('monitoringNilai.0.status', 'sebagian')
                ->where('monitoringNilai.0.siswa_terisi', 1)
                ->where('monitoringNilai.1.nama_mapel', 'Prakarya')
                ->where('monitoringNilai.1.status', 'belum')
                ->where('siswas.0.status_nilai_lengkap', false)
                ->where('siswas.1.status_nilai_lengkap', false)
                ->where('siswas.0.catatan_rapor.sakit', null)
                ->where('siswas.0.catatan_rapor.izin', null)
                ->where('siswas.0.catatan_rapor.tanpa_keterangan', null)
                ->where('siswas.1.catatan_rapor.sakit', null)
                ->where('siswas.1.catatan_rapor.izin', null)
                ->where('siswas.1.catatan_rapor.tanpa_keterangan', null));
    }

    public function test_admin_can_view_and_print_reports_for_active_classes_without_edit_access(): void
    {
        [$waliUser, , , $kelas, $student] = $this->createWaliClass();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.rapor-wali.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporWali/Index')
                ->where('isAdmin', true)
                ->where('canEdit', false)
                ->where('kelasOptions.0.id', $kelas->id)
                ->where('namaWaliKelas', $waliUser->guru->nama_lengkap)
                ->where('siswas.0.id', $student->id));
    }

    public function test_identity_print_hides_duplicate_guardian_data_and_masks_deceased_father(): void
    {
        [$waliUser, , , $kelas, $student] = $this->createWaliClass();
        $student->update([
            'nama_ayah' => 'Bapak Siswa Aktif',
            'nama_ibu' => 'Ibu Siswa Aktif',
            'nama_wali' => '  BAPAK   SISWA AKTIF ',
            'pekerjaan_ayah' => 'Meninggal',
            'pekerjaan_ibu' => 'Meninggal Dunia',
            'pekerjaan_wali' => 'Sudah meninggal',
        ]);

        $motherGuardian = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nama_lengkap' => 'Siswa B',
            'nama_ibu' => 'Ibu Siswa B',
            'nama_wali' => 'Ibu Siswa B',
            'pekerjaan_wali' => 'Guru',
            'status_siswa' => 'aktif',
        ]);
        $missingGuardian = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nama_lengkap' => 'Siswa Y',
            'pekerjaan_wali' => 'Tidak diketahui',
            'status_siswa' => 'aktif',
        ]);
        $otherGuardian = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nama_lengkap' => 'Siswa Z',
            'nama_ayah' => 'Ayah Siswa Z',
            'nama_ibu' => 'Ibu Siswa Z',
            'nama_wali' => 'Wali Berbeda',
            'pekerjaan_wali' => 'Wiraswasta',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('siswas.0.nama_wali', null)
                ->where('siswas.0.nama_ayah', '-')
                ->where('siswas.0.pekerjaan_ayah', 'Tidak bekerja')
                ->where('siswas.0.pekerjaan_ibu', 'Tidak bekerja')
                ->where('siswas.0.pekerjaan_wali', null)
                ->where('siswas.1.id', $motherGuardian->id)
                ->where('siswas.1.nama_wali', null)
                ->where('siswas.1.pekerjaan_wali', null)
                ->where('siswas.2.id', $missingGuardian->id)
                ->where('siswas.2.nama_wali', null)
                ->where('siswas.2.pekerjaan_wali', null)
                ->where('siswas.3.id', $otherGuardian->id)
                ->where('siswas.3.nama_wali', 'Wali Berbeda')
                ->where('siswas.3.pekerjaan_wali', 'Wiraswasta'));

        $this->assertSame('Bapak Siswa Aktif', $student->refresh()->nama_ayah);
        $this->assertSame('Meninggal', $student->pekerjaan_ayah);
    }

    public function test_admin_cannot_save_wali_report_notes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('guru.rapor-wali.store'), [])
            ->assertForbidden();
    }

    public function test_wali_teacher_keeps_the_ganjil_class_when_genap_becomes_active(): void
    {
        [$waliUser, , $tahunAjaranGanjil, $kelasGanjil] = $this->createWaliClass();
        $tahunAjaranGanjil->update(['is_aktif' => false]);
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => true,
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tahunAjaran.semester', $tahunAjaranGenap->semester)
                ->where('kelasOptions.0.id', $kelasGanjil->id));
    }

    public function test_wali_teacher_can_view_report_scores_for_their_class(): void
    {
        PengaturanSekolah::query()->findOrFail(1)->update([
            'nama_sekolah' => 'SMA Negeri 1 Contoh',
            'kepala_sekolah' => 'Dewi Puspita',
            'niky_kepala_sekolah' => 'NIKY-001',
        ]);
        [$waliUser, $wali, $tahunAjaran, $kelas, $student, $mapel] = $this->createWaliClass();
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'mapel_id' => $mapel->id,
            'nilai_tugas' => 70,
            'nilai_uts' => 80,
            'nilai_uas' => 90,
            'nilai_akhir' => 80,
            'capaian_kompetensi' => "Wali Kelas: Memahami materi.\nGuru Pengampu Kedua: Memahami materi.",
        ]);
        $otherTeacher = Guru::create([
            'user_id' => User::factory()->create(['role' => 'guru'])->id,
            'nip' => '19870010',
            'nama_lengkap' => 'Guru Pengampu Kedua',
        ]);
        foreach ([
            [$wali, 70, 'Memahami materi.'],
            [$otherTeacher, 90, 'Memahami materi.'],
        ] as [$teacher, $score, $description]) {
            NilaiGuru::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'siswa_id' => $student->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'guru_id' => $teacher->id,
                'nilai_akhir' => $score,
                'capaian_kompetensi' => $description,
            ]);
        }

        CatatanRapor::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'ekstra_3_nama' => 'PMR',
            'ekstra_3_ket' => 'Baik',
            'ekstra_4_nama' => 'Futsal',
            'ekstra_4_ket' => 'Amat Baik',
        ]);
        $secondStudentUser = User::factory()->create(['role' => 'siswa']);
        $secondStudent = Siswa::create([
            'user_id' => $secondStudentUser->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0000000002',
            'nama_lengkap' => 'Siswa Kedua',
            'status_siswa' => 'aktif',
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $secondStudent->id,
            'mapel_id' => $mapel->id,
            'nilai_tugas' => 70,
            'nilai_uts' => 80,
            'nilai_uas' => 90,
            'nilai_akhir' => 90,
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporWali/Index')
                ->where('kelas', 'X IPA 1')
                ->where('namaWaliKelas', 'Wali Kelas')
                ->where('pengaturanSekolah.nama_sekolah', 'SMA Negeri 1 Contoh')
                ->where('pengaturanSekolah.kepala_sekolah', 'Dewi Puspita')
                ->where('pengaturanSekolah.niky_kepala_sekolah', 'NIKY-001')
                ->has('siswas', 2)
                ->where('mataPelajarans.0.kelompok_mapel', 'umum')
                ->where("siswas.0.nilai.{$mapel->id}.nilai_akhir", '80.00')
                ->where('siswas.0.nilai.'.$mapel->id.'.capaian_kompetensi', 'Memahami materi.')
                ->where('siswas.0.status_nilai_lengkap', true)
                ->where('siswas.1.status_nilai_lengkap', true)
                ->has("siswas.0.nilai.{$mapel->id}.kontribusi_guru", 2)
                ->where("siswas.0.nilai.{$mapel->id}.kontribusi_guru.0.nilai_akhir", 70)
                ->where("siswas.0.nilai.{$mapel->id}.kontribusi_guru.1.nama_guru", 'Guru Pengampu Kedua')
                ->where('siswas.0.jumlah_nilai', 80)
                ->where('siswas.0.rata_rata', 80)
                ->where('siswas.0.ranking', 2)
                ->where('siswas.1.ranking', 1)
                ->where('siswas.0.catatan_rapor.ekstra_3_nama', 'PMR')
                ->where('siswas.0.catatan_rapor.ekstra_3_ket', 'Baik')
                ->where('siswas.0.catatan_rapor.ekstra_4_nama', 'Futsal')
                ->where('siswas.0.catatan_rapor.ekstra_4_ket', 'Amat Baik'));
    }

    public function test_wali_general_report_excludes_pesantren_and_bk_subjects_and_scores(): void
    {
        [$waliUser, $wali, $tahunAjaran, $kelas, $student, $math] = $this->createWaliClass();
        $pesantren = MataPelajaran::create([
            'kode_mapel' => 'IMP-BTQ',
            'nama_mapel' => 'BTQ',
        ]);
        $bk = MataPelajaran::create([
            'kode_mapel' => 'BK',
            'nama_mapel' => 'Bimbingan dan Konseling',
        ]);

        foreach ([$pesantren, $bk] as $index => $subject) {
            Jadwal::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $subject->id,
                'guru_id' => $wali->id,
                'hari' => $index === 0 ? 'selasa' : 'rabu',
                'jam_mulai' => '08:00',
                'jam_selesai' => '08:40',
            ]);
        }

        foreach ([[$math, 80], [$pesantren, 100], [$bk, 100]] as [$subject, $score]) {
            Nilai::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'siswa_id' => $student->id,
                'mapel_id' => $subject->id,
                'nilai_tugas' => $score,
                'nilai_uts' => $score,
                'nilai_uas' => $score,
                'nilai_akhir' => $score,
            ]);
        }

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('mataPelajarans', 1)
                ->where('mataPelajarans.0.nama_mapel', 'Matematika')
                ->where('siswas.0.jumlah_nilai', 80)
                ->where('siswas.0.rata_rata', 80));
    }

    public function test_wali_report_uses_concentration_subject_selection_and_order(): void
    {
        [$waliUser, $wali, $tahunAjaran, $kelas, , $scheduledMapel] = $this->createWaliClass();
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);
        $kelas->update([
            'konsentrasi_keahlian_id' => $concentration->id,
            'tingkat' => 11,
        ]);
        $scheduledMapel->update(['kelompok_mapel' => 'umum']);
        $firstInReport = MataPelajaran::create([
            'kode_mapel' => 'ZOO-001',
            'nama_mapel' => 'Zoologi',
            'kelompok_mapel' => 'umum',
        ]);
        $notSelected = MataPelajaran::create([
            'kode_mapel' => 'FIS-001',
            'nama_mapel' => 'Fisika',
            'kelompok_mapel' => 'umum',
        ]);

        foreach ([$firstInReport, $notSelected] as $index => $mapel) {
            Jadwal::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'guru_id' => $wali->id,
                'hari' => $index === 0 ? 'selasa' : 'rabu',
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
            ]);
        }
        $concentration->mataPelajarans()->attach([
            $firstInReport->id => ['urutan' => 1, 'kkm' => 88],
            $scheduledMapel->id => ['urutan' => 2, 'kkm' => 77],
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('mataPelajarans', 2)
                ->where('mataPelajarans.0.id', $firstInReport->id)
                ->where('mataPelajarans.0.kkm', 88)
                ->where('mataPelajarans.1.id', $scheduledMapel->id)
                ->where('mataPelajarans.1.kkm', 77)
                ->where('monitoringNilai.0.nama_mapel', 'Zoologi')
                ->where('monitoringNilai.1.nama_mapel', 'Matematika'));
    }

    public function test_wali_report_uses_program_subject_selection_for_class_x(): void
    {
        [$waliUser, $wali, $tahunAjaran, $kelas, , $scheduledMapel] = $this->createWaliClass();
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $kelas->update(['program_keahlian_id' => $program->id]);
        $scheduledMapel->update(['kelompok_mapel' => 'kejuruan']);
        $firstInReport = MataPelajaran::create([
            'kode_mapel' => 'OTO-001',
            'nama_mapel' => 'Dasar Otomotif',
            'kelompok_mapel' => 'kejuruan',
        ]);
        $notSelected = MataPelajaran::create([
            'kode_mapel' => 'OTO-002',
            'nama_mapel' => 'Gambar Teknik',
            'kelompok_mapel' => 'kejuruan',
        ]);

        foreach ([$firstInReport, $notSelected] as $index => $mapel) {
            Jadwal::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'guru_id' => $wali->id,
                'hari' => $index === 0 ? 'selasa' : 'rabu',
                'jam_mulai' => '09:00',
                'jam_selesai' => '10:00',
            ]);
        }
        $program->mataPelajaranRaporKelasX()->attach([
            $firstInReport->id => ['urutan' => 1],
            $scheduledMapel->id => ['urutan' => 2],
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('mataPelajarans', 2)
                ->where('mataPelajarans.0.id', $firstInReport->id)
                ->where('mataPelajarans.1.id', $scheduledMapel->id)
                ->where('monitoringNilai.0.nama_mapel', 'Dasar Otomotif')
                ->where('monitoringNilai.1.nama_mapel', 'Matematika'));
    }

    public function test_regular_teacher_cannot_view_wali_class_report(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Biasa',
            'is_wali_kelas' => false,
        ]);

        $this->actingAs($teacherUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->post(route('guru.rapor-wali.store'))
            ->assertForbidden();
    }

    public function test_teacher_without_an_active_wali_class_cannot_access_wali_report(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870003',
            'nama_lengkap' => 'Wali Tanpa Kelas Aktif',
            'is_wali_kelas' => true,
        ]);

        $this->actingAs($teacherUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->post(route('guru.rapor-wali.store'))
            ->assertForbidden();
    }

    public function test_wali_teacher_can_save_notes_without_overwriting_bk_or_extracurricular_data(): void
    {
        [$waliUser, , $tahunAjaran, $kelas, $student] = $this->createWaliClass('genap');
        CatatanRapor::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'ekstra_1_nama' => 'Pramuka',
            'ekstra_1_ket' => 'Baik',
            'ekstra_2_nama' => 'PMR',
            'ekstra_2_ket' => 'Sangat Baik',
            'sakit' => 4,
            'izin' => 3,
            'tanpa_keterangan' => 2,
            'presensi_manual_sakit' => 6,
            'presensi_manual_izin' => 5,
            'presensi_manual_tanpa_keterangan' => 4,
            'absensi_bk_diinput' => true,
        ]);

        $this->actingAs($waliUser)
            ->post(route('guru.rapor-wali.store'), [
                'kelas_id' => $kelas->id,
                'catatan_rapor' => [[
                    'siswa_id' => $student->id,
                    'kokurikuler_predikat' => 'Baik',
                    'kokurikuler_deskripsi' => '',
                    'ekstra_1_nama' => 'Wali mencoba mengubah',
                    'ekstra_1_ket' => 'Kurang',
                    'ekstra_2_nama' => null,
                    'sakit' => 0,
                    'izin' => 0,
                    'tanpa_keterangan' => 0,
                    'presensi_manual_sakit' => 0,
                    'catatan_wali_kelas' => 'Terus tingkatkan semangat belajar.',
                    'status_kenaikan' => 'naik',
                    'naik_ke_kelas' => 'XI RPL 1',
                ]],
            ])
            ->assertRedirect(route('guru.rapor-wali.index', ['kelas_id' => $kelas->id], absolute: false));

        $catatan = CatatanRapor::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('siswa_id', $student->id)
            ->firstOrFail();

        $this->assertSame(
            'Ananda sudah Baik dalam keterampilan mengolah barang bekas menjadi pot bunga, namun masih perlu berlatih meningkatkan ketelitian pada tahap finishing. Baik dalam mengidentifikasi potensi limbah, menumbuhkan kepedulian lingkungan, namun masih perlu berlatih mengembangkan ide inovatif untuk meningkatkan nilai jual produk.',
            $catatan->kokurikuler_deskripsi,
        );
        $this->assertSame('naik', $catatan->status_kenaikan);
        $this->assertSame('XI RPL 1', $catatan->naik_ke_kelas);
        $this->assertSame(4, $catatan->sakit);
        $this->assertSame(3, $catatan->izin);
        $this->assertSame(2, $catatan->tanpa_keterangan);
        $this->assertSame(6, $catatan->presensi_manual_sakit);
        $this->assertSame(5, $catatan->presensi_manual_izin);
        $this->assertSame(4, $catatan->presensi_manual_tanpa_keterangan);
        $this->assertTrue($catatan->absensi_bk_diinput);
        $this->assertSame('Pramuka', $catatan->ekstra_1_nama);
        $this->assertSame('Baik', $catatan->ekstra_1_ket);
        $this->assertSame('PMR', $catatan->ekstra_2_nama);
        $this->assertSame('Sangat Baik', $catatan->ekstra_2_ket);
        $this->assertNull($catatan->ekstra_3_nama);
        $this->assertNull($catatan->ekstra_4_nama);

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('siswas.0.catatan_rapor.absensi_bk_diinput', true)
                ->where('siswas.0.catatan_rapor.sakit', 4)
                ->where('siswas.0.catatan_rapor.izin', 3)
                ->where('siswas.0.catatan_rapor.tanpa_keterangan', 2)
                ->has('siswas.0.catatan_rapor.ekstrakurikuler_diinput', 2)
                ->where('siswas.0.catatan_rapor.ekstrakurikuler_diinput.0.nama', 'Pramuka')
                ->where('siswas.0.catatan_rapor.ekstrakurikuler_diinput.1.nama', 'PMR'));
    }

    public function test_wali_teacher_cannot_save_promotion_decisions_in_the_odd_semester(): void
    {
        [$waliUser, , , $kelas, $student] = $this->createWaliClass('ganjil');

        $this->actingAs($waliUser)
            ->from(route('guru.rapor-wali.index'))
            ->post(route('guru.rapor-wali.store'), [
                'kelas_id' => $kelas->id,
                'catatan_rapor' => [[
                    'siswa_id' => $student->id,
                    'status_kenaikan' => 'naik',
                    'naik_ke_kelas' => 'XI RPL 1',
                ]],
            ])
            ->assertRedirect(route('guru.rapor-wali.index'))
            ->assertSessionHasErrors([
                'catatan_rapor.0.status_kenaikan' => 'Kenaikan kelas hanya dapat diisi pada semester genap.',
            ]);

        $this->assertDatabaseCount('catatan_rapors', 0);
    }

    public function test_wali_teacher_cannot_save_notes_for_a_student_outside_their_class(): void
    {
        [$waliUser, , , $kelas] = $this->createWaliClass();
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $otherStudentUser = User::factory()->create(['role' => 'siswa']);
        $otherStudent = Siswa::create([
            'user_id' => $otherStudentUser->id,
            'kelas_id' => $otherClass->id,
            'nisn' => '0000000002',
            'nama_lengkap' => 'Siswa Kelas Lain',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($waliUser)
            ->from(route('guru.rapor-wali.index'))
            ->post(route('guru.rapor-wali.store'), [
                'kelas_id' => $kelas->id,
                'catatan_rapor' => [[
                    'siswa_id' => $otherStudent->id,
                    'kokurikuler_predikat' => 'Baik',
                ]],
            ])
            ->assertRedirect(route('guru.rapor-wali.index'))
            ->assertSessionHasErrors('catatan_rapor.0.siswa_id');

        $this->assertDatabaseCount('catatan_rapors', 0);
    }

    public function test_wali_class_ranking_uses_standard_competition_positions_for_ties(): void
    {
        [$waliUser, , , $kelas, $firstStudent, $mapel] = $this->createWaliClass();
        $students = [$firstStudent];

        foreach (['Siswa B', 'Siswa C', 'Siswa D'] as $index => $name) {
            $user = User::factory()->create(['role' => 'siswa']);
            $students[] = Siswa::create([
                'user_id' => $user->id,
                'kelas_id' => $kelas->id,
                'nisn' => '000000000'.($index + 2),
                'nama_lengkap' => $name,
                'status_siswa' => 'aktif',
            ]);
        }

        foreach ([100, 90, 90, 80] as $index => $score) {
            Nilai::create([
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
                'siswa_id' => $students[$index]->id,
                'mapel_id' => $mapel->id,
                'nilai_tugas' => $score,
                'nilai_uts' => $score,
                'nilai_uas' => $score,
                'nilai_akhir' => $score,
            ]);
        }

        $this->actingAs($waliUser)
            ->get(route('guru.rapor-wali.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('siswas.0.ranking', 1)
                ->where('siswas.1.ranking', 2)
                ->where('siswas.2.ranking', 2)
                ->where('siswas.3.ranking', 4)
                ->where('siswas.0.rata_rata', 100)
                ->where('siswas.3.rata_rata', 80));
    }

    /**
     * @return array{User, Guru, TahunAjaran, Kelas, Siswa, MataPelajaran}
     */
    private function createWaliClass(string $semester = 'ganjil'): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => $semester,
            'is_aktif' => true,
        ]);
        $waliUser = User::factory()->create(['role' => 'guru']);
        $wali = Guru::create([
            'user_id' => $waliUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Wali Kelas',
            'is_wali_kelas' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'wali_kelas_id' => $wali->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $studentUser = User::factory()->create(['role' => 'siswa']);
        $student = Siswa::create([
            'user_id' => $studentUser->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0000000001',
            'nama_lengkap' => 'Siswa Aktif',
            'status_siswa' => 'aktif',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $wali->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);

        return [$waliUser, $wali, $tahunAjaran, $kelas, $student, $mapel];
    }
}
