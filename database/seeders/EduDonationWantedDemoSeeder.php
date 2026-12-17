<?php

namespace Database\Seeders;

use App\Models\EduDonation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Demo Edu Exchange donations and wanted items, for testing:
 *  - Donate Items (Give Back's donate form): approved donations of books, uniforms, stationery,
 *    equipment and other items, and one waiting for the admin's approval
 *  - Wanted Items: requests for a free donation (Give Back's Request Donation form) and
 *    "looking to buy" listings (Post a Listing's Wanted)
 * Posted by three demo members. Run again any time: it updates the same accounts and listings.
 *
 *   php artisan db:seed --class=EduDonationWantedDemoSeeder
 */
class EduDonationWantedDemoSeeder extends Seeder
{
    private const PASSWORD = 'EduDemo@123';

    public function run(): void
    {
        $priya = $this->member('edu.donor.demo@soilnwater.test', 'Priya Sharma (Demo)', '9876500911', 'Dehradun', '248001', '22 Rajpur Road');
        $amit = $this->member('edu.member.demo@soilnwater.test', 'Amit Rawat (Demo)', '9876500912', 'Haridwar', '249401', '5 Jwalapur Main Road');
        $neha = $this->member('edu.parent.demo@soilnwater.test', 'Neha Bisht (Demo)', '9876500913', 'Rishikesh', '249201', '8 Tapovan Enclave');

        foreach ($this->donations($priya, $amit, $neha) as $listing) {
            $this->listing($listing);
        }

        foreach ($this->donationRequests($priya, $amit, $neha) as $listing) {
            $this->listing($listing);
        }

        foreach ($this->wantedToBuy($priya, $amit, $neha) as $listing) {
            $this->listing($listing);
        }

        // (the Edu Exchange and Education Hub numbers are cached for 10 minutes)
        Cache::forget('edu_exchange.stats');
        Cache::forget('edu_exchange.impact');
        Cache::forget('education_hub.edu_exchange_stats');
    }

    /** A demo member (an ordinary user account) */
    private function member(string $email, string $name, string $phone, string $city, string $pincode, string $address): User
    {
        // (the phone number is unique: left out if another account already has it)
        $phoneTaken = User::query()
            ->where('phone_number', $phone)
            ->where('email', '!=', $email)
            ->exists();

        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'full_name' => $name,
                'phone_number' => $phoneTaken ? null : $phone,
                'whatsapp_number' => $phone,
                'address' => $address,
                'city' => $city,
                'pincode' => $pincode,
                'password' => Hash::make(self::PASSWORD),
                'role' => 'user',
                'is_active' => true,
                'is_blocked' => false,
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );
    }

    /**
     * Saves one listing (the same member and title: updated). Approved ones are shown for 30 days
     * from now, like a listing the admin has just approved.
     *
     * @param  array<string, mixed>  $data
     */
    private function listing(array $data): void
    {
        $approved = ($data['approval_status'] ?? EduDonation::APPROVAL_APPROVED) === EduDonation::APPROVAL_APPROVED;

        EduDonation::query()->updateOrCreate(
            ['user_id' => $data['user_id'], 'title' => $data['title']],
            array_merge([
                'quantity' => 1,
                'state' => 'Uttarakhand',
                'contact_preference' => 'chat',
                'allow_platform_chat' => true,
                'approval_status' => EduDonation::APPROVAL_APPROVED,
                'status' => 'open',
                'review_note' => null,
                'reviewed_at' => $approved ? now() : null,
                'expires_at' => $approved ? now()->addDays(EduDonation::SHOWN_FOR_DAYS) : null,
                'completed_at' => null,
            ], $data)
        );
    }

    /** The demo pictures that ship with Edu Exchange (public/assets/images/edu-exchange) */
    private function photo(string $name): array
    {
        return ['assets/images/edu-exchange/'.$name.'.webp'];
    }

    /**
     * Donate Items: free donations (Give Back's donate form)
     *
     * @return list<array<string, mixed>>
     */
    private function donations(User $priya, User $amit, User $neha): array
    {
        $donation = fn (User $user, array $data) => array_merge([
            'user_id' => $user->id,
            'mode' => 'donate',
            'source' => 'donate_form',
            'city' => $user->city,
            'pincode' => $user->pincode,
            'phone' => $user->whatsapp_number,
            'donation_for' => 'open',
        ], $data);

        return [
            $donation($priya, [
                'item_type' => 'book',
                'title' => 'Class 10 CBSE NCERT Book Set (Demo)',
                'description' => 'Complete NCERT set for Class 10 CBSE: Maths, Science, Social Science, English and Hindi. Clean pages, very few markings.',
                'item_condition' => 'good',
                'quantity' => 1,
                'handover' => 'pickup',
                'photos' => $this->photo('give-books'),
            ]),
            $donation($priya, [
                'item_type' => 'uniform',
                'title' => 'Winter School Uniform, Age 10-12 (Demo)',
                'description' => 'Two navy blue sweaters and two pairs of grey trousers, worn for one winter. Washed and ironed.',
                'item_condition' => 'like_new',
                'quantity' => 4,
                'donation_for' => 'individual',
                'handover' => 'deliver',
                'photos' => $this->photo('give-uniforms'),
            ]),
            $donation($amit, [
                'item_type' => 'stationery',
                'title' => 'Notebooks and Geometry Boxes (Demo)',
                'description' => 'Twenty unused long notebooks and five geometry boxes, left over after the new session. Good for a school or NGO.',
                'item_condition' => 'new',
                'quantity' => 25,
                'donation_for' => 'ngo',
                'handover' => 'courier',
                'delivery_paid_by' => 'seller',
                'photos' => $this->photo('give-stationery'),
            ]),
            $donation($amit, [
                'item_type' => 'equipment',
                'title' => 'Scientific Calculator Casio fx-82MS (Demo)',
                'description' => 'Working scientific calculator, allowed in board exams. New battery fitted. Small scratch on the cover.',
                'item_condition' => 'good',
                'handover' => 'pickup',
                'photos' => $this->photo('give-equipment'),
            ]),
            $donation($neha, [
                'item_type' => 'other',
                'title' => 'School Bag and Water Bottle (Demo)',
                'description' => 'Blue school bag with three pockets and a steel water bottle. Used for one year, zips work well.',
                'item_condition' => 'used',
                'quantity' => 2,
                'donation_for' => 'school',
                'handover' => 'both',
                'photos' => $this->photo('give-others'),
            ]),
            $donation($neha, [
                'item_type' => 'book',
                'title' => 'Class 6 English and Hindi Story Books (Demo)',
                'description' => 'Fifteen story books for children aged 10-12, English and Hindi. Good for a school library corner.',
                'item_condition' => 'good',
                'quantity' => 15,
                'donation_for' => 'school',
                'handover' => 'deliver',
                'photos' => $this->photo('give-books'),
            ]),
            // (waiting for the admin's approval: in Admin → Edu Exchange, not on the site)
            $donation($priya, [
                'item_type' => 'stationery',
                'title' => 'Drawing Kit and Colours (Demo, pending approval)',
                'description' => 'A drawing kit with sketch pens, crayons and two drawing books. Waiting for the admin to approve it.',
                'item_condition' => 'like_new',
                'handover' => 'pickup',
                'photos' => $this->photo('give-stationery'),
                'approval_status' => EduDonation::APPROVAL_PENDING,
            ]),
        ];
    }

    /**
     * Wanted Items: asking for a free donation (Give Back's Request Donation form)
     *
     * @return list<array<string, mixed>>
     */
    private function donationRequests(User $priya, User $amit, User $neha): array
    {
        $request = fn (User $user, array $data) => array_merge([
            'user_id' => $user->id,
            'mode' => 'request',
            'source' => 'donate_form',
            'city' => $user->city,
            'pincode' => $user->pincode,
            'phone' => $user->whatsapp_number,
            'item_condition' => 'used',
            'donation_for' => 'individual',
            'needed_by' => now()->addDays(20)->toDateString(),
        ], $data);

        return [
            $request($neha, [
                'item_type' => 'book',
                'title' => 'Need Class 9 CBSE Books (Demo)',
                'description' => 'Looking for the Class 9 CBSE NCERT books: Maths, Science and Social Science. Old books are fine.',
                'request_reason' => 'My daughter is starting Class 9 and we cannot afford a new set this year.',
                'class_label' => 'Class 9',
                'board' => 'CBSE',
                'quantity' => 3,
                'handover' => 'pickup',
                'photos' => $this->photo('give-books'),
            ]),
            $request($amit, [
                'item_type' => 'uniform',
                'title' => 'School Uniforms for 10 Children (Demo)',
                'description' => 'Summer uniforms (shirts and trousers / skirts) in sizes for 8 to 12 year olds, for children at our evening school.',
                'request_reason' => 'We teach 40 children from nearby villages for free and many of them have no uniform.',
                'donation_for' => 'ngo',
                'requester_name' => 'Gyan Jyoti Evening School (Demo)',
                'quantity' => 10,
                'handover' => 'courier',
                'delivery_paid_by' => 'seller',
                'photos' => $this->photo('give-uniforms'),
            ]),
            $request($priya, [
                'item_type' => 'equipment',
                'title' => 'Old Laptop for Online Classes (Demo)',
                'description' => 'Any working laptop that can run video calls and a browser, for a Class 11 student.',
                'request_reason' => 'My son has online coaching classes and we share one phone in the family.',
                'class_label' => 'Class 11',
                'handover' => 'deliver',
                'photos' => $this->photo('give-equipment'),
            ]),
            $request($neha, [
                'item_type' => 'stationery',
                'title' => 'Notebooks and Pens for a Village School (Demo)',
                'description' => 'Notebooks, pencils, pens and erasers for a primary school with 60 children.',
                'request_reason' => 'Our school is in a remote village and the children often have no notebooks.',
                'donation_for' => 'school',
                'requester_name' => 'Govt. Primary School, Shivpuri (Demo)',
                'quantity' => 60,
                'handover' => 'courier',
                'delivery_paid_by' => 'seller',
                'photos' => $this->photo('give-stationery'),
            ]),
        ];
    }

    /**
     * Wanted Items: looking to buy, with a budget (Post a Listing's Wanted)
     *
     * @return list<array<string, mixed>>
     */
    private function wantedToBuy(User $priya, User $amit, User $neha): array
    {
        $wanted = fn (User $user, array $data) => array_merge([
            'user_id' => $user->id,
            'mode' => 'request',
            'source' => 'post_form',
            'city' => $user->city,
            'pincode' => $user->pincode,
            'phone' => $user->whatsapp_number,
            'item_condition' => 'any',
            'accept_donation' => true,
            'needed_by' => now()->addDays(15)->toDateString(),
        ], $data);

        return [
            $wanted($amit, [
                'item_type' => 'book',
                'title' => 'Wanted: JEE Main Preparation Books (Demo)',
                'description' => 'Looking for HC Verma Physics (both volumes) and RD Sharma Maths for Class 11-12.',
                'class_label' => 'Class 11-12',
                'item_condition' => 'good',
                'budget' => 800,
                'handover' => 'both',
            ]),
            $wanted($priya, [
                'item_type' => 'uniform',
                'title' => 'Wanted: School Blazer, Size 32 (Demo)',
                'description' => 'Need a navy blue school blazer in size 32 for the winter session. Good condition please.',
                'item_condition' => 'like_new',
                'budget' => 500,
                'accept_donation' => false,
                'handover' => 'pickup',
            ]),
            $wanted($neha, [
                'item_type' => 'equipment',
                'title' => 'Wanted: Bicycle for School (Demo)',
                'description' => 'A 24-inch bicycle for a 12-year-old to ride to school. Should be in working condition.',
                'budget' => 2500,
                'handover' => 'pickup',
            ]),
            $wanted($amit, [
                'item_type' => 'other',
                'title' => 'Wanted: Study Table and Chair (Demo)',
                'description' => 'A small study table with a chair for a child. Wooden or metal, any colour.',
                'budget' => 1500,
                'handover' => 'shipping',
            ]),
        ];
    }
}
