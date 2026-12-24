<?php

namespace App\Console\Commands;

use App\Services\Payments\OnlinePaymentDesk;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:recheck-online-payments')]
#[Description('Asks the payment providers about unfinished online payments')]
class RecheckOnlinePayments extends Command
{
    public function handle(OnlinePaymentDesk $desk): int
    {
        $this->info($desk->recheckOpen().' payment(s) checked.');

        return self::SUCCESS;
    }
}
