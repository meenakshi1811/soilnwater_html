<?php

namespace Database\Seeders;

use App\Models\Institute;
use App\Models\InstituteEnquiry;
use App\Models\InstituteMaterial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data for testing an associate book seller's school book lists: one associate seller (added
 * by the admin, no login) with full sets (books + notebooks + stationery), single books and
 * notebooks for three schools and several classes, so the School and Class filters, the set page
 * ("What's included", "Buy full set") and the order enquiry can be checked. Run again any time: it
 * updates the same seller and listings.
 *
 *   php artisan db:seed --class=AssociateSellerSchoolSetsSeeder
 */
class AssociateSellerSchoolSetsSeeder extends Seeder
{
    private const SELLER_EMAIL = 'associate-school-books-demo@associate.soilnwater.invalid';

    private const SELLER_SLUG = 'dehradun-school-book-centre-demo';

    private const SCHOOL_STJ = "St. Joseph's Academy, Dehradun (Demo)";

    private const SCHOOL_DPS = 'Doon Public School, Dehradun (Demo)';

    private const SCHOOL_KV = 'Kendriya Vidyalaya, Dehradun Cantt (Demo)';

    public function run(): void
    {
        $seller = $this->seedAssociateSeller();
        $listings = $this->seedListings($seller);
        $this->seedOrderEnquiry($seller, $listings['Class 5 Full Set – '.self::SCHOOL_STJ]);

        // (the Edu Exchange numbers strip and the School / Class filter choices are cached)
        Cache::forget('edu_exchange.stats');
        Cache::forget('edu_exchange.filter_options.all');
        Cache::forget('edu_exchange.filter_options.'.$seller->id);

        $this->command?->info('Associate seller school sets seeded: '.count($listings).' listings.');
        $this->command?->table(['What to check', 'Where'], [
            ['The seller (admin adds / edits its items)', 'Admin > Book Sellers > Show: Associate sellers > Dehradun School Book Centre (Demo) > Books & Uniforms'],
            ['The seller\'s items, School / Class filters open', url('/edu-exchange?seller='.$seller->slug).'#ex-listings'],
            ['Filter: one school', url('/edu-exchange?'.http_build_query(['school' => self::SCHOOL_STJ])).'#ex-listings'],
            ['Filter: school + class', url('/edu-exchange?'.http_build_query(['school' => self::SCHOOL_DPS, 'class' => 'Class 8'])).'#ex-listings'],
            ['Filter: book sets only', url('/edu-exchange?category=book_set').'#ex-listings'],
            ['A full set (Buy full set)', $listings['Class 5 Full Set – '.self::SCHOOL_STJ]->publicUrl()],
            ['An out-of-stock set', $listings['Class 10 Full Set – '.self::SCHOOL_KV]->publicUrl()],
            ['A demo full-set order', 'Admin > Book Sellers > Dehradun School Book Centre (Demo) > Enquiries'],
        ]);
    }

    /** The associate seller: a book_seller account with a made-up email (no login), approved */
    private function seedAssociateSeller(): Institute
    {
        $name = 'Dehradun School Book Centre (Demo)';
        $phone = '9876500911';

        $phoneTaken = User::query()->where('phone_number', $phone)->where('email', '!=', self::SELLER_EMAIL)->exists();

        $user = User::query()->updateOrCreate(
            ['email' => self::SELLER_EMAIL],
            [
                'name' => $name,
                'full_name' => $name,
                'phone_number' => $phoneTaken ? null : $phone,
                'whatsapp_number' => $phone,
                'address' => '45 Rajpur Road',
                'city' => 'Dehradun',
                'pincode' => '248001',
                // (an associate seller never signs in: a random password nobody knows)
                'password' => Hash::make(Str::random(40)),
                'role' => 'book_seller',
                'is_active' => true,
                'is_blocked' => false,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );

        $slugTaken = Institute::query()->where('slug', self::SELLER_SLUG)->where('user_id', '!=', $user->id)->exists();

        return Institute::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'institution_name' => $name,
                'display_name' => $name,
                'contact_person' => 'Manoj Bisht',
                'slug' => $slugTaken ? Institute::generateUniqueSlug($name) : self::SELLER_SLUG,
                'institution_type' => 'book_store',
                'tagline' => 'Complete school book sets for Dehradun schools',
                'about' => 'Full book sets, notebooks and stationery for each school\'s book list, Class 1 to 10. An associate seller: SoilnWater posts its items.',
                'phone' => $phone,
                'phone_numbers' => [$phone],
                'whatsapp' => $phone,
                'email' => null,
                'address' => '45 Rajpur Road',
                'city' => 'Dehradun',
                'state' => 'Uttarakhand',
                'pincode' => '248001',
                'logo' => 'assets/images/edu-exchange/cat-books.webp',
                'status' => 'approved',
                'is_verified' => true,
                'is_associate' => true,
                'approved_at' => now()->subWeek(),
                'approved_by' => null,
            ]
        );
    }

    /** @return array<string, InstituteMaterial> by title */
    private function seedListings(Institute $seller): array
    {
        $img = fn (string $name): string => 'assets/images/edu-exchange/'.$name.'.webp';
        $book = fn (string $name, ?string $publisher = 'NCERT', ?string $edition = '2026', int $qty = 1, ?string $author = null) => ['kind' => 'book', 'name' => $name, 'quantity' => $qty, 'author' => $author, 'publisher' => $publisher, 'edition' => $edition];
        $notebook = fn (string $name, int $qty, ?string $details = null, ?string $brand = 'Classmate') => ['kind' => 'notebook', 'name' => $name, 'quantity' => $qty, 'author' => $brand, 'publisher' => null, 'edition' => $details];
        $stationery = fn (string $name, int $qty = 1, ?string $details = null) => ['kind' => 'stationery', 'name' => $name, 'quantity' => $qty, 'author' => null, 'publisher' => null, 'edition' => $details];
        $other = fn (string $name, int $qty = 1, ?string $details = null) => ['kind' => 'other', 'name' => $name, 'quantity' => $qty, 'author' => null, 'publisher' => null, 'edition' => $details];

        $sets = [
            // St. Joseph's: Class 1 and Class 5
            [
                'school' => self::SCHOOL_STJ, 'class' => 'Class 1', 'board' => 'ICSE', 'mrp' => 2600, 'price' => 2290, 'qty' => 30,
                'items' => [
                    $book('New Learning to Communicate – Coursebook 1', 'Oxford', '2026'),
                    $book('Mathematics Magic 1', 'NCERT'),
                    $book('Hindi – Rimjhim 1', 'NCERT'),
                    $book('My World of EVS 1', 'Madhubun', '2026'),
                    $notebook('Four-line English notebook', 4, '120 pages'),
                    $notebook('Maths square-ruled notebook', 2, '120 pages'),
                    $stationery('Crayons, 24 shades', 1),
                    $other('Brown covers & name labels', 1),
                ],
            ],
            [
                'school' => self::SCHOOL_STJ, 'class' => 'Class 5', 'board' => 'ICSE', 'mrp' => 4200, 'price' => 3650, 'qty' => 40,
                'items' => [
                    $book('New Learning to Communicate – Coursebook 5', 'Oxford'),
                    $book('Math Magic 5', 'NCERT'),
                    $book('EVS – Looking Around 5', 'NCERT'),
                    $book('Hindi – Rimjhim 5', 'NCERT'),
                    $book('Computer Masti 5', 'Kips', '2026'),
                    $notebook('Long notebook, single ruled', 8, '200 pages'),
                    $notebook('Drawing copy', 2, 'A4'),
                    $stationery('Geometry box', 1, 'Camlin'),
                    $other('Brown covers & name labels', 1),
                ],
            ],
            // Doon Public School: Class 5 and Class 8
            [
                'school' => self::SCHOOL_DPS, 'class' => 'Class 5', 'board' => 'CBSE', 'mrp' => 3900, 'price' => 3400, 'qty' => 25,
                'items' => [
                    $book('Marigold 5 (English)', 'NCERT'),
                    $book('Math Magic 5', 'NCERT'),
                    $book('EVS – Looking Around 5', 'NCERT'),
                    $book('Vasant Hindi Vyakaran 5', 'Rachna Sagar', '2026'),
                    $notebook('Long notebook, single ruled', 6, '172 pages'),
                    $notebook('Practical file', 1, 'EVS'),
                    $stationery('Pencil box set', 1),
                ],
            ],
            [
                'school' => self::SCHOOL_DPS, 'class' => 'Class 8', 'board' => 'CBSE', 'mrp' => 5600, 'price' => 4950, 'qty' => 20,
                'items' => [
                    $book('Ganita Prakash 8 (Mathematics)', 'NCERT'),
                    $book('Curiosity 8 (Science)', 'NCERT'),
                    $book('Poorvi 8 (English)', 'NCERT'),
                    $book('Malhar 8 (Hindi)', 'NCERT'),
                    $book('Exploring Society 8 (Social Science)', 'NCERT'),
                    $book('Sanskrit – Deepakam 8', 'NCERT'),
                    $notebook('Long notebook, single ruled', 10, '200 pages'),
                    $notebook('Science practical notebook', 1, 'interleaf'),
                    $stationery('Geometry box', 1, 'Camlin'),
                ],
            ],
            // Kendriya Vidyalaya: Class 10, out of stock (to test that)
            [
                'school' => self::SCHOOL_KV, 'class' => 'Class 10', 'board' => 'CBSE', 'mrp' => 3200, 'price' => 2950, 'qty' => 0, 'status' => 'out_of_stock',
                'items' => [
                    $book('Mathematics 10', 'NCERT'),
                    $book('Science 10', 'NCERT'),
                    $book('First Flight & Footprints Without Feet', 'NCERT', '2026', 2),
                    $book('Contemporary India II', 'NCERT'),
                    $notebook('Long notebook, single ruled', 12, '200 pages'),
                ],
            ],
        ];

        $listings = [];
        foreach ($sets as $set) {
            $title = $set['class'].' Full Set – '.$set['school'];
            $listings[$title] = $this->save($seller, $title, [
                'category' => 'book_set',
                'school_name' => $set['school'],
                'class_label' => $set['class'],
                'board' => $set['board'],
                'mrp' => $set['mrp'],
                'price' => $set['price'],
                'quantity' => $set['qty'],
                'status' => $set['status'] ?? 'available',
                'set_items' => $set['items'],
                'photos' => [$img('listing-ncert-books'), $img('listing-stationery-combo')],
                'description' => "The complete {$set['class']} book list of {$set['school']} for the 2026–27 session: books, notebooks and stationery.\nCollect from our shop on Rajpur Road, or ask for home delivery in Dehradun.",
            ]);
        }

        // Single books and notebooks (for one school, and for any school)
        foreach ([
            ['Math Magic 5 (single book) – '.self::SCHOOL_STJ, ['category' => 'book', 'school_name' => self::SCHOOL_STJ, 'class_label' => 'Class 5', 'subject' => 'Mathematics', 'publisher' => 'NCERT', 'edition' => '2026', 'board' => 'ICSE', 'mrp' => 65, 'price' => 65, 'quantity' => 50, 'photos' => [$img('listing-ncert-books')]]],
            ['Curiosity 8 (Science) – '.self::SCHOOL_DPS, ['category' => 'book', 'school_name' => self::SCHOOL_DPS, 'class_label' => 'Class 8', 'subject' => 'Science', 'publisher' => 'NCERT', 'edition' => '2026', 'board' => 'CBSE', 'mrp' => 90, 'price' => 90, 'quantity' => 35, 'photos' => [$img('listing-story-books')]]],
            ['St. Joseph\'s logo notebooks, pack of 6', ['category' => 'notebook', 'school_name' => self::SCHOOL_STJ, 'class_label' => 'Class 1-5', 'brand' => 'Classmate', 'sizes' => '172 pages, single ruled', 'mrp' => 330, 'price' => 290, 'quantity' => 80, 'photos' => [$img('listing-stationery-combo')]]],
            ['Long notebooks, pack of 12 (any school)', ['category' => 'notebook', 'school_name' => null, 'class_label' => 'Class 6-10', 'brand' => 'Classmate', 'sizes' => '200 pages, single ruled', 'mrp' => 780, 'price' => 690, 'quantity' => 120, 'photos' => [$img('listing-stationery-combo')]]],
        ] as [$title, $data]) {
            $listings[$title] = $this->save($seller, $title, $data + [
                'description' => 'Posted by SoilnWater for an associate seller. Collect from the shop or ask for delivery.',
            ]);
        }

        return $listings;
    }

    /** Saves one listing as the admin does for an associate seller: approved straight away */
    private function save(Institute $seller, string $title, array $data): InstituteMaterial
    {
        return InstituteMaterial::query()->updateOrCreate(
            ['institute_id' => $seller->id, 'title' => $title],
            $data + [
                'listing_type' => 'sell',
                'item_condition' => 'new',
                'status' => 'available',
                'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
                'reviewed_at' => now()->subDay(),
                'reviewed_by' => null,
            ]
        );
    }

    /** A "Buy full set" order, as a parent sends it from the set's page */
    private function seedOrderEnquiry(Institute $seller, InstituteMaterial $set): void
    {
        InstituteEnquiry::query()->updateOrCreate(
            ['institute_id' => $seller->id, 'institute_material_id' => $set->id, 'email' => 'parent.demo@soilnwater.test'],
            [
                'name' => 'Priya Sharma (Demo)',
                'phone' => '9876500912',
                'subject' => 'Order: full set – '.$set->title,
                'message' => implode("\n", [
                    'Book set, '.$set->school_name.', '.$set->class_label.' · '.$set->priceLabel(),
                    'Wants to buy the full set: 2 sets (total '.InstituteMaterial::formatRupees((float) $set->price * 2).')',
                    'Set includes: '.$set->setSummary(),
                    'Can I collect both sets on Saturday?',
                ]),
                'status' => 'new',
            ]
        );
    }
}
