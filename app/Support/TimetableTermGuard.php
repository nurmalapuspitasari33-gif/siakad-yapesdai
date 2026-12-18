<?php

namespace App\Support;

use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use Illuminate\Validation\ValidationException;

class TimetableTermGuard
{
    public function isLocked(TahunAjaran $term): bool
    {
        return ScheduleRun::query()
            ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
            ->where(fn ($query) => $query
                ->whereIn('status', ['published', 'locked'])
                ->orWhereNotNull('locked_at'))
            ->exists();
    }

    public function lockForMutation(TahunAjaran $term): TahunAjaran
    {
        $lockedTerm = TahunAjaran::query()
            ->lockForUpdate()
            ->findOrFail($term->id);

        if ($this->isLocked($lockedTerm)) {
            throw ValidationException::withMessages([
                'term' => 'Semester yang sudah terbit atau terkunci tidak dapat diubah.',
            ]);
        }

        return $lockedTerm;
    }
}
