<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class JadwalTimeCalculator
{
    public const JAM_KE_MULAI = [
        '07:00',
        '07:40',
        '08:20',
        '09:00',
        '10:00',
        '10:40',
        '11:20',
        '12:30',
        '13:10',
    ];

    private const WAKTU_ISTIRAHAT = [
        ['mulai' => '09:40', 'selesai' => '10:00'],
        ['mulai' => '12:00', 'selesai' => '12:30'],
    ];

    public static function jamMulaiPeriode(int $jamKe): string
    {
        return self::JAM_KE_MULAI[$jamKe - 1]
            ?? throw new InvalidArgumentException('Nomor jam ke- tidak tersedia.');
    }

    public static function maksimalJamKe(string $hari): int
    {
        return $hari === 'jumat' ? 5 : 9;
    }

    public static function calculateEndTime(string $jamMulai, int $jumlahJp): string
    {
        $startMinutes = self::timeToMinutes($jamMulai);
        $endMinutes = $startMinutes + ($jumlahJp * 40);

        foreach (self::WAKTU_ISTIRAHAT as $waktuIstirahat) {
            $breakStart = self::timeToMinutes($waktuIstirahat['mulai']);
            $breakEnd = self::timeToMinutes($waktuIstirahat['selesai']);

            if ($startMinutes >= $breakStart && $startMinutes < $breakEnd) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Jam mulai tidak boleh berada pada waktu istirahat (09.40–10.00 atau 12.00–12.30).',
                ]);
            }

            if ($startMinutes < $breakEnd && $endMinutes > $breakStart) {
                $endMinutes += $breakEnd - $breakStart;
            }
        }

        if ($endMinutes >= 24 * 60) {
            throw ValidationException::withMessages([
                'jumlah_jp' => 'Durasi jadwal tidak boleh melewati pukul 24.00.',
            ]);
        }

        return sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60);
    }

    private static function timeToMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }
}
