<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_year_id',
    'semester',
    'schedule_run_id',
    'timetable_lesson_id',
    'timetable_period_id',
    'room_group_id',
    'legacy_jadwal_id',
    'segment_number',
    'duration_jp',
    'room_name_snapshot',
    'is_locked',
])]
class ScheduleEntry extends Model
{
    protected function casts(): array
    {
        return [
            'segment_number' => 'integer',
            'duration_jp' => 'integer',
            'is_locked' => 'boolean',
        ];
    }

    public function scheduleRun(): BelongsTo
    {
        return $this->belongsTo(ScheduleRun::class);
    }

    public function timetableLesson(): BelongsTo
    {
        return $this->belongsTo(TimetableLesson::class);
    }

    public function timetablePeriod(): BelongsTo
    {
        return $this->belongsTo(TimetablePeriod::class);
    }

    public function roomGroup(): BelongsTo
    {
        return $this->belongsTo(TimetableRoomGroup::class);
    }

    public function legacyJadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'legacy_jadwal_id');
    }
}
