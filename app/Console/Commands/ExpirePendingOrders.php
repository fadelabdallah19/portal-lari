<?php

namespace App\Console\Commands;

use App\Actions\Orders\ExpirePendingOrders as ExpirePendingOrdersAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:expire')]
#[Description('Expire pending registration orders past their 24-hour hold window')]
class ExpirePendingOrders extends Command
{
    public function handle(ExpirePendingOrdersAction $expirePendingOrders): int
    {
        $count = $expirePendingOrders->handle();

        $this->info("Expired {$count} pending order(s).");

        return self::SUCCESS;
    }
}
