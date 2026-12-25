<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_ajaran_id',
    'semester',
    'kelas_id',
    'mapel_id',
    'guru_id',
    'tp1_deskripsi',
    'tp2_deskripsi',
    'tp3_deskripsi',
    'tp4_deskripsi',
    'tp5_deskripsi',
    'lm1_deskripsi',
    'lm2_deskripsi',
    'lm3_deskripsi',
    'lm4_deskripsi',
    'lm5_deskripsi',
])]
class PenilaianAdministrasiMateri extends Model
{
    protected $table = 'penilaian_administrasi_materi';

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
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
