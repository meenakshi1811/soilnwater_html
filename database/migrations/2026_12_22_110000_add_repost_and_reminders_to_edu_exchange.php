<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Edu Exchange: reposting an expired listing (when it was last reposted), and the notices sent before
 * and when a listing or a seller membership ends (so each is sent once: EduExchangeExpiryNotices).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_donations', function (Blueprint $table) {
            if (! Schema::hasColumn('edu_donations', 'reposted_at')) {
                $table->timestamp('reposted_at')->nullable()->after('show_days');
            }
            if (! Schema::hasColumn('edu_donations', 'expiry_reminded_at')) {
                $table->timestamp('expiry_reminded_at')->nullable()->after('reposted_at');
            }
            if (! Schema::hasColumn('edu_donations', 'expired_notified_at')) {
                $table->timestamp('expired_notified_at')->nullable()->after('expiry_reminded_at');
            }
        });

        Schema::table('premium_payment_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('premium_payment_submissions', 'membership_reminded_at')) {
                $table->timestamp('membership_reminded_at')->nullable()->after('membership_ends_at');
            }
            if (! Schema::hasColumn('premium_payment_submissions', 'membership_ended_notified_at')) {
                $table->timestamp('membership_ended_notified_at')->nullable()->after('membership_reminded_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('edu_donations', function (Blueprint $table) {
            foreach (['reposted_at', 'expiry_reminded_at', 'expired_notified_at'] as $column) {
                if (Schema::hasColumn('edu_donations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
        Schema::table('premium_payment_submissions', function (Blueprint $table) {
            foreach (['membership_reminded_at', 'membership_ended_notified_at'] as $column) {
                if (Schema::hasColumn('premium_payment_submissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
