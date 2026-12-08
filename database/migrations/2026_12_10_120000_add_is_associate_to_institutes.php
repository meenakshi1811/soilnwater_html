<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Associate book sellers: shops the admin adds and manages by hand (Admin > Book Sellers). They
 * have no login; the admin posts their books, uniforms and other items, which show in Edu Exchange.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('institutes', 'is_associate')) {
            Schema::table('institutes', function (Blueprint $table): void {
                $table->boolean('is_associate')->default(false)->after('is_verified')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('institutes', 'is_associate')) {
            Schema::table('institutes', function (Blueprint $table): void {
                $table->dropIndex(['is_associate']);
                $table->dropColumn('is_associate');
            });
        }
    }
};
