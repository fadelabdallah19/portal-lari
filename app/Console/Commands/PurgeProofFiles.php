<?php

namespace App\Console\Commands;

use App\Models\Handover;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('privacy:purge-proofs')]
#[Description('Delete handover proof photos for events finished more than 30 days ago')]
class PurgeProofFiles extends Command
{
    public function handle(): int
    {
        $count = 0;

        Handover::query()
            ->whereNotNull('proof_path')
            ->whereHas('registration.event', fn ($query) => $query
                ->where('start_at', '<', now()->subDays(30)))
            ->select('id')
            ->chunkById(100, function ($handovers) use (&$count): void {
                foreach ($handovers as $handover) {
                    $handover = Handover::query()->find($handover->id);

                    if ($handover?->proof_path === null) {
                        continue;
                    }

                    Storage::disk('public')->delete($handover->proof_path);
                    $handover->update(['proof_path' => null]);
                    $count++;
                }
            });

        $this->info("Purged {$count} handover proof file(s).");

        return self::SUCCESS;
    }
}
