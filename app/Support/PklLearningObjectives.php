<?php

namespace App\Support;

use App\Models\NilaiPkl;

class PklLearningObjectives
{
    public const DEFAULT_OBJECTIVES = [
        [
            'tujuan' => 'Menerapkan soft skill yang dibutuhkan dalam dunia kerja',
            'deskripsi' => 'Menunjukkan soft skill yang dibutuhkan dalam dunia kerja.',
        ],
        [
            'tujuan' => 'Menerapkan norma, POS dan K3LH yang ada pada dunia kerja',
            'deskripsi' => 'Menerapkan norma, prosedur operasional, dan K3LH di lingkungan kerja.',
        ],
        [
            'tujuan' => 'Menerapkan kompetensi teknis yang sudah dipelajari di sekolah dan/atau baru dipelajari pada dunia kerja',
            'deskripsi' => 'Menguasai kompetensi teknis sesuai konsentrasi keahlian.',
        ],
        [
            'tujuan' => 'Memahami alur bisnis dunia kerja tempat PKL',
            'deskripsi' => 'Memahami alur bisnis di tempat PKL.',
        ],
    ];

    /**
     * @param  array<int, array<string, mixed>>|null  $objectives
     * @return array<int, array{tujuan: string, deskripsi: string}>
     */
    public static function normalize(?array $objectives): array
    {
        if ($objectives === null || $objectives === []) {
            return self::DEFAULT_OBJECTIVES;
        }

        return array_values(array_map(
            fn (array $objective): array => [
                'tujuan' => (string) ($objective['tujuan'] ?? ''),
                'deskripsi' => (string) ($objective['deskripsi'] ?? ''),
            ],
            $objectives,
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $configuredObjectives
     * @return array<int, array{nomor: int, tujuan: string, skor: int|null, deskripsi: string}>
     */
    public static function forReport(?array $configuredObjectives, ?NilaiPkl $record): array
    {
        $objectives = self::normalize($record?->tujuan_pembelajaran_pkl ?? $configuredObjectives);
        $scores = $record?->skor_tujuan_pembelajaran ?? [];

        return array_map(
            fn (array $objective, int $index): array => [
                'nomor' => $index + 1,
                'tujuan' => $objective['tujuan'],
                'skor' => $scores[$index] ?? $record?->{'tp'.($index + 1).'_skor'},
                'deskripsi' => $objective['deskripsi'] !== ''
                    ? $objective['deskripsi']
                    : (string) ($record?->{'tp'.($index + 1).'_deskripsi'} ?? ''),
            ],
            $objectives,
            array_keys($objectives),
        );
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $configuredObjectives
     */
    public static function scoresComplete(?NilaiPkl $record, ?array $configuredObjectives): bool
    {
        if ($record === null) {
            return false;
        }

        $objectives = self::normalize($record->tujuan_pembelajaran_pkl ?? $configuredObjectives);
        $scores = $record->skor_tujuan_pembelajaran ?? [];

        foreach (array_keys($objectives) as $index) {
            $score = $scores[$index] ?? $record->{'tp'.($index + 1).'_skor'};

            if ($score === null || $score === '') {
                return false;
            }
        }

        return $objectives !== [];
    }
}
