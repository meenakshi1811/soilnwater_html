<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Post a Listing, For Sale with Shipping or Both: who pays the delivery charges (the seller: free
 * delivery, or the buyer) and, when the buyer pays, how much (added to the price for the total).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->string('delivery_paid_by', 10)->nullable()->after('handover'); // seller | buyer
            $table->decimal('delivery_charge', 10, 2)->nullable()->after('delivery_paid_by');
        });
    }

    public function down(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->dropColumn(['delivery_paid_by', 'delivery_charge']);
        });
    }
};
