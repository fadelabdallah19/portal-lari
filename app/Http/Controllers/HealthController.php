<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => true,
        ];

        try {
            DB::select('select 1');
        } catch (Throwable $exception) {
            $checks['database'] = false;
            Log::error('Health check database failure.', [
                'exception' => $exception->getMessage(),
            ]);
        }

        $healthy = $checks['database'];

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
