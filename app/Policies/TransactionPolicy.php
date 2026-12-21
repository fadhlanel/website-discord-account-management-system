<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function verify(User $user, Transaction $transaction): bool
    {
        return $user->is_admin;
    }

    public function refund(User $user, Transaction $transaction): bool
    {
        return $user->is_admin;
    }
}
