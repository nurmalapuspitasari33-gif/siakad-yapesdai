<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable(['academic_year_id', 'nama_tahun', 'semester', 'is_aktif'])]
class TahunAjaran extends Model
{
    protected static function booted(): void
    {
        static::saving(function (self $tahunAjaran): void {
            if (! $tahunAjaran->nama_tahun) {
                return;
            }

            if (
                $tahunAjaran->exists
                && $tahunAjaran->isDirty(['nama_tahun', 'semester'])
                && (
                    $tahunAjaran->tugasMengajars()->exists()
                    || $tahunAjaran->jadwals()->exists()
                    || $tahunAjaran->nonScheduledAssignments()->exists()
                    || ScheduleRun::query()
                        ->forAcademicTerm(
                            (int) $tahunAjaran->getOriginal('academic_year_id'),
                            (string) $tahunAjaran->getOriginal('semester'),
                        )
                        ->exists()
                    || TimetablePeriod::query()
                        ->where('academic_year_id', $tahunAjaran->getOriginal('academic_year_id'))
                        ->where('semester', $tahunAjaran->getOriginal('semester'))
                        ->exists()
                    || TimetableLesson::query()
                        ->where('academic_year_id', $tahunAjaran->getOriginal('academic_year_id'))
                        ->where('semester', $tahunAjaran->getOriginal('semester'))
                        ->exists()
                )
            ) {
                throw ValidationException::withMessages([
                    'nama_tahun' => 'Tahun ajaran atau semester tidak dapat diubah setelah memiliki tugas atau jadwal.',
                ]);
            }

            $academicYear = AcademicYear::query()->firstOrCreate([
                'name' => $tahunAjaran->nama_tahun,
            ]);

            $tahunAjaran->academic_year_id = $academicYear->id;
        });
    }

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return array<int, int>
     */
    public function kelasTahunAjaranIds(): array
    {
        if ($this->semester === 'genap') {
            $tahunAjaranGanjilId = self::query()
                ->where('nama_tahun', $this->nama_tahun)
                ->where('semester', 'ganjil')
                ->value('id');

            if ($tahunAjaranGanjilId !== null) {
                return [(int) $tahunAjaranGanjilId];
            }
        }

        return [(int) $this->getKey()];
    }

    public function jadwals(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function tugasMengajars(): HasMany
    {
        return $this->hasMany(TugasMengajar::class);
    }

    public function nonScheduledAssignments(): HasMany
    {
        return $this->hasMany(TimetableNonScheduledAssignment::class);
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(Nilai::class);
    }

    public function nilaiPkls(): HasMany
    {
        return $this->hasMany(NilaiPkl::class);
    }

    public function catatanRapors(): HasMany
    {
        return $this->hasMany(CatatanRapor::class);
    }

    public function penugasanGuruBks(): HasMany
    {
        return $this->hasMany(PenugasanGuruBk::class);
    }

    public function penugasanPembinaEkstras(): HasMany
    {
        return $this->hasMany(PenugasanPembinaEkstra::class);
    }
}
