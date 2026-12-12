<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['program_keahlian_id', 'kode_konsentrasi', 'nama_konsentrasi', 'tujuan_pembelajaran_pkl'])]
class KonsentrasiKeahlian extends Model
{
    protected function casts(): array
    {
        return [
            'tujuan_pembelajaran_pkl' => 'array',
        ];
    }

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class);
    }

    public function mataPelajarans(): BelongsToMany
    {
        return $this->belongsToMany(
            MataPelajaran::class,
            'konsentrasi_keahlian_mata_pelajaran',
            'konsentrasi_keahlian_id',
            'mata_pelajaran_id',
        )
            ->withPivot('urutan', 'kkm')
            ->withTimestamps()
            ->orderByPivot('urutan')
            ->orderBy('nama_mapel');
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function pendaftaranSpmbs(): HasMany
    {
        return $this->hasMany(PendaftaranSpmb::class);
    }

    public function penugasanKaprog(): HasOne
    {
        return $this->hasOne(PenugasanKaprogKonsentrasi::class);
    }
}
