<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Organizer;
use App\Models\User;

class OrganizerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function view(User $user, Organizer $organizer): bool
    {
        return $user->role === UserRole::Admin || $organizer->user_id === $user->id;
    }

    public function verify(User $user, Organizer $organizer): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Organizer $organizer): bool
    {
        return $user->role === UserRole::Admin || $organizer->user_id === $user->id;
    }
}
