<?php

namespace Tests\Feature\Guru;

use App\Models\AbsensiHarianKelas;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_wali_class_sees_piket_entries_under_the_active_semester_and_can_correct_them(): void
    {
        $inactiveTerm = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => false,
        ]);
        $activeTerm = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'genap',
            'is_aktif' => true,
        ]);
        $waliUser = User::factory()->create(['role' => 'waka_kesiswaan']);
        $waliGuru = Guru::query()->create([
            'user_id' => $waliUser->id,
            'nip' => '19870021',
            'nama_lengkap' => 'Wali Kelas Aktif',
            'is_wali_kelas' => true,
        ]);
        $kelas = Kelas::query()->create([
            'tahun_ajaran_id' => $inactiveTerm->id,
            'wali_kelas_id' => $waliGuru->id,
            'nama_kelas' => 'X IPA 4',
            'tingkat' => 10,
        ]);
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => '1234500021',
            'nama_lengkap' => 'Siswa Piket',
            'status_siswa' => 'aktif',
        ]);
        $piketUser = User::factory()->create(['role' => 'guru']);
        $piketGuru = Guru::query()->create([
            'user_id' => $piketUser->id,
            'nip' => '19870022',
            'nama_lengkap' => 'Petugas Piket',
        ]);
        $attendance = AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $activeTerm->id,
            'semester' => 'genap',
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04',
            'status' => 'H',
            'catatan_piket' => 'Bolos JP 5, 6',
            'updated_by' => $piketUser->id,
            'dicatat_oleh' => $piketGuru->id,
        ]);
        $attendance->absensiJpPikets()->createMany([
            [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'jp_ke' => 5,
                'status' => 'B',
            ],
            [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'jp_ke' => 6,
                'status' => 'B',
            ],
        ]);
        $this->withoutVite();

        $this->actingAs($waliUser)
            ->get(route('guru.presensi-harian-kelas.index', [
                'kelas_id' => $kelas->id,
                'tanggal' => '2027-01-04',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tahunAjaran.semester', 'genap')
                ->where("presensi.{$student->id}.status", 'H')
                ->where("presensi.{$student->id}.catatan_piket", 'Bolos JP 5, 6')
                ->where("presensi.{$student->id}.jp_bolos.0", 5)
                ->where("presensi.{$student->id}.jp_bolos.1", 6)
                ->where("presensi.{$student->id}.sumber", 'Input Piket')
                ->where("presensi.{$student->id}.updated_by", $piketUser->name));

        $this->actingAs($waliUser)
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
            'updated_by' => $waliUser->id,
        ]);
        $this->assertDatabaseHas('absensi_jp_pikets', [
            'absensi_harian_kelas_id' => $attendance->id,
            'jp_ke' => 5,
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.presensi-harian-kelas.index', [
                'kelas_id' => $kelas->id,
                'tanggal' => '2027-01-04',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where("presensi.{$student->id}.status", 'S')
                ->where("presensi.{$student->id}.sumber", 'Koreksi Wali Kelas')
                ->where("presensi.{$student->id}.updated_by", $waliUser->name));
    }
}
