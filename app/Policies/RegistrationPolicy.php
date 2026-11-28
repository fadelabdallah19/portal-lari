<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function view(User $user, Registration $registration): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        if ($registration->user_id === $user->id) {
            return true;
        }

        if ($registration->event->organizer->user_id === $user->id) {
            return true;
        }

        return $registration->event->staffAssignments()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function updateProxy(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id
            || $user->role === UserRole::Admin;
    }

    public function handover(User $user, Registration $registration): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $registration->event->staffAssignments()
            ->where('user_id', $user->id)
            ->exists();
    }
}
