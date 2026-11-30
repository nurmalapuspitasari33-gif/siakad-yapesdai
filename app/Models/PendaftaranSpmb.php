<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'gelombang_spmb_id',
    'program_keahlian_id',
    'konsentrasi_keahlian_id',
    'no_pendaftaran',
    'asal_sekolah',
    'nisn',
    'berkas_path',
    'status_seleksi',
    'nis',
    'tempat_lahir',
    'tanggal_lahir',
    'jenis_kelamin',
    'agama',
    'status_keluarga',
    'anak_ke',
    'alamat_murid',
    'telepon_rumah',
    'sekolah_asal',
    'diterima_di_kelas',
    'tanggal_diterima',
    'nama_ayah',
    'nama_ibu',
    'alamat_ortu',
    'telepon_ortu',
    'pekerjaan_ayah',
    'pekerjaan_ibu',
    'nama_wali',
    'alamat_wali',
    'telepon_wali',
    'pekerjaan_wali',
    'foto_siswa_path',
    'ukuran_seragam',
    'tipe_program',
    'kategori_beasiswa_id',
    'kategori_daftar_ulang',
    'diterima_at',
    'notifikasi_penerimaan_dilihat',
])]
class PendaftaranSpmb extends Model
{
    public const TARGET_OPTIONS = [
        'smk' => [
            'label' => "SMK Al Mu'allim Kesugihan saja",
            'units' => ['smk'],
        ],
        'mts' => [
            'label' => 'MTs saja',
            'units' => ['mts'],
        ],
        'ma' => [
            'label' => 'MA / Ulya saja',
            'units' => ['ma'],
        ],
        'ponpes' => [
            'label' => 'Pondok Pesantren Al Fiel Kesugihan saja',
            'units' => ['ponpes'],
        ],
        'smk_ponpes' => [
            'label' => "SMK Al Mu'allim Kesugihan + Pondok Pesantren Al Fiel Kesugihan",
            'units' => ['smk', 'ponpes'],
        ],
        'mts_ponpes' => [
            'label' => 'MTs + Pondok Pesantren Al Fiel Kesugihan',
            'units' => ['mts', 'ponpes'],
        ],
        'ma_ponpes' => [
            'label' => 'MA / Ulya + Pondok Pesantren Al Fiel Kesugihan',
            'units' => ['ma', 'ponpes'],
        ],
    ];

    public static function generateNoPendaftaran(): string
    {
        do {
            $number = 'SPMB-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        } while (static::query()->where('no_pendaftaran', $number)->exists());

        return $number;
    }

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_diterima' => 'date',
            'diterima_at' => 'datetime',
            'notifikasi_penerimaan_dilihat' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gelombangSpmb(): BelongsTo
    {
        return $this->belongsTo(GelombangSpmb::class, 'gelombang_spmb_id');
    }

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class);
    }

    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class);
    }

    public function kategoriBeasiswa(): BelongsTo
    {
        return $this->belongsTo(KategoriBeasiswa::class);
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(PendaftaranSpmbBerkas::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(PendaftaranSpmbTarget::class)->orderBy('id');
    }

    public function targetOptionKey(): string
    {
        $units = $this->relationLoaded('targets')
            ? $this->targets->pluck('unit')->all()
            : $this->targets()->pluck('unit')->all();
        sort($units);

        foreach (self::TARGET_OPTIONS as $key => $option) {
            $optionUnits = $option['units'];
            sort($optionUnits);

            if ($optionUnits === $units) {
                return $key;
            }
        }

        return 'smk';
    }
}
