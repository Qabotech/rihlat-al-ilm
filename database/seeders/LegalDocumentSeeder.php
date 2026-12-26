<?php

namespace Database\Seeders;

use App\Services\LegalService;
use Illuminate\Database\Seeder;

/** Publishes every version declared in config/legal.php (same as `legal:sync`). */
class LegalDocumentSeeder extends Seeder
{
    public function run(LegalService $legal): void
    {
        $legal->syncFromConfig();
    }
}
