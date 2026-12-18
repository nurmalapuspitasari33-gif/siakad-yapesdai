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
    'tugas_mengajar_id',
    'penugasan_guru_pesantren_id',
    'source_jadwal_id',
    'kelas_id',
    'guru_id',
    'mapel_id',
    'mapel_pesantren_id',
    'jp_per_week',
    'min_block',
    'max_block',
    'split_pattern',
    'required_room_group_id',
    'joint_group_key',
    'joint_group_type',
])]
class TimetableLesson extends Model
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
            'jp_per_week' => 'integer',
            'min_block' => 'integer',
            'max_block' => 'integer',
            'split_pattern' => 'array',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function tugasMengajar(): BelongsTo
    {
        return $this->belongsTo(TugasMengajar::class);
    }

    public function penugasanGuruPesantren(): BelongsTo
    {
        return $this->belongsTo(PenugasanGuruPesantren::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    public function mapelPesantren(): BelongsTo
    {
        return $this->belongsTo(MapelPesantren::class);
    }

    public function scheduleEntries(): HasMany
    {
        return $this->hasMany(ScheduleEntry::class);
    }

    public function requiredRoomGroup(): BelongsTo
    {
        return $this->belongsTo(TimetableRoomGroup::class, 'required_room_group_id');
    }
}
