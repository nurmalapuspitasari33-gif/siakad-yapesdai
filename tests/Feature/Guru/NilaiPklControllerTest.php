<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\NilaiPkl;
use App\Models\PenugasanKaprogKonsentrasi;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class NilaiPklControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_assigned_kaprog_sees_only_grade_twelve_classes_in_assigned_concentration(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $otherConcentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'AK',
            'nama_konsentrasi' => 'Akuntansi dan Keuangan Lembaga',
        ]);
        Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'nama_kelas' => 'XI TKR 1',
            'tingkat' => 11,
        ]);
        Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $otherConcentration->id,
            'nama_kelas' => 'XII AKL 1',
            'tingkat' => 12,
        ]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/NilaiPkl/Index')
                ->has('kelasOptions', 1)
                ->where('kelasOptions.0.id', $class->id)
                ->where('kelasOptions.0.nama_kelas', 'XII TKR 1')
                ->where('selectedKelasId', (string) $class->id));
    }

    public function test_unassigned_teacher_is_forbidden_from_the_pkl_entry_page(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get(route('guru.nilai-pkl.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('guru.nilai-pkl.template'))
            ->assertForbidden();
    }

    public function test_pkl_capabilities_are_shared_on_other_teacher_pages(): void
    {
        [$kaprogUser, , , , $class] = $this->createKaprogFixture();
        $waliUser = User::factory()->create(['role' => 'guru']);
        $wali = Guru::create([
            'user_id' => $waliUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Wali Kelas',
            'is_wali_kelas' => true,
        ]);
        $class->update(['wali_kelas_id' => $wali->id]);

        $this->actingAs($kaprogUser)
            ->get(route('guru.ujian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Ujian/Index')
                ->where('roleCapabilities.is_kaprog_pkl', true)
                ->where('roleCapabilities.is_wali_kelas', false)
                ->where('roleCapabilities.has_rapor_pkl', false));

        $this->actingAs($waliUser)
            ->get(route('guru.ujian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Ujian/Index')
                ->where('roleCapabilities.is_wali_kelas', true)
                ->where('roleCapabilities.has_rapor_pkl', true)
                ->where('roleCapabilities.wali_kelas_name', 'XII TKR 1'));
    }

    public function test_assigned_kaprog_can_save_scores_and_pkl_attendance_with_default_descriptions(): void
    {
        [$kaprogUser, , , , $class, $student] = $this->createKaprogFixture();

        $this->actingAs($kaprogUser)
            ->post(route('guru.nilai-pkl.store'), [
                'kelas_id' => $class->id,
                'records' => [[
                    'siswa_id' => $student->id,
                    'tempat_pkl' => 'Bengkel Sejahtera',
                    'tanggal_mulai' => '2026-08-01',
                    'tanggal_selesai' => '2026-12-01',
                    'nama_pembimbing' => 'Pembimbing PKL',
                    'nama_instruktur' => 'Instruktur PKL',
                    'tp1_skor' => 88,
                    'tp1_deskripsi' => '',
                    'tp2_skor' => 90,
                    'tp2_deskripsi' => null,
                    'tp3_skor' => 91,
                    'tp3_deskripsi' => '',
                    'tp4_skor' => 92,
                    'tp4_deskripsi' => '',
                    'catatan_pkl' => 'Menunjukkan sikap baik.',
                    'sakit' => 2,
                    'izin' => 1,
                    'tanpa_keterangan' => 0,
                ]],
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', 'Nilai dan ketidakhadiran PKL berhasil disimpan.');

        $this->assertDatabaseHas('nilai_pkl', [
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $class->tahun_ajaran_id,
            'semester' => 'ganjil',
            'tempat_pkl' => 'Bengkel Sejahtera',
            'tp1_skor' => 88,
            'tp1_deskripsi' => 'Menunjukkan soft skill yang dibutuhkan dalam dunia kerja.',
            'tp2_deskripsi' => 'Menerapkan norma, prosedur operasional, dan K3LH di lingkungan kerja.',
            'tp3_deskripsi' => 'Menguasai kompetensi teknis sesuai konsentrasi keahlian.',
            'tp4_deskripsi' => 'Memahami alur bisnis di tempat PKL.',
            'sakit' => 2,
            'izin' => 1,
            'tanpa_keterangan' => 0,
        ]);
    }

    public function test_assigned_kaprog_can_save_variable_learning_objectives_and_scores(): void
    {
        [$kaprogUser, , , $concentration, $class, $student] = $this->createKaprogFixture();
        $objectives = [
            ['tujuan' => 'Tujuan 1', 'deskripsi' => 'Deskripsi 1'],
            ['tujuan' => 'Tujuan 2', 'deskripsi' => 'Deskripsi 2'],
            ['tujuan' => 'Tujuan 3', 'deskripsi' => 'Deskripsi 3'],
            ['tujuan' => 'Tujuan 4', 'deskripsi' => 'Deskripsi 4'],
            ['tujuan' => 'Tujuan 5', 'deskripsi' => 'Deskripsi 5'],
        ];
        $scores = [91, 92, 93, 94, 95];

        $this->actingAs($kaprogUser)
            ->post(route('guru.nilai-pkl.store'), [
                'kelas_id' => $class->id,
                'tujuan_pembelajaran' => $objectives,
                'records' => [[
                    'siswa_id' => $student->id,
                    'skor_tujuan_pembelajaran' => $scores,
                ]],
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', ['kelas_id' => $class->id], absolute: false));

        $record = NilaiPkl::query()->where('siswa_id', $student->id)->firstOrFail();
        $this->assertSame($objectives, $concentration->refresh()->tujuan_pembelajaran_pkl);
        $this->assertSame($objectives, $record->tujuan_pembelajaran_pkl);
        $this->assertSame($scores, $record->skor_tujuan_pembelajaran);
        $this->assertSame(94, $record->tp4_skor);

        $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('tujuanPembelajaran', 5)
                ->where('tujuanPembelajaran.4.tujuan', 'Tujuan 5')
                ->where('siswas.0.nilai_pkl.skor_tujuan_pembelajaran.4', 95));
    }

    public function test_kaprog_cannot_save_a_score_list_with_a_different_objective_count(): void
    {
        [$kaprogUser, , , , $class, $student] = $this->createKaprogFixture();

        $this->actingAs($kaprogUser)
            ->from(route('guru.nilai-pkl.index'))
            ->post(route('guru.nilai-pkl.store'), [
                'kelas_id' => $class->id,
                'tujuan_pembelajaran' => [
                    ['tujuan' => 'Tujuan 1', 'deskripsi' => 'Deskripsi 1'],
                    ['tujuan' => 'Tujuan 2', 'deskripsi' => 'Deskripsi 2'],
                ],
                'records' => [[
                    'siswa_id' => $student->id,
                    'skor_tujuan_pembelajaran' => [88],
                ]],
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', absolute: false))
            ->assertSessionHasErrors('records.0.skor_tujuan_pembelajaran');

        $this->assertDatabaseCount('nilai_pkl', 0);
    }

    public function test_assigned_kaprog_cannot_save_an_unassigned_or_non_grade_twelve_class(): void
    {
        [$kaprogUser, $year, $program, $concentration, $assignedClass, $student] = $this->createKaprogFixture();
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
        $lowerClass = Kelas::create([
            'tahun_ajaran_id' => $year->id,
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
            'nama_kelas' => 'XI TKR 1',
            'tingkat' => 11,
        ]);
        $otherStudent = $this->createStudent($otherClass, $program->id, $otherConcentration->id, 'Siswa AKL');
        $lowerStudent = $this->createStudent($lowerClass, $program->id, $concentration->id, 'Siswa XI');

        foreach ([[$otherClass, $otherStudent], [$lowerClass, $lowerStudent]] as [$class, $classStudent]) {
            $this->actingAs($kaprogUser)
                ->post(route('guru.nilai-pkl.store'), [
                    'kelas_id' => $class->id,
                    'records' => [['siswa_id' => $classStudent->id]],
                ])
                ->assertNotFound();
        }

        $this->assertDatabaseCount('nilai_pkl', 0);
        $this->assertModelExists($assignedClass);
        $this->assertModelExists($student);
    }

    public function test_assigned_kaprog_cannot_save_pkl_data_during_the_active_even_semester(): void
    {
        [$kaprogUser, , , , $class, $student] = $this->createKaprogFixture('genap');

        $this->actingAs($kaprogUser)
            ->post(route('guru.nilai-pkl.store'), [
                'kelas_id' => $class->id,
                'records' => [['siswa_id' => $student->id]],
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('nilai_pkl', 0);
    }

    public function test_assigned_kaprog_can_import_the_leger_sheet_from_row_eight(): void
    {
        [$kaprogUser, , , , $class, $student] = $this->createKaprogFixture();
        $headers = [
            'nama_lengkap',
            'nisn',
            'tp1_skor',
            'tp1_deskripsi',
            'tp2_skor',
            'tp2_deskripsi',
            'tp3_skor',
            'tp3_deskripsi',
            'tp4_skor',
            'tp4_deskripsi',
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];
        $row = [
            $student->nama_lengkap,
            $student->nisn,
            85,
            'Deskripsi TP 1 dari leger.',
            86,
            'Deskripsi TP 2 dari leger.',
            87,
            'Deskripsi TP 3 dari leger.',
            88,
            'Deskripsi TP 4 dari leger.',
            'Catatan dari leger.',
            '2026-08-01',
            '2026-12-01',
            'Bengkel Sejahtera',
            'Pembimbing PKL',
            'Instruktur PKL',
            2,
            1,
            0,
            'Catatan wali dari leger.',
        ];

        $this->actingAs($kaprogUser)
            ->post(route('guru.nilai-pkl.import'), [
                'kelas_id' => $class->id,
                'file' => $this->legerUpload($headers, $row),
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', '1 data rapor PKL berhasil diimpor.');

        $this->assertDatabaseHas('nilai_pkl', [
            'siswa_id' => $student->id,
            'tp1_skor' => 85,
            'tp4_skor' => 88,
            'tp4_deskripsi' => 'Deskripsi TP 4 dari leger.',
            'catatan_pkl' => 'Catatan dari leger.',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-12-01',
            'tempat_pkl' => 'Bengkel Sejahtera',
            'sakit' => 2,
            'izin' => 1,
            'tanpa_keterangan' => 0,
            'catatan_wali_kelas' => 'Catatan wali dari leger.',
        ]);
    }

    public function test_assigned_kaprog_can_import_scores_for_dynamic_learning_objectives(): void
    {
        [$kaprogUser, , , $concentration, $class, $student] = $this->createKaprogFixture();
        $objectives = [
            ['tujuan' => 'Tujuan 1', 'deskripsi' => 'Deskripsi 1'],
            ['tujuan' => 'Tujuan 2', 'deskripsi' => 'Deskripsi 2'],
            ['tujuan' => 'Tujuan 3', 'deskripsi' => 'Deskripsi 3'],
            ['tujuan' => 'Tujuan 4', 'deskripsi' => 'Deskripsi 4'],
            ['tujuan' => 'Tujuan 5', 'deskripsi' => 'Deskripsi 5'],
        ];
        $concentration->update(['tujuan_pembelajaran_pkl' => $objectives]);
        $headers = [
            'nama_lengkap',
            'nisn',
            'tp1_skor',
            'tp2_skor',
            'tp3_skor',
            'tp4_skor',
            'tp5_skor',
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];
        $row = [
            $student->nama_lengkap,
            $student->nisn,
            81,
            82,
            83,
            84,
            85,
            'Catatan dari leger.',
            '2026-08-01',
            '2026-12-01',
            'Bengkel Sejahtera',
            'Pembimbing PKL',
            'Instruktur PKL',
            2,
            1,
            0,
            null,
        ];

        $this->actingAs($kaprogUser)
            ->post(route('guru.nilai-pkl.import'), [
                'kelas_id' => $class->id,
                'file' => $this->legerUpload($headers, $row),
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHas('success', '1 data rapor PKL berhasil diimpor.');

        $record = NilaiPkl::query()->where('siswa_id', $student->id)->firstOrFail();
        $this->assertSame($objectives, $record->tujuan_pembelajaran_pkl);
        $this->assertSame([81, 82, 83, 84, 85], $record->skor_tujuan_pembelajaran);
    }

    public function test_assigned_kaprog_can_download_the_leger_template_with_headers_on_row_seven(): void
    {
        [$kaprogUser] = $this->createKaprogFixture();
        $headers = [
            'nama_lengkap',
            'nisn',
            'tp1_skor',
            'tp1_deskripsi',
            'tp2_skor',
            'tp2_deskripsi',
            'tp3_skor',
            'tp3_deskripsi',
            'tp4_skor',
            'tp4_deskripsi',
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];

        $response = $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.template'))
            ->assertOk()
            ->assertDownload('template-leger-pkl.xlsx')
            ->assertStreamed();

        $temporaryPath = tempnam(sys_get_temp_dir(), 'leger-pkl-');
        $this->assertNotFalse($temporaryPath);
        file_put_contents($temporaryPath, $response->streamedContent());
        $spreadsheet = IOFactory::load($temporaryPath);

        try {
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('LEGER', $sheet->getTitle());
            $this->assertSame($headers, $sheet->rangeToArray('A7:T7', null, true, false)[0]);
            $this->assertSame(null, $sheet->getCell('A1')->getValue());
        } finally {
            $spreadsheet->disconnectWorksheets();
            unlink($temporaryPath);
        }
    }

    public function test_template_for_a_selected_class_includes_each_configured_objective_score(): void
    {
        [$kaprogUser, , , $concentration, $class] = $this->createKaprogFixture();
        $concentration->update([
            'tujuan_pembelajaran_pkl' => [
                ['tujuan' => 'Tujuan 1', 'deskripsi' => 'Deskripsi 1'],
                ['tujuan' => 'Tujuan 2', 'deskripsi' => 'Deskripsi 2'],
                ['tujuan' => 'Tujuan 3', 'deskripsi' => 'Deskripsi 3'],
                ['tujuan' => 'Tujuan 4', 'deskripsi' => 'Deskripsi 4'],
                ['tujuan' => 'Tujuan 5', 'deskripsi' => 'Deskripsi 5'],
            ],
        ]);
        $headers = [
            'nama_lengkap',
            'nisn',
            'tp1_skor',
            'tp2_skor',
            'tp3_skor',
            'tp4_skor',
            'tp5_skor',
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];

        $response = $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.template', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertDownload('template-leger-pkl.xlsx')
            ->assertStreamed();
        $temporaryPath = tempnam(sys_get_temp_dir(), 'leger-pkl-dynamic-');
        $this->assertNotFalse($temporaryPath);
        file_put_contents($temporaryPath, $response->streamedContent());
        $spreadsheet = IOFactory::load($temporaryPath);

        try {
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame($headers, $sheet->rangeToArray('A7:Q7', null, true, false)[0]);
        } finally {
            $spreadsheet->disconnectWorksheets();
            unlink($temporaryPath);
        }
    }

    public function test_assigned_kaprog_import_rejects_a_student_outside_the_selected_class(): void
    {
        [$kaprogUser, , , , $class] = $this->createKaprogFixture();
        $headers = [
            'nama_lengkap',
            'nisn',
            'tp1_skor',
            'tp1_deskripsi',
            'tp2_skor',
            'tp2_deskripsi',
            'tp3_skor',
            'tp3_deskripsi',
            'tp4_skor',
            'tp4_deskripsi',
            'catatan_pkl',
            'tanggal_mulai',
            'tanggal_selesai',
            'tempat_pkl',
            'nama_pembimbing',
            'nama_instruktur',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];
        $row = [
            'Siswa dari kelas lain',
            '9999999999',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
        ];

        $this->actingAs($kaprogUser)
            ->from(route('guru.nilai-pkl.index'))
            ->post(route('guru.nilai-pkl.import'), [
                'kelas_id' => $class->id,
                'file' => $this->legerUpload($headers, $row),
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', absolute: false))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('nilai_pkl', 0);
    }

    public function test_assigned_kaprog_cannot_save_a_score_above_one_hundred(): void
    {
        [$kaprogUser, , , , $class, $student] = $this->createKaprogFixture();

        $this->actingAs($kaprogUser)
            ->from(route('guru.nilai-pkl.index'))
            ->post(route('guru.nilai-pkl.store'), [
                'kelas_id' => $class->id,
                'records' => [[
                    'siswa_id' => $student->id,
                    'tp1_skor' => 101,
                ]],
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', absolute: false))
            ->assertSessionHasErrors('records.0.tp1_skor');

        $this->assertDatabaseCount('nilai_pkl', 0);
    }

    /**
     * @return array{User, TahunAjaran, ProgramKeahlian, KonsentrasiKeahlian, Kelas, Siswa}
     */
    private function createKaprogFixture(string $semester = 'ganjil'): array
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
        $student = $this->createStudent($class, $program->id, $concentration->id);

        return [$kaprogUser, $year, $program, $concentration, $class, $student];
    }

    private function createStudent(
        Kelas $class,
        int $programId,
        int $concentrationId,
        string $name = 'Siswa PKL',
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

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, mixed>  $row
     */
    private function legerUpload(array $headers, array $row): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('LEGER');
        $sheet->fromArray($headers, null, 'A7');
        $sheet->fromArray($row, null, 'A8');

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return UploadedFile::fake()
            ->createWithContent('leger-pkl.xlsx', $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
