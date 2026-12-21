<?php

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, SupportTicket $ticket): bool
    {
        return $user->is_admin;
    }

    public function delete(User $user, SupportTicket $ticket): bool
    {
        return $user->is_admin;
    }
}
