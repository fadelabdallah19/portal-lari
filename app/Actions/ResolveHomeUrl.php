<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\URL;

class ResolveHomeUrl
{
    /**
     * Resolve the role-aware home URL for the given user.
     */
    public function handle(User $user, string $runnerPath = '/dashboard'): string
    {
        return match ($user->role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Organizer => route('eo.dashboard'),
            UserRole::Staff => route('rpc.dashboard'),
            UserRole::Runner => $this->runnerPath($user, $runnerPath),
        };
    }

    private function runnerPath(User $user, string $redirect): string
    {
        $team = $user->currentTeam ?? $user->personalTeam();

        if (! $team instanceof Team) {
            return route('tickets.index');
        }

        URL::defaults(['current_team' => $team->slug]);

        return "/{$team->slug}{$redirect}";
    }
}
