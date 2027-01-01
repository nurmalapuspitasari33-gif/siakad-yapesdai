<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'absensi_harian_kelas_id',
    'tanggal',
    'kelas_id',
    'siswa_id',
    'jp_ke',
    'status',
    'catatan',
    'updated_by',
])]
class AbsensiJpPiket extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jp_ke' => 'integer',
        ];
    }

    public function absensiHarianKelas(): BelongsTo
    {
        return $this->belongsTo(AbsensiHarianKelas::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
