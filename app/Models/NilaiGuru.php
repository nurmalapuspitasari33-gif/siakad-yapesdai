<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'tahun_ajaran_id',
    'siswa_id',
    'kelas_id',
    'mapel_id',
    'guru_id',
    'nilai_akhir',
    'capaian_kompetensi',
])]
class NilaiGuru extends Model
{
    /**
     * @param  iterable<NilaiGuru>  $contributions
     */
    public static function combineCompetencyDescriptions(iterable $contributions): ?string
    {
        $descriptions = collect($contributions)
            ->map(fn (NilaiGuru $contribution): ?string => $contribution->capaian_kompetensi)
            ->filter(fn (?string $description): bool => filled($description))
            ->flatMap(function (string $description): array {
                $sentences = preg_split('/(?<=[.!?;])\s+|\R+/', trim($description), -1, PREG_SPLIT_NO_EMPTY);

                if ($sentences === false) {
                    throw new \RuntimeException('Unable to split competency descriptions.');
                }

                return $sentences;
            })
            ->map(fn (string $sentence): string => trim($sentence))
            ->filter(fn (string $sentence): bool => $sentence !== '')
            ->unique(function (string $sentence): string {
                $normalizedSentence = preg_replace('/\s+/', ' ', $sentence) ?? $sentence;

                return rtrim(Str::lower($normalizedSentence), " \t\n\r\0\x0B.,!?;:");
            })
            ->values();

        return $descriptions->isNotEmpty() ? $descriptions->implode(' ') : null;
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }
}
