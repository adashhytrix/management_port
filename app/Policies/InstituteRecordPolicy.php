<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class InstituteRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessArea('institute-admin');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewAny($user) && $record->institute_id === $user->institute_id;
    }

    public function update(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->view($user, $record);
    }
}
