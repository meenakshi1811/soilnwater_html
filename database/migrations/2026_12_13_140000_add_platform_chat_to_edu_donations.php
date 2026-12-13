<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Edu Exchange "Platform Chat": a member lets others chat with them about a listing through the
 * Community Chat widget. Each buyer–lister chat is a private two-person chat group (discussion
 * topics), kept here so it can be reopened and deleted 30 days after it starts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->boolean('allow_platform_chat')->default(false)->after('contact_preference');
        });

        Schema::create('edu_listing_chats', function (Blueprint $table): void {
            $table->id();
            // (null once the listing is deleted: the chat is still removed when it expires)
            $table->foreignId('edu_donation_id')->nullable()->constrained('edu_donations')->nullOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lister_id')->constrained('users')->cascadeOnDelete();
            // The private chat group and the conversation inside it
            $table->unsignedBigInteger('group_topic_id')->nullable();
            $table->unsignedBigInteger('topic_id')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();

            $table->index(['edu_donation_id', 'buyer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('edu_listing_chats');

        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->dropColumn('allow_platform_chat');
        });
    }
};
