<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\InstituteEnquiryReceivedMail;
use App\Models\EduDonation;
use App\Models\Institute;
use App\Models\InstituteEnquiry;
use App\Models\InstituteMaterial;
use App\Models\State;
use App\Models\User;
use App\Services\PortalNotificationService;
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
    public function index(Request $request): View
    {
        $filters = [
            'category' => $request->string('category')->toString(),
            'condition' => $request->string('condition')->toString(),
            'type' => $request->string('type')->toString(),
            'city' => $request->string('city')->toString(),
            'q' => trim($request->string('q')->toString()),
            'seller' => trim($request->string('seller')->toString()),
        ];

        $query = $this->visibleListings();

        // One seller's items (a book seller's "page", or a school's from its profile): ?seller=slug
        $seller = null;
        if ($filters['seller'] !== '') {
            $seller = Institute::query()->with('user')->where('status', 'approved')->where('slug', $filters['seller'])->first();
            if ($seller) {
                $query->where('institute_id', $seller->id);
            } else {
                $filters['seller'] = '';
            }
        }

        if (array_key_exists($filters['category'], InstituteMaterial::CATEGORIES)) {
            // (Books takes book sets too)
            $query->whereIn('category', $filters['category'] === 'book' ? ['book', 'book_set'] : [$filters['category']]);
        }
        if (array_key_exists($filters['condition'], InstituteMaterial::CONDITIONS)) {
            $query->where('item_condition', $filters['condition']);
        }
        if (array_key_exists($filters['type'], InstituteMaterial::LISTING_TYPES)) {
            $query->where('listing_type', $filters['type']);
        }
        if ($filters['city'] !== '') {
            $query->whereHas('institute', fn (Builder $institute) => $institute->where('city', $filters['city']));
        }
        if ($filters['q'] !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']).'%';
            $query->where(function (Builder $search) use ($like): void {
                $search->where('title', 'like', $like)
                    ->orWhere('class_label', 'like', $like)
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

        // Members' donations (approved), in the same grid: not for one seller's items or "For sale"
        $donations = $seller === null ? $this->filteredDonations($filters) : null;

        $listings = $donations
            ? $this->mixedListings($query, $donations)
            : $query->forDisplay()->paginate(18)->withQueryString();

        // The cities that have listings (schools' and sellers', and members' donations), for the Location filter
        $cities = Institute::query()
            ->where('status', 'approved')
            ->whereHas('materials', fn (Builder $materials) => $materials->publiclyVisible())
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->pluck('city')
            ->merge(EduDonation::query()->donations()->publiclyVisible()->distinct()->pluck('city'))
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
            'categoryOptions' => InstituteMaterial::CATEGORIES,
            'conditionOptions' => InstituteMaterial::CONDITIONS,
        ]);
    }

    /**
     * Members' approved donations matching the filters, or null when none can match (e.g. the
     * Book sets category, or For sale). Their types map onto the listings' categories.
     *
     * @param  array<string, string>  $filters
     */
    private function filteredDonations(array $filters): ?Builder
    {
        if ($filters['type'] === 'sell') {
            return null;
        }

        $query = EduDonation::query()->donations()->publiclyVisible();

        if (array_key_exists($filters['category'], InstituteMaterial::CATEGORIES)) {
            $types = match ($filters['category']) {
                'book' => ['book'],
                'uniform' => ['uniform'],
                'stationery' => ['stationery'],
                'other' => ['equipment', 'other'],
                default => [],
            };
            if ($types === []) {
                return null;
            }
            $query->whereIn('item_type', $types);
        }
        if (array_key_exists($filters['condition'], InstituteMaterial::CONDITIONS)) {
            $query->where('item_condition', $filters['condition']);
        }
        if ($filters['city'] !== '') {
            $query->where('city', $filters['city']);
        }
        if ($filters['q'] !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['q']).'%';
            $query->where(fn (Builder $search) => $search
                ->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('city', 'like', $like));
        }

        return $query;
    }

    /**
     * The schools' and sellers' listings and the members' donations, one page of both: available
     * listings and donations first, then the newest. (One query of ids over both tables, then each
     * page's records.)
     */
    private function mixedListings(Builder $materials, Builder $donations): \Illuminate\Pagination\LengthAwarePaginator
    {
        $materialRows = (clone $materials)->toBase()->select([
            DB::raw("'material' as kind"),
            'institute_materials.id',
            DB::raw("case when institute_materials.status = 'available' then 0 else 1 end as rank_order"),
            'institute_materials.updated_at as sort_at',
        ]);
        $donationRows = (clone $donations)->toBase()->select([
            DB::raw("'donation' as kind"),
            'edu_donations.id',
            DB::raw('0 as rank_order'),
            'edu_donations.updated_at as sort_at',
        ]);

        $page = DB::query()
            ->fromSub($materialRows->unionAll($donationRows), 'listing_rows')
            ->orderBy('rank_order')
            ->orderByDesc('sort_at')
            ->orderByDesc('id')
            ->paginate(18)
            ->withQueryString();

        $rows = collect($page->items());
        $materialModels = InstituteMaterial::query()->with('institute.user')
            ->whereIn('id', $rows->where('kind', 'material')->pluck('id'))->get()->keyBy('id');
        $donationModels = EduDonation::query()->with('user')
            ->whereIn('id', $rows->where('kind', 'donation')->pluck('id'))->get()->keyBy('id');

        $page->setCollection($rows
            ->map(fn ($row) => $row->kind === 'material' ? $materialModels->get($row->id) : $donationModels->get($row->id))
            ->filter()
            ->values());

        return $page;
    }

    /** The Post a Listing form (still static): its State dropdown from the states table */
    public function postListing(): View
    {
        return view('frontend.edu-exchange.post', [
            'stateGroups' => State::grouped(),
        ]);
    }

    /** The donation / request form (EduDonationController::store): its State dropdown from the states table */
    public function donateForm(): View
    {
        return view('frontend.edu-exchange.donate', [
            'stateGroups' => State::grouped(),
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
        ], [
            'phone.required' => 'Please give a phone number the school can call you on.',
            'phone.regex' => 'Please give a valid phone number.',
        ]);

        $institute = $material->institute;
        $quantity = $validated['quantity'] ?? null;
        $message = trim((string) ($validated['message'] ?? ''));

        $enquiry = InstituteEnquiry::create([
            'institute_id' => $institute->id,
            'institute_material_id' => $material->id,
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'email' => $validated['email'] ?? auth()->user()?->email,
            'phone' => $validated['phone'],
            'subject' => 'Interested in: '.$material->title,
            'message' => collect([
                $material->categoryLabel().($material->class_label ? ', '.$material->class_label : '').' · '.($material->priceLabel() ?? 'no price'),
                $quantity ? 'Quantity wanted: '.$quantity : null,
                $message !== '' ? $message : 'I am interested in this item. Please contact me.',
            ])->filter()->implode("\n"),
            'status' => 'new',
        ]);

        if ($institute->is_associate) {
            // An associate book seller has no login: the admins, who sell for them, get it
            PortalNotificationService::notifyAdmins(
                'New enquiry about '.$material->title,
                $enquiry->name.' is interested in '.$material->title.' ('.$institute->displayName().', associate seller).',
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

        $reply = 'Your enquiry has been sent to '.$institute->displayName().'. They will contact you soon.';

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
                // (members' approved donations count as listings and donations too)
                'listings' => $this->visibleListings()->count() + EduDonation::query()->donations()->publiclyVisible()->count(),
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
    private function visibleListings(): Builder
    {
        return InstituteMaterial::query()
            ->publiclyVisible()
            ->whereHas('institute', fn (Builder $institute) => $institute->where('status', 'approved'))
            ->with('institute.user')
            ->select('institute_materials.*');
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
