<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class AcademicYear extends Model
{
    public function terms(): HasMany
    {
        return $this->hasMany(TahunAjaran::class, 'academic_year_id');
    }

    public function timetablePeriods(): HasMany
    {
        return $this->hasMany(TimetablePeriod::class);
    }

    public function timetableLessons(): HasMany
    {
        return $this->hasMany(TimetableLesson::class);
    }

    public function scheduleRuns(): HasMany
    {
        return $this->hasMany(ScheduleRun::class);
    }
}
