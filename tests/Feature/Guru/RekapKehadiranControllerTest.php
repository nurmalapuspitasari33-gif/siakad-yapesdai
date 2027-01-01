<?php

namespace Tests\Feature\Guru;

use App\Models\AbsensiHarianKelas;
use App\Models\AbsensiJpPiket;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RekapKehadiranControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_daily_report_counts_present_students_and_jp_bolos_separately(): void
    {
        $user = User::factory()->create(['role' => 'waka_kesiswaan']);
        [$term, $kelas, $students] = $this->createClassWithStudents();
        $attendance = AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'siswa_id' => $students[1]->id,
            'tanggal' => '2027-01-04',
            'status' => 'H',
        ]);
        $attendance->absensiJpPikets()->create([
            'tanggal' => '2027-01-04',
            'kelas_id' => $kelas->id,
            'siswa_id' => $students[1]->id,
            'jp_ke' => 5,
            'status' => 'B',
        ]);

        $this->actingAs($user)
            ->get(route('rekap-kehadiran.index', ['tanggal' => '2027-01-04']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('RekapKehadiran/Index')
                ->where('kelasRekap.0.counts.H', 1)
                ->where('kelasRekap.0.counts.B', 1)
                ->where('kelasRekap.0.details.B.0.jp_ke.0', 5));
    }

    public function test_monthly_report_shows_alpha_and_truancy_period_details_for_waka_kesiswaan(): void
    {
        $user = User::factory()->create(['role' => 'waka_kesiswaan']);
        [$term, $kelas, $students] = $this->createClassWithStudents();
        AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'siswa_id' => $students[0]->id,
            'tanggal' => '2027-01-05',
            'status' => 'A',
        ]);
        AbsensiJpPiket::query()->create([
            'tanggal' => '2027-01-05',
            'kelas_id' => $kelas->id,
            'siswa_id' => $students[0]->id,
            'jp_ke' => 2,
            'status' => 'B',
        ]);
        AbsensiJpPiket::query()->create([
            'tanggal' => '2027-01-05',
            'kelas_id' => $kelas->id,
            'siswa_id' => $students[0]->id,
            'jp_ke' => 3,
            'status' => 'B',
        ]);

        $this->actingAs($user)
            ->get(route('rekap-kehadiran.bulanan', ['bulan' => 1, 'tahun' => 2027]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('RekapKehadiran/Index')
                ->where('mode', 'bulanan')
                ->where('siswaPelanggaran.0.alpha_count', 1)
                ->where('siswaPelanggaran.0.bolos_jp_count', 2)
                ->where('siswaPelanggaran.0.bolos_jp.0.jp_ke', 2)
                ->where('siswaPelanggaran.0.bolos_jp.1.jp_ke', 3));
    }

    /**
     * @return array{TahunAjaran, Kelas, array{Siswa, Siswa}}
     */
    private function createClassWithStudents(): array
    {
        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 3',
            'tingkat' => 10,
        ]);
        $students = collect(['Siswa Alfa', 'Siswa Bolos'])->map(
            fn (string $nama, int $index): Siswa => Siswa::query()->create([
                'user_id' => User::factory()->create(['role' => 'siswa'])->id,
                'kelas_id' => $kelas->id,
                'nisn' => '123450000'.($index + 1),
                'nama_lengkap' => $nama,
                'status_siswa' => 'aktif',
            ]),
        )->all();

        return [$term, $kelas, $students];
    }
}
