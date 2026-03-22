<?php

namespace App\Console\Commands;

use App\Models\Notification;
use Illuminate\Console\Command;

class PruneNotifications extends Command
{
    protected $signature = 'notifications:prune {--days=90 : Days to keep read notifications}';

    protected $description = 'Delete old read notifications to keep the table lean';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        $deleted = Notification::where('is_read', true)
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Pruned {$deleted} notification(s) older than {$days} days.");

        return Command::SUCCESS;
    }
}
