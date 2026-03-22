<?php

namespace App\Console\Commands;

use App\Models\GigDiscount;
use Illuminate\Console\Command;

class ExpireDiscounts extends Command
{
    protected $signature = 'discounts:expire';

    protected $description = 'Deactivate expired discounts';

    public function handle(): int
    {
        $expired = GigDiscount::where('is_active', true)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['is_active' => false]);

        $this->info("Deactivated {$expired} expired discount(s).");

        return Command::SUCCESS;
    }
}
