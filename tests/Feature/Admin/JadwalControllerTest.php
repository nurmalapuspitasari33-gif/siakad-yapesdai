<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JadwalControllerTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('sessionTimingAcrossBreaks')]
    public function test_schedule_extends_the_end_time_when_a_session_crosses_a_break(
        int $jamKeMulai,
        string $jamMulai,
        int $jumlahJp,
        string $jamSelesai,
        int $jpTarget,
    ): void {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, $jpTarget);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'jumlah_jp' => $jumlahJp,
                'hari' => 'senin',
                'jam_ke_mulai' => $jamKeMulai,
            ])
            ->assertRedirect(route('admin.jadwal.index', absolute: false));

        $this->assertDatabaseHas('jadwals', [
            'tugas_mengajar_id' => $tugasMengajar->id,
            'jumlah_jp' => $jumlahJp,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
        ]);
    }

    public function test_admin_can_create_a_schedule_from_a_pesantren_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru] = $this->createScheduleData();
        $subject = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
        ]);
        $assignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 2,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('pesantrenAssignmentOptions', 1)
                ->where('pesantrenAssignmentOptions.0.mata_pelajaran.nama_mapel', 'BTQ'));

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'penugasan_guru_pesantren_id' => $assignment->id,
                'jumlah_jp' => 2,
                'hari' => 'senin',
                'jam_ke_mulai' => 4,
            ])
            ->assertRedirect(route('admin.jadwal.index', absolute: false));

        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $assignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $subject->id,
            'guru_id' => $guru->id,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:40',
        ]);
    }

    public function test_schedule_rejects_multiple_assignment_types(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 2);
        $pesantrenSubject = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
        ]);
        $pesantrenAssignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 2,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'penugasan_guru_pesantren_id' => $pesantrenAssignment->id,
                'jumlah_jp' => 1,
                'hari' => 'senin',
                'jam_ke_mulai' => 1,
            ])
            ->assertSessionHasErrors([
                'tugas_mengajar_id' => 'Pilih satu jenis penugasan saja.',
                'penugasan_guru_pesantren_id' => 'Pilih satu jenis penugasan saja.',
            ]);

        $this->assertDatabaseCount('jadwals', 0);
    }

    public static function sessionTimingAcrossBreaks(): array
    {
        return [
            'crosses the first break' => [4, '09:00', 2, '10:40', 4],
            'crosses both breaks' => [1, '07:00', 8, '13:10', 8],
        ];
    }

    public function test_friday_schedule_cannot_extend_beyond_the_fifth_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'jumlah_jp' => 2,
                'hari' => 'jumat',
                'jam_ke_mulai' => 5,
            ])
            ->assertSessionHasErrors([
                'jumlah_jp' => 'Jadwal hari Jumat hanya dapat berlangsung sampai jam ke-5.',
            ]);

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_genap_schedule_options_reuse_the_ganjil_class_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru, $mapel] = $this->createScheduleData();
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'kelas_id' => $kelasGanjil->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tahunAjaranAktif.semester', 'genap')
                ->where('kelasOptions.0.id', $kelasGanjil->id)
                ->where('tugasMengajarOptions.0.kelas.id', $kelasGanjil->id));
    }

    public function test_assistant_kurikulum_cannot_publish_a_schedule(): void
    {
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $guru->update(['jabatan_kurikulum' => 'asisten_waka_kurikulum']);
        $jadwal = Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 1,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
            'status' => 'draft',
        ]);

        $this->actingAs($guru->user)
            ->patch(route('admin.jadwal.publish', $tahunAjaran))
            ->assertForbidden();

        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'status' => 'draft',
        ]);
    }

    public function test_non_friday_schedule_cannot_extend_beyond_the_ninth_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'jumlah_jp' => 2,
                'hari' => 'senin',
                'jam_ke_mulai' => 9,
            ])
            ->assertSessionHasErrors([
                'jumlah_jp' => 'Jadwal tidak dapat berlangsung melewati jam ke-9.',
            ]);

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_friday_cannot_select_a_period_after_the_fifth_period(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'jumlah_jp' => 1,
                'hari' => 'jumat',
                'jam_ke_mulai' => 6,
            ])
            ->assertSessionHasErrors([
                'jam_ke_mulai' => 'Jam ke- tidak tersedia pada hari yang dipilih.',
            ]);

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_new_schedules_are_limited_to_monday_through_saturday(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'jumlah_jp' => 1,
                'hari' => 'minggu',
                'jam_ke_mulai' => 1,
            ])
            ->assertSessionHasErrors([
                'hari' => 'Hari yang dipilih tidak valid.',
            ]);

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_existing_sunday_schedule_can_still_be_edited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $jadwal = $this->createJadwal($tahunAjaran, $kelas, $guru, $mapel, '07:00', '07:40');
        $jadwal->update(['hari' => 'minggu']);
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->put(route('admin.jadwal.update', $jadwal->id), [
                'tugas_mengajar_id' => $tugasMengajar->id,
                'jumlah_jp' => 1,
                'ruang' => '',
                'hari' => 'minggu',
                'jam_ke_mulai' => 1,
            ])
            ->assertRedirect(route('admin.jadwal.index', absolute: false));

        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwal->id,
            'hari' => 'minggu',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
            'tugas_mengajar_id' => $tugasMengajar->id,
        ]);
    }

    public function test_admin_generates_schedules_without_teacher_or_class_conflicts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $guruLainUser = User::factory()->create(['role' => 'guru']);
        $guruLain = Guru::create([
            'user_id' => $guruLainUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Bahasa',
        ]);
        $mapelLain = MataPelajaran::create([
            'kode_mapel' => 'BIN-001',
            'nama_mapel' => 'Bahasa Indonesia',
        ]);
        $tugasMengajar = [
            $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 3),
            $this->createTugasMengajar($tahunAjaran, $kelasLain, $guru, $mapel, 3),
            $this->createTugasMengajar($tahunAjaran, $kelas, $guruLain, $mapelLain, 3),
        ];

        $this->actingAs($admin)
            ->post(route('admin.jadwal.generate'))
            ->assertRedirect(route('admin.jadwal.index', absolute: false))
            ->assertSessionHas('success', 'Jadwal otomatis berhasil dibuat: 9 JP dalam 3 sesi.');

        $jadwals = Jadwal::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->get();

        $this->assertCount(3, $jadwals);
        $this->assertSame(9, (int) $jadwals->sum('jumlah_jp'));

        foreach ($tugasMengajar as $tugas) {
            $this->assertSame(
                $tugas->jp_per_minggu,
                (int) $jadwals->where('tugas_mengajar_id', $tugas->id)->sum('jumlah_jp'),
            );
        }

        foreach ($jadwals as $index => $jadwal) {
            foreach ($jadwals->slice($index + 1) as $otherJadwal) {
                if ($jadwal->hari !== $otherJadwal->hari) {
                    continue;
                }

                $overlaps = $jadwal->jam_mulai < $otherJadwal->jam_selesai
                    && $jadwal->jam_selesai > $otherJadwal->jam_mulai;

                $sharesTeacherOrClass = $jadwal->guru_id === $otherJadwal->guru_id
                    || $jadwal->kelas_id === $otherJadwal->kelas_id;

                $this->assertFalse($overlaps && $sharesTeacherOrClass);
            }
        }
    }

    public function test_schedule_generator_includes_pesantren_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru] = $this->createScheduleData();
        $subject = MapelPesantren::create([
            'nama_mapel' => 'Nahwu',
            'kode_mapel' => 'NAHWU',
        ]);
        $assignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 4,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.generate'))
            ->assertRedirect(route('admin.jadwal.index', absolute: false))
            ->assertSessionHas('success', 'Jadwal otomatis berhasil dibuat: 4 JP dalam 2 sesi.');

        $this->assertDatabaseCount('jadwals', 2);
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $assignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $subject->id,
            'guru_id' => $guru->id,
        ]);
        $this->assertSame(
            4,
            (int) Jadwal::query()->where('penugasan_guru_pesantren_id', $assignment->id)->sum('jumlah_jp'),
        );
    }

    public function test_generator_does_not_replace_an_existing_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $this->createJadwal($tahunAjaran, $kelas, $guru, $mapel, '08:00', '09:00');
        $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 3);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.generate'))
            ->assertSessionHas('error', 'Jadwal pada tahun ajaran dan semester terpilih sudah berisi data. Generator hanya berjalan pada jadwal yang masih kosong; data lama tidak diubah.');

        $this->assertDatabaseCount('jadwals', 1);
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);
    }

    public function test_inactive_semester_schedule_is_draft_until_published_and_activated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru, $mapel] = $this->createScheduleData();
        $jadwalGanjil = $this->createJadwal(
            $tahunAjaranGanjil,
            $kelasGanjil,
            $guru,
            $mapel,
            '08:00',
            '08:40',
        );
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $kelasGenap = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'nama_kelas' => $kelasGanjil->nama_kelas,
            'tingkat' => $kelasGanjil->tingkat,
        ]);
        $this->createTugasMengajar($tahunAjaranGenap, $kelasGenap, $guru, $mapel, 2);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.generate'), [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ])
            ->assertRedirect(route('admin.jadwal.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false));

        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'status' => 'draft',
        ]);
        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwalGanjil->id,
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'semester' => 'ganjil',
            'status' => 'published',
        ]);
        $this->assertSame(
            0,
            Jadwal::query()->publishedForSemester($tahunAjaranGenap->id, 'genap')->count(),
        );

        $this->actingAs($admin)
            ->patch(route('admin.jadwal.publish', $tahunAjaranGenap))
            ->assertRedirect(route('admin.jadwal.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false));

        $this->assertDatabaseHas('tahun_ajarans', [
            'id' => $tahunAjaranGenap->id,
            'is_aktif' => true,
        ]);
        $this->assertSame(
            $tahunAjaranGenap->id,
            (int) TahunAjaran::query()->where('is_aktif', true)->value('id'),
        );
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'status' => 'published',
        ]);
        $this->assertSame(
            1,
            Jadwal::query()->publishedForSemester($tahunAjaranGenap->id, 'genap')->count(),
        );
        $this->assertDatabaseHas('jadwals', [
            'id' => $jadwalGanjil->id,
            'status' => 'published',
        ]);
    }

    public function test_generator_saves_nothing_when_weekly_targets_exceed_available_periods(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 51);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.generate'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('jadwals', 0);
    }

    public function test_admin_schedules_from_a_teaching_assignment_and_conflicts_or_weekly_overages_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $this->createJadwal($tahunAjaran, $kelas, $guru, $mapel, '08:00', '09:00');
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Jadwal/Index')
                ->has('jadwals.data', 1)
                ->has('tugasMengajarOptions', 1)
                ->has('jamKeOptions', 9)
                ->where('jamKeOptions', [
                    ['jam_ke' => 1, 'jam_mulai' => '07:00'],
                    ['jam_ke' => 2, 'jam_mulai' => '07:40'],
                    ['jam_ke' => 3, 'jam_mulai' => '08:20'],
                    ['jam_ke' => 4, 'jam_mulai' => '09:00'],
                    ['jam_ke' => 5, 'jam_mulai' => '10:00'],
                    ['jam_ke' => 6, 'jam_mulai' => '10:40'],
                    ['jam_ke' => 7, 'jam_mulai' => '11:20'],
                    ['jam_ke' => 8, 'jam_mulai' => '12:30'],
                    ['jam_ke' => 9, 'jam_mulai' => '13:10'],
                ])
                ->where('canGenerateSchedule', false)
                ->where('hasExistingSchedules', true));

        $baseInput = [
            'tugas_mengajar_id' => $tugasMengajar->id,
            'jumlah_jp' => 1,
            'hari' => 'senin',
        ];

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                ...$baseInput,
                'jam_ke_mulai' => 4,
            ])
            ->assertRedirect(route('admin.jadwal.index', absolute: false));

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                ...$baseInput,
                'jam_ke_mulai' => 3,
            ])
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseHas('jadwals', [
            'tugas_mengajar_id' => $tugasMengajar->id,
            'jumlah_jp' => 1,
            'jam_mulai' => '09:00',
            'jam_selesai' => '09:40',
        ]);

        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $tugasKelasLain = $this->createTugasMengajar($tahunAjaran, $kelasLain, $guru, $mapel, 4);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                ...$baseInput,
                'tugas_mengajar_id' => $tugasKelasLain->id,
                'jam_ke_mulai' => 3,
            ])
            ->assertSessionHasErrors('jam_mulai');

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                ...$baseInput,
                'jumlah_jp' => 3,
                'jam_ke_mulai' => 5,
            ])
            ->assertRedirect(route('admin.jadwal.index', absolute: false));

        $this->actingAs($admin)
            ->post(route('admin.jadwal.store'), [
                ...$baseInput,
                'hari' => 'selasa',
                'jam_ke_mulai' => 1,
            ])
            ->assertSessionHasErrors('jumlah_jp');

        $this->assertDatabaseCount('jadwals', 3);
    }

    public function test_print_view_shows_all_active_schedules_and_orders_classes_and_teachers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelasNames = [
            'X TO 2',
            'XI TKR 2',
            'X AKL',
            'XI TSM',
            'X TF',
            'XI AK',
            'X TO 1',
            'XI FI',
            'X TO 3',
            'XI TKR 1',
            'X TO 4',
            'XII TKR 1',
        ];
        $classes = collect($kelasNames)
            ->map(fn (string $name): Kelas => Kelas::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'nama_kelas' => $name,
                'tingkat' => str_starts_with($name, 'XII') ? 12 : (str_starts_with($name, 'XI') ? 11 : 10),
            ]));
        $guruAAUser = User::factory()->create(['role' => 'guru']);
        $guruAA = Guru::create([
            'user_id' => $guruAAUser->id,
            'nip' => '19870011',
            'nama_lengkap' => 'Guru Berkode AA',
            'kode_guru' => 'AA',
        ]);
        $guruAUser = User::factory()->create(['role' => 'guru']);
        $guruA = Guru::create([
            'user_id' => $guruAUser->id,
            'nip' => '19870012',
            'nama_lengkap' => 'Guru Berkode A',
            'kode_guru' => 'A',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
        $periodStarts = ['07:00', '07:40', '08:20', '09:00', '10:00', '10:40', '11:20', '12:30', '13:10'];
        $periodEnds = ['07:40', '08:20', '09:00', '09:40', '10:40', '11:20', '12:00', '13:10', '13:50'];

        foreach ($classes as $index => $kelas) {
            $assignment = $this->createTugasMengajar($tahunAjaran, $kelas, $guruAA, $mapel, 1);
            if ($kelas->nama_kelas === 'XII TKR 1') {
                continue;
            }

            $periodIndex = $index % count($periodStarts);

            Jadwal::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'tugas_mengajar_id' => $assignment->id,
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'guru_id' => $guruAA->id,
                'hari' => $days[$index % count($days)],
                'jam_mulai' => $periodStarts[$periodIndex],
                'jam_selesai' => $periodEnds[$periodIndex],
                'jumlah_jp' => 1,
            ]);
        }

        Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'XII AK',
            'tingkat' => 12,
        ]);
        $this->createTugasMengajar($tahunAjaran, $classes->first(), $guruA, $mapel, 2);

        $tahunAjaranLama = TahunAjaran::create([
            'nama_tahun' => '2025/2026',
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $kelasLama = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranLama->id,
            'nama_kelas' => 'X AKL',
            'tingkat' => 10,
        ]);
        $tugasLama = $this->createTugasMengajar($tahunAjaranLama, $kelasLama, $guruAA, $mapel, 1);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaranLama->id,
            'tugas_mengajar_id' => $tugasLama->id,
            'kelas_id' => $kelasLama->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guruAA->id,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
            'jumlah_jp' => 1,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.cetak'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Jadwal/Print')
                ->where('tahunAjaran.nama_tahun', '2026/2027')
                ->where('tahunAjaran.semester', 'ganjil')
                ->has('kelas', 12)
                ->has('jadwals', 11)
                ->has('guruGroups', 2)
                ->where('kelas.0.nama_kelas', 'X AKL')
                ->where('kelas.1.nama_kelas', 'X TF')
                ->where('kelas.10.nama_kelas', 'XI TSM')
                ->where('kelas.11.nama_kelas', 'XII TKR 1')
                ->where('guruGroups.0.kode_guru', 'A')
                ->where('guruGroups.1.kode_guru', 'AA')
                ->where('guruGroups.1.totalJp', 12)
                ->where('totalJpKeseluruhan', 14));
    }

    public function test_print_view_shows_empty_data_when_no_school_year_is_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.cetak'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Jadwal/Print')
                ->where('tahunAjaran', null)
                ->has('kelas', 0)
                ->has('jadwals', 0)
                ->has('guruGroups', 0)
                ->where('totalJpKeseluruhan', 0));
    }

    public function test_print_view_keeps_pesantren_and_bk_schedules_and_recap_targets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $bkSubject] = $this->createScheduleData();
        $guru->update(['kode_guru' => 'A']);
        $pesantrenSubject = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
        ]);
        $pesantrenAssignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 2,
        ]);
        $bkSubject->update([
            'kode_mapel' => 'BK',
            'nama_mapel' => 'Bimbingan dan Konseling',
        ]);
        $bkAssignment = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $bkSubject, 3);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'penugasan_guru_pesantren_id' => $pesantrenAssignment->id,
            'kelas_id' => $kelas->id,
            'mapel_pesantren_id' => $pesantrenSubject->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '07:40',
            'jam_selesai' => '09:00',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $bkAssignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $bkSubject->id,
            'guru_id' => $guru->id,
            'jumlah_jp' => 3,
            'hari' => 'selasa',
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:00',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.cetak'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('kelas', 1)
                ->has('jadwals', 2)
                ->has('guruGroups', 1)
                ->has('guruGroups.0.subjects', 2)
                ->where('jadwals.0.mataPelajaran.nama_mapel', 'BTQ')
                ->where('jadwals.1.mataPelajaran.nama_mapel', 'Bimbingan dan Konseling')
                ->where('guruGroups.0.totalJp', 5)
                ->where('totalJpPerKelas.'.$kelas->id, 5)
                ->where('totalJpKeseluruhan', 5));
    }

    public function test_print_view_redirects_guests_to_login_and_forbids_teacher_accounts(): void
    {
        $this->get(route('admin.jadwal.cetak'))
            ->assertRedirectToRoute('login');

        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)
            ->get(route('admin.jadwal.cetak'))
            ->assertForbidden();
    }

    public function test_admin_can_download_a_schedule_template_with_eight_columns(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)
            ->get(route('admin.jadwal.template'))
            ->assertOk()
            ->assertDownload('template-jadwal-mengajar.xlsx')
            ->assertStreamed();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'template-jadwal-');
        file_put_contents($temporaryFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($temporaryFile);

            $this->assertSame([
                'Hari',
                'Kelas',
                'Kode Guru',
                'Username Website',
                'Mata Pelajaran',
                'Mulai Jam Ke',
                'Jumlah JP',
                'Ruang',
            ], $spreadsheet->getActiveSheet()->rangeToArray('A1:H1', null, true, false)[0]);
            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_schedule_import_matches_teacher_in_priority_order_uses_first_sheet_and_is_idempotent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $guru->user->update(['username' => 'guru.target']);
        $guru->update(['kode_guru' => 'GR-01']);
        $otherUser = User::factory()->create([
            'role' => 'guru',
            'username' => 'guru.other',
        ]);
        $otherGuru = Guru::create([
            'user_id' => $otherUser->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Lain',
            'kode_guru' => 'GR-02',
        ]);
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 6);
        $this->createTugasMengajar($tahunAjaran, $kelas, $otherGuru, $mapel, 4);
        $headers = [
            'Hari',
            'Kelas',
            'Kode Guru',
            'Username Website',
            'Mata Pelajaran',
            'Mulai Jam Ke',
            'Jumlah JP',
            'Ruang',
            'Nama Guru',
        ];
        $rows = [
            ['Senin', ' x ipa 1 ', 'GR-02', 'GURU.TARGET', ' matematika ', '4', '2', 'R-1', ''],
            ['Selasa', 'X IPA 1', 'GR-01', '', 'Matematika', '1', '2', 'R-2', ''],
            ['Rabu', 'X IPA 1', '', '', 'Matematika', '1', '1', 'R-3', 'Guru Matematika'],
        ];

        $this->actingAs($admin)
            ->post(route('admin.jadwal.import'), [
                'file' => $this->scheduleUpload($headers, $rows, 'xlsx', true),
            ])
            ->assertRedirectToRoute('admin.jadwal.index')
            ->assertSessionHas('importSummary', ['imported' => 3, 'skipped' => []]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.import'), [
                'file' => $this->scheduleUpload($headers, $rows),
            ])
            ->assertSessionHas('importSummary', ['imported' => 3, 'skipped' => []]);

        $this->assertDatabaseCount('jadwals', 3);
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $tugasMengajar->id,
            'hari' => 'senin',
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:40',
            'jumlah_jp' => 2,
            'ruang' => 'R-1',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jadwal.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.importSummary.imported', 3)
                ->where('flash.importSummary.skipped', []));
    }

    public function test_schedule_import_matches_a_curriculum_subject_with_a_spelling_variant(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $mapel->update([
            'kode_mapel' => 'KJ06.a',
            'nama_mapel' => 'Koding dan Kecerdasan Artificial',
        ]);
        $guru->update(['kode_guru' => 'GR-01']);
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 1);
        $file = $this->scheduleUpload([
            'Hari',
            'Kelas',
            'Kode Guru',
            'Username Website',
            'Mata Pelajaran',
            'Mulai Jam Ke',
            'Jumlah JP',
            'Ruang',
        ], [[
            'Senin',
            $kelas->nama_kelas,
            'GR-01',
            '',
            'Koding dan Kecerdasan Artifisial (KKA)',
            '1',
            '1',
            'R-1',
        ]]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.jadwal.index')
            ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);

        $this->assertDatabaseCount('mata_pelajarans', 1);
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $tugasMengajar->id,
            'mapel_id' => $mapel->id,
            'jam_mulai' => '07:00',
        ]);
    }

    public function test_schedule_import_keeps_an_inactive_semester_as_draft(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaranGanjil, $kelasGanjil, $guru, $mapel] = $this->createScheduleData();
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => $tahunAjaranGanjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $kelasGenap = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'nama_kelas' => $kelasGanjil->nama_kelas,
            'tingkat' => $kelasGanjil->tingkat,
        ]);
        $guru->update(['kode_guru' => 'GR-01']);
        $this->createTugasMengajar($tahunAjaranGenap, $kelasGenap, $guru, $mapel, 1);
        $file = $this->scheduleUpload([
            'Hari',
            'Kelas',
            'Kode Guru',
            'Username Website',
            'Mata Pelajaran',
            'Mulai Jam Ke',
            'Jumlah JP',
            'Ruang',
        ], [[
            'Senin',
            $kelasGenap->nama_kelas,
            'GR-01',
            '',
            $mapel->nama_mapel,
            '1',
            '1',
            'R-1',
        ]]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.import'), [
                'file' => $file,
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ])
            ->assertRedirect(route('admin.jadwal.index', [
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
            ], absolute: false))
            ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);

        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'status' => 'draft',
            'ruang' => 'R-1',
        ]);
    }

    public function test_schedule_import_matches_pesantren_assignments_and_is_idempotent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru] = $this->createScheduleData();
        $guru->user->update(['username' => 'guru.pesantren']);
        $guru->update(['kode_guru' => 'BTQ-1']);
        $subject = MapelPesantren::create([
            'nama_mapel' => 'BTQ',
            'kode_mapel' => 'BTQ',
        ]);
        $assignment = PenugasanGuruPesantren::create([
            'user_id' => $guru->user_id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'jp_per_minggu' => 2,
        ]);
        $file = $this->scheduleUpload([
            'Hari',
            'Kelas',
            'Kode Guru',
            'Username Website',
            'Mata Pelajaran',
            'Mulai Jam Ke',
            'Jumlah JP',
            'Ruang',
        ], [[
            'Senin',
            $kelas->nama_kelas,
            'WRONG-CODE',
            'GURU.PESANTREN',
            "Baca Tulis Al-Qur'an",
            '4',
            '2',
            'R-20',
        ]]);

        foreach (range(1, 2) as $iteration) {
            $this->actingAs($admin)
                ->post(route('admin.jadwal.import'), ['file' => $file])
                ->assertRedirectToRoute('admin.jadwal.index')
                ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);
        }

        $this->assertDatabaseCount('jadwals', 1);
        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $assignment->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $subject->id,
            'guru_id' => $guru->id,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:40',
            'ruang' => 'R-20',
        ]);
    }

    #[DataProvider('scheduleImportFileFormats')]
    public function test_schedule_import_accepts_supported_spreadsheet_formats(string $extension): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $guru->update(['kode_guru' => 'GR-01']);
        $tugasMengajar = $this->createTugasMengajar($tahunAjaran, $kelas, $guru, $mapel, 2);
        $file = $this->scheduleUpload([
            'Hari',
            'Kelas',
            'Kode Guru',
            'Username Website',
            'Mata Pelajaran',
            'Mulai Jam Ke',
            'Jumlah JP',
            'Ruang',
        ], [
            ['Senin', $kelas->nama_kelas, 'GR-01', '', $mapel->nama_mapel, '1', '1', 'R-10'],
        ], $extension);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.jadwal.index')
            ->assertSessionHas('importSummary', ['imported' => 1, 'skipped' => []]);

        $this->assertDatabaseHas('jadwals', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'tugas_mengajar_id' => $tugasMengajar->id,
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:40',
            'ruang' => 'R-10',
        ]);
    }

    public static function scheduleImportFileFormats(): array
    {
        return [
            'xlsx' => ['xlsx'],
            'legacy xls' => ['xls'],
            'csv' => ['csv'],
        ];
    }

    public function test_schedule_import_reports_conflicts_period_limits_and_weekly_target_overages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$tahunAjaran, $kelas, $guru, $mapel] = $this->createScheduleData();
        $guru->user->update(['username' => 'guru.utama']);
        $kelasLain = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $guruLainUser = User::factory()->create([
            'role' => 'guru',
            'username' => 'guru.lain',
        ]);
        $guruLain = Guru::create([
            'user_id' => $guruLainUser->id,
            'nip' => '19870003',
            'nama_lengkap' => 'Guru Lain',
            'kode_guru' => 'GR-03',
        ]);
        $this->createJadwal($tahunAjaran, $kelas, $guru, $mapel, '09:00', '10:40');
        $this->createTugasMengajar($tahunAjaran, $kelasLain, $guru, $mapel, 4);
        $this->createTugasMengajar($tahunAjaran, $kelas, $guruLain, $mapel, 4);
        $this->createTugasMengajar($tahunAjaran, $kelasLain, $guruLain, $mapel, 1);
        $file = $this->scheduleUpload([
            'Hari',
            'Kelas',
            'Kode Guru',
            'Username Website',
            'Mata Pelajaran',
            'Mulai Jam Ke',
            'Jumlah JP',
            'Ruang',
        ], [
            ['Senin', $kelasLain->nama_kelas, '', 'guru.utama', $mapel->nama_mapel, '4', '1', ''],
            ['Senin', $kelas->nama_kelas, '', 'guru.lain', $mapel->nama_mapel, '4', '1', ''],
            ['Jumat', $kelasLain->nama_kelas, 'GR-03', '', $mapel->nama_mapel, '5', '2', ''],
            ['Senin', $kelasLain->nama_kelas, 'GR-03', '', $mapel->nama_mapel, '9', '2', ''],
            ['Sabtu', $kelasLain->nama_kelas, 'GR-03', '', $mapel->nama_mapel, '1', '2', ''],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.jadwal.import'), ['file' => $file])
            ->assertRedirectToRoute('admin.jadwal.index')
            ->assertSessionHas('importSummary', [
                'imported' => 0,
                'skipped' => [
                    ['row' => 2, 'reason' => 'Jadwal bertabrakan dengan jadwal kelas atau guru pada hari dan waktu yang sama.'],
                    ['row' => 3, 'reason' => 'Jadwal bertabrakan dengan jadwal kelas atau guru pada hari dan waktu yang sama.'],
                    ['row' => 4, 'reason' => 'Jadwal hari Jumat hanya dapat berlangsung sampai jam ke-5.'],
                    ['row' => 5, 'reason' => 'Jadwal tidak dapat berlangsung melewati jam ke-9.'],
                    ['row' => 6, 'reason' => 'Jumlah JP melebihi target mingguan penugasan setelah memperhitungkan jadwal yang sudah tersimpan.'],
                ],
            ]);

        $this->assertDatabaseCount('jadwals', 1);
    }

    private function createScheduleData(): array
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $user = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $user->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Matematika',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);

        return [$tahunAjaran, $kelas, $guru, $mapel];
    }

    private function createJadwal(
        TahunAjaran $tahunAjaran,
        Kelas $kelas,
        Guru $guru,
        MataPelajaran $mapel,
        string $jamMulai,
        string $jamSelesai,
    ): Jadwal {
        return Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
        ]);
    }

    private function createTugasMengajar(
        TahunAjaran $tahunAjaran,
        Kelas $kelas,
        Guru $guru,
        MataPelajaran $mapel,
        int $jpPerMinggu,
    ): TugasMengajar {
        return TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'kelas_id' => $kelas->id,
            'guru_id' => $guru->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => $jpPerMinggu,
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function scheduleUpload(
        array $headers,
        array $rows,
        string $extension = 'xlsx',
        bool $makeSecondSheetActive = false,
    ): UploadedFile {
        if ($extension === 'csv') {
            $stream = fopen('php://temp', 'r+');
            fputcsv($stream, $headers);

            foreach ($rows as $row) {
                fputcsv($stream, $row);
            }

            rewind($stream);
            $contents = stream_get_contents($stream);
            fclose($stream);

            return UploadedFile::fake()->createWithContent('jadwal.csv', $contents);
        }

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray([$headers, ...$rows], null, 'A1');

        if ($makeSecondSheetActive) {
            $secondSheet = $spreadsheet->createSheet();
            $secondSheet->setTitle('Sheet Salah');
            $secondSheet->fromArray([['Kolom tidak sesuai']], null, 'A1');
            $spreadsheet->setActiveSheetIndex(1);
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'jadwal-import-');

        try {
            IOFactory::createWriter($spreadsheet, $extension === 'xls' ? 'Xls' : 'Xlsx')
                ->save($temporaryFile);
            $contents = file_get_contents($temporaryFile);
        } finally {
            $spreadsheet->disconnectWorksheets();
            unlink($temporaryFile);
        }

        return UploadedFile::fake()->createWithContent("jadwal.{$extension}", $contents);
    }
}
