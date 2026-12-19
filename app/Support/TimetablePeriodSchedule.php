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
     * @return array<int, array{
     *     start_time: string,
     *     end_time: string,
     *     period_type: string
     * }>
     */
    public static function nonKbmPeriods(string $day): array
    {
        if (! in_array($day, self::ACTIVE_DAYS, true)) {
            return [];
        }

        $periods = [];

        if (in_array($day, ['senin', 'sabtu'], true)) {
            $periods[] = [
                'start_time' => '07:00',
                'end_time' => '07:40',
                'period_type' => 'ceremony',
            ];
        }

        $periods[] = [
            'start_time' => '09:40',
            'end_time' => '10:00',
            'period_type' => 'prayer',
        ];

        if ($day !== 'jumat') {
            $periods[] = [
                'start_time' => '12:00',
                'end_time' => '12:30',
                'period_type' => 'prayer',
            ];
        }

        return $periods;
    }

    /**
     * @return array<int, string>
     */
    public static function lessonStartsForDay(string $day): array
    {
        if (! in_array($day, self::ACTIVE_DAYS, true)) {
            return [];
        }

        $starts = JadwalTimeCalculator::JAM_KE_MULAI;

        if (in_array($day, ['senin', 'sabtu'], true)) {
            array_shift($starts);
        }

        if ($day === 'jumat') {
            $starts = array_slice($starts, 0, 5);
        }

        return $starts;
    }

    /**
     * @return array<int, array{
     *     start_time: string,
     *     end_time: string,
     *     slot_type: string,
     *     period_type: string,
     *     period_number: int|null
     * }>
     */
    public static function dailyPeriods(string $day): array
    {
        $periods = [];

        foreach (self::lessonStartsForDay($day) as $startTime) {
            $periods[] = [
                'start_time' => $startTime,
                'end_time' => self::periodEnd($day, $startTime),
                'slot_type' => 'lesson',
                'period_type' => 'lesson',
                'period_number' => self::periodNumber($startTime),
            ];
        }

        foreach (self::nonKbmPeriods($day) as $period) {
            $periods[] = [
                ...$period,
                'slot_type' => 'break',
                'period_number' => null,
            ];
        }

        usort($periods, fn (array $left, array $right): int => (
            [$left['start_time'], $left['end_time']]
            <=> [$right['start_time'], $right['end_time']]
        ));

        return $periods;
    }

    public static function singlePeriodMinutes(string $day, string $startTime): int
    {
        if (! in_array($startTime, self::lessonStartsForDay($day), true)) {
            return 0;
        }

        if ($day === 'jumat' && $startTime === '10:00') {
            return 60;
        }

        return $startTime === '13:10' ? 35 : 40;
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

    public static function overlapsNonKbm(string $day, string $startTime, string $endTime): bool
    {
        foreach (self::nonKbmPeriods($day) as $period) {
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
        foreach (self::lessonStartsForDay($day) as $candidate) {
            if ($candidate > $startTime) {
                return $candidate;
            }
        }

        return null;
    }

    public static function periodEnd(string $day, string $startTime): string
    {
        $duration = self::singlePeriodMinutes($day, $startTime);

        if ($duration === 0) {
            throw new InvalidArgumentException('Waktu mulai tidak sesuai dengan slot pelajaran hari tersebut.');
        }

        return self::formatMinutes(self::minutes($startTime) + $duration);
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
