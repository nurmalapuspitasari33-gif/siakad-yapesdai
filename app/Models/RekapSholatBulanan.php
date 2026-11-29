<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'siswa_id',
    'kelas_id',
    'tahun_ajaran_id',
    'semester',
    'bulan',
    'hadir_dhuha',
    'hadir_dhuhur',
])]
class RekapSholatBulanan extends Model
{
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'hadir_dhuha' => 'integer',
            'hadir_dhuhur' => 'integer',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
