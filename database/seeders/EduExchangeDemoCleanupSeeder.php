<?php

namespace Database\Seeders;

use App\Http\Controllers\Frontend\EduDonationController;
use App\Models\EduDonation;
use App\Models\EduListingChat;
use App\Models\Institute;
use App\Models\InstituteEnquiry;
use App\Models\InstituteMaterial;
use App\Models\PremiumPaymentSubmission;
use App\Models\User;
use App\Services\EduListingChatService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Deletes Edu Exchange's demo data, for the live site: what EduDonationWantedDemoSeeder,
 * BookSellerDemoSeeder and AssociateSellerSchoolSetsSeeder added, and any listing whose title ends in
 * "(Demo)":
 * - members' listings (donations, For Sale, exchange, wanted, donation requests) and their enquiries
 * - book sellers' shop items and their enquiries
 * - their Platform Chats, saves, reports and payments (with uploaded photos and screenshots)
 * - the demo shops and the demo accounts (they have known passwords)
 * Real members' listings are never touched. The pictures that ship with the site (assets/...) are
 * kept: only uploaded files (uploads/...) are deleted. Safe to run again: it deletes what is left.
 *
 *   php artisan db:seed --class=EduExchangeDemoCleanupSeeder --force
 *
 * (Run on the live site by the 2026_12_22_120000_delete_edu_exchange_demo_data migration.)
 */
class EduExchangeDemoCleanupSeeder extends Seeder
{
    /** The demo seeders' accounts */
    public const DEMO_EMAILS = [
        // EduDonationWantedDemoSeeder
        'edu.donor.demo@soilnwater.test',
        'edu.member.demo@soilnwater.test',
        'edu.parent.demo@soilnwater.test',
        // BookSellerDemoSeeder
        'bookseller.demo@soilnwater.test',
        'bookseller.pending@soilnwater.test',
        'associate-seller-demo@associate.soilnwater.invalid',
        // AssociateSellerSchoolSetsSeeder
        'associate-school-books-demo@associate.soilnwater.invalid',
    ];

    /** The demo seeders' shops (also found by their account) */
    public const DEMO_SHOP_SLUGS = [
        'doon-book-depot-demo',
        'rishikesh-uniform-house-demo',
        'mussoorie-stationery-mart-demo',
        'dehradun-school-book-centre-demo',
    ];

    /** @var array<string, int> */
    private array $counts = [];

    /** @return array<string, int> what was deleted */
    public function run(): array
    {
        $users = User::query()->whereIn('email', self::DEMO_EMAILS)->get();
        $userIds = $users->pluck('id')->all();

        $shops = Institute::query()
            ->where(fn ($query) => $query->whereIn('user_id', $userIds ?: [0])->orWhereIn('slug', self::DEMO_SHOP_SLUGS))
            ->get();
        $shopIds = $shops->pluck('id')->all();

        $listings = EduDonation::query()
            ->where(fn ($query) => $query->whereIn('user_id', $userIds ?: [0])->orWhere('title', 'like', '%(Demo)'))
            ->get();
        $items = InstituteMaterial::query()
            ->where(fn ($query) => $query->whereIn('institute_id', $shopIds ?: [0])->orWhere('title', 'like', '%(Demo)'))
            ->get();

        $this->deleteChats($listings->pluck('id'), $items->pluck('id'), $userIds);
        $this->deleteListingExtras(EduDonation::class, $listings->pluck('id'));
        $this->deleteListingExtras(InstituteMaterial::class, $items->pluck('id'));
        $this->deletePayments($listings->pluck('id'), $items->pluck('id'), $userIds);

        $this->count('shop item enquiries', InstituteEnquiry::query()
            ->where(fn ($query) => $query->whereIn('institute_material_id', $items->pluck('id')->all() ?: [0])->orWhereIn('institute_id', $shopIds ?: [0]))
            ->delete());

        foreach ($items as $item) {
            $this->deleteFiles((array) ($item->photos ?? []));
            $item->delete();
        }
        $this->count('shop items', $items->count());

        foreach ($listings as $listing) {
            $this->deleteFiles((array) ($listing->photos ?? []));
            $listing->delete(); // (its enquiries go with it)
        }
        $this->count('member listings (donations, sale, exchange, wanted)', $listings->count());

        foreach ($shops as $shop) {
            $this->deleteFiles([$shop->logo]);
            $shop->delete();
        }
        $this->count('demo shops', $shops->count());

        $this->deleteAccounts($users);

        foreach (['edu_exchange.stats', 'edu_exchange.impact', 'edu_exchange.free_counts', 'education_hub.edu_exchange_stats', 'edu_exchange.filter_options.all'] as $key) {
            Cache::forget($key);
        }
        foreach ($shops->pluck('user_id')->merge($userIds)->unique() as $id) {
            Cache::forget('edu_exchange.filter_options.'.$id);
        }
        EduDonationController::forgetStats();

        $this->command?->info('Edu Exchange demo data deleted.');
        $this->command?->table(['What', 'Deleted'], collect($this->counts)->map(fn ($n, $what) => [$what, $n])->values()->all());
        Log::info('Edu Exchange demo data deleted', $this->counts);

        return $this->counts;
    }

    /** Platform Chats about these listings, or with a demo account (their private groups too) */
    private function deleteChats(Collection $listingIds, Collection $itemIds, array $userIds): void
    {
        $service = app(EduListingChatService::class);
        $deleted = 0;
        EduListingChat::query()
            ->where(function ($query) use ($listingIds, $itemIds, $userIds) {
                $query->whereIn('edu_donation_id', $listingIds->all() ?: [0])
                    ->orWhereIn('institute_material_id', $itemIds->all() ?: [0])
                    ->orWhereIn('buyer_id', $userIds ?: [0])
                    ->orWhereIn('lister_id', $userIds ?: [0]);
            })
            ->get()
            ->each(function (EduListingChat $chat) use ($service, &$deleted) {
                $service->deleteCompletely($chat);
                $deleted++;
            });
        $this->count('chats', $deleted);
    }

    /** Saves and reports of these listings */
    private function deleteListingExtras(string $model, Collection $ids): void
    {
        if ($ids->isEmpty()) {
            return;
        }
        $type = (new $model)->getMorphClass();
        $this->count('saves', DB::table('edu_favourites')->where('listing_type', $type)->whereIn('listing_id', $ids->all())->delete());
        $this->count('reports', DB::table('edu_listing_reports')->where('listing_type', $type)->whereIn('listing_id', $ids->all())->delete());
    }

    /** Selling fee payments for these listings, and the demo accounts' membership payments */
    private function deletePayments(Collection $listingIds, Collection $itemIds, array $userIds): void
    {
        $payments = PremiumPaymentSubmission::query()
            ->where(function ($query) use ($listingIds, $itemIds, $userIds) {
                $query->where(fn ($q) => $q->where('profile_type', PremiumPaymentSubmission::TYPE_EDU_SELL_POST)->whereIn('profile_id', $listingIds->all() ?: [0]))
                    ->orWhere(fn ($q) => $q->where('profile_type', PremiumPaymentSubmission::TYPE_EDU_SHOP_POST)->whereIn('profile_id', $itemIds->all() ?: [0]))
                    ->orWhere(fn ($q) => $q->whereIn('profile_type', [
                        PremiumPaymentSubmission::TYPE_EDU_SELLER,
                        PremiumPaymentSubmission::TYPE_EDU_SELL_POST,
                        PremiumPaymentSubmission::TYPE_EDU_SHOP_POST,
                    ])->whereIn('user_id', $userIds ?: [0]));
            })
            ->get();

        foreach ($payments as $payment) {
            $this->deleteFiles([$payment->screenshot_path]);
            $payment->delete();
        }
        $this->count('payments', $payments->count());
    }

    /**
     * The demo accounts. If one cannot be deleted (other data still points to it), it is locked
     * instead: blocked, switched off and given a password nobody knows.
     */
    private function deleteAccounts(Collection $users): void
    {
        $deleted = 0;
        $locked = 0;
        foreach ($users as $user) {
            try {
                DB::transaction(fn () => $user->delete());
                $deleted++;
            } catch (\Throwable $e) {
                User::query()->whereKey($user->id)->update([
                    'is_active' => false,
                    'is_blocked' => true,
                    'password' => Hash::make(Str::random(48)),
                    'remember_token' => null,
                ]);
                $locked++;
                Log::warning('Edu Exchange demo cleanup: account locked instead of deleted', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        }
        $this->count('demo accounts', $deleted);
        if ($locked) {
            $this->count('demo accounts locked (could not be deleted)', $locked);
        }
    }

    /** Uploaded files only (uploads/...): the pictures that ship with the site are kept */
    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if (! is_string($path) || ! str_starts_with($path, 'uploads/') || str_contains($path, '..')) {
                continue;
            }
            $full = public_path($path);
            if (File::isFile($full)) {
                File::delete($full);
            }
        }
    }

    private function count(string $what, int $n): void
    {
        $this->counts[$what] = ($this->counts[$what] ?? 0) + $n;
    }
}
