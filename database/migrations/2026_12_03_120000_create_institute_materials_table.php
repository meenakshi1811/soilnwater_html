<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Books, book sets, uniforms and other school materials a school, college or institute sells or
 * donates. Shown (once an admin approves them) on its profile's "Books & Uniforms" section and in
 * Edu Exchange; an interested parent sends an enquiry (institute_enquiries.institute_material_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institute_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            // book, book_set, uniform, stationery, bag_shoes, other
            $table->string('category', 20);
            // sell or donate
            $table->string('listing_type', 10)->default('sell');
            $table->string('title');
            $table->string('class_label', 120)->nullable();
            // Books
            $table->string('subject', 120)->nullable();
            $table->string('author')->nullable();
            $table->string('publisher')->nullable();
            $table->string('edition', 60)->nullable();
            $table->string('board', 80)->nullable();
            $table->string('isbn', 20)->nullable();
            // Book sets: the books in the set [{name, author, publisher, edition}]
            $table->json('set_items')->nullable();
            // Uniforms
            $table->string('item_type', 60)->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('sizes', 160)->nullable();
            $table->string('season', 10)->nullable();
            // Stationery, bags & shoes, other
            $table->string('brand', 120)->nullable();
            // Every kind
            $table->string('item_condition', 12)->default('new');
            $table->decimal('mrp', 10, 2)->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->text('description')->nullable();
            $table->json('photos')->nullable();
            // available, out_of_stock, hidden (the school's choice)
            $table->string('status', 15)->default('available');
            // pending, approved, declined (the admin's)
            $table->string('approval_status', 12)->default('pending');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();

            $table->index(['institute_id', 'approval_status', 'status']);
            $table->index(['approval_status', 'status', 'category']);
        });

        Schema::table('institute_enquiries', function (Blueprint $table) {
            $table->foreignId('institute_material_id')->nullable()->after('institute_id')
                ->constrained('institute_materials')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('institute_enquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institute_material_id');
        });
        Schema::dropIfExists('institute_materials');
    }
};
