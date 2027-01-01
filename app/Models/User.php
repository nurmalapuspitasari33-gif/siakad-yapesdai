<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'username',
    'email',
    'nik',
    'password',
    'role',
    'no_wa',
    'google_id',
    'avatar',
    'is_kaprog_kepesantrenan',
])]
#[Hidden(['password', 'remember_token', 'google_id', 'nik', 'must_change_password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function isTimetableAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isWakaKurikulum(): bool
    {
        return $this->role === 'waka_kurikulum'
            || ($this->role === 'guru' && $this->guru?->jabatan_kurikulum === 'waka_kurikulum');
    }

    public function isAsistenKurikulum(): bool
    {
        return $this->role === 'asisten_kurikulum'
            || ($this->role === 'guru' && in_array(
                $this->guru?->jabatan_kurikulum,
                ['asisten_kurikulum', 'asisten_waka_kurikulum'],
                true,
            ));
    }

    public function isWakaKesiswaan(): bool
    {
        return $this->role === 'waka_kesiswaan';
    }

    public function isKepalaSekolah(): bool
    {
        return $this->role === 'kepala_sekolah';
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    public function pendaftaranSpmbs(): HasMany
    {
        return $this->hasMany(PendaftaranSpmb::class);
    }

    public function penugasanGuruBks(): HasMany
    {
        return $this->hasMany(PenugasanGuruBk::class);
    }

    public function absensiHarianKelasUpdated(): HasMany
    {
        return $this->hasMany(AbsensiHarianKelas::class, 'updated_by');
    }

    public function absensiJpPiketsUpdated(): HasMany
    {
        return $this->hasMany(AbsensiJpPiket::class, 'updated_by');
    }

    public function suratIzinPiketGuruBks(): HasMany
    {
        return $this->hasMany(SuratIzinPiket::class, 'guru_bk_id');
    }

    public function penugasanPembinaEkstras(): HasMany
    {
        return $this->hasMany(PenugasanPembinaEkstra::class);
    }

    public function penugasanKaprogKonsentrasis(): HasMany
    {
        return $this->hasMany(PenugasanKaprogKonsentrasi::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_kaprog_kepesantrenan' => 'boolean',
        ];
    }
}
