<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_year_id',
    'semester',
    'version',
    'status',
    'score',
    'diagnostics',
    'created_by',
    'published_by',
    'locked_by',
    'published_at',
    'locked_at',
])]
class ScheduleRun extends Model
{
    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'score' => 'decimal:4',
            'diagnostics' => 'array',
            'published_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function scopeForAcademicTerm(Builder $query, int $academicYearId, string $semester): Builder
    {
        return $query
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }
}
