<?php

namespace App\Http\Middleware;

use App\Actions\Operations\RunScheduledTasks;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RunScheduledTasksAfterResponse
{
    public function __construct(private RunScheduledTasks $runScheduledTasks) {}

    /**
     * Nudge due scheduled work on production traffic at most every five minutes.
     *
     * Vercel Hobby only allows daily cron jobs, so this keeps order expiry and
     * payment reconciliation timely while traffic is present. The daily cron
     * endpoint remains the backstop when there are no requests.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! app()->isProduction() || $request->routeIs('cron')) {
            return $response;
        }

        app()->terminating(function (): void {
            if (! Cache::add('scheduled-tasks:lock', now()->timestamp, 300)) {
                return;
            }

            try {
                $this->runScheduledTasks->handle();
            } catch (Throwable $exception) {
                Cache::forget('scheduled-tasks:lock');
                report($exception);
            }
        });

        return $response;
    }
}
