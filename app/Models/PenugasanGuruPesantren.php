<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'mapel_pesantren_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'jp_per_minggu'])]
class PenugasanGuruPesantren extends Model
{
    protected function casts(): array
    {
        return [
            'jp_per_minggu' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mapelPesantren(): BelongsTo
    {
        return $this->belongsTo(MapelPesantren::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function timetableLesson(): HasOne
    {
        return $this->hasOne(TimetableLesson::class);
    }
}
