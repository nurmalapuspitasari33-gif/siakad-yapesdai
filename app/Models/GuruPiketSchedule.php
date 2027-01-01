<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tanggal', 'guru_id', 'keterangan', 'is_rutin'])]
class GuruPiketSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_rutin' => 'boolean',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }
}
