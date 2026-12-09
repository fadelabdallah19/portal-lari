<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Enums\OrganizerStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Admin || $user->role === UserRole::Organizer;
    }

    public function view(User $user, Event $event): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->role === UserRole::Organizer
            && $event->organizer->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Organizer
            && $user->organizer?->status === OrganizerStatus::Verified;
    }

    public function update(User $user, Event $event): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->role === UserRole::Organizer
            && $event->status !== EventStatus::Cancelled
            && $event->organizer->user_id === $user->id;
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::Organizer && $event->organizer->user_id === $user->id);
    }

    public function submit(User $user, Event $event): bool
    {
        return $user->role === UserRole::Organizer
            && $event->status !== EventStatus::Cancelled
            && $event->organizer->user_id === $user->id;
    }
}
