<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ClinicClosure;
use App\Models\User;

class ClinicClosurePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::ROOT, Role::ADMIN], true);
    }

    public function view(User $user, ClinicClosure $closure): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ClinicClosure $closure): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ClinicClosure $closure): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }
}
