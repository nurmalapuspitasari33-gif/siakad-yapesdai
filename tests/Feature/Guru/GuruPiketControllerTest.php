<?php

namespace Tests\Feature\Guru;

use App\Models\AbsensiHarianKelas;
use App\Models\AbsensiJpPiket;
use App\Models\Guru;
use App\Models\GuruPiketSchedule;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruBk;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruPiketControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_bolos_keeps_existing_sick_status_and_saves_selected_period_details(): void
    {
        [$teacher, $guru, $term, $kelas, $student] = $this->createPiketContext();
        AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04',
            'status' => 'S',
        ]);

        $this->actingAs($teacher)
            ->post(route('guru-piket.absensi.store'), [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'status' => 'B',
                'jp_ke' => [5, 6],
                'catatan' => 'Tidak ditemukan di kelas.',
            ])
            ->assertRedirect(route('guru-piket.index', [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
            ]));

        $this->assertDatabaseHas('absensi_harian_kelas', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04 00:00:00',
            'status' => 'S',
            'catatan_piket' => 'Bolos JP 5, 6',
            'updated_by' => $teacher->id,
        ]);
        $this->assertDatabaseCount('absensi_jp_pikets', 2);
        $this->assertDatabaseHas('absensi_jp_pikets', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04 00:00:00',
            'jp_ke' => 5,
            'status' => 'B',
            'updated_by' => $teacher->id,
        ]);
        $this->assertSame(
            AbsensiHarianKelas::query()->where('siswa_id', $student->id)->firstOrFail()->id,
            AbsensiJpPiket::query()->where('siswa_id', $student->id)->firstOrFail()->absensi_harian_kelas_id,
        );
    }

    public function test_terlambat_requires_minutes_and_saves_the_lateness_status(): void
    {
        [$teacher, , , $kelas, $student] = $this->createPiketContext();

        $this->actingAs($teacher)
            ->from(route('guru-piket.index'))
            ->post(route('guru-piket.absensi.store'), [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'status' => 'T',
            ])
            ->assertRedirect(route('guru-piket.index'))
            ->assertSessionHasErrors([
                'menit_terlambat' => 'Menit terlambat wajib diisi untuk status terlambat.',
            ]);

        $this->assertDatabaseCount('absensi_harian_kelas', 0);

        $this->actingAs($teacher)
            ->post(route('guru-piket.absensi.store'), [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'status' => 'T',
                'menit_terlambat' => 18,
            ])
            ->assertRedirect(route('guru-piket.index', [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
            ]));

        $this->assertDatabaseHas('absensi_harian_kelas', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04 00:00:00',
            'status' => 'T',
            'menit_terlambat' => 18,
            'updated_by' => $teacher->id,
        ]);
    }

    public function test_surat_izin_masuk_synchronizes_lateness_to_daily_attendance(): void
    {
        [$teacher, $guru, $term, $kelas, $student] = $this->createPiketContext();
        $guruBkUser = User::factory()->create(['role' => 'guru']);
        $guruBk = Guru::query()->create([
            'user_id' => $guruBkUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru BK',
        ]);
        PenugasanGuruBk::query()->create([
            'user_id' => $guruBkUser->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $term->id,
        ]);

        $this->actingAs($teacher)
            ->post(route('guru-piket.surat-izin.store'), [
                'nomor_surat' => 'IZ-01',
                'jenis' => 'masuk',
                'tanggal' => '2027-01-04',
                'jam' => '07:15',
                'siswa_id' => $student->id,
                'kelas_id' => $kelas->id,
                'menit_terlambat' => 15,
                'alasan' => 'Keperluan keluarga.',
                'guru_piket_id' => $guru->id,
                'guru_bk_id' => $guruBkUser->id,
            ])
            ->assertRedirect(route('guru-piket.index', [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
            ]));

        $this->assertDatabaseHas('surat_izin_pikets', [
            'nomor_surat' => 'IZ-01',
            'siswa_id' => $student->id,
            'guru_piket_id' => $guru->id,
            'guru_bk_id' => $guruBkUser->id,
        ]);
        $this->assertDatabaseHas('absensi_harian_kelas', [
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04 00:00:00',
            'status' => 'T',
            'menit_terlambat' => 15,
            'updated_by' => $teacher->id,
        ]);
    }

    public function test_schedule_endpoint_returns_periods_for_the_selected_teachers_day(): void
    {
        [$piketUser, , $term, $kelas] = $this->createPiketContext();
        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'nip' => '19870003',
            'nama_lengkap' => 'Guru Jadwal',
        ]);
        $mapel = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        Jadwal::query()->create([
            'tahun_ajaran_id' => $term->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:20',
            'jumlah_jp' => 2,
        ]);

        $this->actingAs($piketUser)
            ->getJson(route('guru-piket.guru-tidak-hadir.jadwal', [
                'guru_id' => $guru->id,
                'tanggal' => '2027-01-04',
            ]))
            ->assertOk()
            ->assertJsonPath('jadwals.0.kelas_id', $kelas->id)
            ->assertJsonPath('jadwals.0.periods.0', 5)
            ->assertJsonPath('jadwals.0.periods.1', 6);
    }

    public function test_unassigned_teacher_cannot_change_attendance_for_another_class(): void
    {
        [, , , $kelas, $student] = $this->createPiketContext();
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        Guru::query()->create([
            'user_id' => $otherTeacher->id,
            'nip' => '19870004',
            'nama_lengkap' => 'Guru Lain',
        ]);

        $this->actingAs($otherTeacher)
            ->post(route('guru-piket.absensi.store'), [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'status' => 'A',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('absensi_harian_kelas', 0);
    }

    /**
     * @return array{User, Guru, TahunAjaran, Kelas, Siswa}
     */
    private function createPiketContext(): array
    {
        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Piket',
        ]);
        GuruPiketSchedule::query()->create([
            'tanggal' => '2027-01-04',
            'guru_id' => $guru->id,
        ]);
        $student = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $kelas->id,
            'nisn' => '1234567890',
            'nama_lengkap' => 'Siswa Uji',
            'status_siswa' => 'aktif',
        ]);

        return [$teacher, $guru, $term, $kelas, $student];
    }
}
