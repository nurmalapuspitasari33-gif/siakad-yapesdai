<?php

namespace App\Support;

use App\Models\GuruPiketSchedule;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GuruPiketAccess
{
    public function canManageSchedules(User $user): bool
    {
        return $user->role === 'admin' || $user->isWakaKurikulum();
    }

    public function isScheduledForDate(User $user, string $tanggal): bool
    {
        if (CarbonImmutable::parse($tanggal)->dayOfWeekIso > 6) {
            return false;
        }

        $guruId = $user->guru?->id;

        return $guruId !== null && GuruPiketSchedule::query()
            ->whereDate('tanggal', $tanggal)
            ->where('guru_id', $guruId)
            ->exists();
    }

    public function isScheduledToday(User $user): bool
    {
        return $this->isScheduledForDate($user, now()->toDateString());
    }

    public function hasScheduleInActiveTerm(User $user): bool
    {
        $guruId = $user->guru?->id;
        $activeTerm = TahunAjaran::query()->where('is_aktif', true)->first();

        if ($guruId === null || $activeTerm === null) {
            return false;
        }

        $dateRange = $this->semesterDateRange($activeTerm);

        if ($dateRange === null) {
            return false;
        }

        [$startDate, $endDate] = $dateRange;

        return GuruPiketSchedule::query()
            ->where('guru_id', $guruId)
            ->whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->exists();
    }

    public function canAccessGuruPiket(User $user): bool
    {
        return $this->canManageSchedules($user) || $this->hasScheduleInActiveTerm($user);
    }

    public function canViewRekap(User $user): bool
    {
        return in_array($user->role, ['admin', 'waka_kesiswaan', 'kepala_sekolah'], true)
            || $user->isWakaKurikulum()
            || $this->isScheduledToday($user);
    }

    public function canManagePiketActions(User $user, string $tanggal): bool
    {
        return $user->role === 'admin' || $this->isScheduledForDate($user, $tanggal);
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}|null
     */
    public function semesterDateRange(TahunAjaran $activeTerm): ?array
    {
        if (preg_match('/^(\d{4})\s*\/\s*(\d{4})$/', trim($activeTerm->nama_tahun), $matches) !== 1) {
            return null;
        }

        $startYear = (int) $matches[1];
        $endYear = (int) $matches[2];

        if ($endYear !== $startYear + 1) {
            return null;
        }

        if ($activeTerm->semester === 'ganjil') {
            return [
                CarbonImmutable::create($startYear, 7, 1)->startOfDay(),
                CarbonImmutable::create($startYear, 12, 31)->endOfDay(),
            ];
        }

        if ($activeTerm->semester === 'genap') {
            return [
                CarbonImmutable::create($endYear, 1, 1)->startOfDay(),
                CarbonImmutable::create($endYear, 6, 30)->endOfDay(),
            ];
        }

        return null;
    }

    /**
     * @return Collection<int, Kelas>
     */
    public function classesFor(User $user, string $tanggal, bool $includeAll = false): Collection
    {
        $query = Kelas::query()
            ->with('waliKelas:id,nama_lengkap')
            ->whereHas('siswas', fn (Builder $query) => $query->where('status_siswa', 'aktif'))
            ->orderBy('nama_kelas');

        if ($includeAll || $this->canManagePiketActions($user, $tanggal)) {
            return $query->get();
        }

        if ($user->guru === null) {
            return new Collection;
        }

        return $query
            ->where('wali_kelas_id', $user->guru->id)
            ->get();
    }
}
