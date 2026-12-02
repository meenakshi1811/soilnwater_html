<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\UserAd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAdReapprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_an_approved_ads_text_sends_it_back_for_approval(): void
    {
        $ad = $this->approvedAd();

        $ad->update(['title' => 'Replaced title']);

        $this->assertSame('pending', $ad->fresh()->status);
        $this->assertNull($ad->fresh()->reviewed_by);
    }

    public function test_retargeting_an_approved_ad_sends_it_back_for_approval(): void
    {
        $ad = $this->approvedAd();

        $ad->update(['selected_modules' => ['consultants']]);

        $this->assertSame('pending', $ad->fresh()->status);
    }

    private function approvedAd(): UserAd
    {
        $owner = User::factory()->create(['role' => 'user']);
        $reviewer = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->create(['name' => 'Farm Equipment', 'modules' => ['vendors']]);
        $subcategory = Category::query()->create([
            'name' => 'Tractors',
            'parent_id' => $category->id,
            'modules' => ['vendors'],
        ]);

        return UserAd::query()->create([
            'user_id' => $owner->id,
            'size_type' => 'square',
            'title' => 'Owner Ad',
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'selected_category_ids' => [$category->id],
            'selected_subcategory_ids' => [$subcategory->id],
            'selected_modules' => ['vendors'],
            'location' => 'Test Location',
            'location_lat' => 12.3456789,
            'location_lng' => 77.1234567,
            'status' => 'approved',
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'valid_until' => now()->addWeek()->toDateString(),
        ]);
    }
}
