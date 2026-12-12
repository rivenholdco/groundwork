<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

/**
 * Topics, questions, attempts and answers are all reached through their material,
 * so this one ownership check protects everything a learner creates.
 */
class MaterialPolicy
{
    public function view(User $user, Material $material): bool
    {
        return $material->user_id === $user->id;
    }

    /**
     * The demo account is shared by all visitors, so nobody may delete its sample material.
     */
    public function delete(User $user, Material $material): bool
    {
        return $this->view($user, $material) && ! $user->is_demo;
    }
}
