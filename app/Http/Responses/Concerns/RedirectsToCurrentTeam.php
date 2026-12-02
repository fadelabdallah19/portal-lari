<?php

namespace App\Http\Responses\Concerns;

use App\Actions\ResolveHomeUrl;
use Illuminate\Http\Request;

trait RedirectsToCurrentTeam
{
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        $user = $request->user();

        abort_if(! $user, 403);

        return app(ResolveHomeUrl::class)->handle($user, $redirect);
    }
}
