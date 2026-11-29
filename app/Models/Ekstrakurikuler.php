<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama_ekstra',
    'is_aktif',
])]
class Ekstrakurikuler extends Model
{
    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function penugasanPembinaEkstras(): HasMany
    {
        return $this->hasMany(PenugasanPembinaEkstra::class);
    }
}
