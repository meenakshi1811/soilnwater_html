<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform Chat on schools' and book sellers' Edu Exchange items too (not only members' listings):
 * a chat is about either a member's listing (edu_donation_id) or a shop item (institute_material_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_listing_chats', function (Blueprint $table): void {
            // (null once the item is deleted: the chat is still removed when it expires)
            $table->foreignId('institute_material_id')->nullable()->after('edu_donation_id')
                ->constrained('institute_materials')->nullOnDelete();
            $table->index(['institute_material_id', 'buyer_id']);
        });
    }

    public function down(): void
    {
        Schema::table('edu_listing_chats', function (Blueprint $table): void {
            $table->dropIndex(['institute_material_id', 'buyer_id']);
            $table->dropConstrainedForeignId('institute_material_id');
        });
    }
};
