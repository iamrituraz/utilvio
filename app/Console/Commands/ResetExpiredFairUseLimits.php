<?php

namespace App\Console\Commands;

use App\Services\UsageLimits\FairUseService;
use Illuminate\Console\Command;

class ResetExpiredFairUseLimits extends Command
{
    protected $signature = 'tools:reset-fair-use';

    protected $description = 'Prune expired fair-use rate limit windows.';

    public function handle(FairUseService $fairUse): int
    {
        $deleted = $fairUse->pruneExpiredLogs();
        $this->info("Pruned {$deleted} expired fair-use window(s).");

        return self::SUCCESS;
    }
}
