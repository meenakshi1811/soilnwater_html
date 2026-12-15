<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What an Edu Exchange For Sale listing's payment is made of (EduListingFee::quote()): the fee per
 * listing and the high price charge (a percentage of the selling price, when it is more than the set
 * limit above the original price), as the member saw them in the payment popup.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('premium_payment_submissions', function (Blueprint $table) {
            $table->json('breakdown')->nullable()->after('expected_amount');
        });
    }

    public function down(): void
    {
        Schema::table('premium_payment_submissions', function (Blueprint $table) {
            $table->dropColumn('breakdown');
        });
    }
};
