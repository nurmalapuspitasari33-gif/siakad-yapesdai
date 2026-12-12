<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\NilaiPkl;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RaporPklControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_wali_can_update_the_note_without_changing_scores_or_pkl_attendance(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture();
        $record = NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tp1_skor' => 88,
            'tp1_deskripsi' => 'Nilai dari Kaprog.',
            'sakit' => 3,
            'izin' => 2,
            'tanpa_keterangan' => 1,
            'catatan_wali_kelas' => 'Catatan lama.',
        ]);

        $this->actingAs($waliUser)
            ->put(route('walikelas.rapor-pkl.store'), [
                'kelas_id' => $class->id,
                'catatan' => [[
                    'siswa_id' => $student->id,
                    'catatan_wali_kelas' => 'Catatan wali terbaru.',
                    'tp1_skor' => 0,
                    'tp1_deskripsi' => 'Nilai diubah melalui request.',
                    'sakit' => 0,
                    'izin' => 0,
                    'tanpa_keterangan' => 0,
                ]],
            ])
            ->assertRedirect(route('walikelas.rapor-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', 'Catatan wali kelas rapor PKL berhasil disimpan.');

        $record->refresh();
        $this->assertSame('Catatan wali terbaru.', $record->catatan_wali_kelas);
        $this->assertSame(88, $record->tp1_skor);
        $this->assertSame('Nilai dari Kaprog.', $record->tp1_deskripsi);
        $this->assertSame(3, $record->sakit);
        $this->assertSame(2, $record->izin);
        $this->assertSame(1, $record->tanpa_keterangan);
    }

    public function test_pkl_roster_marks_students_complete_only_when_all_objective_scores_exist(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture();
        $incompleteStudent = $this->createStudent($class, null, null, 'Siswa Belum Lengkap', '0000000002');
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'skor_tujuan_pembelajaran' => [85, 90, 88, 92],
        ]);
        NilaiPkl::create([
            'siswa_id' => $incompleteStudent->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tp1_skor' => 80,
        ]);

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporPkl/Index')
                ->where('siswas.0.status_nilai_lengkap', true)
                ->where('siswas.1.status_nilai_lengkap', false));
    }

    public function test_admin_can_view_the_pkl_roster_without_editing_wali_notes(): void
    {
        [, , $class, $student] = $this->createWaliFixture();
        $admin = User::factory()->create(['role' => 'admin']);
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tp1_skor' => 88,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rapor-pkl.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporPkl/Index')
                ->where('isAdmin', true)
                ->where('canEdit', false)
                ->where('kelasOptions.0.id', $class->id)
                ->where('siswas.0.id', $student->id));
    }

    public function test_admin_can_print_a_pkl_class_report_without_being_its_wali(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture();
        $admin = User::factory()->create(['role' => 'admin']);
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tempat_pkl' => 'Bengkel Sejahtera',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-12-01',
            'nama_instruktur' => 'Instruktur PKL',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.rapor-pkl.kelas.cetak', $class))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporPkl/Print')
                ->where('reports.0.siswa_id', $student->id)
                ->where('reports.0.wali_kelas', $waliUser->guru->nama_lengkap));
    }

    public function test_wali_can_save_a_note_at_the_180_character_limit(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture();
        $note = str_repeat('a', 180);

        $this->actingAs($waliUser)
            ->put(route('walikelas.rapor-pkl.store'), [
                'kelas_id' => $class->id,
                'catatan' => [[
                    'siswa_id' => $student->id,
                    'catatan_wali_kelas' => $note,
                ]],
            ])
            ->assertRedirect(route('walikelas.rapor-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', 'Catatan wali kelas rapor PKL berhasil disimpan.');

        $this->assertDatabaseHas('nilai_pkl', [
            'siswa_id' => $student->id,
            'catatan_wali_kelas' => $note,
        ]);
    }

    public function test_wali_cannot_save_a_note_longer_than_180_characters(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture();

        $this->actingAs($waliUser)
            ->put(route('walikelas.rapor-pkl.store'), [
                'kelas_id' => $class->id,
                'catatan' => [[
                    'siswa_id' => $student->id,
                    'catatan_wali_kelas' => str_repeat('a', 181),
                ]],
            ])
            ->assertSessionHasErrors([
                'catatan.0.catatan_wali_kelas' => 'Catatan wali kelas tidak boleh lebih dari 180 karakter.',
            ]);

        $this->assertDatabaseMissing('nilai_pkl', [
            'siswa_id' => $student->id,
        ]);
    }

    public function test_wali_can_print_a_class_batch_and_a_single_student_report(): void
    {
        [$waliUser, , $class, $student, $program, $concentration] = $this->createWaliFixture();
        $secondStudent = $this->createStudent($class, $program, $concentration, 'Z Siswa Kedua', '0000000002');
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tempat_pkl' => 'Bengkel Sejahtera',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-12-01',
            'nama_pembimbing' => 'Pembimbing PKL',
            'nama_instruktur' => 'Instruktur PKL',
            'tp1_skor' => 88,
            'tp1_deskripsi' => 'Menguasai kompetensi.',
            'catatan_pkl' => 'Catatan kegiatan PKL.',
            'sakit' => 2,
            'izin' => 1,
            'tanpa_keterangan' => 0,
            'catatan_wali_kelas' => 'Catatan wali.',
        ]);

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.kelas.cetak', $class))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporPkl/Print')
                ->has('reports', 2)
                ->where('reports.0.siswa_id', $student->id)
                ->where('reports.0.nisn', $student->nisn)
                ->where('reports.0.tempat_pkl', 'Bengkel Sejahtera')
                ->where('reports.0.tanggal_mulai', '2026-08-01')
                ->where('reports.0.nama_pembimbing', 'Pembimbing PKL')
                ->where('reports.0.tujuan_pembelajaran.0.skor', 88)
                ->where('reports.0.ketidakhadiran.sakit', 2)
                ->where('reports.0.catatan_wali_kelas', 'Catatan wali.')
                ->where('reports.0.wali_kelas', 'Wali Kelas')
                ->where('reports.0.wali_niky', '19870001')
                ->where('reports.0.program_keahlian', 'Teknik Otomotif')
                ->where('reports.0.konsentrasi_keahlian', 'Teknik Kendaraan Ringan')
                ->where('kepalaSekolah', 'Mochammad Habibulloh, M.Pd.')
                ->where('nikyKepalaSekolah', '684 002 013'));

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.siswa.cetak', [$class, $student]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporPkl/Print')
                ->has('reports', 1)
                ->where('reports.0.siswa_id', $student->id));

        $this->assertModelExists($secondStudent);
    }

    public function test_print_uses_each_saved_dynamic_learning_objective_snapshot(): void
    {
        [$waliUser, , $class, $student, , $concentration] = $this->createWaliFixture();
        $objectives = [
            ['tujuan' => 'Snapshot TP 1', 'deskripsi' => 'Deskripsi snapshot 1'],
            ['tujuan' => 'Snapshot TP 2', 'deskripsi' => 'Deskripsi snapshot 2'],
            ['tujuan' => 'Snapshot TP 3', 'deskripsi' => 'Deskripsi snapshot 3'],
            ['tujuan' => 'Snapshot TP 4', 'deskripsi' => 'Deskripsi snapshot 4'],
            ['tujuan' => 'Snapshot TP 5', 'deskripsi' => 'Deskripsi snapshot 5'],
        ];
        $concentration->update([
            'tujuan_pembelajaran_pkl' => [
                ['tujuan' => 'Tujuan konsentrasi terbaru', 'deskripsi' => 'Deskripsi terbaru'],
            ],
        ]);
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tujuan_pembelajaran_pkl' => $objectives,
            'skor_tujuan_pembelajaran' => [81, 82, 83, 84, 85],
        ]);

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.siswa.cetak', [$class, $student]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('reports.0.tujuan_pembelajaran', 5)
                ->where('reports.0.tujuan_pembelajaran.0.tujuan', 'Snapshot TP 1')
                ->where('reports.0.tujuan_pembelajaran.4.skor', 85)
                ->where('reports.0.tujuan_pembelajaran.4.deskripsi', 'Deskripsi snapshot 5'));
    }

    public function test_wali_cannot_update_or_print_a_class_owned_by_another_wali(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture();
        $otherUser = User::factory()->create(['role' => 'guru']);
        $otherWali = Guru::create([
            'user_id' => $otherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Wali Lain',
            'is_wali_kelas' => true,
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'wali_kelas_id' => $otherWali->id,
            'nama_kelas' => 'XII TKR 2',
            'tingkat' => 12,
        ]);
        $otherStudent = $this->createStudent(
            $otherClass,
            null,
            null,
            'Siswa Kelas Lain',
            '0000000003',
        );

        $this->actingAs($waliUser)
            ->put(route('walikelas.rapor-pkl.store'), [
                'kelas_id' => $otherClass->id,
                'catatan' => [[
                    'siswa_id' => $otherStudent->id,
                    'catatan_wali_kelas' => 'Tidak boleh disimpan.',
                ]],
            ])
            ->assertNotFound();

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.kelas.cetak', $otherClass))
            ->assertNotFound();

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.siswa.cetak', [$class, $otherStudent]))
            ->assertNotFound();

        $this->assertDatabaseCount('nilai_pkl', 0);
        $this->assertModelExists($class);
        $this->assertModelExists($student);
    }

    public function test_wali_cannot_access_grade_twelve_pkl_reports_outside_the_active_ganjil_semester(): void
    {
        [$waliUser, , $class, $student] = $this->createWaliFixture('genap');

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/RaporPkl/Index')
                ->has('kelasOptions', 0)
                ->where('selectedKelasId', ''));

        $this->actingAs($waliUser)
            ->put(route('walikelas.rapor-pkl.store'), [
                'kelas_id' => $class->id,
                'catatan' => [['siswa_id' => $student->id, 'catatan_wali_kelas' => 'Catatan']],
            ])
            ->assertNotFound();

        $this->actingAs($waliUser)
            ->get(route('walikelas.rapor-pkl.kelas.cetak', $class))
            ->assertNotFound();

        $this->assertSame('genap', TahunAjaran::query()->firstOrFail()->semester);
        $this->assertDatabaseCount('nilai_pkl', 0);
    }

    /**
     * @return array{User, Guru, Kelas, Siswa, ProgramKeahlian, KonsentrasiKeahlian}
     */
    private function createWaliFixture(string $semester = 'ganjil'): array
    {
        $year = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => $semester,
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
        $waliUser = User::factory()->create(['role' => 'guru']);
        $wali = Guru::create([
            'user_id' => $waliUser->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Wali Kelas',
            'is_wali_kelas' => true,
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'wali_kelas_id' => $wali->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'nama_kelas' => 'XII TKR 1',
            'tingkat' => 12,
        ]);
        $student = $this->createStudent($class, $program, $concentration, 'Siswa Pertama', '0000000001');

        return [$waliUser, $wali, $class, $student, $program, $concentration];
    }

    private function createStudent(
        Kelas $class,
        ?ProgramKeahlian $program,
        ?KonsentrasiKeahlian $concentration,
        string $name,
        string $nisn,
    ): Siswa {
        $studentUser = User::factory()->create(['role' => 'siswa']);

        return Siswa::create([
            'user_id' => $studentUser->id,
            'kelas_id' => $class->id,
            'program_keahlian_id' => $program?->id,
            'konsentrasi_keahlian_id' => $concentration?->id,
            'nisn' => $nisn,
            'nama_lengkap' => $name,
            'status_siswa' => 'aktif',
        ]);
    }
}
