<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns the Edu Exchange selling charges on (seller membership, fee per listing, high price charge),
 * on the staging site only, for testing Post a Listing's payment. Staging and live have their own
 * databases, so this does nothing anywhere else (live selling stays free). An admin can switch each
 * one off again under Admin > Edu Exchange > Selling Fee.
 */
return new class extends Migration
{
    /** The amount each one gets if it has none (the same as when they were first set up) */
    private const DEFAULTS = ['edu_seller' => 99.00, 'edu_sell_post' => 29.00, 'edu_sell_markup' => 5.00];

    public function up(): void
    {
        if (! $this->isStaging()) {
            return;
        }

        foreach (self::DEFAULTS as $type => $amount) {
            $row = DB::table('premium_prices')->where('profile_type', $type)->first();
            if ($row) {
                DB::table('premium_prices')->where('profile_type', $type)->update([
                    'amount' => (float) $row->amount > 0 ? $row->amount : $amount,
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('premium_prices')->insert([
                    'profile_type' => $type,
                    'amount' => $amount,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // (nothing: switching them off again is the admin's choice, on the Selling Fee page)
    }

    /** The staging site: APP_URL on staging.* or APP_ENV=staging */
    private function isStaging(): bool
    {
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return str_starts_with($host, 'staging.') || app()->environment('staging');
    }
};
