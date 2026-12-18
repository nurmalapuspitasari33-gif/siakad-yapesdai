<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\KelompokMapel;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\NilaiGuru;
use App\Models\PresensiKelas;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MergeImportedMataPelajaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_does_not_merge_kepesantrenan_subjects_into_general_curriculum_subjects(): void
    {
        $curriculumSubject = MataPelajaran::create([
            'kode_mapel' => 'KJ05.b',
            'nama_mapel' => 'Nahwu',
            'kelompok_mapel' => KelompokMapel::Umum->value,
        ]);
        $pesantrenSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-NAHWU',
            'nama_mapel' => 'Nahwu',
            'kelompok_mapel' => KelompokMapel::Kepesantrenan->value,
        ]);

        $this->artisan('mapel:merge-imported')->assertExitCode(0);

        $this->assertModelExists($curriculumSubject);
        $this->assertModelExists($pesantrenSubject);
    }

    public function test_command_moves_all_subject_relations_and_keeps_unmatched_imported_subjects(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'P001',
            'nama_jurusan' => 'Teknik Kendaraan Ringan',
        ]);
        $konsentrasi = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'kode_konsentrasi' => 'TKR',
            'nama_konsentrasi' => 'Teknik Kendaraan Ringan',
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'program_keahlian_id' => $program->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $guruUser = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Uji',
        ]);
        $siswaUser = User::factory()->create(['role' => 'siswa']);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'kelas_id' => $kelas->id,
            'nisn' => '1234567890',
            'nama_lengkap' => 'Siswa Uji',
        ]);
        $curriculumSubject = MataPelajaran::create([
            'kode_mapel' => 'KJ05.b',
            'nama_mapel' => 'Dasar-Dasar Akuntansi dan Keuangan Lembaga',
        ]);
        $importedSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-DASAR-DASAR-AKL',
            'nama_mapel' => 'Dasar-dasar AKL',
        ]);
        $unmatchedSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-FIQIH',
            'nama_mapel' => 'Fiqih',
        ]);
        $curriculumAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $curriculumSubject->id,
            'jp_per_minggu' => 4,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $curriculumAssignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $curriculumSubject->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 1,
            'hari' => 'senin',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:00',
        ]);
        $importedAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $importedSubject->id,
            'jp_per_minggu' => 2,
        ]);
        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $importedAssignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $importedSubject->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:20',
        ]);
        Ujian::create([
            'mapel_id' => $importedSubject->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'judul_ujian' => 'Ujian Mapel Impor',
            'waktu_mulai' => '2026-12-01 08:00:00',
            'durasi_menit' => 60,
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $siswa->id,
            'mapel_id' => $importedSubject->id,
            'nilai_tugas' => 80,
            'nilai_uts' => 85,
            'nilai_uas' => 90,
            'nilai_akhir' => 86,
            'capaian_kompetensi' => 'Baik',
            'catatan' => 'Catatan',
        ]);
        NilaiGuru::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $importedSubject->id,
            'guru_id' => $guru->id,
            'nilai_akhir' => 86,
            'capaian_kompetensi' => 'Baik',
        ]);
        PresensiKelas::create([
            'jadwal_id' => $jadwal->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $importedSubject->id,
            'guru_id' => $guru->id,
            'siswa_id' => $siswa->id,
            'tanggal' => '2026-12-01',
            'status' => 'H',
        ]);
        DB::table('program_keahlian_mata_pelajaran_kelas_x')->insert([
            'program_keahlian_id' => $program->id,
            'mata_pelajaran_id' => $importedSubject->id,
            'urutan' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('konsentrasi_keahlian_mata_pelajaran')->insert([
            [
                'konsentrasi_keahlian_id' => $konsentrasi->id,
                'mata_pelajaran_id' => $curriculumSubject->id,
                'urutan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'konsentrasi_keahlian_id' => $konsentrasi->id,
                'mata_pelajaran_id' => $importedSubject->id,
                'urutan' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->artisan('mapel:merge-imported')->assertExitCode(0);

        $this->assertModelMissing($importedSubject);
        $this->assertModelExists($unmatchedSubject);
        $this->assertDatabaseCount('tugas_mengajars', 1);
        $this->assertDatabaseHas('tugas_mengajars', [
            'id' => $curriculumAssignment->id,
            'mapel_id' => $curriculumSubject->id,
            'jp_per_minggu' => 4,
        ]);
        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'tugas_mengajar_id' => $curriculumAssignment->id,
            'mapel_id' => $curriculumSubject->id,
        ]);
        $this->assertDatabaseCount('jadwals', 2);
        $this->assertDatabaseHas('ujians', ['mapel_id' => $curriculumSubject->id]);
        $this->assertDatabaseHas('nilais', [
            'siswa_id' => $siswa->id,
            'mapel_id' => $curriculumSubject->id,
        ]);
        $this->assertDatabaseHas('nilai_gurus', [
            'siswa_id' => $siswa->id,
            'mapel_id' => $curriculumSubject->id,
        ]);
        $this->assertDatabaseHas('presensi_kelas', [
            'jadwal_id' => $jadwal->id,
            'mapel_id' => $curriculumSubject->id,
        ]);
        $this->assertDatabaseHas('program_keahlian_mata_pelajaran_kelas_x', [
            'program_keahlian_id' => $program->id,
            'mata_pelajaran_id' => $curriculumSubject->id,
        ]);
        $this->assertDatabaseCount('konsentrasi_keahlian_mata_pelajaran', 1);
    }

    public function test_command_rolls_back_when_duplicate_subject_scores_differ(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $siswaUser = User::factory()->create(['role' => 'siswa']);
        $siswa = Siswa::create([
            'user_id' => $siswaUser->id,
            'nisn' => '1234567890',
            'nama_lengkap' => 'Siswa Uji',
        ]);
        $curriculumSubject = MataPelajaran::create([
            'kode_mapel' => 'KJ05.b',
            'nama_mapel' => 'Dasar-Dasar Akuntansi dan Keuangan Lembaga',
        ]);
        $importedSubject = MataPelajaran::create([
            'kode_mapel' => 'IMP-DASAR-DASAR-AKL',
            'nama_mapel' => 'Dasar-dasar AKL',
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $siswa->id,
            'mapel_id' => $curriculumSubject->id,
            'nilai_tugas' => 80,
            'nilai_uts' => 85,
            'nilai_uas' => 90,
            'nilai_akhir' => 86,
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $siswa->id,
            'mapel_id' => $importedSubject->id,
            'nilai_tugas' => 60,
            'nilai_uts' => 65,
            'nilai_uas' => 70,
            'nilai_akhir' => 66,
        ]);

        $this->artisan('mapel:merge-imported')->assertExitCode(1);

        $this->assertModelExists($curriculumSubject);
        $this->assertModelExists($importedSubject);
        $this->assertDatabaseCount('nilais', 2);
    }
}
