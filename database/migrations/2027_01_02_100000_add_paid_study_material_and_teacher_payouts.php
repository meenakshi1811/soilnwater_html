<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paid study material of teachers:
 * - how much of a paid material visitors see before buying (pages of a PDF, a percentage of a written
 *   note or a picture, or a sample file the teacher uploads)
 * - the teacher's bank details, for their payouts
 * - each verified sale with SoilnWater's commission (teacher_earnings), and the monthly transfers the
 *   admin records (teacher_payouts). Both keep the names they need, so they stay readable after a
 *   material or a teacher is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_materials', function (Blueprint $table) {
            $table->unsignedSmallInteger('preview_pages')->nullable()->after('price');
            $table->unsignedTinyInteger('preview_percent')->nullable()->after('preview_pages');
            $table->string('preview_file_path')->nullable()->after('preview_percent');
            // (true: a sample the teacher uploaded; false: made from the material's own file)
            $table->boolean('preview_is_sample')->default(false)->after('preview_file_path');
            $table->unsignedSmallInteger('preview_total_pages')->nullable()->after('preview_is_sample');
        });

        Schema::create('educator_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educator_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('account_holder_name', 120);
            $table->string('bank_name', 120);
            $table->string('branch_name', 120)->nullable();
            // (encrypted)
            $table->text('account_number');
            $table->string('ifsc_code', 11);
            $table->string('account_type', 20)->default('savings');
            $table->string('upi_id', 120)->nullable();
            // (encrypted)
            $table->text('pan_number')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('educator_name');
            // (the first day of the month the sales are from)
            $table->date('period_month');
            $table->unsignedInteger('sales_count');
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->string('method', 30);
            $table->string('reference', 120)->nullable();
            $table->string('note', 1000)->nullable();
            $table->string('paid_to')->nullable();
            $table->date('paid_on');
            $table->string('status', 20)->default('paid');
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['period_month', 'educator_id']);
        });

        Schema::create('teacher_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educator_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('study_material_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('listing_payment_submission_id')->nullable()->unique()->constrained('listing_payment_submissions')->nullOnDelete();
            $table->foreignId('teacher_payout_id')->nullable()->constrained('teacher_payouts')->nullOnDelete();
            $table->string('educator_name');
            $table->string('material_title');
            $table->decimal('gross_amount', 10, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('commission_amount', 10, 2);
            $table->decimal('net_amount', 10, 2);
            $table->timestamp('earned_at');
            $table->timestamps();

            $table->index(['educator_id', 'earned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_earnings');
        Schema::dropIfExists('teacher_payouts');
        Schema::dropIfExists('educator_bank_accounts');

        Schema::table('study_materials', function (Blueprint $table) {
            $table->dropColumn(['preview_pages', 'preview_percent', 'preview_file_path', 'preview_is_sample', 'preview_total_pages']);
        });
    }
};
