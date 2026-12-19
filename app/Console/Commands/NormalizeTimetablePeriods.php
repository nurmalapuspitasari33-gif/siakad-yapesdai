<?php

namespace App\Console\Commands;

use App\Services\Timetable\TimetablePeriodNormalizer;
use Illuminate\Console\Command;
use RuntimeException;

class NormalizeTimetablePeriods extends Command
{
    protected $signature = 'timetable:normalize-periods {--dry-run : Tampilkan perubahan tanpa menulis ke database}';

    protected $description = 'Normalisasi slot timetable menjadi satu JP dan remap referensi yang terkait.';

    public function handle(TimetablePeriodNormalizer $normalizer): int
    {
        try {
            $summary = $normalizer->normalize((bool) $this->option('dry-run'));
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ((bool) $this->option('dry-run')) {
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
            (bool) $this->option('dry-run') ? 'Rencana normalisasi' : 'Normalisasi selesai',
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
}
