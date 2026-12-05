<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * India's 28 states and 8 union territories, for the State dropdowns (filled here, so a migrate is
 * all a server needs). code: the vehicle registration code; is_active turns one off in the lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 5)->unique();
            // state or union_territory
            $table->string('type', 20)->default('state');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [];
        foreach ($this->states() as $index => [$name, $code, $type]) {
            $rows[] = [
                'name' => $name,
                'code' => $code,
                'type' => $type,
                'is_active' => true,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('states')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('states');
    }

    /** @return list<array{0: string, 1: string, 2: string}> [name, code, type], A to Z (states, then union territories) */
    private function states(): array
    {
        return [
            ['Andhra Pradesh', 'AP', 'state'],
            ['Arunachal Pradesh', 'AR', 'state'],
            ['Assam', 'AS', 'state'],
            ['Bihar', 'BR', 'state'],
            ['Chhattisgarh', 'CG', 'state'],
            ['Goa', 'GA', 'state'],
            ['Gujarat', 'GJ', 'state'],
            ['Haryana', 'HR', 'state'],
            ['Himachal Pradesh', 'HP', 'state'],
            ['Jharkhand', 'JH', 'state'],
            ['Karnataka', 'KA', 'state'],
            ['Kerala', 'KL', 'state'],
            ['Madhya Pradesh', 'MP', 'state'],
            ['Maharashtra', 'MH', 'state'],
            ['Manipur', 'MN', 'state'],
            ['Meghalaya', 'ML', 'state'],
            ['Mizoram', 'MZ', 'state'],
            ['Nagaland', 'NL', 'state'],
            ['Odisha', 'OD', 'state'],
            ['Punjab', 'PB', 'state'],
            ['Rajasthan', 'RJ', 'state'],
            ['Sikkim', 'SK', 'state'],
            ['Tamil Nadu', 'TN', 'state'],
            ['Telangana', 'TS', 'state'],
            ['Tripura', 'TR', 'state'],
            ['Uttar Pradesh', 'UP', 'state'],
            ['Uttarakhand', 'UK', 'state'],
            ['West Bengal', 'WB', 'state'],
            ['Andaman and Nicobar Islands', 'AN', 'union_territory'],
            ['Chandigarh', 'CH', 'union_territory'],
            ['Dadra and Nagar Haveli and Daman and Diu', 'DH', 'union_territory'],
            ['Delhi', 'DL', 'union_territory'],
            ['Jammu and Kashmir', 'JK', 'union_territory'],
            ['Ladakh', 'LA', 'union_territory'],
            ['Lakshadweep', 'LD', 'union_territory'],
            ['Puducherry', 'PY', 'union_territory'],
        ];
    }
};
