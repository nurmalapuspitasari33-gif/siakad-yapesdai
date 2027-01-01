<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'nomor_surat',
    'jenis',
    'tanggal',
    'jam',
    'siswa_id',
    'kelas_id',
    'menit_terlambat',
    'alasan',
    'guru_piket_id',
    'guru_bk_id',
    'status_kembali',
])]
class SuratIzinPiket extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'menit_terlambat' => 'integer',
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

    public function guruPiket(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_piket_id');
    }

    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_bk_id');
    }
}
