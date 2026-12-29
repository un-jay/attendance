<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function view(User $user, Attendance $attendance): bool
    {
        return $user->isAdmin() || $attendance->user_id === $user->id;
    }

    /** 修正申請は本人だけ、直接の修正は管理者だけ */
    public function requestCorrection(User $user, Attendance $attendance): bool
    {
        return ! $user->isAdmin() && $attendance->user_id === $user->id;
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->isAdmin();
    }
}
