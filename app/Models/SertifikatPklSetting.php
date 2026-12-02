<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'konsentrasi_keahlian_id',
    'nomor_awal',
    'tempat_terbit',
    'tanggal_terbit',
    'bg_sertifikat_depan',
    'bg_sertifikat_belakang',
    'custom_font_path',
    'layout_depan',
    'layout_belakang',
])]
class SertifikatPklSetting extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'layout_depan' => 'array',
            'layout_belakang' => 'array',
        ];
    }
}
