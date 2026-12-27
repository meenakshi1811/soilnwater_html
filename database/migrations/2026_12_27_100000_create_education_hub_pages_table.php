<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Education Hub's "Who are you?" pages (students, teachers, institutions) and their shared
 * settings, as edited by the admin (Admin → Education Hub Pages). One row per page: its words,
 * lists and links in `content`, and its photo. A page with no row shows its built-in content
 * (App\Support\EducationHubPages::defaults()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_hub_pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('content')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_hub_pages');
    }
};
