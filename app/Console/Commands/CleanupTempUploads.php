<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanupTempUploads extends Command
{
    protected $signature = 'tools:cleanup-temp';

    protected $description = 'Delete Livewire temporary uploads older than 24 hours.';

    public function handle(): int
    {
        $dir = storage_path('app/private/livewire-tmp');
        if (! is_dir($dir)) {
            $dir = storage_path('app/livewire-tmp');
        }

        if (! is_dir($dir)) {
            $this->info('No temporary upload directory present.');

            return self::SUCCESS;
        }

        $cutoff = time() - 86400;
        $deleted = 0;

        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $cutoff) {
                @unlink($file);
                $deleted++;
            }
        }

        $this->info("Cleaned {$deleted} expired temporary upload(s).");

        return self::SUCCESS;
    }
}
