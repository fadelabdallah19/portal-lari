<?php

namespace App\Http\Controllers;

use App\Actions\Operations\RunScheduledTasks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CronController extends Controller
{
    public function __invoke(Request $request, RunScheduledTasks $runScheduledTasks): JsonResponse
    {
        $secret = (string) config('app.cron_secret', '');
        $provided = (string) $request->bearerToken();

        abort_if(
            $secret === '' || $provided === '' || ! hash_equals($secret, $provided),
            403,
            'Invalid cron secret.',
        );

        $output = $runScheduledTasks->handle();

        return response()->json([
            'status' => 'ok',
            'schedule' => $output['schedule'],
            'queue' => $output['queue'],
        ]);
    }
}
