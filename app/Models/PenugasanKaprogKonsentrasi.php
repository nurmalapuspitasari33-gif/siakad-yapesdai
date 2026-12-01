<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'konsentrasi_keahlian_id'])]
class PenugasanKaprogKonsentrasi extends Model
{
    protected $table = 'penugasan_kaprog_konsentrasis';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class);
    }
}
