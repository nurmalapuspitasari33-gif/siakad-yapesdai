<?php

namespace App\Models;

use App\Enums\KelompokMapel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_mapel', 'kode_mapel', 'kkm', 'is_active', 'kelompok_mapel'])]
class MapelPesantren extends Model
{
    protected $attributes = [
        'kelompok_mapel' => KelompokMapel::Kepesantrenan->value,
    ];

    protected function casts(): array
    {
        return [
            'kkm' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function tingkat(): HasMany
    {
        return $this->hasMany(MapelPesantrenTingkat::class);
    }

    public function penugasanGuru(): HasMany
    {
        return $this->hasMany(PenugasanGuruPesantren::class);
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(NilaiPesantren::class);
    }
}
