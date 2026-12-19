<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\InstituteEnquiryReceivedMail;
use App\Models\EduDonation;
use App\Models\EduFavourite;
use App\Models\Institute;
use App\Models\InstituteEnquiry;
use App\Models\InstituteMaterial;
use App\Models\State;
use App\Models\User;
use App\Services\PortalNotificationService;
use App\Support\EduExchangeCategories;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Edu Exchange (/edu-exchange): the books, uniforms and other items schools, colleges,
 * institutes and book sellers sell or donate (approved by an admin), each item's page, and a parent's
 * "I'm interested" enquiry to the school about one.
 */
class EduExchangeController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = [
            'category' => $request->string('category')->toString(),
            'subcategory' => trim($request->string('subcategory')->toString()),
            'condition' => $request->string('condition')->toString(),
            'type' => $request->string('type')->toString(),
            'usage' => $request->string('usage')->toString(),
            'price_min' => $this->amount($request->input('price_min')),
            'price_max' => $this->amount($request->input('price_max')),
            'class' => trim($request->string('class')->toString()),
            // (the school a book seller's book / notebook / set is for, or a school's own items)
            'school' => trim($request->string('school')->toString()),
            'board' => trim($request->string('board')->toString()),
            'sort' => $request->string('sort')->toString() === 'recent' ? 'recent' : '',
            'city' => $request->string('city')->toString(),
            'q' => trim($request->string('q')->toString()),
            'seller' => trim($request->string('seller')->toString()),
        ];

        // One seller's items (a book seller's "page", or a school's from its profile): ?seller=slug
        $seller = null;
        if ($filters['seller'] !== '') {
            $seller = Institute::query()->with('user')->where('status', 'approved')->where('slug', $filters['seller'])->first();
            if (! $seller) {
                $filters['seller'] = '';
            }
        }

        // Schools' and sellers' listings, and members' (not for one seller's items): null when none can match
        $materials = $this->filteredMaterials($filters, $seller);
        $members = $seller === null ? $this->filteredMemberListings($filters) : null;

        $listings = $this->mixedListings($materials, $members, $filters['sort'] === 'recent');

        // (the next cards, as the visitor scrolls)
        if (\App\Support\EduExchangeScroll::wants($request)) {
            return \App\Support\EduExchangeScroll::response($listings, 'frontend.edu-exchange.partials.listing-card', 'item', [
                'savedKeys' => EduFavourite::keysFor($request->user()),
            ]);
        }

        // The cities that have listings (schools' and sellers', and members'), for the Location filter
        $cities = Institute::query()
            ->where('status', 'approved')
            ->whereHas('materials', fn (Builder $materials) => $materials->publiclyVisible())
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->pluck('city')
            ->merge(EduDonation::query()->offers()->publiclyVisible()->distinct()->pluck('city'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('frontend.edu-exchange.index', [
            'listings' => $listings,
            'counts' => $this->stats(),
            'cities' => $cities,
            'filters' => $filters,
            'seller' => $seller,
            'categoryOptions' => EduExchangeCategories::options(),
            'subcategoryOptions' => EduExchangeCategories::subcategories(),
            'conditionOptions' => array_diff_key(EduDonation::CONDITIONS, ['any' => true]),
            ...$this->schoolAndClassOptions($seller),
            'savedKeys' => EduFavourite::keysFor($request->user()),
        ]);
    }

    /**
     * Schools' and sellers' approved listings matching the filters, or null when none can (e.g. the
     * Exchange type, or a subcategory they do not have).
     *
     * @param  array<string, mixed>  $filters
     */
    private function filteredMaterials(array $filters, ?Institute $seller): ?Builder
    {
        $query = $this->visibleListings();
        if ($seller) {
            $query->where('institute_id', $seller->id);
        }

        if ($filters['category'] === 'book_set') {
            $query->where('category', 'book_set');
        } elseif (EduExchangeCategories::exists($filters['category']) || $filters['subcategory'] !== '') {
            $categories = EduExchangeCategories::toMaterial($filters['category'], $filters['subcategory']);
            if ($categories === []) {
                return null;
            }
            $query->whereIn('category', $categories);
        }
        if ($filters['condition'] !== '') {
            if (! array_key_exists($filters['condition'], InstituteMaterial::CONDITIONS)) {
                return null;
            }
            $query->where('item_condition', $filters['condition']);
        }
        if ($filters['type'] !== '') {
            if (! in_array($filters['type'], ['sell', 'donate'], true)) {
                return null;
            }
            $query->where('listing_type', $filters['type']);
        }
        if ($filters['usage'] === 'new') {
            $query->where('item_condition', 'new');
        } elseif ($filters['usage'] === 'used') {
            $query->where('item_condition', '!=', 'new');
        }
        if ($filters['price_min'] !== null || $filters['price_max'] !== null) {
            $query->where(fn (Builder $price) => $this->priceRange($price, 'listing_type', 'sell', 'donate', 'price', $filters));
        }
        if ($filters['class'] !== '') {
            // (a class picked from the list: that class exactly, so "Class 1" is not also Class 10–12)
            $query->where('class_label', $filters['class']);
        }
        if ($filters['school'] !== '') {
            // The book seller's listings for that school, or the school's own
            $query->where(fn (Builder $school) => $school
                ->where('school_name', $filters['school'])
                ->orWhere(fn (Builder $own) => $own
                    ->whereNull('school_name')
                    ->whereHas('institute', fn (Builder $institute) => $institute
                        ->where('institution_name', $filters['school'])
                        ->orWhere('display_name', $filters['school']))));
        }
        if ($filters['board'] !== '') {
            $query->where('board', 'like', $this->like($filters['board']));
        }
        if ($filters['city'] !== '') {
            $query->whereHas('institute', fn (Builder $institute) => $institute->where('city', $filters['city']));
        }
        if ($filters['q'] !== '') {
            $like = $this->like($filters['q']);
            $query->where(function (Builder $search) use ($like): void {
                $search->where('title', 'like', $like)
                    ->orWhere('class_label', 'like', $like)
                    ->orWhere('school_name', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhere('author', 'like', $like)
                    ->orWhere('publisher', 'like', $like)
                    ->orWhere('board', 'like', $like)
                    ->orWhere('item_type', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhereHas('institute', fn (Builder $institute) => $institute
                        ->where('institution_name', 'like', $like)
                        ->orWhere('city', 'like', $like));
            });
        }

        return $query;
    }

    /**
     * Members' approved listings for sale, donation or exchange matching the filters (requests are
     * on Wanted Items), or null when none can (e.g. Book sets).
     *
     * @param  array<string, mixed>  $filters
     */
    private function filteredMemberListings(array $filters): ?Builder
    {
        $query = EduDonation::query()->offers()->publiclyVisible();

        // (members' listings have no school; book sets are schools' and sellers' only)
        if ($filters['category'] === 'book_set' || $filters['school'] !== '') {
            return null;
        }
        if (EduExchangeCategories::exists($filters['category'])) {
            $query->where('item_type', $filters['category']);
        }
        if ($filters['subcategory'] !== '') {
            $query->where('subcategory', $filters['subcategory']);
        }
        if ($filters['condition'] !== '') {
            $query->where('item_condition', $filters['condition']);
        }
        if ($filters['type'] !== '') {
            $mode = ['sell' => 'sale', 'donate' => 'donate', 'exchange' => 'exchange'][$filters['type']] ?? null;
            if ($mode === null) {
                return null;
            }
            $query->where('mode', $mode);
        }
        if ($filters['usage'] === 'new') {
            $query->where('item_condition', 'new');
        } elseif ($filters['usage'] === 'used') {
            $query->where('item_condition', '!=', 'new');
        }
        if ($filters['price_min'] !== null || $filters['price_max'] !== null) {
            $query->where(fn (Builder $price) => $this->priceRange($price, 'mode', 'sale', 'donate', 'price', $filters));
        }
        if ($filters['class'] !== '') {
            $query->where('class_label', $filters['class']);
        }
        if ($filters['board'] !== '') {
            $query->where('board', 'like', $this->like($filters['board']));
        }
        if ($filters['city'] !== '') {
            $query->where('city', $filters['city']);
        }
        if ($filters['q'] !== '') {
            $like = $this->like($filters['q']);
            $query->where(fn (Builder $search) => $search
                ->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('subcategory', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('class_label', 'like', $like)
                ->orWhere('board', 'like', $like)
                ->orWhere('city', 'like', $like));
        }

        return $query;
    }

    /**
     * A price range: items for sale priced within it, and free ones (₹0) when it starts at 0.
     *
     * @param  array<string, mixed>  $filters
     */
    private function priceRange(Builder $query, string $typeColumn, string $saleValue, string $freeValue, string $priceColumn, array $filters): void
    {
        $min = $filters['price_min'];
        $max = $filters['price_max'];

        $query->where(function (Builder $sale) use ($typeColumn, $saleValue, $priceColumn, $min, $max): void {
            $sale->where($typeColumn, $saleValue)->whereNotNull($priceColumn);
            if ($min !== null) {
                $sale->where($priceColumn, '>=', $min);
            }
            if ($max !== null) {
                $sale->where($priceColumn, '<=', $max);
            }
        });
        if ($min === null || $min <= 0) {
            $query->orWhere($typeColumn, $freeValue);
        }
    }

    /**
     * The schools' and sellers' listings and the members' listings, one page of both: available
     * ones first, then the newest (or, "Recently added", simply the newest). One query of ids over
     * both tables, then each page's records.
     */
    private function mixedListings(?Builder $materials, ?Builder $members, bool $recent, int $perPage = 18): \Illuminate\Pagination\LengthAwarePaginator
    {
        $parts = [];
        if ($materials) {
            $parts[] = (clone $materials)->reorder()->toBase()->select([
                DB::raw("'material' as kind"),
                'institute_materials.id',
                DB::raw($recent ? '0 as rank_order' : "case when institute_materials.status = 'available' then 0 else 1 end as rank_order"),
                ($recent ? 'institute_materials.created_at' : 'institute_materials.updated_at').' as sort_at',
            ]);
        }
        if ($members) {
            $parts[] = (clone $members)->reorder()->toBase()->select([
                DB::raw("'member' as kind"),
                'edu_donations.id',
                DB::raw('0 as rank_order'),
                ($recent ? 'edu_donations.created_at' : 'edu_donations.updated_at').' as sort_at',
            ]);
        }

        if ($parts === []) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage, \Illuminate\Pagination\Paginator::resolveCurrentPage(), [
                'path' => \Illuminate\Pagination\Paginator::resolveCurrentPath(),
            ]);
        }

        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->unionAll($part);
        }

        $page = DB::query()
            ->fromSub($union, 'listing_rows')
            ->orderBy('rank_order')
            ->orderByDesc('sort_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = collect($page->items());
        $materialModels = InstituteMaterial::query()->with('institute.user')
            ->whereIn('id', $rows->where('kind', 'material')->pluck('id'))->get()->keyBy('id');
        $memberModels = EduDonation::query()->with('user')
            ->whereIn('id', $rows->where('kind', 'member')->pluck('id'))->get()->keyBy('id');

        $page->setCollection($rows
            ->map(fn ($row) => $row->kind === 'material' ? $materialModels->get($row->id) : $memberModels->get($row->id))
            ->filter()
            ->values());

        return $page;
    }

    /** Post a Listing (EduListingController::store): its categories and the State dropdown */
    public function postListing(): View
    {
        return view('frontend.edu-exchange.post', [
            'stateGroups' => State::grouped(),
            'categoryOptions' => EduExchangeCategories::options(),
            'subcategoryOptions' => EduExchangeCategories::subcategories(),
            // For Sale without the seller membership: the payment (QR) popup's state (pay for the listing, or take the membership)
            'sellerFee' => \App\Support\EduSellerFee::state(auth()->user()),
        ]);
    }

    /**
     * Give Back to Education: the latest donation requests, the latest success story (a completed
     * donation or fulfilled request) and the impact numbers.
     */
    public function giveBack(): View
    {
        $completed = fn () => EduDonation::query()
            ->whereIn('mode', ['donate', 'request'])
            ->where('approval_status', EduDonation::APPROVAL_APPROVED)
            ->where('status', 'closed');

        $impact = Cache::remember('edu_exchange.impact', now()->addMinutes(10), fn (): array => [
            'items' => (int) $completed()->sum('quantity'),
            'students' => $completed()->where(fn (Builder $for) => $for->whereIn('donation_for', ['individual', 'open'])->orWhereNull('donation_for'))->count(),
            'institutions' => $completed()->whereIn('donation_for', ['school', 'ngo'])->count(),
            'available' => EduDonation::query()->donations()->publiclyVisible()->count()
                + $this->visibleListings()->where('listing_type', 'donate')->count(),
        ]);

        $freeFilters = $this->freeFilters();

        return view('frontend.edu-exchange.give-back', [
            // (donation requests only: Wanted listings looking to buy stay in Edu Exchange)
            'requests' => EduDonation::query()->donationRequests()->publiclyVisible()->with('user')->latest()->limit(3)->get(),
            'story' => $completed()->with('user')->orderByDesc(DB::raw('coalesce(completed_at, updated_at)'))->first(),
            'storyCount' => $completed()->count(),
            'impact' => $impact,
            // Available for Free: the newest free items (members' and schools' / sellers'), one row
            'free' => $this->mixedListings($this->filteredMaterials($freeFilters, null), $this->filteredMemberListings($freeFilters), false, 6),
            'freeCounts' => $this->freeCountsByCategory(),
            'savedKeys' => EduFavourite::keysFor(auth()->user()),
        ]);
    }

    /**
     * Give Back's own list (from its "View All" links and category tiles): the free items, members'
     * donations and schools' / sellers' free listings, or the donation requests (?show=requests),
     * by category, city and search. Free items also stay in Edu Exchange's Marketplace.
     */
    public function giveBackItems(Request $request): View|JsonResponse
    {
        $show = $request->string('show')->toString() === 'requests' ? 'requests' : 'free';
        $category = $request->string('category')->toString();
        $filters = [
            'category' => EduExchangeCategories::exists($category) ? $category : '',
            'city' => trim($request->string('city')->toString()),
            'q' => trim($request->string('q')->toString()),
        ];

        if ($show === 'requests') {
            $query = EduDonation::query()->donationRequests()->publiclyVisible()->with('user');
            if ($filters['category'] !== '') {
                $query->where('item_type', $filters['category']);
            }
            if ($filters['city'] !== '') {
                $query->where('city', $filters['city']);
            }
            if ($filters['q'] !== '') {
                $like = $this->like($filters['q']);
                $query->where(fn (Builder $search) => $search->where('title', 'like', $like)->orWhere('description', 'like', $like)->orWhere('city', 'like', $like));
            }

            $items = $query->latest()->paginate(18)->withQueryString();
        } else {
            $free = $this->freeFilters($filters);
            $items = $this->mixedListings($this->filteredMaterials($free, null), $this->filteredMemberListings($free), false);
        }

        $savedKeys = EduFavourite::keysFor($request->user());

        // (the next cards, as the visitor scrolls)
        if (\App\Support\EduExchangeScroll::wants($request)) {
            return $show === 'requests'
                ? \App\Support\EduExchangeScroll::response($items, 'frontend.edu-exchange.partials.wanted-card', 'item')
                : \App\Support\EduExchangeScroll::response($items, 'frontend.edu-exchange.partials.listing-card', 'item', ['savedKeys' => $savedKeys]);
        }

        // The cities that have free items, or requests, for the City filter
        $cities = $show === 'requests'
            ? EduDonation::query()->donationRequests()->publiclyVisible()->distinct()->pluck('city')
            : Institute::query()
                ->where('status', 'approved')
                ->whereHas('materials', fn (Builder $materials) => $materials->publiclyVisible()->where('listing_type', 'donate'))
                ->distinct()
                ->pluck('city')
                ->merge(EduDonation::query()->donations()->publiclyVisible()->distinct()->pluck('city'));

        return view('frontend.edu-exchange.give-back-items', [
            'show' => $show,
            'items' => $items,
            'filters' => $filters,
            'cities' => $cities->filter()->unique()->sort()->values(),
            'categoryOptions' => EduExchangeCategories::options(),
            'savedKeys' => $savedKeys,
        ]);
    }

    /**
     * The Marketplace filters for free items only (filteredMaterials / filteredMemberListings)
     *
     * @param  array{category?: string, city?: string, q?: string}  $filters
     * @return array<string, mixed>
     */
    private function freeFilters(array $filters = []): array
    {
        return [
            'category' => $filters['category'] ?? '',
            'subcategory' => '',
            'condition' => '',
            'type' => 'donate',
            'usage' => '',
            'price_min' => null,
            'price_max' => null,
            'class' => '',
            'school' => '',
            'board' => '',
            'sort' => '',
            'city' => $filters['city'] ?? '',
            'q' => $filters['q'] ?? '',
            'seller' => '',
        ];
    }

    /**
     * How many free items each main category has now (Give Back's category tiles): members'
     * donations and schools' / sellers' free listings. Cached 10 minutes, cleared with the stats.
     *
     * @return array<string, int>
     */
    private function freeCountsByCategory(): array
    {
        return Cache::remember('edu_exchange.free_counts', now()->addMinutes(10), function (): array {
            $counts = EduDonation::query()->donations()->publiclyVisible()
                ->selectRaw('item_type, count(*) as total')
                ->groupBy('item_type')
                ->pluck('total', 'item_type')
                ->map(fn ($total) => (int) $total)
                ->all();

            $materials = $this->visibleListings()->setEagerLoads([])->reorder()
                ->where('listing_type', 'donate')
                ->select('institute_materials.category')
                ->selectRaw('count(*) as total')
                ->groupBy('institute_materials.category')
                ->pluck('total', 'category');
            foreach ($materials as $category => $total) {
                $key = EduExchangeCategories::fromMaterial($category);
                $counts[$key] = ($counts[$key] ?? 0) + (int) $total;
            }

            return $counts;
        });
    }

    /**
     * The donation / request form (EduDonationController::store): its State dropdown from the states
     * table, and the campaign when opened from a campaign's "Donate to this campaign" (?campaign=id)
     */
    public function donateForm(Request $request): View
    {
        return view('frontend.edu-exchange.donate', [
            'stateGroups' => State::grouped(),
            'campaign' => EduCampaignController::openCampaign($request->query('campaign', old('campaign_id'))),
        ]);
    }

    public function show(InstituteMaterial $material): View
    {
        $material->loadMissing('institute.user');
        abort_unless($material->isPubliclyVisible() && $material->institute?->isApproved(), 404);

        $institute = $material->institute;

        return view('frontend.edu-exchange.item', [
            'material' => $material,
            'institute' => $institute,
            'phone' => $this->digits($institute->phone),
            'whatsapp' => $this->digits($institute->whatsapp ?: $institute->phone),
            'savedKeys' => EduFavourite::keysFor(auth()->user()),
            'more' => $institute->materials()
                ->publiclyVisible()
                ->reorder()
                ->forDisplay()
                ->whereKeyNot($material->id)
                ->limit(4)
                ->get(),
        ]);
    }

    /** A parent's "I'm interested": an enquiry in the school's portal, a notification and an email */
    public function enquiry(Request $request, InstituteMaterial $material): RedirectResponse|JsonResponse
    {
        $material->loadMissing('institute.user');
        abort_unless($material->isPubliclyVisible() && $material->institute?->isApproved(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'message' => ['nullable', 'string', 'max:2000'],
            // ("Buy full set" on a set's page)
            'intent' => ['nullable', 'in:buy_set'],
        ], [
            'phone.required' => 'Please give a phone number the school can call you on.',
            'phone.regex' => 'Please give a valid phone number.',
        ]);

        $institute = $material->institute;
        $quantity = $validated['quantity'] ?? null;
        $message = trim((string) ($validated['message'] ?? ''));
        $buysSet = ($validated['intent'] ?? null) === 'buy_set' && $material->isSet() && ! $material->isDonation();

        $enquiry = InstituteEnquiry::create([
            'institute_id' => $institute->id,
            'institute_material_id' => $material->id,
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'email' => $validated['email'] ?? auth()->user()?->email,
            'phone' => $validated['phone'],
            'subject' => ($buysSet ? 'Order: full set – ' : 'Interested in: ').$material->title,
            'message' => collect([
                $material->categoryLabel()
                    .($material->school_name ? ', '.$material->school_name : '')
                    .($material->class_label ? ', '.$material->class_label : '')
                    .' · '.($material->priceLabel() ?? 'no price'),
                $buysSet
                    ? 'Wants to buy the full set: '.($quantity ?: 1).' '.(($quantity ?: 1) === 1 ? 'set' : 'sets')
                        .($material->price !== null ? ' (total '.InstituteMaterial::formatRupees((float) $material->price * ($quantity ?: 1)).')' : '')
                    : ($quantity ? 'Quantity wanted: '.$quantity : null),
                $buysSet && $material->setSummary() ? 'Set includes: '.$material->setSummary() : null,
                $message !== '' ? $message : ($buysSet ? 'Please confirm the order, payment and pickup / delivery.' : 'I am interested in this item. Please contact me.'),
            ])->filter()->implode("\n"),
            'status' => 'new',
        ]);

        if ($institute->is_associate) {
            // An associate book seller has no login: the admins, who sell for them, get it
            PortalNotificationService::notifyAdmins(
                ($buysSet ? 'Full set order: ' : 'New enquiry about ').$material->title,
                $enquiry->name.($buysSet ? ' wants to buy the full set '.$material->title.' ('.($quantity ?: 1).'×)' : ' is interested in '.$material->title).' ('.$institute->displayName().', associate seller).',
                \App\Support\ManagedInstitute::adminRoute($institute, 'enquiries.index'),
                'engagement'
            );
        } else {
            $owner = $institute->user;
            $enquiriesUrl = $owner?->portalRoute('enquiries.index');

            PortalNotificationService::notifyUser(
                $owner,
                'New enquiry about '.$material->title,
                $enquiry->name.' is interested in '.$material->title.'.',
                $enquiriesUrl,
                'engagement'
            );

            $recipient = $institute->email ?: $owner?->email;
            if ($recipient && $enquiriesUrl) {
                try {
                    Mail::to($recipient)->send(InstituteEnquiryReceivedMail::forEnquiry($enquiry, $enquiriesUrl));
                } catch (\Throwable $e) {
                    Log::error('Failed to send material enquiry mail', [
                        'enquiry_id' => $enquiry->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $reply = $buysSet
            ? 'Your order request for the full set has been sent to '.$institute->displayName().'. They will contact you to confirm it.'
            : 'Your enquiry has been sent to '.$institute->displayName().'. They will contact you soon.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $reply]);
        }

        return redirect()->to($material->publicUrl().'#enquire')->with('status', $reply);
    }

    /**
     * The numbers strip: what parents can see now (listings, of them the free ones, the schools,
     * colleges and institutes listing) and the registered users. Counted at most every 10 minutes.
     *
     * @return array{listings: int, donations: int, sellers: int, members: int}
     */
    private function stats(): array
    {
        return Cache::remember('edu_exchange.stats', now()->addMinutes(10), function (): array {
            return [
                // (members' approved listings count too)
                'listings' => $this->visibleListings()->count() + EduDonation::query()->offers()->publiclyVisible()->count(),
                'donations' => $this->visibleListings()->where('listing_type', 'donate')->count() + EduDonation::query()->donations()->publiclyVisible()->count(),
                'sellers' => Institute::query()
                    ->where('status', 'approved')
                    ->whereHas('materials', fn (Builder $materials) => $materials->publiclyVisible())
                    ->count(),
                'members' => User::query()->count(),
            ];
        });
    }

    /** Approved listings, not hidden, of approved schools, colleges and institutes */
    /**
     * The School and Class filters' choices: the schools that have listings (book sellers' "For
     * school", and schools' own) and the classes listed, for one seller's page only theirs.
     *
     * @return array{schoolOptions: list<string>, classOptions: list<string>}
     */
    private function schoolAndClassOptions(?Institute $seller): array
    {
        return Cache::remember('edu_exchange.filter_options.'.($seller?->id ?? 'all'), now()->addMinutes(10), function () use ($seller): array {
            $materials = fn () => $this->visibleListings()->setEagerLoads([])
                ->when($seller, fn (Builder $query) => $query->where('institute_id', $seller->id));

            $ownSchools = Institute::query()
                ->where('status', 'approved')
                ->whereHas('user', fn (Builder $user) => $user->where('role', 'school'))
                ->whereHas('materials', fn (Builder $items) => $items->publiclyVisible()->whereNull('school_name'))
                ->when($seller, fn (Builder $query) => $query->whereKey($seller->id))
                ->pluck('institution_name');

            $natural = fn ($values) => collect($values)
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->unique(fn ($value) => mb_strtolower($value))
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            return [
                'schoolOptions' => $natural($materials()->whereNotNull('school_name')->distinct()->pluck('school_name')->merge($ownSchools))->all(),
                'classOptions' => $natural($materials()->whereNotNull('class_label')->distinct()->pluck('class_label')
                    ->merge($seller ? [] : EduDonation::query()->offers()->publiclyVisible()->whereNotNull('class_label')->distinct()->pluck('class_label')))->all(),
            ];
        });
    }

    private function visibleListings(): Builder
    {
        return InstituteMaterial::query()
            ->publiclyVisible()
            ->whereHas('institute', fn (Builder $institute) => $institute->where('status', 'approved'))
            ->with('institute.user')
            ->select('institute_materials.*');
    }

    private function like(string $value): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value).'%';
    }

    /** A price filter's amount (whole rupees), or null */
    private function amount(mixed $value): ?int
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $value);

        return $digits === '' ? null : min((int) $digits, 9999999);
    }

    private function digits(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === null || strlen($digits) < 10) {
            return null;
        }

        // (an Indian number without its country code gets 91, for WhatsApp)
        return strlen($digits) === 10 ? '91'.$digits : $digits;
    }
}
