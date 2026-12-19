<?php

namespace App\Support;

use DateTimeImmutable;
use InvalidArgumentException;

class TimetablePeriodSchedule
{
    public const ACTIVE_DAYS = [
        'senin',
        'selasa',
        'rabu',
        'kamis',
        'jumat',
        'sabtu',
    ];

    /**
     * @var array<int, array{start_time: string, end_time: string, period_type: string}>
     */
    public const NON_KBM_PERIODS = [
        ['start_time' => '07:00', 'end_time' => '07:40', 'period_type' => 'ceremony'],
        ['start_time' => '09:40', 'end_time' => '10:00', 'period_type' => 'prayer'],
        ['start_time' => '12:00', 'end_time' => '12:30', 'period_type' => 'prayer'],
    ];

    public static function singlePeriodMinutes(string $day, string $startTime): int
    {
        return $day === 'jumat' && $startTime === '10:00' ? 60 : 40;
    }

    public static function periodNumber(string $startTime, int $fallback = 1): int
    {
        $periodIndex = array_search($startTime, JadwalTimeCalculator::JAM_KE_MULAI, true);

        return $periodIndex === false ? $fallback : $periodIndex + 1;
    }

    public static function durationMinutes(string $startTime, string $endTime): int
    {
        return self::minutes($endTime) - self::minutes($startTime);
    }

    public static function overlapsNonKbm(string $startTime, string $endTime): bool
    {
        foreach (self::NON_KBM_PERIODS as $period) {
            if (
                self::minutes($startTime) < self::minutes($period['end_time'])
                && self::minutes($endTime) > self::minutes($period['start_time'])
            ) {
                return true;
            }
        }

        return false;
    }

    public static function nextLessonStart(string $day, string $startTime): ?string
    {
        $startIndex = array_search($startTime, JadwalTimeCalculator::JAM_KE_MULAI, true);

        if ($startIndex !== false) {
            for ($index = $startIndex + 1; $index < count(JadwalTimeCalculator::JAM_KE_MULAI); $index++) {
                $candidate = JadwalTimeCalculator::JAM_KE_MULAI[$index];

                if ($day === 'jumat' && $candidate > '10:00') {
                    return null;
                }

                if (! self::isInsideNonKbm($candidate)) {
                    return $candidate;
                }
            }

            return null;
        }

        if ($day === 'jumat') {
            return null;
        }

        $candidate = self::formatMinutes(
            self::minutes($startTime) + self::singlePeriodMinutes($day, $startTime),
        );

        foreach (self::NON_KBM_PERIODS as $period) {
            if (
                self::minutes($candidate) >= self::minutes($period['start_time'])
                && self::minutes($candidate) < self::minutes($period['end_time'])
            ) {
                $candidate = $period['end_time'];
            }
        }

        return $candidate;
    }

    public static function periodEnd(string $day, string $startTime): string
    {
        return self::formatMinutes(
            self::minutes($startTime) + self::singlePeriodMinutes($day, $startTime),
        );
    }

    private static function isInsideNonKbm(string $time): bool
    {
        foreach (self::NON_KBM_PERIODS as $period) {
            if (
                self::minutes($time) >= self::minutes($period['start_time'])
                && self::minutes($time) < self::minutes($period['end_time'])
            ) {
                return true;
            }
        }

        return false;
    }

    private static function minutes(string $time): int
    {
        $parsed = DateTimeImmutable::createFromFormat('!H:i', substr($time, 0, 5));

        if ($parsed === false) {
            throw new InvalidArgumentException('Waktu slot harus menggunakan format HH:MM.');
        }

        return ((int) $parsed->format('H') * 60) + (int) $parsed->format('i');
    }

    private static function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
