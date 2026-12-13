<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Books & Uniforms listings: the school a book, notebook or set is for (a book seller sells the lists
 * of several schools), so parents can filter Edu Exchange by school as well as by class.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institute_materials', function (Blueprint $table): void {
            $table->string('school_name', 160)->nullable()->after('class_label');
            $table->index('school_name');
        });
    }

    public function down(): void
    {
        Schema::table('institute_materials', function (Blueprint $table): void {
            $table->dropIndex(['school_name']);
            $table->dropColumn('school_name');
        });
    }
};
