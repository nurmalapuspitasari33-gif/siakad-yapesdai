<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\MapelPesantren;
use App\Models\NilaiPkl;
use App\Models\PengaturanSekolah;
use App\Models\PenugasanGuruPesantren;
use App\Models\PenugasanKaprogKonsentrasi;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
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

    public function test_three_objectives_move_all_template_metadata_after_the_last_objective(): void
    {
        [$kaprogUser, , , $concentration, $class] = $this->createKaprogFixture();
        $concentration->update([
            'tujuan_pembelajaran_pkl' => [
                ['tujuan' => 'Soft skill terbaru', 'deskripsi' => 'Deskripsi 1'],
                ['tujuan' => 'Keselamatan kerja', 'deskripsi' => 'Deskripsi 2'],
                ['tujuan' => 'Kompetensi teknis', 'deskripsi' => 'Deskripsi 3'],
            ],
        ]);

        $response = $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.template', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertDownload('template-leger-pkl.xlsx')
            ->assertStreamed();

        $temporaryPath = tempnam(sys_get_temp_dir(), 'leger-pkl-three-');
        $this->assertNotFalse($temporaryPath);
        file_put_contents($temporaryPath, $response->streamedContent());
        $spreadsheet = IOFactory::load($temporaryPath);

        try {
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('1. Soft skill terbaru', $sheet->getCell('D2')->getValue());
            $this->assertSame('TUJUAN PEMBELAJARAN', $sheet->getCell('D1')->getValue());
            $this->assertContains('D1:I1', $sheet->getMergeCells());
            $this->assertSame('CATATAN', $sheet->getCell('J1')->getValue());
            $this->assertSame('DATA PKL', $sheet->getCell('K1')->getValue());
            $this->assertSame('TEMPAT PKL', $sheet->getCell('M2')->getValue());
            $this->assertSame('CATATAN WALI KELAS', $sheet->getCell('S1')->getValue());
        } finally {
            $spreadsheet->disconnectWorksheets();
            unlink($temporaryPath);
        }
    }

    public function test_assigned_kaprog_sees_only_grade_twelve_classes_in_assigned_concentration(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class] = $this->createKaprogFixture();
        $this->travelTo('2026-12-10 12:00:00+07:00');
        PengaturanSekolah::query()->findOrFail(1)->update([
            'tanggal_rapor' => '2026-12-18',
        ]);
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
                ->where('selectedKelasId', (string) $class->id)
                ->where('guruInputNilaiDeadline.deadline_input_nilai', '2026-12-16T23:59:59+07:00'));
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

    public function test_teacher_navigation_capabilities_are_shared_on_other_pages(): void
    {
        [$kaprogUser, $year, , , $class] = $this->createKaprogFixture();
        $mapelPesantren = MapelPesantren::create([
            'nama_mapel' => 'Fiqih',
            'kode_mapel' => 'FIQ',
        ]);
        PenugasanGuruPesantren::create([
            'user_id' => $kaprogUser->id,
            'mapel_pesantren_id' => $mapelPesantren->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => 'ganjil',
        ]);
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
                ->where('roleCapabilities.has_rapor_pkl', false)
                ->where('roleCapabilities.has_nilai_pesantren', true)
                ->where('roleCapabilities.role_labels', [
                    'Guru',
                    'Kepala Konsentrasi Keahlian',
                    'Kepesantrenan',
                ]));

        $this->actingAs($waliUser)
            ->get(route('guru.ujian.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Ujian/Index')
                ->where('roleCapabilities.is_wali_kelas', true)
                ->where('roleCapabilities.has_rapor_pkl', true)
                ->where('roleCapabilities.wali_kelas_name', 'XII TKR 1')
                ->where('roleCapabilities.has_nilai_pesantren', false)
                ->where('roleCapabilities.role_labels', ['Guru', 'Wali Kelas']));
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

        $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('siswas.0.nilai_pkl.tanggal_mulai', '2026-08-01')
                ->where('siswas.0.nilai_pkl.tanggal_selesai', '2026-12-01'));
    }

    public function test_kaprog_rejects_timestamp_dates_instead_of_failing_during_database_save(): void
    {
        [$kaprogUser, , , , $class, $student] = $this->createKaprogFixture();

        $this->actingAs($kaprogUser)
            ->from(route('guru.nilai-pkl.index', ['kelas_id' => $class->id]))
            ->post(route('guru.nilai-pkl.store'), [
                'kelas_id' => $class->id,
                'records' => [[
                    'siswa_id' => $student->id,
                    'tanggal_mulai' => '2026-07-13T00:00:00.000000Z',
                ]],
            ])
            ->assertRedirect(route('guru.nilai-pkl.index', ['kelas_id' => $class->id], absolute: false))
            ->assertSessionHasErrors('records.0.tanggal_mulai');

        $this->assertDatabaseCount('nilai_pkl', 0);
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

    public function test_assigned_kaprog_can_import_the_leger_sheet_from_row_four(): void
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

    public function test_assigned_kaprog_can_import_three_objectives_and_dynamic_metadata_columns(): void
    {
        [$kaprogUser, , , $concentration, $class, $student] = $this->createKaprogFixture();
        $objectives = [
            ['tujuan' => 'Soft skill terbaru', 'deskripsi' => 'Deskripsi satu'],
            ['tujuan' => 'K3LH terbaru', 'deskripsi' => 'Deskripsi dua'],
            ['tujuan' => 'Kompetensi teknis', 'deskripsi' => 'Deskripsi tiga'],
        ];
        $concentration->update(['tujuan_pembelajaran_pkl' => $objectives]);
        $headers = [
            'nama_lengkap',
            'nisn',
            'tp1_skor',
            'tp1_deskripsi',
            'tp2_skor',
            'tp2_deskripsi',
            'tp3_skor',
            'tp3_deskripsi',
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
            91,
            'Deskripsi impor satu',
            92,
            'Deskripsi impor dua',
            93,
            'Deskripsi impor tiga',
            'Catatan dari leger.',
            '2026-08-01',
            '2026-12-01',
            'Bengkel Dinamis',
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

        $record = NilaiPkl::query()->where('siswa_id', $student->id)->firstOrFail();
        $this->assertSame([91, 92, 93], $record->skor_tujuan_pembelajaran);
        $this->assertSame('Deskripsi impor tiga', $record->tujuan_pembelajaran_pkl[2]['deskripsi']);
        $this->assertSame('Bengkel Dinamis', $record->tempat_pkl);
        $this->assertSame('Catatan wali dari leger.', $record->catatan_wali_kelas);

        $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tujuanPembelajaran.0.tujuan', 'Soft skill terbaru')
                ->where('tujuanPembelajaran.2.tujuan', 'Kompetensi teknis')
                ->where('siswas.0.nilai_pkl.skor_tujuan_pembelajaran', [91, 92, 93])
                ->where('siswas.0.deskripsi_tujuan_pembelajaran.2', 'Deskripsi impor tiga'));
    }

    public function test_assigned_kaprog_can_download_the_leger_template_with_headers_on_row_one(): void
    {
        [$kaprogUser, $year, $program, $concentration, $class, $student] = $this->createKaprogFixture();
        $earlierStudent = $this->createStudent($class, $program->id, $concentration->id, 'Siswa Alfa');
        NilaiPkl::create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => 'ganjil',
            'tujuan_pembelajaran_pkl' => [
                ['tujuan' => 'Tujuan 1', 'deskripsi' => ''],
                ['tujuan' => 'Tujuan 2', 'deskripsi' => ''],
                ['tujuan' => 'Tujuan 3', 'deskripsi' => ''],
                ['tujuan' => 'Tujuan 4', 'deskripsi' => ''],
            ],
            'skor_tujuan_pembelajaran' => [85, 86, 87, 88],
            'tp1_skor' => 85,
            'tp1_deskripsi' => 'Deskripsi tersimpan di database.',
            'catatan_pkl' => 'Catatan dari database.',
            'tanggal_mulai' => '2026-08-01',
            'tanggal_selesai' => '2026-12-01',
            'tempat_pkl' => 'Bengkel Sejahtera',
            'nama_pembimbing' => 'Pembimbing PKL',
            'nama_instruktur' => 'Instruktur PKL',
            'sakit' => 2,
            'izin' => 1,
            'tanpa_keterangan' => 0,
            'catatan_wali_kelas' => 'Catatan wali dari database.',
        ]);

        $response = $this->actingAs($kaprogUser)
            ->get(route('guru.nilai-pkl.template', ['kelas_id' => $class->id]))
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
            $this->assertSame('NO', $sheet->getCell('A1')->getValue());
            $this->assertSame('NAMA SISWA', $sheet->getCell('B1')->getValue());
            $this->assertSame('NISN', $sheet->getCell('C1')->getValue());
            $this->assertSame('TUJUAN PEMBELAJARAN', $sheet->getCell('D1')->getValue());
            $this->assertSame('CATATAN WALI KELAS', $sheet->getCell('U1')->getValue());
            $this->assertSame('Siswa Alfa', $sheet->getCell('B4')->getValue());
            $this->assertSame($earlierStudent->nisn, $sheet->getCell('C4')->getValue());
            $this->assertSame('Siswa PKL', $sheet->getCell('B5')->getValue());
            $this->assertSame($student->nisn, $sheet->getCell('C5')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C5')->getDataType());
            $this->assertSame('85', (string) $sheet->getCell('D5')->getValue());
            $this->assertSame('Deskripsi tersimpan di database.', $sheet->getCell('E5')->getValue());
            $this->assertSame('Menerapkan norma, prosedur operasional, dan K3LH di lingkungan kerja.', $sheet->getCell('G5')->getValue());
            $this->assertSame('Catatan dari database.', $sheet->getCell('L5')->getValue());
            $this->assertSame('2026-08-01', $sheet->getCell('M5')->getValue());
            $this->assertSame('Bengkel Sejahtera', $sheet->getCell('O5')->getValue());
            $this->assertSame(2, $sheet->getCell('R5')->getValue());
            $this->assertSame('Catatan wali dari database.', $sheet->getCell('U5')->getValue());
            $this->assertContains('A1:A3', $sheet->getMergeCells());
            $this->assertContains('D1:K1', $sheet->getMergeCells());
            $this->assertSame('D4', $sheet->getFreezePane());
            $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('C5')->getNumberFormat()->getFormatCode());
            $this->assertSame('FDE9D9', $sheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
            $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A4')->getBorders()->getTop()->getBorderStyle());
            $this->assertNotSame(Border::BORDER_THIN, $sheet->getStyle('A6')->getBorders()->getTop()->getBorderStyle());
            $this->assertTrue($sheet->getStyle('B5')->getAlignment()->getWrapText());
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
            $this->assertSame('CATATAN WALI KELAS', $sheet->getCell('W1')->getValue());
            $this->assertSame('5. Tujuan 5', $sheet->getCell('L2')->getValue());
            $this->assertSame('SKOR', $sheet->getCell('L3')->getValue());
            $this->assertSame('DESKRIPSI', $sheet->getCell('M3')->getValue());
            $this->assertSame('CATATAN', $sheet->getCell('N1')->getValue());
            $this->assertSame('Bengkel Sejahtera', $sheet->getCell('Q5')->getValue());
            $this->assertContains('D1:M1', $sheet->getMergeCells());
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
        $objectiveCount = 0;
        foreach ($headers as $header) {
            if (preg_match('/^tp(\d+)_(?:skor|deskripsi)$/', $header, $matches)) {
                $objectiveCount = max($objectiveCount, (int) $matches[1]);
            }
        }

        $noteColumnIndex = 4 + $objectiveCount * 2;
        $dateStart = Coordinate::stringFromColumnIndex($noteColumnIndex + 1);
        $dateEnd = Coordinate::stringFromColumnIndex($noteColumnIndex + 2);
        $objectiveEnd = Coordinate::stringFromColumnIndex($noteColumnIndex - 1);
        $dataEnd = Coordinate::stringFromColumnIndex($noteColumnIndex + 5);
        $attendanceStart = Coordinate::stringFromColumnIndex($noteColumnIndex + 6);
        $attendanceEnd = Coordinate::stringFromColumnIndex($noteColumnIndex + 8);
        $teacherNote = Coordinate::stringFromColumnIndex($noteColumnIndex + 9);
        foreach ([
            'A1:A3' => 'NO',
            'B1:B3' => 'NAMA SISWA',
            'C1:C3' => 'NISN',
            "D1:{$objectiveEnd}1" => 'TUJUAN PEMBELAJARAN',
            Coordinate::stringFromColumnIndex($noteColumnIndex).'1:'.Coordinate::stringFromColumnIndex($noteColumnIndex).'3' => 'CATATAN',
            "{$dateStart}1:{$dataEnd}1" => 'DATA PKL',
            "{$attendanceStart}1:{$attendanceEnd}1" => 'KETIDAKHADIRAN',
            "{$teacherNote}1:{$teacherNote}3" => 'CATATAN WALI KELAS',
            "{$dateStart}2:{$dateEnd}2" => 'TANGGAL PKL',
        ] as $range => $value) {
            $sheet->mergeCells($range);
            [$coordinate] = explode(':', $range);
            $sheet->setCellValue($coordinate, $value);
        }

        $metadataLabels = [
            'TEMPAT PKL' => $noteColumnIndex + 3,
            'NAMA PEMBIMBING' => $noteColumnIndex + 4,
            'NAMA INSTRUKTUR' => $noteColumnIndex + 5,
            'SAKIT' => $noteColumnIndex + 6,
            'IZIN' => $noteColumnIndex + 7,
            'TANPA KETERANGAN' => $noteColumnIndex + 8,
        ];
        foreach ($metadataLabels as $label => $columnIndex) {
            $column = Coordinate::stringFromColumnIndex($columnIndex);
            $sheet->mergeCells("{$column}2:{$column}3");
            $sheet->setCellValue("{$column}2", $label);
        }
        $sheet->setCellValue("{$dateStart}3", 'MULAI');
        $sheet->setCellValue("{$dateEnd}3", 'SELESAI');

        for ($objectiveIndex = 0; $objectiveIndex < $objectiveCount; $objectiveIndex++) {
            $scoreColumn = Coordinate::stringFromColumnIndex(4 + $objectiveIndex * 2);
            $descriptionColumn = Coordinate::stringFromColumnIndex(5 + $objectiveIndex * 2);
            $sheet->mergeCells("{$scoreColumn}2:{$descriptionColumn}2");
            $sheet->setCellValue("{$scoreColumn}2", ($objectiveIndex + 1).'. Tujuan pembelajaran');
            $sheet->setCellValue("{$scoreColumn}3", 'SKOR');
            $sheet->setCellValue("{$descriptionColumn}3", 'DESKRIPSI');
        }

        $columns = [
            'nama_lengkap' => 'B',
            'nisn' => 'C',
            'catatan_pkl' => $noteColumnIndex,
            'tanggal_mulai' => $noteColumnIndex + 1,
            'tanggal_selesai' => $noteColumnIndex + 2,
            'tempat_pkl' => $noteColumnIndex + 3,
            'nama_pembimbing' => $noteColumnIndex + 4,
            'nama_instruktur' => $noteColumnIndex + 5,
            'sakit' => $noteColumnIndex + 6,
            'izin' => $noteColumnIndex + 7,
            'tanpa_keterangan' => $noteColumnIndex + 8,
            'catatan_wali_kelas' => $noteColumnIndex + 9,
        ];

        foreach ($headers as $index => $header) {
            if (preg_match('/^tp(\d+)_(skor|deskripsi)$/', $header, $matches)) {
                $objectiveIndex = (int) $matches[1] - 1;
                $columnIndex = 4 + $objectiveIndex * 2 + ($matches[2] === 'deskripsi' ? 1 : 0);
            } else {
                $columnIndex = $columns[$header];
            }
            $column = is_int($columnIndex) ? Coordinate::stringFromColumnIndex($columnIndex) : $columnIndex;

            if ($column === 'C') {
                $sheet->setCellValueExplicit("{$column}4", (string) $row[$index], DataType::TYPE_STRING);
            } else {
                $sheet->setCellValue("{$column}4", $row[$index]);
            }
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return UploadedFile::fake()
            ->createWithContent('leger-pkl.xlsx', $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
