<?php

namespace App\Models;

use Database\Factories\TugasMengajarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'academic_year_id',
    'tahun_ajaran_id',
    'guru_id',
    'kelas_id',
    'mapel_id',
    'jp_per_minggu',
    'semester',
    'status',
])]
class TugasMengajar extends Model
{
    /** @use HasFactory<TugasMengajarFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'published',
    ];

    protected function casts(): array
    {
        return [
            'jp_per_minggu' => 'integer',
        ];
    }

    public function scopeForAcademicTerm(Builder $query, int $academicYearId, string $semester): Builder
    {
        return $query
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester);
    }

    protected static function booted(): void
    {
        static::saving(function (self $tugasMengajar): void {
            if (! $tugasMengajar->tahun_ajaran_id) {
                return;
            }

            $term = TahunAjaran::query()->findOrFail($tugasMengajar->tahun_ajaran_id);

            if ($tugasMengajar->semester === null) {
                $tugasMengajar->semester = $term->semester;
            }

            if ($tugasMengajar->semester !== $term->semester) {
                throw ValidationException::withMessages([
                    'semester' => 'Semester tugas mengajar harus sesuai dengan tahun ajaran yang dipilih.',
                ]);
            }

            $tugasMengajar->academic_year_id = $term->academic_year_id;
        });
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function timetableLessons(): HasMany
    {
        return $this->hasMany(TimetableLesson::class);
    }
}
