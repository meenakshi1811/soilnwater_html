<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Give Back to Education's donation campaigns ("Donate 500 School Books"): set up by an admin; a
 * member's donation can be given to one, and counts toward its target.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('edu_donation_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('item_type', 30)->nullable();      // EduDonation::TYPES (empty: any item)
            $table->unsignedInteger('target_quantity')->nullable();
            $table->string('beneficiary', 200)->nullable();   // who it helps, e.g. "Govt. schools in Dehradun"
            $table->string('location', 160)->nullable();
            $table->string('image_path')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->nullable()->after('source')->constrained('edu_donation_campaigns')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campaign_id');
        });
        Schema::dropIfExists('edu_donation_campaigns');
    }
};
