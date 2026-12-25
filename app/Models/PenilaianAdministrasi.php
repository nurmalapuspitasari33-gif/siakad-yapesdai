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
    'siswa_id',
    'tp1',
    'tp2',
    'tp3',
    'tp4',
    'tp5',
    'lm1_tes',
    'lm1_nontes',
    'lm2_tes',
    'lm2_nontes',
    'lm3_tes',
    'lm3_nontes',
    'lm4_tes',
    'lm4_nontes',
    'lm5_tes',
    'lm5_nontes',
    'tengah_semester',
    'akhir_semester',
    'deskripsi_capaian',
])]
class PenilaianAdministrasi extends Model
{
    protected $table = 'penilaian_administrasi';

    protected function casts(): array
    {
        return [
            'tp1' => 'integer',
            'tp2' => 'integer',
            'tp3' => 'integer',
            'tp4' => 'integer',
            'tp5' => 'integer',
            'lm1_tes' => 'integer',
            'lm1_nontes' => 'integer',
            'lm2_tes' => 'integer',
            'lm2_nontes' => 'integer',
            'lm3_tes' => 'integer',
            'lm3_nontes' => 'integer',
            'lm4_tes' => 'integer',
            'lm4_nontes' => 'integer',
            'lm5_tes' => 'integer',
            'lm5_nontes' => 'integer',
            'tengah_semester' => 'integer',
            'akhir_semester' => 'integer',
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

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
