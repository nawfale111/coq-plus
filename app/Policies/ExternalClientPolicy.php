<?php

namespace App\Policies;

use App\Models\ExternalClient;
use App\Models\User;

/**
 * External clients are global, shared records with no owner. Read access is
 * granted to both internal sales roles; every mutation is administrator only.
 *
 * Deliberately different from StandardClientPolicy: there is no ownership
 * dimension here, so no `commercial_id` comparison must ever be introduced.
 */
class ExternalClientPolicy
{
    /**
     * Determine whether the user can list external clients.
     */
    public function viewAny(User $user): bool
    {
        return $this->isInternalSalesUser($user);
    }

    /**
     * Determine whether the user can view the external client.
     */
    public function view(User $user, ExternalClient $externalClient): bool
    {
        return $this->isInternalSalesUser($user);
    }

    /**
     * Determine whether the user can create external clients.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the external client.
     */
    public function update(User $user, ExternalClient $externalClient): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can archive the external client.
     */
    public function delete(User $user, ExternalClient $externalClient): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can restore the archived external client.
     */
    public function restore(User $user, ExternalClient $externalClient): bool
    {
        return $user->isAdmin();
    }

    private function isInternalSalesUser(User $user): bool
    {
        return $user->isAdmin() || $user->isCommercial();
    }
}
