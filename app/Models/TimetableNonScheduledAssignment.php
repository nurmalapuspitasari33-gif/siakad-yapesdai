<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tahun_ajaran_id',
    'semester',
    'teacher_id',
    'label',
    'jp',
    'sort_order',
])]
class TimetableNonScheduledAssignment extends Model
{
    protected function casts(): array
    {
        return [
            'jp' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'teacher_id');
    }
}
