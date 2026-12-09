<?php

namespace App\Policies;

use App\Models\SavedCalculation;
use App\Models\User;

class SavedCalculationPolicy
{
    public function view(User $user, SavedCalculation $calculation): bool
    {
        return $calculation->user_id === $user->id;
    }

    public function delete(User $user, SavedCalculation $calculation): bool
    {
        return $calculation->user_id === $user->id;
    }
}
