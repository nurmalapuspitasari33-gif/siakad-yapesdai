<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NormalizeTimetablePeriodsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_reports_normalization_without_changing_periods_or_published_schedules(): void
    {
        [$term, $schedule] = $this->createLegacyScope();
        $periodsBefore = TimetablePeriod::query()->orderBy('id')->get()->toArray();
        $schedulesBefore = Jadwal::query()->orderBy('id')->get()->toArray();

        $this->artisan('timetable:normalize-periods', ['--dry-run' => true])
            ->expectsOutputToContain('DRY-RUN: tidak ada data yang diubah.')
            ->expectsOutputToContain(
                'TA 1 ganjil Senin: 4 → 11 slot (8 JP, 3 non-KBM); hapus 1, tambah 8; remap 0 constraint dan 0 entri.',
            )
            ->expectsOutputToContain(
                'Rencana normalisasi: 4 → 61 slot; 48 JP KBM dan 13 non-KBM; 0 constraint dan 0 entri diremap.',
            )
            ->expectsOutputToContain('Data jadwals resmi tidak disentuh.')
            ->assertSuccessful();

        $this->assertSame($periodsBefore, TimetablePeriod::query()->orderBy('id')->get()->toArray());
        $this->assertSame($schedulesBefore, Jadwal::query()->orderBy('id')->get()->toArray());
        $this->assertSame('published', $schedule->fresh()->status);
        $this->assertSame(
            (int) $term->academic_year_id,
            (int) $schedule->fresh()->academic_year_id,
        );
    }

    public function test_dry_run_initialization_reports_the_canonical_pattern_without_writing(): void
    {
        [$ganjil] = $this->createLegacyScope();
        $genap = TahunAjaran::query()->create([
            'nama_tahun' => $ganjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $periodsBefore = TimetablePeriod::query()->orderBy('id')->get()->toArray();
        $schedulesBefore = Jadwal::query()->orderBy('id')->get()->toArray();

        $this->artisan('timetable:normalize-periods', [
            '--tahun-ajaran' => $genap->nama_tahun,
            '--semester' => 'genap',
            '--init' => true,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('DRY-RUN: tidak ada data yang diubah.')
            ->expectsOutputToContain(
                'TA '.$genap->academic_year_id.' genap Senin: 0 → 11 slot (8 JP, 3 non-KBM); hapus 0, tambah 11; remap 0 constraint dan 0 entri.',
            )
            ->expectsOutputToContain(
                'Rencana normalisasi: 0 → 61 slot; 48 JP KBM dan 13 non-KBM; 0 constraint dan 0 entri diremap.',
            )
            ->assertSuccessful();

        $this->assertSame($periodsBefore, TimetablePeriod::query()->orderBy('id')->get()->toArray());
        $this->assertSame($schedulesBefore, Jadwal::query()->orderBy('id')->get()->toArray());
    }

    public function test_cli_initialization_populates_only_the_empty_semester_and_preserves_jadwals(): void
    {
        [$ganjil, $publishedSchedule] = $this->createLegacyScope();
        $genap = TahunAjaran::query()->create([
            'nama_tahun' => $ganjil->nama_tahun,
            'semester' => 'genap',
            'is_aktif' => false,
        ]);
        $ganjilPeriodsBefore = TimetablePeriod::query()
            ->forAcademicTerm((int) $ganjil->academic_year_id, 'ganjil')
            ->orderBy('id')
            ->get()
            ->toArray();
        $schedulesBefore = Jadwal::query()->orderBy('id')->get()->toArray();

        $this->artisan('timetable:normalize-periods', [
            '--tahun-ajaran' => (string) $genap->id,
            '--semester' => 'genap',
            '--init' => true,
        ])
            ->expectsOutputToContain(
                'TA '.$genap->academic_year_id.' genap Senin: 0 → 11 slot (8 JP, 3 non-KBM); hapus 0, tambah 11; remap 0 constraint dan 0 entri.',
            )
            ->expectsOutputToContain(
                'Normalisasi selesai: 0 → 61 slot; 48 JP KBM dan 13 non-KBM; 0 constraint dan 0 entri diremap.',
            )
            ->assertSuccessful();

        $this->assertSame(
            61,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->count(),
        );
        $this->assertSame(
            48,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $genap->academic_year_id, 'genap')
                ->where('period_type', 'lesson')
                ->count(),
        );
        $this->assertSame(
            $ganjilPeriodsBefore,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $ganjil->academic_year_id, 'ganjil')
                ->orderBy('id')
                ->get()
                ->toArray(),
        );
        $this->assertSame($schedulesBefore, Jadwal::query()->orderBy('id')->get()->toArray());
        $this->assertSame('published', $publishedSchedule->fresh()->status);
    }

    public function test_normalization_splits_multi_period_ranges_remaps_references_and_is_idempotent(): void
    {
        [$term, $schedule, $entry] = $this->createLegacyScope(true);
        $this->assertInstanceOf(ScheduleEntry::class, $entry);
        $scheduleSnapshot = Jadwal::query()->orderBy('id')->get()->toArray();

        $this->artisan('timetable:normalize-periods')->assertSuccessful();

        $lessonPeriods = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
            ->where('day_of_week', 'senin')
            ->where('slot_type', 'lesson')
            ->orderBy('start_time')
            ->get();

        $this->assertSame(
            [
                ['07:40', '08:20', 2],
                ['08:20', '09:00', 3],
                ['09:00', '09:40', 4],
                ['10:00', '10:40', 5],
                ['10:40', '11:20', 6],
                ['11:20', '12:00', 7],
                ['12:30', '13:10', 8],
                ['13:10', '13:45', 9],
            ],
            $lessonPeriods->map(fn (TimetablePeriod $period): array => [
                substr((string) $period->start_time, 0, 5),
                substr((string) $period->end_time, 0, 5),
                $period->period_number,
            ])->all(),
        );

        $this->assertTrue(
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('day_of_week', 'senin')
                ->where('slot_type', 'break')
                ->where('period_type', 'prayer')
                ->where('start_time', '09:40')
                ->where('end_time', '10:00')
                ->exists(),
        );
        $this->assertSame(
            $lessonPeriods->firstWhere('start_time', '07:40')->id,
            $entry->fresh()->timetable_period_id,
        );
        $this->assertSame(1, TimetableConstraint::query()->count());
        $this->assertStringContainsString(
            'constraint note',
            (string) TimetableConstraint::query()->sole()->notes,
        );
        $this->assertSame($scheduleSnapshot, Jadwal::query()->orderBy('id')->get()->toArray());
        $this->assertSame('published', $schedule->fresh()->status);
        $this->assertSame(
            ['senin', 'sabtu'],
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('slot_type', 'break')
                ->where('period_type', 'ceremony')
                ->orderBy('id')
                ->pluck('day_of_week')
                ->all(),
        );
        $periodsByDay = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
            ->get()
            ->groupBy('day_of_week');

        foreach ([
            'senin' => [11, 8],
            'selasa' => [11, 9],
            'rabu' => [11, 9],
            'kamis' => [11, 9],
            'jumat' => [6, 5],
            'sabtu' => [11, 8],
        ] as $day => $expectedCounts) {
            $periodsForDay = $periodsByDay->get($day);
            $this->assertNotNull($periodsForDay);
            $this->assertSame(
                $expectedCounts,
                [
                    $periodsForDay->count(),
                    $periodsForDay->where('period_type', 'lesson')->count(),
                ],
            );
        }
        $this->assertSame(
            48,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('period_type', 'lesson')
                ->count(),
        );

        $periodsAfterFirstRun = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
            ->orderBy('id')
            ->get()
            ->toArray();
        $this->artisan('timetable:normalize-periods')->assertSuccessful();

        $this->assertSame(
            $periodsAfterFirstRun,
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->orderBy('id')
                ->get()
                ->toArray(),
        );
        $this->assertSame(
            $schedule->id,
            $entry->fresh()->legacy_jadwal_id,
        );
    }

    public function test_normalization_uses_friday_duration_and_restores_single_periods_and_breaks(): void
    {
        [$term] = $this->createLegacyScope();
        foreach ([
            ['jumat', 1, 5, '10:00', '11:00'],
            ['selasa', 1, 3, '08:20', '08:50'],
            ['kamis', 1, 6, '11:20', '11:50'],
        ] as [$day, $slotOrder, $periodNumber, $startTime, $endTime]) {
            TimetablePeriod::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => 'ganjil',
                'day_of_week' => $day,
                'slot_order' => $slotOrder,
                'period_number' => $periodNumber,
                'slot_type' => 'lesson',
                'period_type' => 'lesson',
                'start_time' => $startTime,
                'end_time' => $endTime,
                'is_active' => true,
            ]);
        }

        $this->artisan('timetable:normalize-periods')->assertSuccessful();

        $fridayLastPeriod = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
            ->where('day_of_week', 'jumat')
            ->where('slot_type', 'lesson')
            ->get()
            ->first(fn (TimetablePeriod $period): bool => (
                substr((string) $period->start_time, 0, 5) === '10:00'
            ));
        $this->assertSame('11:00', substr((string) $fridayLastPeriod?->end_time, 0, 5));
        $this->assertSame(5, (int) $fridayLastPeriod?->period_number);
        $tuesdayThirdPeriod = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
            ->where('day_of_week', 'selasa')
            ->where('slot_type', 'lesson')
            ->get()
            ->first(fn (TimetablePeriod $period): bool => (
                substr((string) $period->start_time, 0, 5) === '08:20'
            ));
        $this->assertSame('09:00', substr((string) $tuesdayThirdPeriod?->end_time, 0, 5));
        $this->assertSame(3, (int) $tuesdayThirdPeriod?->period_number);
        $this->assertTrue(
            TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, 'ganjil')
                ->where('day_of_week', 'kamis')
                ->where('slot_type', 'break')
                ->where('start_time', '12:00')
                ->where('end_time', '12:30')
                ->exists(),
        );
    }

    /**
     * @return array{TahunAjaran, Jadwal, ScheduleEntry|null}
     */
    private function createLegacyScope(bool $withReferences = false): array
    {
        $term = TahunAjaran::query()->create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::query()->create([
            'user_id' => $teacherUser->id,
            'nip' => '19870071',
            'nama_lengkap' => 'Guru Normalisasi',
        ]);
        $class = Kelas::query()->create([
            'tahun_ajaran_id' => $term->id,
            'nama_kelas' => 'X TKR 7',
            'tingkat' => 10,
        ]);
        $subject = MataPelajaran::query()->create([
            'kode_mapel' => 'MAT-NORM',
            'nama_mapel' => 'Matematika',
        ]);
        $assignment = TugasMengajar::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => 'ganjil',
            'guru_id' => $teacher->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'jp_per_minggu' => 4,
            'status' => 'published',
        ]);
        $schedule = Jadwal::query()->create([
            'tahun_ajaran_id' => $term->id,
            'semester' => 'ganjil',
            'tugas_mengajar_id' => $assignment->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 4,
            'ruang' => 'Bengkel TKR',
            'hari' => 'senin',
            'jam_mulai' => '07:40',
            'jam_selesai' => '10:40',
            'status' => 'published',
        ]);
        $run = ScheduleRun::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => 'ganjil',
            'version' => 1,
            'status' => 'published',
            'published_at' => now(),
            'locked_at' => now(),
        ]);
        $lesson = TimetableLesson::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => 'ganjil',
            'kelas_id' => $class->id,
            'guru_id' => $teacher->id,
            'mapel_id' => $subject->id,
            'jp_per_week' => 4,
            'min_block' => 1,
            'max_block' => 3,
            'split_pattern' => [2, 2],
        ]);

        $oldPeriods = collect([
            ['07:40', '09:00', 'lesson', 2],
            ['07:40', '09:40', 'lesson', 3],
            ['09:40', '10:00', 'break', null],
            ['10:00', '10:40', 'lesson', 4],
        ])->map(fn (array $period, int $index): TimetablePeriod => TimetablePeriod::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => 'ganjil',
            'day_of_week' => 'senin',
            'slot_order' => $index + 1,
            'period_number' => $period[3],
            'slot_type' => $period[2],
            'period_type' => $period[2],
            'start_time' => $period[0],
            'end_time' => $period[1],
            'is_active' => true,
        ]))->all();

        if (! $withReferences) {
            return [$term, $schedule, null];
        }

        $entry = ScheduleEntry::query()->create([
            'academic_year_id' => $term->academic_year_id,
            'semester' => 'ganjil',
            'schedule_run_id' => $run->id,
            'timetable_lesson_id' => $lesson->id,
            'timetable_period_id' => $oldPeriods[1]->id,
            'legacy_jadwal_id' => $schedule->id,
            'segment_number' => 1,
            'duration_jp' => 2,
            'room_name_snapshot' => 'Bengkel TKR',
            'is_locked' => true,
        ]);

        foreach ([$oldPeriods[0], $oldPeriods[1]] as $period) {
            TimetableConstraint::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => 'ganjil',
                'entity_type' => 'teacher',
                'entity_id' => $teacher->id,
                'timetable_period_id' => $period->id,
                'constraint_type' => 'forbidden',
                'notes' => 'constraint note',
            ]);
        }

        return [$term, $schedule, $entry];
    }
}
