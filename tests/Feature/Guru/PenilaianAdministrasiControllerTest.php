<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\HasilUjian;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\PenilaianAdministrasi;
use App\Models\PenilaianAdministrasiMateri;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PenilaianAdministrasiControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_saves_tp_lm_descriptions_and_student_scores_for_an_assigned_subject(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        [$guru, $term, $kelas, $mapel, $student] = $this->createAssignment($teacherUser);

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.penilaian.index', [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/AdministrasiKelas/Penilaian')
                ->where('selectedAssignment.nama_kelas', $kelas->nama_kelas)
                ->where('selectedAssignment.nama_mapel', $mapel->nama_mapel)
                ->has('siswas', 1));

        $this->actingAs($teacherUser)
            ->post(route('guru.administrasi-kelas.penilaian.store'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'tujuan_pembelajaran' => ['Memahami konsep dasar', '', '', '', ''],
                'lingkup_materi' => ['Bilangan', '', '', '', ''],
                'nilai' => [[
                    'siswa_id' => $student->id,
                    'tp1' => 0,
                    'lm1_tes' => 90,
                    'tengah_semester' => 75,
                    'akhir_semester' => 80,
                ]],
            ])
            ->assertRedirect(route('guru.administrasi-kelas.penilaian.index', [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
            ], absolute: false));

        $this->assertDatabaseHas('penilaian_administrasi_materi', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'tp1_deskripsi' => 'Memahami konsep dasar',
            'lm1_deskripsi' => 'Bilangan',
        ]);
        $this->assertDatabaseHas('penilaian_administrasi', [
            'tahun_ajaran_id' => $term->id,
            'siswa_id' => $student->id,
            'tp1' => 0,
            'lm1_tes' => 90,
            'tengah_semester' => 75,
            'akhir_semester' => 80,
        ]);
    }

    public function test_teacher_imports_completed_exam_results_into_the_selected_lm_test_column(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        [$guru, $term, $kelas, $mapel, $student] = $this->createAssignment($teacherUser);
        $exam = Ujian::create([
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'judul_ujian' => 'Ujian Matematika',
            'waktu_mulai' => '2026-11-18 08:00:00',
            'durasi_menit' => 60,
        ]);
        HasilUjian::create([
            'ujian_id' => $exam->id,
            'siswa_id' => $student->id,
            'skor_akhir' => 88.6,
            'status_pengerjaan' => 'selesai',
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('guru.administrasi-kelas.penilaian.import-ujian'), [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'ujian_id' => $exam->id,
                'lingkup_materi' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('scores.0.siswa_id', $student->id)
            ->assertJsonPath('scores.0.nilai', 89)
            ->assertJsonPath('lingkup_materi', 2);

        $this->assertDatabaseHas('penilaian_administrasi', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'siswa_id' => $student->id,
            'lm2_tes' => 89,
            'lm1_tes' => null,
        ]);
    }

    public function test_teacher_cannot_import_another_teachers_exam_results(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        [$guru, , $kelas, $mapel] = $this->createAssignment($teacherUser);
        $otherTeacher = Guru::create([
            'user_id' => User::factory()->create(['role' => 'guru'])->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Lain',
        ]);
        $exam = Ujian::create([
            'mapel_id' => $mapel->id,
            'guru_id' => $otherTeacher->id,
            'kelas_id' => $kelas->id,
            'judul_ujian' => 'Ujian Guru Lain',
            'waktu_mulai' => '2026-11-18 08:00:00',
            'durasi_menit' => 60,
        ]);

        $this->actingAs($teacherUser)
            ->postJson(route('guru.administrasi-kelas.penilaian.import-ujian'), [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'ujian_id' => $exam->id,
                'lingkup_materi' => 1,
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('penilaian_administrasi', 0);
    }

    public function test_teacher_cannot_save_scores_outside_the_zero_to_one_hundred_range(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        [, $term, $kelas, $mapel, $student] = $this->createAssignment($teacherUser);

        $this->actingAs($teacherUser)
            ->from(route('guru.administrasi-kelas.penilaian.index'))
            ->post(route('guru.administrasi-kelas.penilaian.store'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'tujuan_pembelajaran' => ['', '', '', '', ''],
                'lingkup_materi' => ['', '', '', '', ''],
                'nilai' => [[
                    'siswa_id' => $student->id,
                    'tp1' => 101,
                ]],
            ])
            ->assertSessionHasErrors('nilai.0.tp1');

        $this->assertDatabaseCount('penilaian_administrasi', 0);
    }

    public function test_teacher_cannot_save_scores_for_a_student_outside_the_assigned_class(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        [, $term, $kelas, $mapel] = $this->createAssignment($teacherUser);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $otherStudent = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $otherClass->id,
            'nisn' => '0000000002',
            'nama_lengkap' => 'Siswa Kelas Lain',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($teacherUser)
            ->post(route('guru.administrasi-kelas.penilaian.store'), [
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'tujuan_pembelajaran' => ['', '', '', '', ''],
                'lingkup_materi' => ['', '', '', '', ''],
                'nilai' => [[
                    'siswa_id' => $otherStudent->id,
                    'tp1' => 80,
                ]],
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertDatabaseCount('penilaian_administrasi', 0);
    }

    public function test_teacher_sees_saved_tp_lm_descriptions_and_the_actual_report_grade(): void
    {
        $teacherUser = User::factory()->create(['role' => 'guru']);
        [$guru, $term, $kelas, $mapel, $student] = $this->createAssignment($teacherUser);
        PenilaianAdministrasiMateri::create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'tp1_deskripsi' => 'Memahami konsep dasar',
            'lm1_deskripsi' => 'Bilangan',
        ]);
        PenilaianAdministrasi::create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'siswa_id' => $student->id,
            'akhir_semester' => 99,
        ]);
        Nilai::create([
            'tahun_ajaran_id' => $term->id,
            'siswa_id' => $student->id,
            'mapel_id' => $mapel->id,
            'nilai_tugas' => 70,
            'nilai_uts' => 80,
            'nilai_uas' => 85,
            'nilai_akhir' => 82,
            'capaian_kompetensi' => 'Menerapkan konsep dengan baik.',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.nilai-akhir', [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ]))
            ->assertOk()
            ->assertJsonPath('tujuanPembelajaran.0', 'Memahami konsep dasar')
            ->assertJsonPath('lingkupMateri.0', 'Bilangan')
            ->assertJsonPath('siswa.0.penilaian.akhir_semester', 99)
            ->assertJsonPath('siswa.0.penilaian.nilai_rapor', '82.00')
            ->assertJsonPath('siswa.0.penilaian.deskripsi_capaian', 'Menerapkan konsep dengan baik.');

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.pdf', [
                'tab' => 'nilai-akhir',
                'mode' => 'rekap',
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'tahun_ajaran_id' => $term->id,
                'semester' => $term->semester,
            ]))
            ->assertOk()
            ->assertSee('Memahami konsep dasar')
            ->assertSee('Bilangan')
            ->assertSee('82.00');
    }

    /**
     * @return array{Guru, TahunAjaran, Kelas, MataPelajaran, Siswa}
     */
    private function createAssignment(User $teacherUser): array
    {
        $term = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $guru = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Matematika',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        $student = Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0000000001',
            'nama_lengkap' => 'Siswa Aktif',
            'status_siswa' => 'aktif',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $term->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);

        return [$guru, $term, $kelas, $mapel, $student];
    }
}
