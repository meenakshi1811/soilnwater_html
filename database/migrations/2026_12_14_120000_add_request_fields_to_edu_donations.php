<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Request Educational Items form's own fields (it has its own layout, on the same table): the
 * edition / year needed, the reason for the request, the school / NGO asking, and verification
 * documents (private files, only admins can open them).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->string('edition', 120)->nullable()->after('board');
            $table->text('request_reason')->nullable()->after('description');
            $table->string('requester_name', 160)->nullable()->after('donation_note');
            $table->json('verification_documents')->nullable()->after('photos');
        });
    }

    public function down(): void
    {
        Schema::table('edu_donations', function (Blueprint $table): void {
            $table->dropColumn(['edition', 'request_reason', 'requester_name', 'verification_documents']);
        });
    }
};
