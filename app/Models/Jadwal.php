<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'academic_year_id',
    'tahun_ajaran_id',
    'tugas_mengajar_id',
    'penugasan_guru_pesantren_id',
    'kelas_id',
    'mapel_id',
    'mapel_pesantren_id',
    'guru_id',
    'jumlah_jp',
    'ruang',
    'semester',
    'status',
    'hari',
    'jam_mulai',
    'jam_selesai',
])]
class Jadwal extends Model
{
    protected $attributes = [
        'status' => 'published',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_jp' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $jadwal): void {
            if (! $jadwal->tahun_ajaran_id) {
                return;
            }

            $term = TahunAjaran::query()->findOrFail($jadwal->tahun_ajaran_id);

            if ($jadwal->semester === null) {
                $jadwal->semester = $term->semester;
            }

            if ($jadwal->semester !== $term->semester) {
                throw ValidationException::withMessages([
                    'semester' => 'Semester jadwal harus sesuai dengan tahun ajaran yang dipilih.',
                ]);
            }

            $jadwal->academic_year_id = $term->academic_year_id;
        });
    }

    public function scopeForAcademicTerm(Builder $query, int $academicYearId, string $semester): Builder
    {
        return $query
            ->where('academic_year_id', $academicYearId)
            ->where('semester', $semester);
    }

    public function scopePublishedForSemester(Builder $query, int $tahunAjaranId, string $semester): Builder
    {
        return $query
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('semester', $semester)
            ->where('status', 'published');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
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

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mapel_id');
    }

    public function mapelPesantren(): BelongsTo
    {
        return $this->belongsTo(MapelPesantren::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }
}
