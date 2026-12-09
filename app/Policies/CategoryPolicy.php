<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermission('manage-categories');
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->hasPermission('manage-categories');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->isAdmin() || $user->hasPermission('manage-categories');
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->hasRole(['super-admin', 'admin']) || $user->hasPermission('manage-categories');
    }
}
