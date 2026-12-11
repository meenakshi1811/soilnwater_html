<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Members' Edu Exchange listings from "Post a Listing" (Sell, Donate, Exchange, Wanted) join the
 * donations and requests in edu_donations (one table, its mode the listing type): their extra
 * fields, how long each is shown (expires_at), and members' saved items and listing reports.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            // Where it came from: the Donate / Request form or Post a Listing
            $table->string('source', 20)->default('donate_form')->after('mode');
            $table->string('subcategory', 120)->nullable()->after('item_type');
            $table->string('brand', 160)->nullable()->after('subcategory');          // brand / publisher
            $table->string('class_label', 120)->nullable()->after('brand');          // class / course
            $table->string('board', 120)->nullable()->after('class_label');          // board / university
            // For sale
            $table->decimal('price', 10, 2)->nullable()->after('quantity');
            $table->decimal('original_price', 10, 2)->nullable()->after('price');
            $table->boolean('negotiable')->default(false)->after('original_price');
            // Donation: who should receive it (free text, optional)
            $table->string('donation_note', 200)->nullable()->after('donation_for');
            // Exchange
            $table->string('exchange_for', 160)->nullable()->after('donation_note');
            $table->string('exchange_category', 40)->nullable()->after('exchange_for');
            $table->decimal('item_value', 10, 2)->nullable()->after('exchange_category');
            $table->boolean('cash_difference')->default(false)->after('item_value');
            // Wanted
            $table->decimal('budget', 10, 2)->nullable()->after('cash_difference');
            $table->date('needed_by')->nullable()->after('budget');
            $table->boolean('accept_donation')->default(false)->after('needed_by');
            // Shown until (30 days after approval; renewable)
            $table->timestamp('expires_at')->nullable()->after('reviewed_by');
            $table->timestamp('completed_at')->nullable()->after('expires_at');

            $table->index(['item_type', 'subcategory']);
        });

        // Donation for / handover can be empty for a sale, exchange or wanted listing
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->string('donation_for', 30)->nullable()->change();
            $table->string('handover', 30)->nullable()->change();
        });

        // A member's saved (favourite) Edu Exchange items: a school's / seller's or a member's listing
        Schema::create('edu_favourites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('listing');
            $table->timestamps();

            $table->unique(['user_id', 'listing_type', 'listing_id']);
        });

        // "Report listing": for an admin to check
        Schema::create('edu_listing_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->morphs('listing');
            $table->string('reason', 40);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('open')->index(); // open | resolved | dismissed
            $table->text('admin_note')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_listing_reports');
        Schema::dropIfExists('edu_favourites');

        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->dropIndex(['item_type', 'subcategory']);
            $table->dropColumn([
                'source', 'subcategory', 'brand', 'class_label', 'board', 'price', 'original_price', 'negotiable',
                'donation_note', 'exchange_for', 'exchange_category', 'item_value', 'cash_difference',
                'budget', 'needed_by', 'accept_donation', 'expires_at', 'completed_at',
            ]);
        });
    }
};
