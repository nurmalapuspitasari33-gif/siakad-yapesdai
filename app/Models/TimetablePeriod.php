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
    'day_of_week',
    'slot_order',
    'period_number',
    'slot_type',
    'period_type',
    'label',
    'start_time',
    'end_time',
    'is_active',
])]
class TimetablePeriod extends Model
{
    public function scopeForAcademicTerm(Builder $query, int $academicYearId, string $semester): Builder
    {
        return $query
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester);
    }

    protected function casts(): array
    {
        return [
            'slot_order' => 'integer',
            'period_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function constraints(): HasMany
    {
        return $this->hasMany(TimetableConstraint::class);
    }

    public function scheduleEntries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }
}
