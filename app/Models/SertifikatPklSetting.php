<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'konsentrasi_keahlian_id',
    'nomor_awal',
    'tempat_terbit',
    'tanggal_terbit',
    'bg_sertifikat_depan',
    'bg_sertifikat_belakang',
])]
class SertifikatPklSetting extends Model
{
    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class);
    }

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
        ];
    }
}
