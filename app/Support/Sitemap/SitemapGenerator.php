<?php

namespace App\Support\Sitemap;

use App\Models\CommunityPost;
use App\Models\Consultant;
use App\Models\ConsultantService;
use App\Models\EduDonation;
use App\Models\EduDonationCampaign;
use App\Models\Educator;
use App\Models\Institute;
use App\Models\InstituteMaterial;
use App\Models\Offer;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderService;
use App\Models\StudyMaterial;
use App\Models\TermsAndCondition;
use App\Models\User;
use App\Models\UserAd;
use App\Models\Vendor;
use App\Models\VendorProduct;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

/**
 * The XML sitemap (php artisan sitemap:generate; every 6 hours by the scheduler): public/sitemap.xml,
 * a sitemap index, and one file per section in public/sitemaps/ (pages, vendors, schools, community...).
 * Static files, so Google reading them costs the site nothing.
 *
 * Only what a visitor who is not signed in can open (HTTP 200) and what the page itself would give as
 * its canonical address: the same rules as each page's controller (approved, published, not expired,
 * public), never admin, dashboard, sign-in, search or filtered pages. Demo / test accounts (emails on
 * .test or .invalid) and "(Demo)" listings are left out. lastmod: when the item last changed.
 * Every URL uses the canonical https address (services.sitemap.url, else APP_URL).
 */
final class SitemapGenerator
{
    /** URLs per file (Google allows 50,000 and 50 MB) */
    public const MAX_URLS = 45000;

    public const INDEX_FILE = 'sitemap.xml';

    public const DIRECTORY = 'sitemaps';

    private string $base;

    /** @var array<string, true> (each URL once, in the first section that has it) */
    private array $seen = [];

    /** @var list<int>|null */
    private ?array $demoUserIds = null;

    /** @var list<array{file: string, lastmod: ?CarbonInterface}> */
    private array $written = [];

    /** @var array<string, int> */
    private array $counts = [];

    public function __construct(?string $baseUrl = null)
    {
        $this->base = self::canonicalBase($baseUrl);
    }

    /** The canonical site address: https, no trailing slash */
    public static function canonicalBase(?string $baseUrl = null): string
    {
        $url = rtrim((string) ($baseUrl ?: config('services.sitemap.url') ?: config('app.url')), '/');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $local = in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.test') || str_ends_with($host, '.local');

        return $local ? $url : preg_replace('#^http://#i', 'https://', $url);
    }

    public static function indexUrl(?string $baseUrl = null): string
    {
        return self::canonicalBase($baseUrl).'/'.self::INDEX_FILE;
    }

    /**
     * Writes every section's file and the index.
     *
     * @return array{index: string, sections: array<string, int>, total: int}
     */
    public function generate(): array
    {
        // (route() gives the canonical address, also from the command line)
        URL::forceRootUrl($this->base);
        if (str_starts_with($this->base, 'https://')) {
            URL::forceScheme('https');
        }

        $directory = public_path(self::DIRECTORY);
        File::ensureDirectoryExists($directory);

        foreach ($this->sections() as $name => $entries) {
            $this->writeSection($name, $entries());
        }

        $this->writeIndex();
        $this->removeStaleFiles($directory);

        return [
            'index' => self::indexUrl($this->base),
            'sections' => $this->counts,
            'total' => array_sum($this->counts),
        ];
    }

    /** @return array<string, \Closure(): iterable<array{loc: string, lastmod: ?CarbonInterface}>> */
    private function sections(): array
    {
        return [
            'pages' => fn () => $this->pages(),
            'vendors' => fn () => $this->vendors(),
            'vendor-products' => fn () => $this->vendorProducts(),
            'consultants' => fn () => $this->consultants(),
            'service-providers' => fn () => $this->serviceProviders(),
            'offers' => fn () => $this->offers(),
            'advertisements' => fn () => $this->ads(),
            'schools' => fn () => $this->institutes('school', 'schools.show'),
            'colleges' => fn () => $this->institutes('college', 'colleges.show'),
            'institutes' => fn () => $this->institutes('institute', 'institutes.show'),
            'teachers-tutors' => fn () => $this->educators(),
            'study-materials' => fn () => $this->studyMaterials(),
            'edu-exchange' => fn () => $this->eduExchange(),
            'community' => fn () => $this->community(),
        ];
    }

    /* ---------------------------------------------------------------- sections */

    /** The home page, the section and hub pages, and the policies */
    private function pages(): iterable
    {
        $routes = [
            'frontend.index',
            // Businesses, offers and ads
            'frontend.businesses.hub', 'frontend.offers_ads.hub',
            'frontend.vendors.index', 'frontend.vendors.listings', 'frontend.vendors.categories', 'frontend.vendors.premium',
            'frontend.consultants.index', 'frontend.consultants.listings', 'frontend.consultants.categories', 'frontend.consultants.premium',
            'frontend.service_providers.index', 'frontend.service_providers.listings', 'frontend.service_providers.categories', 'frontend.service_providers.premium',
            'frontend.offers.index', 'frontend.ads.index',
            // Education
            'education.hub', 'education.for-students', 'education.for-teachers', 'education.for-institutions', 'education.notices', 'education.jobs', 'education.courses', 'education.scholarships',
            'institutions.index',
            'schools.index', 'schools.listings',
            'colleges.index', 'colleges.listings',
            'institutes.index', 'institutes.listings',
            'educator.index', 'educator.listings',
            'study-materials.library', 'study-materials.notes',
            'edu-exchange.index', 'edu-exchange.give-back', 'edu-exchange.wanted', 'edu-exchange.campaigns.index', 'edu-exchange.stories',
            // Community
            'community.index', 'community.community-issues.index',
            // About and policies
            'frontend.about-us', 'frontend.refund-policy', 'frontend.community-posting-policy',
        ];

        foreach ($routes as $name) {
            if (Route::has($name)) {
                yield $this->entry(route($name));
            }
        }

        // The policies kept in the database (each page 404s without its row)
        $terms = TermsAndCondition::query()->get(['module_key', 'updated_at']);
        foreach ($terms as $page) {
            $url = match ($page->module_key) {
                'privacy_policy' => route('frontend.privacy-policy'),
                'cookie_policy' => route('frontend.cookie-policy'),
                default => route('frontend.terms.show', $page->module_key),
            };
            yield $this->entry($url, $page->updated_at);
        }
    }

    /** Vendors' public store pages: approved, with a live public page (VendorStoreController::resolveVendor) */
    private function vendors(): iterable
    {
        $withProducts = VendorProduct::query()->where('status', 'approved')->distinct()->pluck('vendor_id')->flip();

        foreach ($this->profiles(Vendor::query()) as $vendor) {
            $slug = $this->profileSlug($vendor);
            yield $this->entry(route('store.show', $slug), $vendor->updated_at);
            yield $this->entry(route('store.about', $slug), $vendor->updated_at);
            if ($withProducts->has($vendor->id)) {
                yield $this->entry(route('store.products.index', $slug), $vendor->updated_at);
            }
        }
    }

    /** Approved products of those stores */
    private function vendorProducts(): iterable
    {
        $slugs = [];
        foreach ($this->profiles(Vendor::query()) as $vendor) {
            $slugs[$vendor->id] = $this->profileSlug($vendor);
        }
        if ($slugs === []) {
            return;
        }

        $products = VendorProduct::query()
            ->where('status', 'approved')
            ->whereIn('vendor_id', array_keys($slugs))
            ->select(['id', 'vendor_id', 'updated_at']);
        foreach ($products->lazyById(1000) as $product) {
            yield $this->entry(route('store.products.show', [$slugs[$product->vendor_id], $product]), $product->updated_at);
        }
    }

    private function consultants(): iterable
    {
        $withServices = ConsultantService::query()->where('status', 'approved')->distinct()->pluck('consultant_id')->flip();

        foreach ($this->profiles(Consultant::query()) as $consultant) {
            $slug = $this->profileSlug($consultant);
            yield $this->entry(route('consultant.show', $slug), $consultant->updated_at);
            yield $this->entry(route('consultant.about', $slug), $consultant->updated_at);
            if ($withServices->has($consultant->id)) {
                yield $this->entry(route('consultant.public-services.index', $slug), $consultant->updated_at);
            }
        }
    }

    private function serviceProviders(): iterable
    {
        $withServices = ServiceProviderService::query()->where('status', 'approved')->distinct()->pluck('service_provider_id')->flip();

        foreach ($this->profiles(ServiceProvider::query()) as $provider) {
            $slug = $this->profileSlug($provider);
            yield $this->entry(route('service_provider.show', $slug), $provider->updated_at);
            yield $this->entry(route('service_provider.about', $slug), $provider->updated_at);
            if ($withServices->has($provider->id)) {
                yield $this->entry(route('service_provider.public-services.index', $slug), $provider->updated_at);
            }
        }
    }

    /** Active offers that have not ended (OfferPageController::isPublished) */
    private function offers(): iterable
    {
        $offers = $this->notDemo(Offer::query())
            ->where('status', 'active')
            ->where(fn (Builder $query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', today()));

        foreach ($offers->lazyById(1000) as $offer) {
            yield $this->entry(route('frontend.offers.show', $offer), $offer->updated_at); // (= its canonical, shareUrl())
        }
    }

    /** Approved ads with an image that have not ended (AdsMarketController::show) */
    private function ads(): iterable
    {
        $ads = $this->notDemo(UserAd::query())
            ->where('status', 'approved')
            ->whereNotNull('final_image')
            ->where(fn (Builder $query) => $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', today()));

        foreach ($ads->lazyById(1000) as $ad) {
            yield $this->entry(route('frontend.ads.show', ['ad' => $ad->getRouteKey()]), $ad->updated_at); // (= its canonical, shareUrl())
        }
    }

    /** Approved schools, colleges or institutes (InstituteProfileController::findApprovedProfile) */
    private function institutes(string $role, string $routeName): iterable
    {
        $institutes = $this->notDemo(Institute::query())
            ->approved()
            ->forOwnerRole($role)
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->select(['id', 'user_id', 'slug', 'updated_at']);

        foreach ($institutes->lazyById(1000) as $institute) {
            yield $this->entry(route($routeName, $institute->slug), $institute->updated_at);
        }
    }

    /** Approved teachers and tutors (EducatorProfileController::show) */
    private function educators(): iterable
    {
        $educators = $this->notDemo(Educator::query())
            ->approved()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->select(['id', 'user_id', 'slug', 'updated_at']);

        foreach ($educators->lazyById(1000) as $educator) {
            yield $this->entry(route('educator.show', $educator->slug), $educator->updated_at);
        }
    }

    /** Approved study materials, not personal notes (StudyMaterialLibraryController::show) */
    private function studyMaterials(): iterable
    {
        $materials = $this->notDemo(StudyMaterial::query())
            ->approved()
            ->publiclyListed()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->select(['id', 'user_id', 'slug', 'updated_at']);

        foreach ($materials->lazyById(1000) as $material) {
            yield $this->entry(route('study-materials.show', $material->slug), $material->updated_at);
        }
    }

    /** Shops' items, members' listings (and completed donation stories), and open campaigns */
    private function eduExchange(): iterable
    {
        $items = InstituteMaterial::query()
            ->publiclyVisible()
            ->where('title', 'not like', '%(Demo)')
            ->whereHas('institute', fn (Builder $institute) => $this->notDemo($institute->where('status', 'approved')));
        foreach ($items->lazyById(1000) as $item) {
            yield $this->entry($item->publicUrl(), $item->updated_at);
        }

        $listings = $this->notDemo(EduDonation::query())
            ->where('title', 'not like', '%(Demo)')
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $open) => $open->publiclyVisible())
                // (a donation or request that reached someone: its success story stays public)
                ->orWhere(fn (Builder $story) => $story
                    ->where('approval_status', EduDonation::APPROVAL_APPROVED)
                    ->where('status', 'closed')
                    ->whereIn('mode', ['donate', 'request'])));
        foreach ($listings->lazyById(1000) as $listing) {
            yield $this->entry($listing->publicUrl(), $listing->updated_at);
        }

        foreach (EduDonationCampaign::query()->where('is_active', true)->lazyById(500) as $campaign) {
            yield $this->entry($campaign->publicUrl(), $campaign->updated_at);
        }
    }

    /**
     * Published community articles that a visitor who is not signed in may read (not the private,
     * members-only or link-only ones). lastmod: when it was published (a view also changes updated_at).
     */
    private function community(): iterable
    {
        $posts = $this->notDemo(CommunityPost::query())->published();

        foreach ($posts->lazyById(500) as $post) {
            if (! $post->isVisibleInCommunityTo(null) || $post->shouldBlockSearchIndexing() || blank($post->slug)) {
                continue;
            }
            yield $this->entry($post->publicUrl(), $post->published_at);
        }
    }

    /* ---------------------------------------------------------------- helpers */

    /** Approved vendors / consultants / service providers with a live public page */
    private function profiles(Builder $query): iterable
    {
        return $this->notDemo($query)
            ->where('status', 'approved')
            ->publiclyVisible()
            ->select(['id', 'user_id', 'slug', 'published_page_data', 'updated_at'])
            ->lazyById(500);
    }

    /** The address the public page uses: the published page's slug, else the profile's */
    private function profileSlug(Vendor|Consultant|ServiceProvider $profile): string
    {
        return (string) (data_get($profile->published_page_data, 'profile.slug') ?: $profile->slug);
    }

    /** Leaves out demo and test accounts (emails on .test or .invalid) */
    private function notDemo(Builder $query): Builder
    {
        $this->demoUserIds ??= User::query()
            ->where(fn (Builder $user) => $user->where('email', 'like', '%.test')->orWhere('email', 'like', '%.invalid'))
            ->pluck('id')
            ->all();

        return $this->demoUserIds === [] ? $query : $query->whereNotIn($query->qualifyColumn('user_id'), $this->demoUserIds);
    }

    /** @return array{loc: string, lastmod: ?CarbonInterface} */
    private function entry(string $url, ?CarbonInterface $lastmod = null): array
    {
        return ['loc' => $url, 'lastmod' => $lastmod];
    }

    /* ---------------------------------------------------------------- writing */

    /** One section: sitemaps/{name}.xml, then {name}-2.xml... past MAX_URLS */
    private function writeSection(string $name, iterable $entries): void
    {
        $part = 1;
        $handle = null;
        $inFile = 0;
        $latest = null;
        $path = null;
        $this->counts[$name] = 0;

        $close = function () use (&$handle, &$path, &$latest, &$part, $name): void {
            if (! $handle) {
                return;
            }
            fwrite($handle, '</urlset>'."\n");
            fclose($handle);
            $file = $name.($part > 1 ? '-'.$part : '').'.xml';
            File::move($path, public_path(self::DIRECTORY.'/'.$file));
            $this->written[] = ['file' => self::DIRECTORY.'/'.$file, 'lastmod' => $latest];
            $handle = null;
            $latest = null;
        };

        foreach ($entries as $entry) {
            $loc = $entry['loc'];
            if (isset($this->seen[$loc]) || ! str_starts_with($loc, $this->base)) {
                continue;
            }
            $this->seen[$loc] = true;

            if ($handle && $inFile >= self::MAX_URLS) {
                $close();
                $part++;
            }
            if (! $handle) {
                $path = public_path(self::DIRECTORY.'/.'.$name.'-'.$part.'.tmp');
                $handle = fopen($path, 'wb');
                fwrite($handle, '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n");
                $inFile = 0;
            }

            $lastmod = $entry['lastmod'];
            fwrite($handle, '  <url><loc>'.$this->xml($loc).'</loc>'.($lastmod ? '<lastmod>'.$lastmod->copy()->utc()->toAtomString().'</lastmod>' : '').'</url>'."\n");
            if ($lastmod && (! $latest || $lastmod->greaterThan($latest))) {
                $latest = $lastmod;
            }
            $inFile++;
            $this->counts[$name]++;
        }

        $close();
    }

    private function writeIndex(): void
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($this->written as $file) {
            $xml .= '  <sitemap><loc>'.$this->xml($this->base.'/'.$file['file']).'</loc>'
                .($file['lastmod'] ? '<lastmod>'.$file['lastmod']->copy()->utc()->toAtomString().'</lastmod>' : '')
                .'</sitemap>'."\n";
        }
        $xml .= '</sitemapindex>'."\n";

        $tmp = public_path('.'.self::INDEX_FILE.'.tmp');
        File::put($tmp, $xml);
        File::move($tmp, public_path(self::INDEX_FILE));
    }

    /** Files of sections that are now empty or shorter (and any temp files left by a failed run) */
    private function removeStaleFiles(string $directory): void
    {
        $keep = collect($this->written)->map(fn ($file) => basename($file['file']))->flip();
        foreach (File::files($directory, true) as $file) {
            $name = $file->getFilename();
            if (! $keep->has($name) && (str_ends_with($name, '.xml') || str_ends_with($name, '.tmp'))) {
                File::delete($file->getPathname());
            }
        }
    }

    private function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
