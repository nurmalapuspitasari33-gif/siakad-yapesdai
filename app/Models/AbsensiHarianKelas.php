<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_ajaran_id',
    'semester',
    'kelas_id',
    'siswa_id',
    'tanggal',
    'status',
    'keterangan',
    'dicatat_oleh',
])]
class AbsensiHarianKelas extends Model
{
    protected $table = 'absensi_harian_kelas';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'dicatat_oleh');
    }
}
