<?php

namespace App\Policies;

use App\Models\ScheduleRun;
use App\Models\User;

class TimetablePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isTimetableUser($user);
    }

    public function view(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->isTimetableUser($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageSchedule($user);
    }

    public function manageRules(User $user): bool
    {
        return $this->canManageSchedule($user);
    }

    public function manageCards(User $user): bool
    {
        return $this->isTimetableUser($user);
    }

    public function manageAvailability(User $user): bool
    {
        return $this->isTimetableUser($user);
    }

    public function generate(User $user): bool
    {
        return $this->canManageSchedule($user);
    }

    public function cloneDraft(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->canManageSchedule($user) && $scheduleRun->status === 'draft';
    }

    public function deleteDraft(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->canManageSchedule($user) && $scheduleRun->status === 'draft';
    }

    public function test(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->isTimetableUser($user) && $scheduleRun->status === 'draft';
    }

    public function updateDraft(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->canManageSchedule($user) && $scheduleRun->status === 'draft';
    }

    public function publish(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->updateDraft($user, $scheduleRun);
    }

    public function lock(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->canManageSchedule($user) && $scheduleRun->status === 'published';
    }

    public function unlock(User $user, ScheduleRun $scheduleRun): bool
    {
        return $this->canManageSchedule($user)
            && $scheduleRun->status === 'published'
            && $scheduleRun->locked_at !== null;
    }

    private function isTimetableUser(User $user): bool
    {
        return $user->isTimetableAdmin()
            || $user->isWakaKurikulum()
            || $user->isAsistenKurikulum();
    }

    private function canManageSchedule(User $user): bool
    {
        return $user->isTimetableAdmin() || $user->isWakaKurikulum();
    }
}
