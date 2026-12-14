<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'nama_sekolah',
    'npsn',
    'alamat',
    'tempat_rapor',
    'tanggal_rapor',
    'tanggal_diterima_default',
    'tanggal_ttd_identitas',
    'status_rilis_rapor',
    'telepon',
    'email',
    'kepala_sekolah',
    'niky_kepala_sekolah',
    'logo_path',
    'logo_cover_rapor_path',
    'template_kokurikuler',
    'tarif_spp_reguler',
    'tarif_praktikum',
    'nominal_daftar_ulang_reguler',
    'nominal_daftar_ulang_pondok',
])]
class PengaturanSekolah extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal_rapor' => 'date',
            'tanggal_diterima_default' => 'date',
            'tanggal_ttd_identitas' => 'date',
            'tarif_spp_reguler' => 'decimal:2',
            'tarif_praktikum' => 'decimal:2',
            'nominal_daftar_ulang_reguler' => 'decimal:2',
            'nominal_daftar_ulang_pondok' => 'decimal:2',
        ];
    }
}
