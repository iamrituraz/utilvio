<?php

namespace App\Policies;

use App\Models\Tool;
use App\Models\User;

class ToolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermission('manage-tools');
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermission('manage-tools');
    }

    public function update(User $user, Tool $tool): bool
    {
        return $user->isAdmin() || $user->hasPermission('manage-tools');
    }

    public function delete(User $user, Tool $tool): bool
    {
        return $user->hasRole(['super-admin', 'admin']) || $user->hasPermission('manage-tools');
    }
}
