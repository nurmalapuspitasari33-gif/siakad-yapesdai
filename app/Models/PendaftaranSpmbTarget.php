<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'pendaftaran_spmb_id',
    'kelas_id',
    'unit',
    'no_pendaftaran',
    'status_seleksi',
    'kategori_daftar_ulang',
    'diterima_at',
    'notifikasi_penerimaan_dilihat',
])]
class PendaftaranSpmbTarget extends Model
{
    public const CATEGORIES = [
        'reguler' => 'Reguler',
        'pondok_pesantren_al_fiel_kesugihan' => 'Pondok Pesantren Al Fiel Kesugihan',
    ];

    public static function defaultCategoryForUnit(string $unit): string
    {
        return $unit === 'ponpes'
            ? 'pondok_pesantren_al_fiel_kesugihan'
            : 'reguler';
    }

    public static function generateNoPendaftaran(string $unit): string
    {
        if (! array_key_exists($unit, SpmbContent::UNITS)) {
            throw new \InvalidArgumentException('Unit pendaftaran SPMB tidak valid.');
        }

        do {
            $number = 'SPMB-'.now()->format('Y').'-'.Str::upper($unit).'-'.Str::upper(Str::random(8));
        } while (static::query()->where('no_pendaftaran', $number)->exists());

        return $number;
    }

    protected function casts(): array
    {
        return [
            'diterima_at' => 'datetime',
            'notifikasi_penerimaan_dilihat' => 'boolean',
        ];
    }

    public function pendaftaranSpmb(): BelongsTo
    {
        return $this->belongsTo(PendaftaranSpmb::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }
}
