<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Edu Exchange's 30-day limit now applies only to members without the seller membership (the
 * selling fee, verified by an admin). Members who already have it: their listings' limit goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $members = DB::table('premium_payment_submissions')
            ->where('profile_type', 'edu_seller')
            ->where('status', 'approved')
            ->distinct()
            ->pluck('user_id');

        if ($members->isNotEmpty()) {
            DB::table('edu_donations')->whereIn('user_id', $members)->whereNotNull('expires_at')->update(['expires_at' => null]);
        }
    }

    public function down(): void
    {
        // (the old limits are not kept: renewing a listing sets one again)
    }
};
