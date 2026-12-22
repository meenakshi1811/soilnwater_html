<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Post a Listing: how many days the member wants the listing shown, from its approval (null: the
 * usual time, 30 days or while the seller membership lasts). After that it is no longer shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('edu_donations', 'show_days')) {
            Schema::table('edu_donations', function (Blueprint $table) {
                $table->unsignedSmallInteger('show_days')->nullable()->after('expires_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('edu_donations', 'show_days')) {
            Schema::table('edu_donations', function (Blueprint $table) {
                $table->dropColumn('show_days');
            });
        }
    }
};
