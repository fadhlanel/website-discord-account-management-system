<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;

class AccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, Account $account): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Account $account): bool
    {
        return $user->is_admin;
    }

    public function delete(User $user, Account $account): bool
    {
        return $user->is_admin;
    }

    public function revealCredentials(User $user, Account $account): bool
    {
        return $user->is_admin;
    }
}
