<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'nip',
    'kode_guru',
    'nama_lengkap',
    'is_wali_kelas',
    'jabatan_kurikulum',
])]
class Guru extends Model
{
    protected function casts(): array
    {
        return [
            'is_wali_kelas' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kelasWalian(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    /**
     * @return EloquentCollection<int, Kelas>
     */
    public function kelasWalianAktif(): EloquentCollection
    {
        if (! $this->is_wali_kelas) {
            return new EloquentCollection;
        }

        $tahunAjaranAktif = TahunAjaran::query()->where('is_aktif', true)->first();

        if (! $tahunAjaranAktif) {
            return new EloquentCollection;
        }

        return $this->kelasWalian()
            ->whereIn('tahun_ajaran_id', $tahunAjaranAktif->kelasTahunAjaranIds())
            ->orderBy('nama_kelas')
            ->get([
                'id',
                'nama_kelas',
                'tahun_ajaran_id',
                'wali_kelas_id',
                'program_keahlian_id',
                'konsentrasi_keahlian_id',
                'tingkat',
                'fase',
            ]);
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function guruPiketSchedules(): HasMany
    {
        return $this->hasMany(GuruPiketSchedule::class);
    }

    public function suratIzinPiketAsGuruPiket(): HasMany
    {
        return $this->hasMany(SuratIzinPiket::class, 'guru_piket_id');
    }

    public function guruTidakHadirPikets(): HasMany
    {
        return $this->hasMany(GuruTidakHadirPiket::class);
    }

    public function guruTidakHadirPiketsAsGuruPiket(): HasMany
    {
        return $this->hasMany(GuruTidakHadirPiket::class, 'guru_piket_id');
    }

    public function tugasMengajars(): HasMany
    {
        return $this->hasMany(TugasMengajar::class);
    }

    public function nonScheduledAssignments(): HasMany
    {
        return $this->hasMany(TimetableNonScheduledAssignment::class, 'teacher_id');
    }

    public function nilaiGurus(): HasMany
    {
        return $this->hasMany(NilaiGuru::class);
    }

    public function ujians(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }
}
