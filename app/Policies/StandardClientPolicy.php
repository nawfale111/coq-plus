<?php

namespace App\Policies;

use App\Models\StandardClient;
use App\Models\User;

class StandardClientPolicy
{
    /**
     * Determine whether the user can list standard clients.
     */
    public function viewAny(User $user): bool
    {
        return $this->isInternalSalesUser($user);
    }

    /**
     * Determine whether the user can view the standard client.
     */
    public function view(User $user, StandardClient $standardClient): bool
    {
        return $user->isAdmin() || $this->owns($user, $standardClient);
    }

    /**
     * Determine whether the user can create standard clients.
     */
    public function create(User $user): bool
    {
        return $this->isInternalSalesUser($user);
    }

    /**
     * Determine whether the user can update the standard client.
     */
    public function update(User $user, StandardClient $standardClient): bool
    {
        return $user->isAdmin() || $this->owns($user, $standardClient);
    }

    /**
     * Determine whether the user can archive the standard client.
     */
    public function delete(User $user, StandardClient $standardClient): bool
    {
        return $user->isAdmin() || $this->owns($user, $standardClient);
    }

    /**
     * Determine whether the user can restore the archived standard client.
     */
    public function restore(User $user, StandardClient $standardClient): bool
    {
        return $user->isAdmin() || $this->owns($user, $standardClient);
    }

    /**
     * Ownership only ever resolves for commercial users, so a demoted or
     * role-less account never inherits access to clients it once owned.
     */
    private function owns(User $user, StandardClient $standardClient): bool
    {
        return $user->isCommercial() && $standardClient->commercial_id === $user->id;
    }

    private function isInternalSalesUser(User $user): bool
    {
        return $user->isAdmin() || $user->isCommercial();
    }
}
