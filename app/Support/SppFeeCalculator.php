<?php

namespace App\Support;

use App\Models\Siswa;

class SppFeeCalculator
{
    /**
     * @return array{
     *     tarif_normal: int,
     *     potongan_program_persen: int,
     *     potongan_program: int,
     *     potongan_beasiswa: int,
     *     nominal_setelah_potongan: int
     * }
     */
    public function breakdown(Siswa $siswa, int $baseAmountInCents): array
    {
        $baseAmountInCents = max(0, $baseAmountInCents);
        $programDiscountPercent = match ($siswa->tipe_program) {
            'santri_internal' => 100,
            'santri_eksternal' => 30,
            default => 0,
        };
        $amountAfterProgramDiscount = (int) round(
            $baseAmountInCents * (100 - $programDiscountPercent) / 100,
        );
        $programDiscountInCents = $baseAmountInCents - $amountAfterProgramDiscount;
        $kategoriBeasiswa = $siswa->kategoriBeasiswa;
        $scholarshipDiscountInCents = 0;

        if ($kategoriBeasiswa?->is_afirmasi) {
            $scholarshipDiscountInCents = $amountAfterProgramDiscount;
        } elseif ($kategoriBeasiswa) {
            $scholarshipDiscountInCents = $kategoriBeasiswa->jenis_potongan === 'persen'
                ? (int) round($amountAfterProgramDiscount * (float) $kategoriBeasiswa->nilai_potongan / 100)
                : (int) round((float) $kategoriBeasiswa->nilai_potongan * 100);
            $scholarshipDiscountInCents = min(
                $amountAfterProgramDiscount,
                $scholarshipDiscountInCents,
            );
        }

        return [
            'tarif_normal' => $baseAmountInCents,
            'potongan_program_persen' => $programDiscountPercent,
            'potongan_program' => $programDiscountInCents,
            'potongan_beasiswa' => $scholarshipDiscountInCents,
            'nominal_setelah_potongan' => max(
                0,
                $amountAfterProgramDiscount - $scholarshipDiscountInCents,
            ),
        ];
    }

    public function amountInCents(Siswa $siswa, int $baseAmountInCents): int
    {
        return $this->breakdown($siswa, $baseAmountInCents)['nominal_setelah_potongan'];
    }
}
