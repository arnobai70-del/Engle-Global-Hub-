<?php

namespace App\Console\Commands;

use App\Services\Billing\BillingDesk;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:expire-quotations')]
#[Description('Marks sent quotations as expired after their last valid day')]
class ExpireQuotations extends Command
{
    public function handle(BillingDesk $desk): int
    {
        $this->info($desk->expireOld().' quotation(s) expired.');

        return self::SUCCESS;
    }
}
