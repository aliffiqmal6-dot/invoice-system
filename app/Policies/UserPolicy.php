<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::UsersManage->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::UsersManage->value);
    }

    /**
     * Only users of the same company. An Admin cannot change their own role or
     * deactivate themselves, so the company is never left without an Admin by accident.
     */
    public function update(User $user, User $target): bool
    {
        return $user->can(Permission::UsersManage->value)
            && $user->company_id === $target->company_id
            && $user->id !== $target->id;
    }
}
