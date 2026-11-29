<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'siswa_id',
    'mapel_pesantren_id',
    'kelas_id',
    'tahun_ajaran_id',
    'semester',
    'nilai_akhir',
])]
class NilaiPesantren extends Model
{
    protected function casts(): array
    {
        return ['nilai_akhir' => 'integer'];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function mapelPesantren(): BelongsTo
    {
        return $this->belongsTo(MapelPesantren::class);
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
