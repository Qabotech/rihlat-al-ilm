<?php

namespace App\Console\Commands;

use App\Services\LegalService;
use Illuminate\Console\Command;

/** Publishes legal document versions declared in config/legal.php into the DB. */
class LegalSync extends Command
{
    protected $signature = 'legal:sync';

    protected $description = 'Sync legal document versions from config/legal.php into legal_documents';

    public function handle(LegalService $legal): int
    {
        $n = $legal->syncFromConfig();
        $this->info("Synced {$n} legal document rows.");
        foreach ($legal->currentVersions() as $slug => $version) {
            $this->line("  current {$slug}@{$version}");
        }

        return self::SUCCESS;
    }
}
