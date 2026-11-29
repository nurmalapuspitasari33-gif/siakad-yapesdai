<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_ajaran_id',
    'semester',
    'bulan',
    'nama_bulan',
    'is_aktif',
    'target_dhuha',
    'target_dhuhur',
])]
class PengaturanBulanSholat extends Model
{
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'is_aktif' => 'boolean',
            'target_dhuha' => 'integer',
            'target_dhuhur' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
