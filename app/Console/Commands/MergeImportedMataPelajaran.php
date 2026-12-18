<?php

namespace App\Console\Commands;

use App\Enums\KelompokMapel;
use App\Models\MataPelajaran;
use App\Models\TugasMengajar;
use App\Support\MataPelajaranMatcher;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MergeImportedMataPelajaran extends Command
{
    protected $signature = 'mapel:merge-imported';

    protected $description = 'Gabungkan mata pelajaran hasil impor ke padanan kurikulum.';

    /**
     * @var array<string, string>
     */
    private const PIVOT_TABLES = [
        'program_keahlian_mata_pelajaran_kelas_x' => 'program_keahlian_id',
        'konsentrasi_keahlian_mata_pelajaran' => 'konsentrasi_keahlian_id',
    ];

    /**
     * @var array<string, string>
     */
    private const DIRECT_REFERENCE_TABLES = [
        'jadwals' => 'mapel_id',
        'ujians' => 'mapel_id',
        'presensi_kelas' => 'mapel_id',
    ];

    public function handle(): int
    {
        try {
            $summary = DB::transaction(fn (): array => $this->mergeImportedSubjects());
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($summary['retained'] as $retained) {
            $this->line("Dipertahankan {$retained['code']}: {$retained['reason']}");
        }

        $this->info("Mata pelajaran IMP yang digabung: {$summary['merged']}");

        foreach ($summary['moved'] as $table => $count) {
            $this->line("{$table}: {$count} record dipindahkan/dikonsolidasikan");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{
     *     merged: int,
     *     moved: array<string, int>,
     *     retained: array<int, array{code: string, reason: string}>
     * }
     */
    private function mergeImportedSubjects(): array
    {
        $subjects = MataPelajaran::query()
            ->orderBy('id')
            ->get(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']);
        $importedSubjects = $subjects->filter(
            fn (MataPelajaran $subject): bool => $subject->kelompok_mapel !== KelompokMapel::Kepesantrenan->value
                && MataPelajaranMatcher::isImportedCode((string) $subject->kode_mapel),
        );
        $curriculumSubjects = $subjects->reject(
            fn (MataPelajaran $subject): bool => $subject->kelompok_mapel === KelompokMapel::Kepesantrenan->value
                || MataPelajaranMatcher::isImportedCode((string) $subject->kode_mapel),
        )->values();
        $summary = [
            'merged' => 0,
            'moved' => array_fill_keys([
                'tugas_mengajars',
                'jadwals',
                'nilais',
                'nilai_gurus',
                'ujians',
                'presensi_kelas',
                ...array_keys(self::PIVOT_TABLES),
            ], 0),
            'retained' => [],
        ];

        foreach ($importedSubjects as $importedSubject) {
            [$curriculumSubject, $reason] = $this->findCurriculumSubject(
                $importedSubject,
                $curriculumSubjects,
            );

            if ($curriculumSubject === null) {
                $summary['retained'][] = [
                    'code' => (string) $importedSubject->kode_mapel,
                    'reason' => $reason ?? 'Padanan kurikulum tidak ditemukan.',
                ];

                continue;
            }

            $this->moveReferences($importedSubject, $curriculumSubject, $summary['moved']);
            $importedSubject->delete();
            $summary['merged']++;
        }

        return $summary;
    }

    /**
     * @param  Collection<int, MataPelajaran>  $curriculumSubjects
     * @return array{MataPelajaran|null, string|null}
     */
    private function findCurriculumSubject(
        MataPelajaran $importedSubject,
        Collection $curriculumSubjects,
    ): array {
        $curriculumCode = MataPelajaranMatcher::curriculumCode(
            (string) $importedSubject->nama_mapel,
        );

        if ($curriculumCode !== null) {
            $subjectByCode = $curriculumSubjects->firstWhere('kode_mapel', $curriculumCode);

            if ($subjectByCode instanceof MataPelajaran) {
                return [$subjectByCode, null];
            }
        }

        $normalizedName = MataPelajaranMatcher::normalize((string) $importedSubject->nama_mapel);
        $matches = $curriculumSubjects
            ->filter(fn (MataPelajaran $subject): bool => MataPelajaranMatcher::normalize(
                (string) $subject->nama_mapel,
            ) === $normalizedName)
            ->values();

        if ($matches->count() === 1) {
            return [$matches->first(), null];
        }

        if ($matches->isEmpty()) {
            return [null, 'Padanan master kurikulum tidak ditemukan.'];
        }

        return [
            null,
            'Padanan nama ambigu: '.$matches->pluck('kode_mapel')->implode(', ').'.',
        ];
    }

    /**
     * @param  array<string, int>  $moved
     */
    private function moveReferences(
        MataPelajaran $importedSubject,
        MataPelajaran $curriculumSubject,
        array &$moved,
    ): void {
        $moved['tugas_mengajars'] += $this->moveTeachingAssignments(
            $importedSubject,
            $curriculumSubject,
        );

        foreach (self::DIRECT_REFERENCE_TABLES as $table => $column) {
            $moved[$table] += DB::table($table)
                ->where($column, $importedSubject->id)
                ->update([$column => $curriculumSubject->id]);
        }

        $moved['nilais'] += $this->moveUniqueRows(
            table: 'nilais',
            importedSubject: $importedSubject,
            curriculumSubject: $curriculumSubject,
            uniqueColumns: ['tahun_ajaran_id', 'siswa_id', 'mapel_id'],
            valueColumns: [
                'nilai_tugas',
                'nilai_uts',
                'nilai_uas',
                'nilai_akhir',
                'capaian_kompetensi',
                'catatan',
            ],
        );
        $moved['nilai_gurus'] += $this->moveUniqueRows(
            table: 'nilai_gurus',
            importedSubject: $importedSubject,
            curriculumSubject: $curriculumSubject,
            uniqueColumns: ['tahun_ajaran_id', 'siswa_id', 'kelas_id', 'mapel_id', 'guru_id'],
            valueColumns: ['nilai_akhir', 'capaian_kompetensi'],
        );

        foreach (self::PIVOT_TABLES as $table => $ownerColumn) {
            $moved[$table] += $this->movePivotRows(
                $table,
                $ownerColumn,
                $importedSubject,
                $curriculumSubject,
            );
        }
    }

    private function moveTeachingAssignments(
        MataPelajaran $importedSubject,
        MataPelajaran $curriculumSubject,
    ): int {
        $assignments = TugasMengajar::query()
            ->where('mapel_id', $importedSubject->id)
            ->lockForUpdate()
            ->get();

        foreach ($assignments as $assignment) {
            $identity = [
                'tahun_ajaran_id' => $assignment->tahun_ajaran_id,
                'guru_id' => $assignment->guru_id,
                'kelas_id' => $assignment->kelas_id,
                'mapel_id' => $curriculumSubject->id,
            ];
            $existingAssignment = TugasMengajar::query()
                ->where($identity)
                ->lockForUpdate()
                ->first();

            if ($existingAssignment === null) {
                $assignment->update(['mapel_id' => $curriculumSubject->id]);

                continue;
            }

            if ($this->hasOverlappingSchedules((int) $assignment->id, (int) $existingAssignment->id)) {
                throw new RuntimeException(
                    "Penugasan {$assignment->id} dan {$existingAssignment->id} memiliki jadwal bertumpang-tindih; transaksi dibatalkan agar sesi tidak terduplikasi.",
                );
            }

            DB::table('jadwals')
                ->where('tugas_mengajar_id', $assignment->id)
                ->update(['tugas_mengajar_id' => $existingAssignment->id]);

            $scheduledJp = (int) DB::table('jadwals')
                ->where('tugas_mengajar_id', $existingAssignment->id)
                ->sum('jumlah_jp');
            $mergedTarget = max(
                (int) $existingAssignment->jp_per_minggu,
                (int) $assignment->jp_per_minggu,
                $scheduledJp,
            );

            if ($mergedTarget > 255) {
                throw new RuntimeException(
                    "Target JP gabungan untuk penugasan {$existingAssignment->id} melebihi batas 255; transaksi dibatalkan.",
                );
            }

            $existingAssignment->update(['jp_per_minggu' => $mergedTarget]);
            $assignment->delete();
        }

        return $assignments->count();
    }

    private function hasOverlappingSchedules(int $importedAssignmentId, int $curriculumAssignmentId): bool
    {
        $importedSchedules = DB::table('jadwals')
            ->where('tugas_mengajar_id', $importedAssignmentId)
            ->get(['hari', 'jam_mulai', 'jam_selesai']);
        $curriculumSchedules = DB::table('jadwals')
            ->where('tugas_mengajar_id', $curriculumAssignmentId)
            ->get(['hari', 'jam_mulai', 'jam_selesai']);

        foreach ($importedSchedules as $importedSchedule) {
            foreach ($curriculumSchedules as $curriculumSchedule) {
                if (
                    $importedSchedule->hari === $curriculumSchedule->hari
                    && $importedSchedule->jam_mulai < $curriculumSchedule->jam_selesai
                    && $importedSchedule->jam_selesai > $curriculumSchedule->jam_mulai
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $uniqueColumns
     * @param  array<int, string>  $valueColumns
     */
    private function moveUniqueRows(
        string $table,
        MataPelajaran $importedSubject,
        MataPelajaran $curriculumSubject,
        array $uniqueColumns,
        array $valueColumns,
    ): int {
        $rows = DB::table($table)
            ->where('mapel_id', $importedSubject->id)
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $identity = [];

            foreach ($uniqueColumns as $column) {
                $identity[$column] = $column === 'mapel_id'
                    ? $curriculumSubject->id
                    : $row->{$column};
            }

            $existingRow = DB::table($table)->where($identity)->first();

            if ($existingRow !== null) {
                foreach ($valueColumns as $column) {
                    if (! $this->valuesMatch($row->{$column}, $existingRow->{$column})) {
                        throw new RuntimeException(
                            "Tidak dapat menggabungkan {$importedSubject->kode_mapel} ke {$curriculumSubject->kode_mapel}: data berbeda pada {$table} ID {$row->id} dan {$existingRow->id}; seluruh transaksi dibatalkan.",
                        );
                    }
                }

                DB::table($table)->where('id', $row->id)->delete();

                continue;
            }

            DB::table($table)
                ->where('id', $row->id)
                ->update(['mapel_id' => $curriculumSubject->id]);
        }

        return $rows->count();
    }

    private function valuesMatch(mixed $first, mixed $second): bool
    {
        if ($first === null || $second === null) {
            return $first === $second;
        }

        if (is_numeric($first) && is_numeric($second)) {
            return number_format((float) $first, 4, '.', '')
                === number_format((float) $second, 4, '.', '');
        }

        return (string) $first === (string) $second;
    }

    private function movePivotRows(
        string $table,
        string $ownerColumn,
        MataPelajaran $importedSubject,
        MataPelajaran $curriculumSubject,
    ): int {
        $rows = DB::table($table)
            ->where('mata_pelajaran_id', $importedSubject->id)
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $matchingCurriculumRow = DB::table($table)
                ->where($ownerColumn, $row->{$ownerColumn})
                ->where('mata_pelajaran_id', $curriculumSubject->id)
                ->exists();

            if ($matchingCurriculumRow) {
                DB::table($table)->where('id', $row->id)->delete();

                continue;
            }

            DB::table($table)
                ->where('id', $row->id)
                ->update(['mata_pelajaran_id' => $curriculumSubject->id]);
        }

        return $rows->count();
    }
}
