<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Edu Exchange donations and requests (/edu-exchange/donate): what a signed-in member gives away
 * or asks for, reviewed by an admin (Admin > Donations & Requests) before it shows in Edu Exchange;
 * the "I'm interested" messages about them; the same donation fields (donation for, handover) on
 * the schools' and sellers' own free listings; and the permissions of the admin module.
 */
return new class extends Migration
{
    private const ACTIONS = ['add', 'read', 'write', 'delete', 'approve'];

    public function up(): void
    {
        if (! Schema::hasTable('edu_donations')) {
            Schema::create('edu_donations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('mode', 20)->default('donate');            // donate | request
                $table->string('item_type', 30);                           // book, uniform, stationery, equipment, other
                $table->string('title');
                $table->text('description');
                $table->string('item_condition', 30)->nullable();          // new, like_new, good, used, needs_repair
                $table->unsignedInteger('quantity')->default(1);
                $table->json('photos')->nullable();
                $table->string('donation_for', 30);                        // individual, school, ngo, open
                $table->string('handover', 30);                            // pickup, deliver, courier
                $table->string('state', 120);
                $table->string('city', 120);
                $table->string('pincode', 10)->nullable();
                $table->string('contact_preference', 20)->default('chat'); // chat | phone
                $table->string('phone', 20)->nullable();
                $table->string('approval_status', 20)->default('pending')->index();
                $table->string('status', 20)->default('open')->index();    // open | closed (given / received)
                $table->text('review_note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamps();

                $table->index(['mode', 'approval_status', 'status']);
            });
        }

        if (! Schema::hasTable('edu_donation_enquiries')) {
            Schema::create('edu_donation_enquiries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('edu_donation_id')->constrained('edu_donations')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone', 20);
                $table->text('message')->nullable();
                $table->string('status', 20)->default('new');
                $table->timestamps();
            });
        }

        Schema::table('institute_materials', function (Blueprint $table): void {
            if (! Schema::hasColumn('institute_materials', 'donation_for')) {
                $table->string('donation_for', 30)->nullable()->after('listing_type');
            }
            if (! Schema::hasColumn('institute_materials', 'handover')) {
                $table->string('handover', 30)->nullable()->after('donation_for');
            }
        });

        foreach (self::ACTIONS as $action) {
            Permission::query()->firstOrCreate(['name' => 'edu_donations.'.$action, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_map(fn (string $action): string => 'edu_donations.'.$action, self::ACTIONS))
            ->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::table('institute_materials', function (Blueprint $table): void {
            foreach (['handover', 'donation_for'] as $column) {
                if (Schema::hasColumn('institute_materials', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('edu_donation_enquiries');
        Schema::dropIfExists('edu_donations');
    }
};
