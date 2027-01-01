<?php

namespace Tests\Feature\Guru;

use App\Models\AbsensiHarianKelas;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbsensiHarianKelasControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_wali_kelas_corrections_update_editor_without_removing_jp_details(): void
    {
        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $user = User::factory()->create(['role' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $user->id,
            'nip' => '19870020',
            'nama_lengkap' => 'Wali Kelas',
            'is_wali_kelas' => true,
        ]);
        $kelas = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'wali_kelas_id' => $guru->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => '1234500020',
            'nama_lengkap' => 'Siswa Koreksi',
            'status_siswa' => 'aktif',
        ]);
        $attendance = AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => 'ganjil',
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04',
            'status' => 'A',
        ]);
        $attendance->absensiJpPikets()->create([
            'tanggal' => '2027-01-04',
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'jp_ke' => 4,
            'status' => 'B',
        ]);

        $this->actingAs($user)
            ->postJson(route('guru.presensi-harian-kelas.store'), [
                'kelas_id' => $kelas->id,
                'tanggal' => '2027-01-04',
                'presensi' => [
                    ['siswa_id' => $student->id, 'status' => 'S'],
                ],
            ])
            ->assertOk();

        $this->assertDatabaseHas('absensi_harian_kelas', [
            'id' => $attendance->id,
            'status' => 'S',
            'updated_by' => $user->id,
        ]);
        $this->assertDatabaseHas('absensi_jp_pikets', [
            'absensi_harian_kelas_id' => $attendance->id,
            'siswa_id' => $student->id,
            'jp_ke' => 4,
        ]);
    }
}
