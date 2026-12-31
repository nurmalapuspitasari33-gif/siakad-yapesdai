<?php

namespace App\Support;

class ClassNameSorter
{
    private const LEVEL_ORDER = [
        'X' => 0,
        'XI' => 1,
        'XII' => 2,
    ];

    private const PROGRAM_ORDER = [
        'AK' => 0,
        'AKL' => 0,
        'TF' => 1,
        'FI' => 1,
        'TO' => 2,
        'TKR' => 2,
        'TSM' => 3,
    ];

    public static function compare(string $first, string $second): int
    {
        $firstParts = self::parse($first);
        $secondParts = self::parse($second);
        $firstLevel = self::LEVEL_ORDER[$firstParts['level']] ?? PHP_INT_MAX;
        $secondLevel = self::LEVEL_ORDER[$secondParts['level']] ?? PHP_INT_MAX;
        $firstProgram = self::PROGRAM_ORDER[$firstParts['program']] ?? PHP_INT_MAX;
        $secondProgram = self::PROGRAM_ORDER[$secondParts['program']] ?? PHP_INT_MAX;

        if ($firstLevel !== $secondLevel) {
            return $firstLevel <=> $secondLevel;
        }
        if ($firstProgram !== $secondProgram) {
            return $firstProgram <=> $secondProgram;
        }
        if ($firstParts['number'] !== $secondParts['number']) {
            return $firstParts['number'] <=> $secondParts['number'];
        }

        return strnatcasecmp($firstParts['normalized'], $secondParts['normalized']);
    }

    /**
     * @return array{level: string, program: string, number: int, normalized: string}
     */
    private static function parse(string $name): array
    {
        $normalized = mb_strtoupper((string) preg_replace('/\s+/', ' ', trim($name)));
        $level = '';
        $remainder = $normalized;

        if (preg_match('/^(XII|XI|X)(?:\s+|$)/', $normalized, $levelMatch) === 1) {
            $level = $levelMatch[1];
            $remainder = trim(substr($normalized, strlen($level)));
        }

        $program = '';
        if (preg_match('/^([A-Z]+)(?:\s+|-|$)/', $remainder, $programMatch) === 1) {
            $program = $programMatch[1];
        }

        $number = 0;
        if (preg_match('/(?:\s+|-)?(\d+)\s*$/', $remainder, $numberMatch) === 1) {
            $number = (int) $numberMatch[1];
        }

        return [
            'level' => $level,
            'program' => $program,
            'number' => $number,
            'normalized' => $normalized,
        ];
    }
}
