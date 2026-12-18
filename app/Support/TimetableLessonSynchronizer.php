<?php

namespace App\Support;

use App\Models\MapelPesantren;
use App\Models\PenugasanGuruPesantren;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TugasMengajar;
use App\Support\MataPelajaranMatcher;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
            $pesantrenAssignments = PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $term->id)
                ->where('semester', $term->semester)
                ->with([
                    'kelas:id,nama_kelas',
                    'user.guru:id,user_id,nama_lengkap',
                    'mapelPesantren:id,nama_mapel',
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $existingLessons = TimetableLesson::query()
                ->where(function ($query) use ($term, $assignments, $pesantrenAssignments): void {
                    $query->forAcademicTerm((int) $term->academic_year_id, $term->semester)
                        ->whereIn('tugas_mengajar_id', $assignments->modelKeys())
                        ->orWhere(function ($query) use ($term, $pesantrenAssignments): void {
                            $query->where('academic_year_id', $term->academic_year_id)
                                ->where('semester', $term->semester)
                                ->whereIn(
                                    'penugasan_guru_pesantren_id',
                                    $pesantrenAssignments->modelKeys(),
                                );
                        });
                })
                ->lockForUpdate()
                ->get();
            $generalLessons = $existingLessons->keyBy('tugas_mengajar_id');
            $pesantrenLessons = $existingLessons->keyBy('penugasan_guru_pesantren_id');
            $unlinkedPesantrenLessons = TimetableLesson::query()
                ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
                ->whereNull('tugas_mengajar_id')
                ->whereNull('penugasan_guru_pesantren_id')
                ->where(function ($query): void {
                    $query->whereNotNull('mapel_pesantren_id')
                        ->orWhereNotNull('mapel_id');
                })
                ->with('mataPelajaran:id,nama_mapel,kode_mapel,kelompok_mapel')
                ->lockForUpdate()
                ->get();
            $created = 0;
            $updated = 0;

            foreach ($assignments as $assignment) {
                $this->syncAssignmentLesson(
                    $generalLessons->get($assignment->id),
                    (int) $assignment->jp_per_minggu,
                    [
                        'academic_year_id' => $term->academic_year_id,
                        'semester' => $term->semester,
                        'tugas_mengajar_id' => $assignment->id,
                        'penugasan_guru_pesantren_id' => null,
                        'source_jadwal_id' => null,
                        'kelas_id' => $assignment->kelas_id,
                        'guru_id' => $assignment->guru_id,
                        'mapel_id' => $assignment->mapel_id,
                        'mapel_pesantren_id' => null,
                    ],
                    $created,
                    $updated,
                    'tugas_mengajar',
                    $assignment->id,
                );
            }

            foreach ($pesantrenAssignments as $assignment) {
                $teacherId = $assignment->user?->guru?->id;

                if ($teacherId === null) {
                    throw ValidationException::withMessages([
                        'penugasan_guru_pesantren' => "Penugasan #{$assignment->id} tidak terhubung ke data guru.",
                    ]);
                }

                $lesson = $pesantrenLessons->get($assignment->id)
                    ?? $this->findUnlinkedPesantrenLesson(
                        $unlinkedPesantrenLessons,
                        (int) $assignment->kelas_id,
                        (int) $teacherId,
                        $assignment->mapelPesantren,
                    );

                $this->syncAssignmentLesson(
                    $lesson,
                    (int) $assignment->jp_per_minggu,
                    [
                        'academic_year_id' => $term->academic_year_id,
                        'semester' => $term->semester,
                        'tugas_mengajar_id' => null,
                        'penugasan_guru_pesantren_id' => $assignment->id,
                        'source_jadwal_id' => $lesson?->source_jadwal_id,
                        'kelas_id' => $assignment->kelas_id,
                        'guru_id' => $teacherId,
                        'mapel_id' => null,
                        'mapel_pesantren_id' => $assignment->mapel_pesantren_id,
                    ],
                    $created,
                    $updated,
                    'penugasan_guru_pesantren',
                    $assignment->id,
                );
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'total' => $assignments->count() + $pesantrenAssignments->count(),
            ];
        });
    }

    private function findUnlinkedPesantrenLesson(
        EloquentCollection $lessons,
        int $classId,
        int $teacherId,
        ?MapelPesantren $subject,
    ): ?TimetableLesson {
        if ($subject === null) {
            return null;
        }

        $subjectKey = MataPelajaranMatcher::pesantrenSubject(
            (string) $subject->nama_mapel,
            (string) $subject->kode_mapel,
        );
        $matches = $lessons->filter(fn (TimetableLesson $lesson): bool => (
            (int) $lesson->kelas_id === $classId
            && (int) $lesson->guru_id === $teacherId
            && (
                (int) $lesson->mapel_pesantren_id === (int) $subject->id
                || (
                    $subjectKey !== null
                    && $lesson->mapel_id !== null
                    && MataPelajaranMatcher::pesantrenSubject(
                        (string) $lesson->mataPelajaran?->nama_mapel,
                        (string) $lesson->mataPelajaran?->kode_mapel,
                    ) === $subjectKey
                )
            )
        ));

        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                'penugasan_guru_pesantren' => "Kartu lama untuk {$subject->nama_mapel} di kelas terkait ambigu; sinkronisasi dibatalkan agar kartu tidak terduplikasi.",
            ]);
        }

        $matchKey = $matches->keys()->first();
        $lesson = $matches->first();

        if ($lesson instanceof TimetableLesson) {
            $lessons->forget($matchKey);

            return $lesson;
        }

        return null;
    }

    /**
     * @param  array<string, int|string|null>  $attributes
     */
    private function syncAssignmentLesson(
        ?TimetableLesson $lesson,
        int $totalJp,
        array $attributes,
        int &$created,
        int &$updated,
        string $assignmentType,
        int $assignmentId,
    ): void {
        if ($totalJp < 1 || $totalJp > 255) {
            throw ValidationException::withMessages([
                $assignmentType => "Target JP penugasan #{$assignmentId} harus antara 1 dan 255.",
            ]);
        }

        $isNew = $lesson === null;
        $targetChanged = $lesson !== null && (int) $lesson->jp_per_week !== $totalJp;
        $lesson ??= new TimetableLesson;
        $lesson->fill([
            ...$attributes,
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

        if ($isNew) {
            $created++;

            return;
        }

        $updated++;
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
