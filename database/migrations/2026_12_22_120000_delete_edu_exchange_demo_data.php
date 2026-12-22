<?php

use Database\Seeders\EduExchangeDemoCleanupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Deletes Edu Exchange's demo data (demo listings, donations, wanted items, shop items, demo shops and
 * accounts) on the live site: see EduExchangeDemoCleanupSeeder. Staging and local copies keep their
 * demo data for testing (APP_URL on staging.* or APP_ENV staging / local / testing).
 */
return new class extends Migration
{
    public function up(): void
    {
        if ($this->keepsDemoData()) {
            return;
        }

        app(EduExchangeDemoCleanupSeeder::class)->run();
    }

    public function down(): void
    {
        // (nothing: deleted demo data is not brought back)
    }

    private function keepsDemoData(): bool
    {
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return str_starts_with($host, 'staging.')
            || in_array($host, ['localhost', '127.0.0.1'], true)
            || app()->environment(['staging', 'local', 'testing']);
    }
};
