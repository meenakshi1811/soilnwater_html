<?php

namespace Tests\Feature;

use App\Models\ServiceProvider;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Support\BusinessProfilePage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileAndProductSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_removed_duplicate_product_redirects_to_the_one_kept(): void
    {
        $vendor = $this->vendor('looks-divine');
        $this->product($vendor, 75);
        $kept = route('store.products.show', ['looks-divine', 75]);

        $this->get('/store/looks-divine/products/73')->assertStatus(301)->assertRedirect($kept);
        $this->get('/store/looks-divine/products/75')->assertOk()
            ->assertSee('<link rel="canonical" href="'.$kept.'">', false)
            ->assertSee('<meta property="og:url" content="'.$kept.'">', false);
        $this->get('/store/looks-divine/products/74')->assertNotFound();
        $this->get('/store/looks-divine/products/73abc')->assertNotFound();

        // Only that store's product is replaced
        $this->vendor('another-store');
        $this->get('/store/another-store/products/73')->assertNotFound();
        $this->get('/store/another-store/products/75')->assertNotFound();
    }

    public function test_an_approved_product_73_still_opens_and_nothing_redirects_to_a_missing_product(): void
    {
        $vendor = $this->vendor('looks-divine');
        $this->get('/store/looks-divine/products/73')->assertNotFound();

        $this->product($vendor, 73);
        $this->product($vendor, 75);
        $this->get('/store/looks-divine/products/73')->assertOk();
    }

    public function test_the_published_name_is_in_every_seo_field(): void
    {
        ServiceProvider::query()->create([
            'user_id' => User::factory()->create(['role' => 'service_provider'])->id,
            'company_name' => 'Ravi',
            'display_name' => 'Ravi K',
            'slug' => 'ravi-1',
            'city' => 'Dehradun',
            'description' => '<p>Write your About Us content here...</p>',
            'status' => 'approved',
            'public_page_status' => 'approved',
        ]);

        $html = $this->get('/service/ravi-1')->assertOk()->getContent();
        $title = 'Ravi K · Service Provider | SoilnWater';
        $description = 'Ravi K is a service provider in Dehradun on SoilnWater. See contact details, location and more.';

        foreach ([
            '<title>'.$title.'</title>',
            '<meta name="description" content="'.$description.'">',
            '<meta property="og:title" content="'.$title.'">',
            '<meta property="og:description" content="'.$description.'">',
            '<meta property="og:url" content="'.url('/service/ravi-1').'">',
            '<meta name="twitter:title" content="'.$title.'">',
            '<meta name="twitter:description" content="'.$description.'">',
        ] as $tag) {
            $this->assertStringContainsString($tag, $html);
        }
    }

    public function test_the_description_uses_what_the_owner_wrote_with_the_name(): void
    {
        $describe = fn (string $about) => BusinessProfilePage::metaDescription([
            'name' => 'Ravi K', 'typeLabel' => 'Service Provider', 'place' => '', 'aboutHtml' => $about, 'taglineHtml' => '',
        ]);

        $this->assertSame('Ravi K: Services Hair & Makeup', $describe('<h3>Services</h3><p>Hair &amp; Makeup</p>'));
        $this->assertSame('ravi k repairs taps.', $describe('<p>ravi k repairs taps.</p>'));
        $this->assertSame('Ravi K is a service provider on SoilnWater. See contact details, location and more.', $describe(''));
    }

    private function vendor(string $slug): Vendor
    {
        return Vendor::query()->create([
            'user_id' => User::factory()->create(['role' => 'vendor'])->id,
            'company_name' => $slug,
            'slug' => $slug,
            'status' => 'approved',
            'public_page_status' => 'approved',
        ]);
    }

    private function product(Vendor $vendor, int $id): void
    {
        (new VendorProduct)->forceFill([
            'id' => $id, 'vendor_id' => $vendor->id, 'name' => 'Looks Divine Saloon', 'status' => 'approved',
            'description' => 'Salon', 'category' => 'Salon', 'location' => 'Dehradun', 'latitude' => 30.3, 'longitude' => 78, 'base_price' => 100, 'final_price' => 100, 'stock_quantity' => 1,
        ])->save();
    }
}
