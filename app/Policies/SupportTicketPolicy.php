<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SupportTicket;
use App\Models\User;

/**
 * Laporan pengguna hanya dikelola admin dan super admin. Laporan dibuat dari portal, bukan dari panel.
 */
class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super_admin']);
    }

    public function view(User $user, SupportTicket $supportTicket): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SupportTicket $supportTicket): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, SupportTicket $supportTicket): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
