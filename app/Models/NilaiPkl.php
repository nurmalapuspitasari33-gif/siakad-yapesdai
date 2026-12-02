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
    'tujuan_pembelajaran_pkl',
    'skor_tujuan_pembelajaran',
    'tempat_pkl',
    'tanggal_mulai',
    'tanggal_selesai',
    'nama_pembimbing',
    'nama_instruktur',
    'tp1_skor',
    'tp1_deskripsi',
    'tp2_skor',
    'tp2_deskripsi',
    'tp3_skor',
    'tp3_deskripsi',
    'tp4_skor',
    'tp4_deskripsi',
    'catatan_pkl',
    'sakit',
    'izin',
    'tanpa_keterangan',
    'catatan_wali_kelas',
])]
class NilaiPkl extends Model
{
    protected $table = 'nilai_pkl';

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tujuan_pembelajaran_pkl' => 'array',
            'skor_tujuan_pembelajaran' => 'array',
            'tp1_skor' => 'integer',
            'tp2_skor' => 'integer',
            'tp3_skor' => 'integer',
            'tp4_skor' => 'integer',
            'sakit' => 'integer',
            'izin' => 'integer',
            'tanpa_keterangan' => 'integer',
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
