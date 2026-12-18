<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\NilaiPesantren;
use App\Models\PengaturanBulanSholat;
use App\Models\PengaturanKepesantrenan;
use App\Models\PengaturanSekolah;
use App\Models\PenugasanGuruPesantren;
use App\Models\RekapSholatBulanan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Support\KepesantrenanCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KepesantrenanModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculator_assigns_all_grade_intervals_and_converts_scores_to_words(): void
    {
        $calculator = new KepesantrenanCalculator;
        $months = collect([
            ['target_dhuha' => 100, 'target_dhuhur' => 100],
        ]);

        foreach ([
            0 => 'D',
            25 => 'D',
            26 => 'C',
            50 => 'C',
            51 => 'B',
            75 => 'B',
            76 => 'A',
            100 => 'A',
        ] as $attendance => $expectedGrade) {
            $summary = $calculator->summarize($months, collect([
                ['bulan' => 1, 'hadir_dhuha' => $attendance, 'hadir_dhuhur' => $attendance],
            ]));

            $this->assertSame($expectedGrade, $summary['predikat']);
        }

        $unevenSummary = $calculator->summarize($months, collect([
            ['bulan' => 1, 'hadir_dhuha' => 80, 'hadir_dhuhur' => 30],
        ]));
        $this->assertSame('A', $unevenSummary['predikat_dhuha']);
        $this->assertSame('C', $unevenSummary['predikat_dhuhur']);
        $this->assertSame('B', $unevenSummary['predikat']);

        $this->assertSame('Delapan Puluh Lima', $calculator->terbilang(85));
        $this->assertSame('Tujuh Puluh Lima', $calculator->terbilang(75));
        $this->assertSame('Seratus', $calculator->terbilang(100));
        $this->assertSame('Nol', $calculator->terbilang(0));
    }

    public function test_admin_can_configure_pesantren_subjects_per_level_and_assign_a_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$year, $class, $teacher] = $this->createAcademicClass();
        $subject = MapelPesantren::query()->create([
            'nama_mapel' => 'BTQ',
            'kkm' => 75,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kepesantrenan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Kepesantrenan/Index')
                ->has('levels', 3));

        $this->put(route('admin.kepesantrenan.tingkat.update'), [
            'tingkat' => 'X',
            'mapel_ids' => [$subject->id],
        ])->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->post(route('admin.kepesantrenan.penugasan.store'), [
            'user_id' => $teacher->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'jp_per_minggu' => 2,
        ])->assertRedirectToRoute('admin.tugas-mengajar.index');

        $this->assertDatabaseHas('mapel_pesantren_tingkat', [
            'mapel_pesantren_id' => $subject->id,
            'tingkat' => 'X',
        ]);
        $this->assertDatabaseHas('penugasan_guru_pesantrens', [
            'user_id' => $teacher->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
        ]);

        $this->post(route('admin.kepesantrenan.penugasan.store'), [
            'user_id' => $teacher->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'jp_per_minggu' => 2,
        ])->assertSessionHasErrors('mapel_pesantren_id');
    }

    public function test_level_subject_cannot_be_removed_while_historical_scores_reference_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$year, $class] = $this->createAcademicClass();
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => '0000000004',
            'nama_lengkap' => 'Siswa Historis',
            'status_siswa' => 'aktif',
        ]);
        $subject = MapelPesantren::query()->create([
            'nama_mapel' => 'Nahwu',
            'kkm' => 75,
            'is_active' => true,
        ]);
        $levelSubject = MapelPesantrenTingkat::query()->create([
            'mapel_pesantren_id' => $subject->id,
            'tingkat' => 'X',
        ]);
        $score = NilaiPesantren::query()->create([
            'siswa_id' => $student->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
            'nilai_akhir' => 88,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.kepesantrenan.tingkat.update'), [
                'tingkat' => 'X',
                'mapel_ids' => [],
            ])
            ->assertSessionHasErrors('mapel_ids');

        $this->assertModelExists($levelSubject);
        $this->assertModelExists($score);
    }

    public function test_assigned_teacher_can_save_final_pesantren_scores_but_cannot_grade_other_assignments(): void
    {
        [, $class, $teacher, $student, $subject] = $this->createAssignedClass();

        $this->actingAs($teacher)
            ->get(route('guru.nilai-pesantren.index', [
                'kelas_id' => $class->id,
                'mapel_pesantren_id' => $subject->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/NilaiPesantren/Index')
                ->where('siswas.0.nama_lengkap', $student->nama_lengkap));

        $this->post(route('guru.nilai-pesantren.store'), [
            'kelas_id' => $class->id,
            'mapel_pesantren_id' => $subject->id,
            'nilai' => [['siswa_id' => $student->id, 'nilai_akhir' => 85]],
        ])->assertRedirectToRoute('guru.nilai-pesantren.index', [
            'kelas_id' => $class->id,
            'mapel_pesantren_id' => $subject->id,
        ]);

        $this->assertDatabaseHas('nilai_pesantrens', [
            'siswa_id' => $student->id,
            'mapel_pesantren_id' => $subject->id,
            'nilai_akhir' => 85,
        ]);

        $otherTeacher = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $otherTeacher->id,
            'nip' => '19870099',
            'nama_lengkap' => 'Guru Lain',
        ]);

        $this->actingAs($otherTeacher)
            ->from(route('guru.nilai-pesantren.index'))
            ->post(route('guru.nilai-pesantren.store'), [
                'kelas_id' => $class->id,
                'mapel_pesantren_id' => $subject->id,
                'nilai' => [['siswa_id' => $student->id, 'nilai_akhir' => 101]],
            ])
            ->assertSessionHasErrors('nilai.0.nilai_akhir');

        $this->assertSame(85, NilaiPesantren::query()->value('nilai_akhir'));
    }

    public function test_kaprog_configures_active_months_templates_and_attendance_with_calculated_preview(): void
    {
        [$year, $class] = $this->createAcademicClass();
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => '0000000002',
            'nama_lengkap' => 'Siswa Rekap',
            'status_siswa' => 'aktif',
        ]);
        $kaprog = User::factory()->create([
            'role' => 'guru',
            'is_kaprog_kepesantrenan' => true,
        ]);
        Guru::create([
            'user_id' => $kaprog->id,
            'nip' => '19870100',
            'nama_lengkap' => 'Kaprog Pesantren',
            'is_wali_kelas' => true,
        ]);
        $months = collect(range(1, 12))->map(fn (int $number): array => [
            'bulan' => $number,
            'is_aktif' => $number === 1,
            'target_dhuha' => $number === 1 ? 10 : 0,
            'target_dhuhur' => $number === 1 ? 10 : 0,
        ])->all();

        $this->actingAs($kaprog)
            ->put(route('kepesantrenan.rekap-sholat.months.update'), ['months' => $months])
            ->assertRedirectToRoute('kepesantrenan.rekap-sholat.index');

        $this->put(route('kepesantrenan.rekap-sholat.templates.update'), [
            'template_akhlak' => 'Akhlak yang {predikat}.',
            'template_kepribadian' => 'Kepribadian yang {predikat}.',
        ])->assertRedirectToRoute('kepesantrenan.rekap-sholat.index');

        $this->post(route('kepesantrenan.rekap-sholat.attendance.store'), [
            'kelas_id' => $class->id,
            'bulan' => 1,
            'rekap' => [[
                'siswa_id' => $student->id,
                'hadir_dhuha' => 8,
                'hadir_dhuhur' => 6,
            ]],
        ])->assertRedirectToRoute('kepesantrenan.rekap-sholat.index', ['kelas_id' => $class->id]);

        $this->assertDatabaseHas('rekap_sholat_bulanans', [
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
            'bulan' => 1,
            'hadir_dhuha' => 8,
            'hadir_dhuhur' => 6,
        ]);

        $this->get(route('kepesantrenan.rekap-sholat.index', ['kelas_id' => $class->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isWaliKelas', true)
                ->where('siswas.0.ringkasan.predikat', 'B')
                ->where('siswas.0.ringkasan.akhlak', 'Akhlak yang Baik.')
                ->where('siswas.0.ringkasan.persentase_rata_rata', 70));

        $this->post(route('kepesantrenan.rekap-sholat.attendance.store'), [
            'kelas_id' => $class->id,
            'bulan' => 1,
            'rekap' => [[
                'siswa_id' => $student->id,
                'hadir_dhuha' => 11,
                'hadir_dhuhur' => 6,
            ]],
        ])->assertSessionHasErrors('rekap.0.hadir_dhuha');
    }

    public function test_only_kaprog_can_open_pesantren_settings_and_wali_may_only_print_their_class(): void
    {
        [$year, $class, $teacher, $student, $subject] = $this->createAssignedClass();
        $otherClass = Kelas::query()->create([
            'tahun_ajaran_id' => $year->id,
            'nama_kelas' => 'X TKJ 2',
            'tingkat' => 10,
        ]);
        $teacherRecord = $teacher->guru;
        $teacherRecord->update(['is_wali_kelas' => true]);
        $class->update(['wali_kelas_id' => $teacherRecord->id]);
        NilaiPesantren::query()->create([
            'siswa_id' => $student->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
            'nilai_akhir' => 85,
        ]);
        PengaturanBulanSholat::query()->create([
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
            'bulan' => 1,
            'nama_bulan' => 'Januari',
            'is_aktif' => true,
            'target_dhuha' => 10,
            'target_dhuhur' => 10,
        ]);
        PengaturanKepesantrenan::query()->create([
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
            'template_akhlak' => 'Akhlak {predikat}.',
            'template_kepribadian' => 'Kepribadian {predikat}.',
        ]);
        RekapSholatBulanan::query()->create([
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
            'bulan' => 1,
            'hadir_dhuha' => 8,
            'hadir_dhuhur' => 8,
        ]);

        $this->actingAs($teacher)
            ->get(route('kepesantrenan.rekap-sholat.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('walikelas.rapor-pesantren.kelas.cetak', $class))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kepesantrenan/RaporPrint')
                ->where('reports.0.nama_lengkap', $student->nama_lengkap)
                ->where('reports.0.mata_pelajaran.0.huruf', 'Delapan Puluh Lima')
                ->where('reports.0.akhlak', 'Akhlak Sangat Baik.'));

        $this->get(route('walikelas.rapor-pesantren.kelas.cetak', $otherClass))
            ->assertNotFound();
    }

    public function test_pesantren_report_uses_admin_report_date_and_falls_back_to_today(): void
    {
        [, $class, $teacher] = $this->createAssignedClass();
        $teacherRecord = $teacher->guru;
        $teacherRecord->update(['is_wali_kelas' => true]);
        $class->update(['wali_kelas_id' => $teacherRecord->id]);
        $this->travelTo('2026-03-05 10:00:00');
        PengaturanSekolah::query()->findOrFail(1)->update([
            'tanggal_rapor' => '2026-12-15',
        ]);

        $this->actingAs($teacher)
            ->get(route('walikelas.rapor-pesantren.kelas.cetak', $class))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kepesantrenan/RaporPrint')
                ->where('tanggalCetak', '15 Desember 2026'));

        PengaturanSekolah::query()->findOrFail(1)->update([
            'tanggal_rapor' => null,
        ]);

        $this->get(route('walikelas.rapor-pesantren.kelas.cetak', $class))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kepesantrenan/RaporPrint')
                ->where('tanggalCetak', '5 Maret 2026'));
    }

    /**
     * @return array{TahunAjaran, Kelas, User}
     */
    private function createAcademicClass(int $level = 10): array
    {
        $year = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $teacher = User::factory()->create(['role' => 'guru']);
        Guru::query()->create([
            'user_id' => $teacher->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Pesantren',
        ]);
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $year->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => $level,
        ]);

        return [$year, $class, $teacher];
    }

    /**
     * @return array{TahunAjaran, Kelas, User, Siswa, MapelPesantren}
     */
    private function createAssignedClass(): array
    {
        [$year, $class, $teacher] = $this->createAcademicClass();
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => '0000000001',
            'nama_lengkap' => 'Siswa Pesantren',
            'status_siswa' => 'aktif',
        ]);
        $subject = MapelPesantren::query()->create([
            'nama_mapel' => 'Fiqih',
            'kkm' => 75,
            'is_active' => true,
        ]);
        MapelPesantrenTingkat::query()->create([
            'mapel_pesantren_id' => $subject->id,
            'tingkat' => 'X',
        ]);
        PenugasanGuruPesantren::query()->create([
            'user_id' => $teacher->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $year->id,
            'semester' => $year->semester,
        ]);

        return [$year, $class, $teacher, $student, $subject];
    }
}
