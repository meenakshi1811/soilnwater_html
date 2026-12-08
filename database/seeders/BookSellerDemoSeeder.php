<?php

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\InstituteEnquiry;
use App\Models\InstituteMaterial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Demo book sellers, for testing: an approved shop with listings in Edu Exchange (approved,
 * waiting for approval and declined) and an enquiry, and a shop still waiting for the admin's
 * approval. Run again any time: it updates the same accounts.
 *
 *   php artisan db:seed --class=BookSellerDemoSeeder
 */
class BookSellerDemoSeeder extends Seeder
{
    private const PASSWORD = 'BookSeller@123';

    public function run(): void
    {
        $approved = $this->seedSeller([
            'email' => 'bookseller.demo@soilnwater.test',
            'phone' => '9876500901',
            'name' => 'Doon Book Depot (Demo)',
            'contact' => 'Rakesh Gupta',
            'slug' => 'doon-book-depot-demo',
            'type' => 'book_store',
            'tagline' => 'School books, uniforms and stationery for Dehradun schools',
            'about' => 'We stock NCERT and CBSE / ICSE book sets for Class 1 to 12, school uniforms and stationery. Collect from the shop or ask for home delivery in Dehradun.',
            'address' => '12 Paltan Bazaar',
            'city' => 'Dehradun',
            'state' => 'Uttarakhand',
            'pincode' => '248001',
            'status' => 'approved',
        ]);

        $this->seedListings($approved);

        $this->seedSeller([
            'email' => 'bookseller.pending@soilnwater.test',
            'phone' => '9876500902',
            'name' => 'Rishikesh Uniform House (Demo)',
            'contact' => 'Sunita Negi',
            'slug' => 'rishikesh-uniform-house-demo',
            'type' => 'uniform_store',
            'tagline' => 'School uniforms for all Rishikesh schools',
            'about' => 'Summer and winter uniforms, ties, belts and sweaters for schools in Rishikesh.',
            'address' => 'Main Market, Haridwar Road',
            'city' => 'Rishikesh',
            'state' => 'Uttarakhand',
            'pincode' => '249201',
            'status' => 'pending',
        ]);

        // An associate seller: added by the admin, no login; the admin posts its listings
        $associate = $this->seedSeller([
            'email' => 'associate-seller-demo@associate.soilnwater.invalid',
            'phone' => '9876500904',
            'name' => 'Mussoorie Stationery Mart (Demo)',
            'contact' => 'Anil Thapa',
            'slug' => 'mussoorie-stationery-mart-demo',
            'type' => 'stationery_store',
            'tagline' => 'Stationery and school bags, Mussoorie',
            'about' => 'An associate seller: SoilnWater posts its items.',
            'address' => 'Mall Road',
            'city' => 'Mussoorie',
            'state' => 'Uttarakhand',
            'pincode' => '248179',
            'status' => 'approved',
            'associate' => true,
        ]);
        $this->seedAssociateListings($associate);

        // (the Edu Exchange numbers strip is cached for 10 minutes)
        Cache::forget('edu_exchange.stats');

        $this->command?->info('Book seller demo data seeded.');
        $this->command?->table(['', 'Value'], [
            ['Approved seller login', 'bookseller.demo@soilnwater.test / '.self::PASSWORD],
            ['Seller portal', url('/book-seller/dashboard')],
            ['Seller items in Edu Exchange', url('/edu-exchange?seller=doon-book-depot-demo')],
            ['Pending seller login', 'bookseller.pending@soilnwater.test / '.self::PASSWORD.' (approve in Admin > Book Sellers)'],
            ['Associate seller (no login)', 'Mussoorie Stationery Mart (Demo): Admin > Book Sellers > Show: Associate sellers'],
        ]);
    }

    /** @param  array<string, string|bool>  $data */
    private function seedSeller(array $data): Institute
    {
        // (the phone number is unique: left out if another account already has it)
        $phoneTaken = User::query()
            ->where('phone_number', $data['phone'])
            ->where('email', '!=', $data['email'])
            ->exists();

        $user = User::query()->updateOrCreate(
            ['email' => $data['email']],
            [
                'name' => $data['name'],
                'full_name' => $data['name'],
                'phone_number' => $phoneTaken ? null : $data['phone'],
                'whatsapp_number' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'pincode' => $data['pincode'],
                'password' => Hash::make(self::PASSWORD),
                'role' => 'book_seller',
                'is_active' => true,
                'is_blocked' => false,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );

        $isApproved = $data['status'] === 'approved';
        $isAssociate = (bool) ($data['associate'] ?? false);

        // (another shop may already use the page address)
        $slugTaken = Institute::query()->where('slug', $data['slug'])->where('user_id', '!=', $user->id)->exists();

        return Institute::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'institution_name' => $data['name'],
                'display_name' => $data['name'],
                'contact_person' => $data['contact'],
                'slug' => $slugTaken ? Institute::generateUniqueSlug($data['name']) : $data['slug'],
                'institution_type' => $data['type'],
                'tagline' => $data['tagline'],
                'about' => $data['about'],
                'phone' => $data['phone'],
                'phone_numbers' => [$data['phone']],
                'whatsapp' => $data['phone'],
                // (an associate seller's made-up account email is not shown to buyers)
                'email' => $isAssociate ? null : $data['email'],
                'address' => $data['address'],
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'logo' => 'assets/images/edu-exchange/cat-books.webp',
                'status' => $data['status'],
                'is_verified' => $isApproved,
                'is_associate' => $isAssociate,
                'approved_at' => $isApproved ? now()->subWeek() : null,
                'approved_by' => null,
            ]
        );
    }

    private function seedAssociateListings(Institute $shop): void
    {
        $img = fn (string $name): string => 'assets/images/edu-exchange/'.$name.'.webp';

        foreach ([
            [
                'title' => 'Geometry Box and Stationery Kit (Demo)',
                'category' => 'stationery', 'listing_type' => 'sell', 'item_condition' => 'new',
                'class_label' => 'Class 6-10', 'mrp' => 350, 'price' => 299, 'quantity' => 30,
                'photos' => [$img('listing-stationery-combo')],
                'description' => 'Posted by SoilnWater for an associate seller.',
            ],
            [
                'title' => 'Waterproof School Bag (Demo)',
                'category' => 'bag_shoes', 'listing_type' => 'sell', 'item_condition' => 'new',
                'brand' => 'Wildcraft', 'mrp' => 1499, 'price' => 1199, 'quantity' => 8,
                'photos' => [$img('listing-school-bag')],
                'description' => 'Posted by SoilnWater for an associate seller.',
            ],
        ] as $listing) {
            InstituteMaterial::query()->updateOrCreate(
                ['institute_id' => $shop->id, 'title' => $listing['title']],
                $listing + [
                    'status' => 'available',
                    // (the admin's own listings need no approval)
                    'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
                    'reviewed_at' => now()->subDay(),
                    'reviewed_by' => null,
                ]
            );
        }
    }

    private function seedListings(Institute $shop): void
    {
        $img = fn (string $name): string => 'assets/images/edu-exchange/'.$name.'.webp';

        $listings = [
            [
                'title' => 'Class 6 Complete NCERT Book Set (Demo)',
                'category' => 'book_set', 'listing_type' => 'sell', 'item_condition' => 'new',
                'class_label' => 'Class 6', 'board' => 'CBSE', 'mrp' => 1850, 'price' => 1650, 'quantity' => 25,
                'photos' => [$img('listing-ncert-books'), $img('listing-story-books')],
                'set_items' => [
                    ['name' => 'Ganita Prakash (Mathematics)', 'author' => null, 'publisher' => 'NCERT', 'edition' => '2025'],
                    ['name' => 'Curiosity (Science)', 'author' => null, 'publisher' => 'NCERT', 'edition' => '2025'],
                    ['name' => 'Poorvi (English)', 'author' => null, 'publisher' => 'NCERT', 'edition' => '2025'],
                    ['name' => 'Malhar (Hindi)', 'author' => null, 'publisher' => 'NCERT', 'edition' => '2025'],
                ],
                'description' => "All books for Class 6, 2025-26 session.\nCollect from the shop, Monday to Saturday, 10 am to 8 pm.",
                'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
            ],
            [
                'title' => 'Summer School Uniform Shirt (Demo)',
                'category' => 'uniform', 'listing_type' => 'sell', 'item_condition' => 'new',
                'class_label' => 'Class 1-8', 'item_type' => 'Shirt', 'gender' => 'both', 'sizes' => '22, 24, 26, 28, 30, 32',
                'season' => 'summer', 'mrp' => 450, 'price' => 380, 'quantity' => 60,
                'photos' => [$img('listing-school-uniform')],
                'description' => 'White half-sleeve shirt, cotton blend. Ask for your school\'s logo patch.',
                'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
            ],
            [
                'title' => 'Stationery Combo for Primary Classes (Demo)',
                'category' => 'stationery', 'listing_type' => 'donate', 'item_condition' => 'new',
                'class_label' => 'Class 1-5', 'quantity' => 15,
                'photos' => [$img('listing-stationery-combo')],
                'description' => 'Free for students who need it: notebooks, pencils, eraser, sharpener and a geometry box.',
                'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
            ],
            [
                'title' => 'Class 10 Science Reference Book, Used (Demo)',
                'category' => 'book', 'listing_type' => 'sell', 'item_condition' => 'used',
                'class_label' => 'Class 10', 'subject' => 'Science', 'author' => 'Lakhmir Singh', 'publisher' => 'S. Chand',
                'board' => 'CBSE', 'mrp' => 650, 'price' => 250, 'quantity' => 3,
                'photos' => [$img('listing-story-books')],
                'description' => 'Good condition, a few pencil marks.',
                'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
            ],
            [
                'title' => 'School Bag, Blue (Demo)',
                'category' => 'bag_shoes', 'listing_type' => 'sell', 'item_condition' => 'new',
                'brand' => 'Skybags', 'mrp' => 1299, 'price' => 999, 'quantity' => 10,
                'photos' => [$img('listing-school-bag')],
                'description' => 'Waiting for the admin\'s approval (to test the Approval Center).',
                'approval_status' => InstituteMaterial::APPROVAL_PENDING,
            ],
            [
                'title' => 'Cricket Kit (Demo)',
                'category' => 'other', 'listing_type' => 'sell', 'item_condition' => 'like_new',
                'price' => 1500, 'quantity' => 1,
                'photos' => [$img('listing-sports-kit')],
                'description' => 'Declined by the admin (to test editing and sending again).',
                'approval_status' => InstituteMaterial::APPROVAL_DECLINED,
                'review_note' => 'Please add the size of the bat and a clearer photo.',
            ],
        ];

        $first = null;
        foreach ($listings as $listing) {
            $reviewed = $listing['approval_status'] !== InstituteMaterial::APPROVAL_PENDING;
            $material = InstituteMaterial::query()->updateOrCreate(
                ['institute_id' => $shop->id, 'title' => $listing['title']],
                $listing + [
                    'status' => 'available',
                    'reviewed_at' => $reviewed ? now()->subDays(2) : null,
                    'reviewed_by' => null,
                ]
            );
            $first ??= $material;
        }

        // An enquiry about the book set, as a parent sends from Edu Exchange
        InstituteEnquiry::query()->updateOrCreate(
            ['institute_id' => $shop->id, 'institute_material_id' => $first->id, 'email' => 'parent.demo@soilnwater.test'],
            [
                'name' => 'Priya Sharma (Demo)',
                'phone' => '9876500903',
                'subject' => 'About: '.$first->title,
                'message' => 'Is the Class 6 set available for pickup this Saturday? I need 2 sets.',
                'status' => 'new',
            ]
        );
    }
}
