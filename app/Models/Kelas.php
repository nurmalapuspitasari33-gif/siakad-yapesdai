<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'tahun_ajaran_id',
    'wali_kelas_id',
    'program_keahlian_id',
    'konsentrasi_keahlian_id',
    'nama_kelas',
    'tingkat',
    'fase',
])]
class Kelas extends Model
{
    protected function casts(): array
    {
        return [
            'tingkat' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class);
    }

    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class);
    }

    /**
     * @return EloquentCollection<int, MataPelajaran>
     */
    public function mataPelajaranRaporTerkonfigurasi(): EloquentCollection
    {
        $mataPelajarans = $this->tingkat === 10
            ? $this->programKeahlian?->mataPelajaranRaporKelasX
            : $this->konsentrasiKeahlian?->mataPelajarans;

        return $mataPelajarans ?? new EloquentCollection;
    }

    public function siswas(): HasMany
    {
        return $this->hasMany(Siswa::class);
    }

    public function absensiHarianKelas(): HasMany
    {
        return $this->hasMany(AbsensiHarianKelas::class);
    }

    public function absensiJpPikets(): HasMany
    {
        return $this->hasMany(AbsensiJpPiket::class);
    }

    public function suratIzinPikets(): HasMany
    {
        return $this->hasMany(SuratIzinPiket::class);
    }

    public function guruTidakHadirPikets(): HasMany
    {
        return $this->hasMany(GuruTidakHadirPiket::class);
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function tugasMengajars(): HasMany
    {
        return $this->hasMany(TugasMengajar::class);
    }

    public function penugasanGuruPesantrens(): HasMany
    {
        return $this->hasMany(PenugasanGuruPesantren::class);
    }

    public function penugasanGuruBks(): HasMany
    {
        return $this->hasMany(PenugasanGuruBk::class);
    }

    public function nilaiPesantrens(): HasMany
    {
        return $this->hasMany(NilaiPesantren::class);
    }

    public function nilaiPkls(): HasMany
    {
        return $this->hasMany(NilaiPkl::class);
    }

    public function rekapSholatBulanans(): HasMany
    {
        return $this->hasMany(RekapSholatBulanan::class);
    }

    public function ujians(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }
}
