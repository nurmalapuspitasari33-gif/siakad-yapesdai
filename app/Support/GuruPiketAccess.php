<?php

namespace App\Support;

use App\Models\GuruPiketSchedule;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GuruPiketAccess
{
    public function canManageSchedules(User $user): bool
    {
        return in_array($user->role, ['admin', 'waka_kesiswaan'], true);
    }

    public function isScheduledForDate(User $user, string $tanggal): bool
    {
        $guruId = $user->guru?->id;

        return $guruId !== null && GuruPiketSchedule::query()
            ->whereDate('tanggal', $tanggal)
            ->where('guru_id', $guruId)
            ->exists();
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
    public function classesFor(User $user, string $tanggal): Collection
    {
        $query = Kelas::query()
            ->with('waliKelas:id,nama_lengkap')
            ->whereHas('siswas', fn (Builder $query) => $query->where('status_siswa', 'aktif'))
            ->orderBy('nama_kelas');

        if ($this->canManagePiketActions($user, $tanggal)) {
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
