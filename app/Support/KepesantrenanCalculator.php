<?php

namespace App\Support;

use Illuminate\Support\Collection;

class KepesantrenanCalculator
{
    public function summarize(Collection $activeMonths, Collection $attendance): array
    {
        $attendanceByMonth = $attendance->keyBy('bulan');
        $targetDhuha = (int) $activeMonths->sum('target_dhuha');
        $targetDhuhur = (int) $activeMonths->sum('target_dhuhur');
        $presentDhuha = (int) $attendanceByMonth->sum('hadir_dhuha');
        $presentDhuhur = (int) $attendanceByMonth->sum('hadir_dhuhur');
        $dhuhaPercentage = $this->percentage($presentDhuha, $targetDhuha);
        $dhuhurPercentage = $this->percentage($presentDhuhur, $targetDhuhur);
        $averagePercentage = (int) round(($dhuhaPercentage + $dhuhurPercentage) / 2);
        $dhuhaGrade = $this->grade($dhuhaPercentage);
        $dhuhurGrade = $this->grade($dhuhurPercentage);
        $averageGrade = $this->grade($averagePercentage);

        return [
            'hadir_dhuha' => $presentDhuha,
            'target_dhuha' => $targetDhuha,
            'persentase_dhuha' => $dhuhaPercentage,
            'predikat_dhuha' => $dhuhaGrade['predikat'],
            'keterangan_dhuha' => $dhuhaGrade['keterangan'],
            'hadir_dhuhur' => $presentDhuhur,
            'target_dhuhur' => $targetDhuhur,
            'persentase_dhuhur' => $dhuhurPercentage,
            'predikat_dhuhur' => $dhuhurGrade['predikat'],
            'keterangan_dhuhur' => $dhuhurGrade['keterangan'],
            'persentase_rata_rata' => $averagePercentage,
            ...$averageGrade,
            'predikat_akhlak' => $averageGrade['label'],
            'predikat_kepribadian' => $averageGrade['label'],
        ];
    }

    private function grade(int $percentage): array
    {
        return match (true) {
            $percentage >= 76 => ['predikat' => 'A', 'keterangan' => 'Sangat Aktif', 'label' => 'Sangat Baik'],
            $percentage >= 51 => ['predikat' => 'B', 'keterangan' => 'Aktif', 'label' => 'Baik'],
            $percentage >= 26 => ['predikat' => 'C', 'keterangan' => 'Cukup Aktif', 'label' => 'Cukup Baik'],
            default => ['predikat' => 'D', 'keterangan' => 'Kurang Aktif', 'label' => 'Kurang Baik'],
        };
    }

    public function reportDescriptions(
        Collection $activeMonths,
        Collection $attendance,
        ?string $templateAkhlak,
        ?string $templateKepribadian,
    ): array {
        $summary = $this->summarize($activeMonths, $attendance);

        return [
            ...$summary,
            'akhlak' => $this->applyTemplate($templateAkhlak, $summary['predikat_akhlak']),
            'kepribadian' => $this->applyTemplate($templateKepribadian, $summary['predikat_kepribadian']),
        ];
    }

    public function terbilang(int $value): string
    {
        if ($value < 0 || $value > 100) {
            throw new \InvalidArgumentException('Nilai harus berada pada rentang 0 sampai 100.');
        }

        return $this->capitalize($this->numberWords($value));
    }

    public function defaultTemplateAkhlak(): string
    {
        return 'Memiliki Akhlak meliputi Sopan Santun, Kejujuran, dan Pelaksanaan Ibadah yang {predikat} dalam Proses Pembelajaran di Sekolah';
    }

    public function defaultTemplateKepribadian(): string
    {
        return 'Memiliki Kepribadian meliputi Kedisiplinan, Kebersihan, dan Tanggung Jawab yang {predikat} dalam Proses Pembelajaran di Sekolah';
    }

    private function percentage(int $present, int $target): int
    {
        return $target > 0 ? (int) min(100, round(($present / $target) * 100)) : 0;
    }

    private function applyTemplate(?string $template, string $label): string
    {
        return str_replace('{predikat}', $label, $template ?? '');
    }

    private function numberWords(int $value): string
    {
        $ones = [
            0 => 'nol',
            1 => 'satu',
            2 => 'dua',
            3 => 'tiga',
            4 => 'empat',
            5 => 'lima',
            6 => 'enam',
            7 => 'tujuh',
            8 => 'delapan',
            9 => 'sembilan',
        ];

        return match (true) {
            $value < 10 => $ones[$value],
            $value === 10 => 'sepuluh',
            $value === 11 => 'sebelas',
            $value < 20 => $ones[$value - 10].' belas',
            $value < 100 && $value % 10 === 0 => $ones[intdiv($value, 10)].' puluh',
            $value < 100 => $ones[intdiv($value, 10)].' puluh '.$ones[$value % 10],
            default => 'seratus',
        };
    }

    private function capitalize(string $words): string
    {
        return mb_convert_case($words, MB_CASE_TITLE, 'UTF-8');
    }
}
