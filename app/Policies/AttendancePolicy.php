<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessArea('institute-admin') || $user->canAccessArea('staff');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $this->viewAny($user) && $attendance->institute_id === $user->institute_id;
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $this->view($user, $attendance);
    }
}
