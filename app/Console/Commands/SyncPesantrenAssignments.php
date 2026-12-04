<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\PenugasanGuruPesantren;
use App\Models\TugasMengajar;
use App\Support\MataPelajaranMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SyncPesantrenAssignments extends Command
{
    protected $signature = 'pesantren:sync-penugasan';

    protected $description = 'Pindahkan penugasan mapel kepesantrenan dari rapor umum.';

    private const LEVELS = [
        10 => 'X',
        11 => 'XI',
        12 => 'XII',
    ];

    public function handle(): int
    {
        try {
            $summary = DB::transaction(fn (): array => $this->syncAssignments());
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(
            "{$summary['assignments']} penugasan pesantren dibuat atau diperbarui; "
            ."{$summary['schedules']} jadwal dipindahkan; "
            ."{$summary['teaching_assignments']} tugas umum dihapus.",
        );

        return self::SUCCESS;
    }

    /**
     * @return array{assignments: int, schedules: int, teaching_assignments: int}
     */
    private function syncAssignments(): array
    {
        $teachingAssignments = TugasMengajar::query()
            ->with([
                'tahunAjaran:id,semester',
                'kelas:id,tingkat',
                'guru:id,user_id',
                'mataPelajaran:id,kode_mapel,nama_mapel',
                'jadwals:id,tugas_mengajar_id,guru_id,jumlah_jp',
            ])
            ->orderBy('id')
            ->get()
            ->map(function (TugasMengajar $assignment): ?array {
                $canonicalName = MataPelajaranMatcher::pesantrenSubject(
                    (string) $assignment->mataPelajaran?->nama_mapel,
                    (string) $assignment->mataPelajaran?->kode_mapel,
                );

                if ($canonicalName === null) {
                    return null;
                }

                if ($assignment->guru?->user_id === null || $assignment->tahunAjaran === null) {
                    throw new RuntimeException(
                        "Penugasan {$assignment->id} tidak memiliki guru atau tahun ajaran yang valid.",
                    );
                }

                if ($assignment->jadwals->contains(
                    fn (Jadwal $schedule): bool => (int) $schedule->guru_id !== (int) $assignment->guru_id,
                )) {
                    throw new RuntimeException(
                        "Jadwal pada penugasan {$assignment->id} memiliki guru berbeda; tidak ada data yang diubah.",
                    );
                }

                return [
                    'key' => implode(':', [
                        $assignment->tahun_ajaran_id,
                        $assignment->kelas_id,
                        $canonicalName,
                    ]),
                    'name' => $canonicalName,
                    'class_id' => (int) $assignment->kelas_id,
                    'year_id' => (int) $assignment->tahun_ajaran_id,
                    'semester' => (string) $assignment->tahunAjaran->semester,
                    'user_id' => (int) $assignment->guru->user_id,
                    'teacher_id' => (int) $assignment->guru_id,
                    'target_jp' => (int) $assignment->jp_per_minggu,
                    'task_ids' => [(int) $assignment->id],
                    'schedule_ids' => $assignment->jadwals
                        ->map(fn (Jadwal $schedule): int => (int) $schedule->id)
                        ->all(),
                ];
            })
            ->filter()
            ->groupBy('key')
            ->map(fn (Collection $items): array => $this->mergeAssignmentRows($items))
            ->keyBy('key');

        $standaloneSchedules = Jadwal::query()
            ->whereNull('tugas_mengajar_id')
            ->whereNull('penugasan_guru_pesantren_id')
            ->with([
                'tahunAjaran:id,semester',
                'kelas:id,tingkat',
                'guru:id,user_id',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->orderBy('id')
            ->get()
            ->map(function (Jadwal $schedule): ?array {
                $canonicalName = MataPelajaranMatcher::pesantrenSubject(
                    (string) $schedule->mataPelajaran?->nama_mapel,
                    (string) $schedule->mataPelajaran?->kode_mapel,
                );

                if ($canonicalName === null) {
                    return null;
                }

                if ($schedule->guru?->user_id === null || $schedule->tahunAjaran === null) {
                    throw new RuntimeException(
                        "Jadwal {$schedule->id} tidak memiliki guru atau tahun ajaran yang valid.",
                    );
                }

                return [
                    'key' => implode(':', [
                        $schedule->tahun_ajaran_id,
                        $schedule->kelas_id,
                        $canonicalName,
                    ]),
                    'name' => $canonicalName,
                    'class_id' => (int) $schedule->kelas_id,
                    'year_id' => (int) $schedule->tahun_ajaran_id,
                    'semester' => (string) $schedule->tahunAjaran->semester,
                    'user_id' => (int) $schedule->guru->user_id,
                    'teacher_id' => (int) $schedule->guru_id,
                    'target_jp' => (int) ($schedule->jumlah_jp ?? 0),
                    'task_ids' => [],
                    'schedule_ids' => [(int) $schedule->id],
                ];
            })
            ->filter()
            ->groupBy('key')
            ->map(fn (Collection $items): array => $this->mergeAssignmentRows($items));

        foreach ($standaloneSchedules as $key => $scheduleAssignment) {
            if ($teachingAssignments->has($key)) {
                $assignment = $teachingAssignments->get($key);

                if ($assignment['teacher_id'] !== $scheduleAssignment['teacher_id']) {
                    throw new RuntimeException(
                        "Jadwal kepesantrenan {$scheduleAssignment['name']} di kelas {$scheduleAssignment['class_id']} memiliki guru berbeda dari penugasannya; tidak ada data yang diubah.",
                    );
                }

                $assignment['target_jp'] = max($assignment['target_jp'], $scheduleAssignment['target_jp']);
                $assignment['schedule_ids'] = [
                    ...$assignment['schedule_ids'],
                    ...$scheduleAssignment['schedule_ids'],
                ];
                $teachingAssignments->put($key, $assignment);

                continue;
            }

            $teachingAssignments->put($key, $scheduleAssignment);
        }

        $scheduleIds = $teachingAssignments
            ->flatMap(fn (array $assignment): array => $assignment['schedule_ids'])
            ->unique()
            ->values();
        $schedulesById = $scheduleIds->isEmpty()
            ? collect()
            : Jadwal::query()
                ->whereIn('id', $scheduleIds)
                ->get(['id', 'hari', 'jam_mulai', 'jam_selesai', 'jumlah_jp'])
                ->keyBy('id');
        $scheduleCount = 0;
        $taskCount = 0;

        foreach ($teachingAssignments as $assignment) {
            $schedules = collect($assignment['schedule_ids'])
                ->map(fn (int $scheduleId): ?Jadwal => $schedulesById->get($scheduleId))
                ->filter();
            $this->ensureSchedulesDoNotOverlap($schedules, $assignment);
            $assignment['target_jp'] = max(
                $assignment['target_jp'],
                (int) $schedules->sum(fn (Jadwal $schedule): int => (int) $schedule->jumlah_jp),
            );

            $class = Kelas::query()->find($assignment['class_id']);
            $level = self::LEVELS[$class?->tingkat ?? 0] ?? null;

            if ($class === null || $level === null) {
                throw new RuntimeException(
                    "Kelas {$assignment['class_id']} tidak memiliki tingkat X, XI, atau XII.",
                );
            }

            $matchingSubjects = MapelPesantren::query()
                ->get()
                ->filter(fn (MapelPesantren $subject): bool => MataPelajaranMatcher::pesantrenSubject(
                    (string) $subject->nama_mapel,
                    (string) $subject->kode_mapel,
                ) === $assignment['name']);

            if ($matchingSubjects->count() > 1) {
                throw new RuntimeException(
                    "Mata pelajaran pesantren {$assignment['name']} memiliki lebih dari satu padanan; tidak ada data yang diubah.",
                );
            }

            $mapelPesantren = $matchingSubjects->first()
                ?? MapelPesantren::query()->create([
                    'nama_mapel' => $assignment['name'],
                    'is_active' => true,
                ]);

            if (! $mapelPesantren->is_active) {
                throw new RuntimeException(
                    "Mata pelajaran pesantren {$mapelPesantren->nama_mapel} tidak aktif; tidak ada data yang diubah.",
                );
            }

            MapelPesantrenTingkat::query()->updateOrCreate(
                [
                    'mapel_pesantren_id' => $mapelPesantren->id,
                    'tingkat' => $level,
                ],
            );

            $identity = [
                'mapel_pesantren_id' => $mapelPesantren->id,
                'kelas_id' => $assignment['class_id'],
                'tahun_ajaran_id' => $assignment['year_id'],
                'semester' => $assignment['semester'],
            ];
            $existingAssignment = PenugasanGuruPesantren::query()->where($identity)->first();
            $existingSchedules = $existingAssignment
                ? $existingAssignment->jadwals()
                    ->get(['id', 'hari', 'jam_mulai', 'jam_selesai', 'jumlah_jp'])
                : collect();

            if (
                $existingSchedules->isNotEmpty()
                && (int) $existingAssignment->user_id !== $assignment['user_id']
            ) {
                throw new RuntimeException(
                    "Penugasan pesantren {$assignment['name']} di kelas {$assignment['class_id']} sudah memiliki jadwal dengan guru lain; tidak ada data yang diubah.",
                );
            }

            $schedules = $schedules
                ->concat($existingSchedules)
                ->unique('id')
                ->values();
            $this->ensureSchedulesDoNotOverlap($schedules, $assignment);
            $assignment['target_jp'] = max(
                $assignment['target_jp'],
                (int) $schedules->sum(fn (Jadwal $schedule): int => (int) $schedule->jumlah_jp),
                (int) ($existingAssignment?->jp_per_minggu ?? 0),
            );

            if ($assignment['target_jp'] > 255) {
                throw new RuntimeException(
                    "Target JP {$assignment['name']} di kelas {$assignment['class_id']} melebihi batas 255.",
                );
            }

            $pesantrenAssignment = PenugasanGuruPesantren::query()->updateOrCreate(
                $identity,
                [
                    'user_id' => $assignment['user_id'],
                    'jp_per_minggu' => $assignment['target_jp'],
                ],
            );

            if ($assignment['schedule_ids'] !== []) {
                $scheduleCount += Jadwal::query()
                    ->whereIn('id', $assignment['schedule_ids'])
                    ->update([
                        'tugas_mengajar_id' => null,
                        'penugasan_guru_pesantren_id' => $pesantrenAssignment->id,
                        'mapel_id' => null,
                        'mapel_pesantren_id' => $mapelPesantren->id,
                    ]);
            }

            if ($assignment['task_ids'] !== []) {
                $taskCount += TugasMengajar::query()
                    ->whereIn('id', $assignment['task_ids'])
                    ->delete();
            }
        }

        return [
            'assignments' => $teachingAssignments->count(),
            'schedules' => $scheduleCount,
            'teaching_assignments' => $taskCount,
        ];
    }

    /**
     * @param  Collection<int, array{
     *     key: string,
     *     name: string,
     *     class_id: int,
     *     year_id: int,
     *     semester: string,
     *     user_id: int,
     *     teacher_id: int,
     *     target_jp: int,
     *     task_ids: array<int, int>,
     *     schedule_ids: array<int, int>
     * }>  $rows
     * @return array{
     *     key: string,
     *     name: string,
     *     class_id: int,
     *     year_id: int,
     *     semester: string,
     *     user_id: int,
     *     teacher_id: int,
     *     target_jp: int,
     *     task_ids: array<int, int>,
     *     schedule_ids: array<int, int>
     * }
     */
    private function mergeAssignmentRows(Collection $rows): array
    {
        $first = $rows->first();
        $teacherIds = $rows->pluck('teacher_id')->unique();

        if ($teacherIds->count() !== 1) {
            throw new RuntimeException(
                "Penugasan {$first['name']} di kelas {$first['class_id']} memiliki lebih dari satu guru; tidak ada data yang diubah.",
            );
        }

        return [
            ...$first,
            'target_jp' => $rows->max('target_jp'),
            'task_ids' => $rows->flatMap(fn (array $row): array => $row['task_ids'])->unique()->values()->all(),
            'schedule_ids' => $rows->flatMap(fn (array $row): array => $row['schedule_ids'])->unique()->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Jadwal>  $schedules
     * @param  array{name: string, class_id: int}  $assignment
     */
    private function ensureSchedulesDoNotOverlap(Collection $schedules, array $assignment): void
    {
        foreach ($schedules->groupBy('hari') as $daySchedules) {
            $daySchedules = $daySchedules->sortBy('jam_mulai')->values();

            for ($firstIndex = 0; $firstIndex < $daySchedules->count(); $firstIndex++) {
                $firstSchedule = $daySchedules->get($firstIndex);

                for ($secondIndex = $firstIndex + 1; $secondIndex < $daySchedules->count(); $secondIndex++) {
                    $secondSchedule = $daySchedules->get($secondIndex);

                    if ($secondSchedule->jam_mulai >= $firstSchedule->jam_selesai) {
                        break;
                    }

                    if ($firstSchedule->jam_mulai < $secondSchedule->jam_selesai) {
                        throw new RuntimeException(
                            "Jadwal {$assignment['name']} di kelas {$assignment['class_id']} saling bertabrakan; tidak ada data yang diubah.",
                        );
                    }
                }
            }
        }
    }
}
