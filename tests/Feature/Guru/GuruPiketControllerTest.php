<?php

namespace Tests\Feature\Guru;

use App\Models\AbsensiHarianKelas;
use App\Models\AbsensiJpPiket;
use App\Models\Guru;
use App\Models\GuruPiketSchedule;
use App\Models\GuruTidakHadirPiket;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruBk;
use App\Models\Siswa;
use App\Models\SuratIzinPiket;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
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
            'nomor_surat' => 'SIM/20270104/001',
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

        $this->actingAs($teacher)
            ->post(route('guru-piket.surat-izin.store'), [
                'nomor_surat' => 'NOMOR-CLIENT',
                'jenis' => 'masuk',
                'tanggal' => '2027-01-04',
                'jam' => '07:20',
                'siswa_id' => $student->id,
                'kelas_id' => $kelas->id,
                'menit_terlambat' => 20,
                'alasan' => 'Terlambat.',
                'guru_piket_id' => $guru->id,
                'guru_bk_id' => $guruBkUser->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('surat_izin_pikets', [
            'nomor_surat' => 'SIM/20270104/002',
            'siswa_id' => $student->id,
        ]);

        $this->actingAs($teacher)
            ->post(route('guru-piket.surat-izin.store'), [
                'jenis' => 'keluar',
                'tanggal' => '2027-01-04',
                'jam' => '12:00',
                'siswa_id' => $student->id,
                'kelas_id' => $kelas->id,
                'alasan' => 'Keperluan keluarga.',
                'guru_piket_id' => $guru->id,
                'guru_bk_id' => $guruBkUser->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('surat_izin_pikets', [
            'nomor_surat' => 'SIK/20270104/001',
            'jenis' => 'keluar',
            'siswa_id' => $student->id,
        ]);
    }

    public function test_guru_piket_index_always_uses_today_and_supplies_class_scoped_students(): void
    {
        [$teacher, , $term, $kelas, $student] = $this->createPiketContext();
        $otherClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $otherStudent = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $otherClass->id,
            'nisn' => '1234567891',
            'nama_lengkap' => 'Siswa Kelas Dua',
            'status_siswa' => 'aktif',
        ]);
        $this->withoutVite();

        $this->actingAs($teacher)
            ->get(route('guru-piket.index', [
                'tanggal' => '2027-01-08',
                'kelas_id' => $otherClass->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tanggal', '2027-01-04')
                ->has('siswasByKelas.'.$kelas->id, 1)
                ->where('siswasByKelas.'.$kelas->id.'.0.id', $student->id)
                ->has('siswasByKelas.'.$otherClass->id, 1)
                ->where('siswasByKelas.'.$otherClass->id.'.0.id', $otherStudent->id));
    }

    public function test_guru_piket_index_returns_all_todays_surat_types_and_classes(): void
    {
        [$teacher, $guru, $term, $kelas, $student] = $this->createPiketContext();
        $otherClass = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $otherStudent = Siswa::query()->create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $otherClass->id,
            'nisn' => '1234567892',
            'nama_lengkap' => 'Siswa Kelas Dua',
            'status_siswa' => 'aktif',
        ]);
        $guruBk = User::factory()->create(['role' => 'guru']);
        $masuk = SuratIzinPiket::query()->create([
            'jenis' => 'masuk',
            'tanggal' => '2027-01-04',
            'jam' => '07:15',
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'alasan' => 'Terlambat.',
            'guru_piket_id' => $guru->id,
            'guru_bk_id' => $guruBk->id,
        ]);
        $keluar = SuratIzinPiket::query()->create([
            'jenis' => 'keluar',
            'tanggal' => '2027-01-04',
            'jam' => '12:00',
            'siswa_id' => $otherStudent->id,
            'kelas_id' => $otherClass->id,
            'alasan' => 'Keperluan keluarga.',
            'guru_piket_id' => $guru->id,
            'guru_bk_id' => $guruBk->id,
        ]);
        $this->withoutVite();

        $this->actingAs($teacher)
            ->get(route('guru-piket.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('suratIzin', 2)
                ->where('suratIzin.0.id', $keluar->id)
                ->where('suratIzin.0.jenis', 'keluar')
                ->where('suratIzin.0.kelas_id', $otherClass->id)
                ->where('suratIzin.1.id', $masuk->id)
                ->where('suratIzin.1.jenis', 'masuk')
                ->where('suratIzin.1.kelas_id', $kelas->id));
    }

    public function test_admin_cannot_change_guru_piket_records_for_another_date(): void
    {
        [, , , $kelas, $student] = $this->createPiketContext();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('guru-piket.absensi.store'), [
                'tanggal' => '2027-01-03',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'status' => 'S',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('absensi_harian_kelas', 0);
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
            ->assertJsonPath('jadwals.0.periods.0.jp_ke', 5)
            ->assertJsonPath('jadwals.0.periods.0.mapel_id', $mapel->id)
            ->assertJsonPath('jadwals.0.periods.0.mapel', 'Matematika')
            ->assertJsonPath('jadwals.0.periods.1.jp_ke', 6);
    }

    public function test_teacher_absence_report_saves_subject_from_selected_schedule(): void
    {
        [$piketUser, , $term, $kelas] = $this->createPiketContext();
        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'nip' => '19870005',
            'nama_lengkap' => 'Guru Jadwal',
        ]);
        $mapel = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT-002',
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
            ->post(route('guru-piket.guru-tidak-hadir.store'), [
                'tanggal' => '2027-01-04',
                'guru_id' => $guru->id,
                'kelas_id' => $kelas->id,
                'jp_ke' => [5, 6],
                'rincian_tugas' => 'Latihan mandiri',
                'alasan' => 'Sakit',
            ])
            ->assertRedirect(route('guru-piket.index', [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
            ]));

        $this->assertDatabaseHas('guru_tidak_hadir_pikets', [
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_ke' => '5, 6',
        ]);
    }

    public function test_schedule_endpoint_falls_back_to_teaching_assignment_subject(): void
    {
        [$piketUser, , $term, $kelas] = $this->createPiketContext();
        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::query()->create([
            'user_id' => $teacher->id,
            'nip' => '19870007',
            'nama_lengkap' => 'Guru Jadwal',
        ]);
        $mapel = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT-003',
            'nama_mapel' => 'Matematika',
        ]);
        $assignment = TugasMengajar::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 2,
        ]);
        Jadwal::query()->create([
            'tahun_ajaran_id' => $term->id,
            'kelas_id' => $kelas->id,
            'tugas_mengajar_id' => $assignment->id,
            'mapel_id' => null,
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
            ->assertJsonPath('jadwals.0.periods.0.mapel_id', $mapel->id)
            ->assertJsonPath('jadwals.0.periods.0.mapel', 'Matematika');
    }

    public function test_admin_can_update_weekly_schedules_without_replacing_daily_overrides(): void
    {
        [$teacher, $guru] = $this->createPiketContext();
        $teacher->update(['role' => 'waka_kesiswaan']);
        GuruPiketSchedule::query()->create([
            'tanggal' => '2027-01-11',
            'guru_id' => $guru->id,
            'keterangan' => 'Tukar piket',
            'is_rutin' => 0,
        ]);

        $this->actingAs($teacher)
            ->from(route('guru-piket.index'))
            ->post(route('guru-piket.schedules.weekly.update'), [
                'hari' => 'senin',
                'guru_id' => $guru->id,
                'action' => 'add',
            ])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('guru-piket.index'))
            ->post(route('guru-piket.schedules.weekly.update'), [
                'hari' => 'senin',
                'guru_id' => $guru->id,
                'action' => 'add',
            ])
            ->assertRedirect(route('guru-piket.index'));

        $this->assertDatabaseHas('guru_piket_schedules', [
            'tanggal' => '2027-01-18',
            'guru_id' => $guru->id,
            'is_rutin' => true,
        ]);
        $this->assertDatabaseHas('guru_piket_schedules', [
            'tanggal' => '2027-01-11 00:00:00',
            'guru_id' => $guru->id,
            'keterangan' => 'Tukar piket',
            'is_rutin' => 0,
        ]);
    }

    public function test_waka_kurikulum_can_manage_weekly_schedules_but_not_daily_input(): void
    {
        [$teacher, $guru, , $kelas, $student] = $this->createPiketContext();
        $wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum']);

        $this->actingAs($wakaKurikulum)
            ->from(route('guru-piket.index'))
            ->post(route('guru-piket.schedules.weekly.update'), [
                'hari' => 'senin',
                'guru_id' => $guru->id,
                'action' => 'add',
            ])
            ->assertRedirect(route('guru-piket.index'));

        $this->assertDatabaseHas('guru_piket_schedules', [
            'tanggal' => '2027-01-18',
            'guru_id' => $guru->id,
            'is_rutin' => true,
        ]);

        $this->actingAs($wakaKurikulum)
            ->from(route('guru-piket.index'))
            ->post(route('guru-piket.schedules.weekly.update'), [
                'hari' => 'senin',
                'guru_id' => $guru->id,
                'action' => 'remove',
            ])
            ->assertRedirect(route('guru-piket.index'));

        $this->assertDatabaseMissing('guru_piket_schedules', [
            'tanggal' => '2027-01-18',
            'guru_id' => $guru->id,
            'is_rutin' => true,
        ]);

        $this->actingAs($wakaKurikulum)
            ->post(route('guru-piket.absensi.store'), [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
                'siswa_id' => $student->id,
                'status' => 'A',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('absensi_harian_kelas', 0);
    }

    public function test_waka_kurikulum_can_view_guru_piket_and_daily_recap_in_read_only_mode(): void
    {
        $this->createPiketContext();
        $wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum']);
        $this->withoutVite();

        $this->actingAs($wakaKurikulum)
            ->get(route('guru-piket.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageSchedules', true)
                ->where('canManagePiketActions', false)
                ->where('roleCapabilities.can_access_guru_piket', true)
                ->where('roleCapabilities.can_view_rekap_kehadiran', true));

        $this->actingAs($wakaKurikulum)
            ->get(route('rekap-kehadiran.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('roleCapabilities.can_view_rekap_kehadiran', true)
                ->where('canDownloadPng', false));
    }

    public function test_deleting_attendance_also_removes_its_jp_details(): void
    {
        [$teacher, , $term, $kelas, $student] = $this->createPiketContext();
        $attendance = AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-04',
            'status' => 'H',
        ]);
        $detail = $attendance->absensiJpPikets()->create([
            'tanggal' => '2027-01-04',
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'jp_ke' => 5,
            'status' => 'B',
        ]);

        $this->actingAs($teacher)
            ->delete(route('guru-piket.absensi.destroy', $attendance))
            ->assertRedirect(route('guru-piket.index', [
                'tanggal' => '2027-01-04',
                'kelas_id' => $kelas->id,
            ]));

        $this->assertDatabaseMissing('absensi_harian_kelas', ['id' => $attendance->id]);
        $this->assertDatabaseMissing('absensi_jp_pikets', ['id' => $detail->id]);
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
            ->assertForbidden();

        $this->assertDatabaseCount('absensi_harian_kelas', 0);
    }

    public function test_unassigned_teacher_cannot_access_guru_piket_and_daily_recap(): void
    {
        [$piketUser] = $this->createPiketContext();
        $this->withoutVite();

        $this->actingAs($piketUser)
            ->get(route('guru-piket.index'))
            ->assertOk();

        $this->actingAs($piketUser)
            ->get(route('rekap-kehadiran.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canDownloadPng', true));

        $piketUser->update(['role' => 'kepala_sekolah']);

        $this->actingAs($piketUser)
            ->get(route('guru-piket.index'))
            ->assertOk();

        $nonPiketUser = User::factory()->create(['role' => 'guru']);
        Guru::query()->create([
            'user_id' => $nonPiketUser->id,
            'nip' => '19870008',
            'nama_lengkap' => 'Guru Tidak Piket',
        ]);

        $this->actingAs($nonPiketUser)
            ->get(route('guru-piket.index'))
            ->assertForbidden();

        $this->actingAs($nonPiketUser)
            ->get(route('rekap-kehadiran.index'))
            ->assertForbidden();

        $unassignedWaka = User::factory()->create(['role' => 'waka_kesiswaan']);

        $this->actingAs($unassignedWaka)
            ->get(route('guru-piket.index'))
            ->assertForbidden();

        $this->actingAs($unassignedWaka)
            ->get(route('rekap-kehadiran.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canDownloadPng', false));

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('guru-piket.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('rekap-kehadiran.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canDownloadPng', true));
    }

    public function test_sunday_schedule_grants_read_only_module_access_but_not_edit_access(): void
    {
        [$piketUser, $piketGuru] = $this->createPiketContext();
        GuruPiketSchedule::query()->create([
            'tanggal' => '2027-01-10',
            'guru_id' => $piketGuru->id,
        ]);
        $this->travelTo('2027-01-10 08:00:00');

        $this->actingAs($piketUser)
            ->get(route('guru-piket.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManagePiketActions', false));
    }

    public function test_teacher_with_active_term_schedule_can_view_off_day_read_only_and_all_mutations_return_403(): void
    {
        [$teacher, $guru, $term, $kelas, $student] = $this->createPiketContext();
        $this->travelTo('2027-01-08 08:00:00');

        $attendance = AbsensiHarianKelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'tanggal' => '2027-01-08',
            'status' => 'A',
        ]);
        $surat = SuratIzinPiket::query()->create([
            'jenis' => 'keluar',
            'tanggal' => '2027-01-08',
            'jam' => '12:00',
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'alasan' => 'Keperluan keluarga.',
            'guru_piket_id' => $guru->id,
            'guru_bk_id' => $teacher->id,
        ]);
        $report = GuruTidakHadirPiket::query()->create([
            'tanggal' => '2027-01-08',
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'jp_ke' => '1',
            'alasan' => 'Sakit',
            'guru_piket_id' => $guru->id,
        ]);

        $this->actingAs($teacher)
            ->get(route('guru-piket.index', ['tanggal' => '2027-01-08']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManagePiketActions', false)
                ->where('canManageSelectedClass', false)
                ->has('kelasOptions', 1));

        $this->post(route('guru-piket.absensi.store'), [
            'tanggal' => '2027-01-08',
            'kelas_id' => $kelas->id,
            'siswa_id' => $student->id,
            'status' => 'S',
        ])->assertForbidden();

        $this->post(route('guru-piket.surat-izin.store'), [
            'jenis' => 'keluar',
            'tanggal' => '2027-01-08',
            'jam' => '12:00',
            'siswa_id' => $student->id,
            'kelas_id' => $kelas->id,
            'alasan' => 'Izin keluar.',
            'guru_piket_id' => $guru->id,
            'guru_bk_id' => $teacher->id,
        ])->assertForbidden();

        $this->put(route('guru-piket.surat-izin.update', $surat), [])
            ->assertForbidden();
        $this->delete(route('guru-piket.surat-izin.destroy', $surat))
            ->assertForbidden();

        $this->post(route('guru-piket.guru-tidak-hadir.store'), [
            'tanggal' => '2027-01-08',
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'jp_ke' => [1],
            'alasan' => 'Izin',
        ])->assertForbidden();

        $this->put(route('guru-piket.guru-tidak-hadir.update', $report), [])
            ->assertForbidden();
        $this->delete(route('guru-piket.guru-tidak-hadir.destroy', $report))
            ->assertForbidden();
        $this->delete(route('guru-piket.absensi.destroy', $attendance))
            ->assertForbidden();

        $this->assertDatabaseCount('absensi_harian_kelas', 1);
        $this->assertDatabaseHas('absensi_harian_kelas', [
            'id' => $attendance->id,
            'status' => 'A',
        ]);
        $this->assertDatabaseCount('surat_izin_pikets', 1);
        $this->assertDatabaseHas('surat_izin_pikets', [
            'id' => $surat->id,
            'alasan' => 'Keperluan keluarga.',
        ]);
        $this->assertDatabaseCount('guru_tidak_hadir_pikets', 1);
        $this->assertDatabaseHas('guru_tidak_hadir_pikets', [
            'id' => $report->id,
            'alasan' => 'Sakit',
        ]);
    }

    /**
     * @return array{User, Guru, TahunAjaran, Kelas, Siswa}
     */
    private function createPiketContext(): array
    {
        $this->travelTo('2027-01-04 08:00:00');

        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'genap',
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
