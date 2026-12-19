<?php

namespace Tests\Feature\Database;

use App\Models\AcademicYear;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TimetableFoundationMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_legacy_schedule_is_backfilled_as_a_locked_published_run(): void
    {
        $term = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870021',
            'nama_lengkap' => 'Guru Backfill',
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 1',
            'tingkat' => 10,
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-BF',
            'nama_mapel' => 'Matematika',
        ]);
        $assignment = TugasMengajar::create([
            'tahun_ajaran_id' => $term->id,
            'semester' => 'ganjil',
            'guru_id' => $teacher->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => 3,
            'status' => 'published',
        ]);
        $schedule = Jadwal::create([
            'tahun_ajaran_id' => $term->id,
            'semester' => 'ganjil',
            'tugas_mengajar_id' => $assignment->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 3,
            'ruang' => 'Bengkel TKR',
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:00',
            'status' => 'published',
        ]);
        $publishedScheduleSnapshot = $schedule->fresh()->toArray();

        $migration = require database_path('migrations/2026_12_18_000001_backfill_legacy_timetables.php');
        $migration->up();

        $run = ScheduleRun::query()
            ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
            ->sole();
        $entry = ScheduleEntry::query()->sole();

        $this->assertSame('published', $run->status);
        $this->assertSame(['source' => 'legacy_jadwals', 'legacy_jadwal_count' => 1], $run->diagnostics);
        $this->assertSame($run->id, $entry->schedule_run_id);
        $this->assertSame($schedule->id, $entry->legacy_jadwal_id);
        $this->assertSame('Bengkel TKR', $entry->room_name_snapshot);
        $this->assertTrue($entry->is_locked);
        $this->assertSame(
            (int) TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('day_of_week', 'senin')
                ->where('start_time', '07:40')
                ->value('id'),
            (int) $entry->timetable_period_id,
        );
        $this->assertModelExists($schedule);
        $this->assertSame($publishedScheduleSnapshot, $schedule->fresh()->toArray());
        $this->assertSame(
            [
                ['07:40', '08:20'],
                ['08:20', '09:00'],
                ['09:00', '09:40'],
                ['10:00', '10:40'],
                ['10:40', '11:20'],
                ['11:20', '12:00'],
                ['12:30', '13:10'],
                ['13:10', '13:45'],
            ],
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('day_of_week', 'senin')
                ->where('slot_type', 'lesson')
                ->orderBy('start_time')
                ->get()
                ->map(fn (TimetablePeriod $period): array => [
                    substr((string) $period->start_time, 0, 5),
                    substr((string) $period->end_time, 0, 5),
                ])
                ->all(),
        );
        $this->assertSame(
            [61, 48, 13],
            [
                TimetablePeriod::query()
                    ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                    ->count(),
                TimetablePeriod::query()
                    ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                    ->where('period_type', 'lesson')
                    ->count(),
                TimetablePeriod::query()
                    ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                    ->where('period_type', '!=', 'lesson')
                    ->count(),
            ],
        );
        $this->assertTrue(
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('day_of_week', 'senin')
                ->where('slot_type', 'break')
                ->where('start_time', '09:40')
                ->where('end_time', '10:00')
                ->exists(),
        );
        $this->assertSame(1, AcademicYear::query()->where('name', '2026/2027')->count());
    }

    public function test_teaching_assignments_reject_a_semester_that_does_not_match_their_term(): void
    {
        $term = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870022',
            'nama_lengkap' => 'Guru Semester',
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 2',
            'tingkat' => 10,
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-SEM',
            'nama_mapel' => 'Matematika',
        ]);

        try {
            TugasMengajar::create([
                'tahun_ajaran_id' => $term->id,
                'semester' => 'ganjil',
                'guru_id' => $teacher->id,
                'kelas_id' => $class->id,
                'mapel_id' => $subject->id,
                'jp_per_minggu' => 3,
            ]);
            $this->fail('A task assigned to the wrong semester must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('semester', $exception->errors());
        }

        $this->assertDatabaseCount('tugas_mengajars', 0);
    }

    public function test_ganjil_and_genap_assignments_remain_separate_under_one_academic_year(): void
    {
        $ganjil = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $genap = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870023',
            'nama_lengkap' => 'Guru Semester Sama',
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $ganjil->id,
            'nama_kelas' => 'X TKR 3',
            'tingkat' => 10,
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-ISO',
            'nama_mapel' => 'Matematika',
        ]);
        $ganjilAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $ganjil->id,
            'semester' => 'ganjil',
            'guru_id' => $teacher->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => 3,
        ]);
        $genapAssignment = TugasMengajar::create([
            'tahun_ajaran_id' => $genap->id,
            'semester' => 'genap',
            'guru_id' => $teacher->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => 4,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $ganjil->id,
            'semester' => 'ganjil',
            'tugas_mengajar_id' => $ganjilAssignment->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 3,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:00',
            'status' => 'published',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $genap->id,
            'semester' => 'genap',
            'tugas_mengajar_id' => $genapAssignment->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 4,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '09:40',
            'status' => 'draft',
        ]);

        $this->assertSame($ganjil->academic_year_id, $genap->academic_year_id);
        $this->assertSame(
            [$ganjilAssignment->id],
            TugasMengajar::query()
                ->forAcademicTerm((int) $ganjil->academic_year_id, 'ganjil')
                ->pluck('id')
                ->all(),
        );
        $this->assertSame(
            [$genapAssignment->id],
            TugasMengajar::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->pluck('id')
                ->all(),
        );
        $this->assertSame(
            ['published'],
            Jadwal::query()
                ->forAcademicTerm((int) $ganjil->academic_year_id, 'ganjil')
                ->pluck('status')
                ->all(),
        );
        $this->assertSame(
            ['draft'],
            Jadwal::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->pluck('status')
                ->all(),
        );
    }

    public function test_schedule_entries_cannot_reference_a_lesson_from_another_semester(): void
    {
        $ganjil = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $genap = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870024',
            'nama_lengkap' => 'Guru Entry',
        ]);
        $class = Kelas::create([
            'tahun_ajaran_id' => $ganjil->id,
            'nama_kelas' => 'X TKR 4',
            'tingkat' => 10,
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-ENTRY',
            'nama_mapel' => 'Matematika',
        ]);
        $lesson = TimetableLesson::create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => 'ganjil',
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'mapel_id' => $subject->id,
            'jp_per_week' => 3,
            'min_block' => 1,
            'max_block' => 3,
        ]);
        $period = TimetablePeriod::create([
            'academic_year_id' => $ganjil->academic_year_id,
            'semester' => 'ganjil',
            'day_of_week' => 'senin',
            'slot_order' => 1,
            'period_number' => 1,
            'slot_type' => 'lesson',
            'start_time' => '07:00',
            'end_time' => '07:40',
        ]);
        $genapRun = ScheduleRun::create([
            'academic_year_id' => $genap->academic_year_id,
            'semester' => 'genap',
            'version' => 1,
            'status' => 'draft',
        ]);

        $this->expectException(QueryException::class);

        ScheduleEntry::create([
            'academic_year_id' => $genap->academic_year_id,
            'semester' => 'genap',
            'schedule_run_id' => $genapRun->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $period->id,
            'duration_jp' => 1,
        ]);
    }
}
