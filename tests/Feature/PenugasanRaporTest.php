<?php

namespace Tests\Feature;

use App\Models\CatatanRapor;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PenugasanGuruBk;
use App\Models\PenugasanPembinaEkstra;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PenugasanRaporTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_assign_bk_classes_and_extracurricular_branches(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$teacherUser] = $this->createTeacher();
        $tahunAjaran = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaran);
        $ekstrakurikuler = Ekstrakurikuler::create([
            'nama_ekstra' => 'Hadroh',
            'is_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.penugasan-rapor.guru-bk.update'), [
                'user_id' => $teacherUser->id,
                'kelas_ids' => [$kelas->id],
            ])
            ->assertRedirect(route('admin.penugasan-rapor.index', absolute: false));

        $this->assertDatabaseHas('penugasan_guru_bks', [
            'user_id' => $teacherUser->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.penugasan-rapor.pembina-ekstra.update'), [
                'user_id' => $teacherUser->id,
                'ekstrakurikuler_ids' => [$ekstrakurikuler->id],
            ])
            ->assertRedirect(route('admin.penugasan-rapor.index', absolute: false));

        $this->assertDatabaseHas('penugasan_pembina_ekstras', [
            'user_id' => $teacherUser->id,
            'ekstrakurikuler_id' => $ekstrakurikuler->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);
    }

    public function test_admin_can_assign_and_see_ganjil_classes_when_genap_is_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$teacherUser] = $this->createTeacher();
        $tahunAjaranGanjil = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaranGanjil);
        $tahunAjaranGanjil->update(['is_aktif' => false]);
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.penugasan-rapor.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tahunAjaranAktif.semester', 'genap')
                ->has('kelasOptions', 1)
                ->where('kelasOptions.0.id', $kelas->id));

        $this->actingAs($admin)
            ->put(route('admin.penugasan-rapor.guru-bk.update'), [
                'user_id' => $teacherUser->id,
                'kelas_ids' => [$kelas->id],
            ])
            ->assertRedirect(route('admin.penugasan-rapor.index', absolute: false));

        $this->assertDatabaseHas('penugasan_guru_bks', [
            'user_id' => $teacherUser->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
        ]);
        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.penugasan-rapor.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('bkAssignments.'.$teacherUser->id.'.0', $kelas->id));
    }

    public function test_combined_japanese_and_korean_report_entry_migrates_to_japanese(): void
    {
        $tahunAjaran = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaran);
        $student = $this->createStudent($kelas, '0000000001', 'Siswa Bahasa');
        $catatan = CatatanRapor::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'ekstra_2_nama' => 'Bahasa Korea',
            'ekstra_2_ket' => 'Cukup',
            'ekstra_4_nama' => 'Bahasa Jepang dan Korea',
            'ekstra_4_ket' => 'Baik',
        ]);

        $migration = require database_path(
            'migrations/2026_12_16_065832_rename_combined_japanese_korean_extracurricular_report_entries.php',
        );
        $migration->up();

        $this->assertDatabaseHas('catatan_rapors', [
            'id' => $catatan->id,
            'ekstra_2_nama' => 'Bahasa Korea',
            'ekstra_2_ket' => 'Cukup',
            'ekstra_4_nama' => 'Bahasa Jepang',
            'ekstra_4_ket' => 'Baik',
        ]);
    }

    public function test_assigned_bk_teacher_saves_attendance_to_report_notes(): void
    {
        [$teacherUser] = $this->createTeacher();
        $tahunAjaran = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaran);
        $student = $this->createStudent($kelas, '0000000001', 'Siswa BK');
        PenugasanGuruBk::create([
            'user_id' => $teacherUser->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $this->actingAs($teacherUser)
            ->get(route('bk.rekap-absensi.index', [
                'tahun_ajaran' => $tahunAjaran->nama_tahun,
                'semester' => $tahunAjaran->semester,
                'kelas_id' => $kelas->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('GuruBk/RekapAbsensi/Index')
                ->where('siswas.0.sudah_input', false));

        $this->actingAs($teacherUser)
            ->post(route('bk.rekap-absensi.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'kelas_id' => $kelas->id,
                'catatan_absensi' => [[
                    'siswa_id' => $student->id,
                    'sakit' => 2,
                    'izin' => 1,
                    'alpa' => 3,
                ]],
            ])
            ->assertRedirect(route('bk.rekap-absensi.index', [
                'tahun_ajaran' => $tahunAjaran->nama_tahun,
                'semester' => $tahunAjaran->semester,
                'kelas_id' => $kelas->id,
            ], absolute: false));

        $this->assertDatabaseHas('catatan_rapors', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'sakit' => 2,
            'izin' => 1,
            'tanpa_keterangan' => 3,
            'absensi_bk_diinput' => true,
        ]);
    }

    public function test_teacher_cannot_save_bk_attendance_for_an_unassigned_class(): void
    {
        [$teacherUser] = $this->createTeacher();
        $tahunAjaran = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaran);
        $student = $this->createStudent($kelas, '0000000001', 'Siswa Tanpa Tugas');

        $this->actingAs($teacherUser)
            ->post(route('bk.rekap-absensi.store'), [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'kelas_id' => $kelas->id,
                'catatan_absensi' => [[
                    'siswa_id' => $student->id,
                    'sakit' => 0,
                    'izin' => 0,
                    'alpa' => 0,
                ]],
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('catatan_rapors', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
        ]);
    }

    public function test_teacher_cannot_input_an_unassigned_extracurricular_branch(): void
    {
        [$teacherUser] = $this->createTeacher();
        $tahunAjaran = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaran);
        $student = $this->createStudent($kelas, '0000000001', 'Siswa Tanpa Ekstra');
        $ekstrakurikuler = Ekstrakurikuler::create([
            'nama_ekstra' => 'Futsal',
            'is_aktif' => true,
        ]);

        $this->actingAs($teacherUser)
            ->post(route('ekstrakurikuler.input-nilai.kelas.store'), [
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
                'kelas_id' => $kelas->id,
                'nilai' => [[
                    'siswa_id' => $student->id,
                    'predikat' => 'Baik',
                ]],
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('catatan_rapors', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
        ]);
    }

    public function test_assigned_extracurricular_teacher_syncs_and_removes_report_slots(): void
    {
        [$teacherUser] = $this->createTeacher();
        $tahunAjaran = $this->createActiveYear();
        $kelas = $this->createClass($tahunAjaran);
        $student = $this->createStudent($kelas, '0000000001', 'Siswa Hadroh');
        $ekstrakurikuler = Ekstrakurikuler::create([
            'nama_ekstra' => 'Hadroh',
            'is_aktif' => true,
        ]);
        PenugasanPembinaEkstra::create([
            'user_id' => $teacherUser->id,
            'ekstrakurikuler_id' => $ekstrakurikuler->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
        ]);

        $this->actingAs($teacherUser)
            ->post(route('ekstrakurikuler.input-nilai.kelas.store'), [
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
                'kelas_id' => $kelas->id,
                'nilai' => [[
                    'siswa_id' => $student->id,
                    'predikat' => 'Sangat Baik',
                ]],
            ])
            ->assertRedirect(route('ekstrakurikuler.input-nilai.index', [
                'mode' => 'kelas',
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
                'kelas_id' => $kelas->id,
            ], absolute: false));

        $this->assertDatabaseHas('catatan_rapors', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'ekstra_1_nama' => 'Hadroh',
            'ekstra_1_ket' => 'Sangat Baik',
        ]);

        $this->actingAs($teacherUser)
            ->post(route('ekstrakurikuler.input-nilai.member.store'), [
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
                'siswa_id' => $student->id,
                'predikat' => 'Baik',
            ])
            ->assertRedirect(route('ekstrakurikuler.input-nilai.index', [
                'mode' => 'siswa',
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
            ], absolute: false));

        $this->assertDatabaseHas('catatan_rapors', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'ekstra_1_nama' => 'Hadroh',
            'ekstra_1_ket' => 'Baik',
        ]);

        $this->actingAs($teacherUser)
            ->delete(route('ekstrakurikuler.input-nilai.member.destroy', $student->id), [
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
            ])
            ->assertRedirect(route('ekstrakurikuler.input-nilai.index', [
                'mode' => 'siswa',
                'ekstrakurikuler_id' => $ekstrakurikuler->id,
            ], absolute: false));

        $this->assertDatabaseHas('catatan_rapors', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'siswa_id' => $student->id,
            'ekstra_1_nama' => null,
            'ekstra_1_ket' => null,
        ]);
    }

    /**
     * @return array{User, Guru}
     */
    private function createTeacher(): array
    {
        $user = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $user->id,
            'nip' => 'GURU-'.$user->id,
            'nama_lengkap' => 'Guru Penugasan',
        ]);

        return [$user, $guru];
    }

    private function createActiveYear(): TahunAjaran
    {
        return TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
    }

    private function createClass(TahunAjaran $tahunAjaran): Kelas
    {
        return Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X RPL 1',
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
