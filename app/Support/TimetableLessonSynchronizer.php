<?php

namespace App\Support;

use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TugasMengajar;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableLessonSynchronizer
{
    /**
     * @return array{created: int, updated: int, total: int}
     */
    public function synchronize(TahunAjaran $term): array
    {
        return DB::transaction(function () use ($term): array {
            $hasPublishedRun = ScheduleRun::query()
                ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
                ->where(fn ($query) => $query
                    ->where('status', 'published')
                    ->orWhereNotNull('locked_at'))
                ->lockForUpdate()
                ->exists();

            if ($hasPublishedRun) {
                throw ValidationException::withMessages([
                    'timetable_lessons' => 'Kartu pada semester yang sudah terbit atau terkunci tidak dapat disinkronkan.',
                ]);
            }

            $assignments = TugasMengajar::query()
                ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
                ->where('tahun_ajaran_id', $term->id)
                ->with([
                    'kelas:id,nama_kelas',
                    'guru:id,nama_lengkap',
                    'mataPelajaran:id,nama_mapel',
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $existingLessons = TimetableLesson::query()
                ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
                ->whereIn('tugas_mengajar_id', $assignments->modelKeys())
                ->lockForUpdate()
                ->get()
                ->keyBy('tugas_mengajar_id');
            $created = 0;
            $updated = 0;

            foreach ($assignments as $assignment) {
                $totalJp = (int) $assignment->jp_per_minggu;

                if ($totalJp < 1 || $totalJp > 255) {
                    throw ValidationException::withMessages([
                        'tugas_mengajar' => "Target JP penugasan #{$assignment->id} harus antara 1 dan 255.",
                    ]);
                }

                $lesson = $existingLessons->get($assignment->id);
                $isNew = $lesson === null;
                $targetChanged = $lesson !== null && (int) $lesson->jp_per_week !== $totalJp;

                if ($isNew) {
                    $lesson = new TimetableLesson;
                    $created++;
                } else {
                    $updated++;
                }

                $lesson->fill([
                    'academic_year_id' => $term->academic_year_id,
                    'semester' => $term->semester,
                    'tugas_mengajar_id' => $assignment->id,
                    'source_jadwal_id' => null,
                    'kelas_id' => $assignment->kelas_id,
                    'guru_id' => $assignment->guru_id,
                    'mapel_id' => $assignment->mapel_id,
                    'mapel_pesantren_id' => null,
                    'jp_per_week' => $totalJp,
                ]);

                if ($isNew || $targetChanged) {
                    $lesson->min_block = 1;
                    $lesson->max_block = min(3, $totalJp);
                    $lesson->split_pattern = $this->defaultSplitPattern($totalJp);
                } elseif ($lesson->split_pattern === null) {
                    $lesson->split_pattern = $this->defaultSplitPattern($totalJp);
                }

                $lesson->save();
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'total' => $assignments->count(),
            ];
        });
    }

    /**
     * @return array<int, int>
     */
    private function defaultSplitPattern(int $totalJp): array
    {
        if ($totalJp === 1) {
            return [1];
        }

        $threePeriodBlocks = intdiv($totalJp, 3);
        $remainder = $totalJp % 3;

        if ($remainder === 1) {
            return [
                ...array_fill(0, $threePeriodBlocks - 1, 3),
                2,
                2,
            ];
        }

        return [
            ...array_fill(0, $threePeriodBlocks, 3),
            ...($remainder === 2 ? [2] : []),
        ];
    }
}
