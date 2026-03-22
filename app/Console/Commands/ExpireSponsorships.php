<?php

namespace App\Console\Commands;

use App\Models\Gig;
use App\Models\Sponsorship;
use Illuminate\Console\Command;

class ExpireSponsorships extends Command
{
    protected $signature = 'sponsorships:expire';

    protected $description = 'Deactivate expired sponsorships and unmark gigs';

    public function handle(): int
    {
        $expired = Sponsorship::where('is_active', true)
            ->where('end_date', '<', now()->toDateString())
            ->get();

        $count = 0;
        foreach ($expired as $sponsorship) {
            $sponsorship->update(['is_active' => false]);

            // Check if gig has any other active sponsorships
            $hasOtherActive = Sponsorship::where('gig_id', $sponsorship->gig_id)
                ->where('id', '!=', $sponsorship->id)
                ->active()
                ->exists();

            if (!$hasOtherActive) {
                Gig::where('id', $sponsorship->gig_id)->update(['is_sponsored' => false]);
            }

            $count++;
        }

        $this->info("Expired {$count} sponsorship(s).");

        return Command::SUCCESS;
    }
}
