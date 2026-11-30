<?php

namespace App\Policies\AmigoSecreto;

use App\Models\AmigoSecreto\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $user->can('access-super-admin') || $this->manage($user, $group);
    }

    public function create(User $user): bool
    {
        return $user->is_organizer && !$user->is_super_admin;
    }

    public function manage(User $user, Group $group): bool
    {
        return $this->create($user) && $group->user_id === $user->id;
    }
}
