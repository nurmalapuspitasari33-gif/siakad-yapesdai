<?php

namespace Tests\Feature\Models;

use App\Models\AbsensiHarianKelas;
use App\Models\AbsensiJpPiket;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiJpPiketTest extends TestCase
{
    use RefreshDatabase;

    public function test_jp_truancy_records_are_linked_to_daily_attendance_in_both_directions(): void
    {
        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X RPL 1',
            'tingkat' => 10,
        ]);
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create()->id,
            'kelas_id' => $class->id,
            'nisn' => '1234567890',
            'nama_lengkap' => 'Siswa Uji',
            'status_siswa' => 'aktif',
        ]);
        $dailyAttendance = AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => 'ganjil',
            'kelas_id' => $class->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-01',
            'status' => 'B',
        ]);

        $jpPiket = $dailyAttendance->absensiJpPikets()->create([
            'tanggal' => '2027-01-01',
            'kelas_id' => $class->id,
            'siswa_id' => $student->id,
            'jp_ke' => 2,
            'status' => 'B',
        ]);

        $this->assertTrue($jpPiket->absensiHarianKelas->is($dailyAttendance));
        $this->assertTrue(
            $dailyAttendance->fresh()->absensiJpPikets->contains($jpPiket),
        );
    }

    public function test_jp_truancy_records_reject_duplicate_student_periods_on_the_same_date(): void
    {
        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X RPL 2',
            'tingkat' => 10,
        ]);
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create()->id,
            'kelas_id' => $class->id,
            'nisn' => '0987654321',
            'nama_lengkap' => 'Siswa Unik',
            'status_siswa' => 'aktif',
        ]);
        $jpPiketAttributes = [
            'tanggal' => '2027-01-01',
            'kelas_id' => $class->id,
            'siswa_id' => $student->id,
            'jp_ke' => 2,
            'status' => 'B',
        ];

        AbsensiJpPiket::query()->create($jpPiketAttributes);

        try {
            AbsensiJpPiket::query()->create($jpPiketAttributes);
            $this->fail('A student period must not be recorded twice on the same date.');
        } catch (QueryException) {
            $this->assertDatabaseCount('absensi_jp_pikets', 1);
        }
    }
}
