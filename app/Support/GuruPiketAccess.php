<?php

namespace App\Support;

use App\Models\GuruPiketSchedule;
use App\Models\Kelas;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GuruPiketAccess
{
    public function canManageSchedules(User $user): bool
    {
        return $user->role === 'admin';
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

    public function canAccessGuruPiket(User $user): bool
    {
        return $user->role === 'admin' || $this->isScheduledToday($user);
    }

    public function canViewRekap(User $user): bool
    {
        return in_array($user->role, ['admin', 'waka_kesiswaan', 'kepala_sekolah'], true)
            || $this->isScheduledToday($user);
    }

    public function canManagePiketActions(User $user, string $tanggal): bool
    {
        return $this->canManageSchedules($user) || $this->isScheduledForDate($user, $tanggal);
    }

    public function canManageClass(User $user, Kelas $kelas, string $tanggal): bool
    {
        if ($this->canManagePiketActions($user, $tanggal)) {
            return true;
        }

        return $user->guru !== null && (int) $kelas->wali_kelas_id === (int) $user->guru->id;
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
