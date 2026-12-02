<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employees upload study material from their portal on behalf of the admin team: the material is
 * owned by an admin (user_id, like an employee's offers) and employee_id records which employee
 * uploaded it, so they see and manage their own uploads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('user_id')->constrained('employees')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            $table->dropConstrainedForeignId('employee_id');
        });
    }
};
