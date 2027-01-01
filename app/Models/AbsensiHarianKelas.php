<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun_ajaran_id',
    'semester',
    'kelas_id',
    'siswa_id',
    'tanggal',
    'status',
    'keterangan',
    'dicatat_oleh',
    'menit_terlambat',
    'catatan_piket',
    'updated_by',
])]
class AbsensiHarianKelas extends Model
{
    protected $table = 'absensi_harian_kelas';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'menit_terlambat' => 'integer',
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

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function absensiJpPikets(): HasMany
    {
        return $this->hasMany(AbsensiJpPiket::class);
    }
}
