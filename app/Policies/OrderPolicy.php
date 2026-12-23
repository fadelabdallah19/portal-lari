<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Registration;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Organizer;
    }

    public function viewAnyAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function refundAny(User $user, Order $order): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function refund(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Organizer) {
            return false;
        }

        $order->loadMissing('registrations.event.organizer');

        return $order->registrations->isNotEmpty()
            && $order->registrations->every(
                fn (Registration $registration): bool => $registration->event->organizer->user_id === $user->id,
            );
    }
}
