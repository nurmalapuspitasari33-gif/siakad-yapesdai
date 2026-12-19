<?php

namespace App\Console\Commands;

use App\Models\TahunAjaran;
use App\Services\Timetable\TimetablePeriodNormalizer;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class NormalizeTimetablePeriods extends Command
{
    protected $signature = 'timetable:normalize-periods
        {--dry-run : Tampilkan perubahan tanpa menulis ke database}
        {--tahun-ajaran= : Nama (YYYY/YYYY) atau ID tahun ajaran}
        {--semester= : Semester target (ganjil atau genap)}
        {--init : Isi pola standar hanya jika semester target masih kosong}';

    protected $description = 'Normalisasi slot timetable menjadi satu JP dan remap referensi yang terkait.';

    public function handle(TimetablePeriodNormalizer $normalizer): int
    {
        $yearOption = $this->option('tahun-ajaran');
        $semesterOption = $this->option('semester');
        $isDryRun = (bool) $this->option('dry-run');
        $shouldInitialize = (bool) $this->option('init');

        if (($yearOption === null) !== ($semesterOption === null)) {
            $this->error('Opsi --tahun-ajaran dan --semester harus digunakan bersama.');

            return self::FAILURE;
        }

        if ($semesterOption !== null && ! in_array($semesterOption, ['ganjil', 'genap'], true)) {
            $this->error('Opsi --semester hanya menerima ganjil atau genap.');

            return self::FAILURE;
        }

        $term = $yearOption === null
            ? null
            : $this->resolveTerm((string) $yearOption, (string) $semesterOption);

        if ($yearOption !== null && $term === null) {
            $this->error('Tahun ajaran dan semester target tidak ditemukan.');

            return self::FAILURE;
        }

        if ($shouldInitialize && $term === null) {
            $this->error('Opsi --init wajib disertai --tahun-ajaran dan --semester.');

            return self::FAILURE;
        }

        try {
            $summary = $shouldInitialize
                ? $normalizer->initializeEmptyTerm($term, $isDryRun)
                : $normalizer->normalize(
                    $isDryRun,
                    $term ? (int) $term->academic_year_id : null,
                    $term?->semester,
                );
        } catch (ValidationException $exception) {
            $this->error((string) collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($isDryRun) {
            $this->warn('DRY-RUN: tidak ada data yang diubah.');
        }

        foreach ($summary['scopes'] as $scope) {
            $this->line(sprintf(
                'TA %d %s %s: %d → %d slot (%d JP, %d non-KBM); hapus %d, tambah %d; remap %d constraint dan %d entri.',
                $scope['academic_year_id'],
                $scope['semester'],
                ucfirst($scope['day']),
                $scope['before'],
                $scope['after'],
                $scope['lessons'],
                $scope['non_kbm'],
                $scope['removed'],
                $scope['added'],
                $scope['constraints_remapped'],
                $scope['entries_remapped'],
            ));
        }

        $this->info(sprintf(
            '%s: %d → %d slot; %d JP KBM dan %d non-KBM; %d constraint dan %d entri diremap.',
            $isDryRun ? 'Rencana normalisasi' : 'Normalisasi selesai',
            $summary['totals']['before'],
            $summary['totals']['after'],
            $summary['totals']['lessons'],
            $summary['totals']['non_kbm'],
            $summary['totals']['constraints_remapped'],
            $summary['totals']['entries_remapped'],
        ));
        $this->comment('Data jadwals resmi tidak disentuh.');

        return self::SUCCESS;
    }

    private function resolveTerm(string $yearOption, string $semester): ?TahunAjaran
    {
        $query = TahunAjaran::query()->where('semester', $semester);

        if (ctype_digit($yearOption)) {
            $query->whereKey((int) $yearOption);
        } else {
            $query->where('nama_tahun', $yearOption);
        }

        return $query->first();
    }
}
