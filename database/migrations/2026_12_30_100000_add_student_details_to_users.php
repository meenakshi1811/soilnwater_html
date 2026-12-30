<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A self-registered student's study details (class / grade, board, school, subjects), which they
 * add on their profile after signing up.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'student_details')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->json('student_details')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'student_details')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('student_details');
        });
    }
};
