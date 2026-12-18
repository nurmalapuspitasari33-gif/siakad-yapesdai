<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'room_type',
    'room_names',
    'description',
    'is_active',
])]
class TimetableRoomGroup extends Model
{
    protected function casts(): array
    {
        return [
            'room_names' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scheduleEntries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class, 'room_group_id');
    }

    public function timetableLessons(): HasMany
    {
        return $this->hasMany(TimetableLesson::class, 'required_room_group_id');
    }
}
