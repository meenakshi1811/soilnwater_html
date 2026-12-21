<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Edu Exchange's seller membership plans (Admin > Edu Exchange > Selling Fee): each plan has its own
 * price, how long it lasts (or no end) and how many For Sale listings it covers (or no limit). A
 * membership payment records the plan it is for, and the date its membership ends once verified.
 *
 * The one plan there was until now (the one-time fee, with no end and no listing limit) becomes the
 * first plan, at its current price, so nothing changes for anyone until an admin adds plans.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('edu_seller_plans')) {
            Schema::create('edu_seller_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('description', 500)->nullable();
                $table->decimal('amount', 10, 2);
                // (null: no end date; null: no limit on For Sale listings)
                $table->unsignedInteger('duration_days')->nullable();
                $table->unsignedInteger('listing_limit')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('premium_payment_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('premium_payment_submissions', 'edu_seller_plan_id')) {
                $table->foreignId('edu_seller_plan_id')->nullable()->after('profile_id')->constrained('edu_seller_plans')->nullOnDelete();
            }
            if (! Schema::hasColumn('premium_payment_submissions', 'membership_ends_at')) {
                $table->timestamp('membership_ends_at')->nullable()->after('reviewed_by');
            }
        });

        if (DB::table('edu_seller_plans')->count() === 0) {
            $amount = DB::table('premium_prices')->where('profile_type', 'edu_seller')->value('amount');
            DB::table('edu_seller_plans')->insert([
                'name' => 'Lifetime Membership',
                'description' => 'Unlimited For Sale listings, with no end date.',
                'amount' => $amount !== null && (float) $amount > 0 ? $amount : 99.00,
                'duration_days' => null,
                'listing_limit' => null,
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('premium_payment_submissions', function (Blueprint $table) {
            if (Schema::hasColumn('premium_payment_submissions', 'edu_seller_plan_id')) {
                $table->dropConstrainedForeignId('edu_seller_plan_id');
            }
            if (Schema::hasColumn('premium_payment_submissions', 'membership_ends_at')) {
                $table->dropColumn('membership_ends_at');
            }
        });

        Schema::dropIfExists('edu_seller_plans');
    }
};
