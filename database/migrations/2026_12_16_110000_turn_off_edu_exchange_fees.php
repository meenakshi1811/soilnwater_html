<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Edu Exchange selling is free for now: the seller membership, the fee per listing and the high price
 * charge start switched off (their amounts are kept). An admin turns them on under Admin > Edu
 * Exchange > Selling Fee. (New installs create them off too: PremiumPrice::OFF_BY_DEFAULT.)
 */
return new class extends Migration
{
    private const DEFAULTS = ['edu_seller' => 99.00, 'edu_sell_post' => 29.00, 'edu_sell_markup' => 5.00];

    public function up(): void
    {
        foreach (self::DEFAULTS as $type => $amount) {
            $exists = DB::table('premium_prices')->where('profile_type', $type)->exists();
            if ($exists) {
                DB::table('premium_prices')->where('profile_type', $type)->update(['is_active' => false, 'updated_at' => now()]);
            } else {
                DB::table('premium_prices')->insert([
                    'profile_type' => $type,
                    'amount' => $amount,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // (nothing: turning the payments back on is the admin's choice, on the Selling Fee page)
    }
};
