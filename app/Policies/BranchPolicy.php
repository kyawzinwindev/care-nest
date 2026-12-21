<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::ROOT, Role::ADMIN], true);
    }

    public function view(User $user, Branch $branch): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Branch $branch): bool
    {
        return $this->viewAny($user);
    }

    /**
     * A branch that has ever had a schedule is deactivated instead, to keep its history.
     */
    public function delete(User $user, Branch $branch): bool
    {
        return $this->viewAny($user) && $branch->schedules()->doesntExist();
    }
}
