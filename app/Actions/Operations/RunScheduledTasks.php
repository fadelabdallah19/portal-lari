<?php

namespace App\Actions\Operations;

use Illuminate\Support\Facades\Artisan;

class RunScheduledTasks
{
    /**
     * Run due scheduled commands and drain the queue when async queueing is active.
     *
     * @return array{schedule: string, queue: string|null}
     */
    public function handle(): array
    {
        Artisan::call('schedule:run');
        $scheduleOutput = trim(Artisan::output());

        $queueOutput = null;

        if ((string) config('queue.default') !== 'sync') {
            Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--tries' => 3,
                '--max-time' => 15,
            ]);

            $queueOutput = trim(Artisan::output());
        }

        return [
            'schedule' => $scheduleOutput,
            'queue' => $queueOutput,
        ];
    }
}
