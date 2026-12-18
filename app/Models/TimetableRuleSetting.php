<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_year_id',
    'semester',
    'max_teacher_jp_per_day',
    'max_teacher_gaps_per_day',
    'max_teacher_teaching_days',
    'break_cutting_weight',
    'productive_block_weight',
    'teacher_overrides',
])]
class TimetableRuleSetting extends Model
{
    protected function casts(): array
    {
        return [
            'max_teacher_jp_per_day' => 'integer',
            'max_teacher_gaps_per_day' => 'integer',
            'max_teacher_teaching_days' => 'integer',
            'break_cutting_weight' => 'integer',
            'productive_block_weight' => 'integer',
            'teacher_overrides' => 'array',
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
}
