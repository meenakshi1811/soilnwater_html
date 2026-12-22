<?php

namespace App\Http\Controllers\Institute;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\InstituteMaterial;
use App\Rules\SafeUploadedImage;
use App\Support\EduListingFee;
use App\Support\EduSellerFee;
use App\Support\InstituteFileUploader;
use App\Support\ManagedInstitute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * A school's, college's or institute's books, uniforms and other materials for sale or donation, in
 * its dashboard (and the admin's, managing one): list, add, edit, mark out of stock / hide, delete.
 *
 * A new listing, or one whose details change, waits for an admin's approval before parents see it
 * (in the admin's Approval Center). Only marking it out of stock, hidden or available again does not.
 * Listings an admin adds or edits while managing the school are approved straight away.
 */
class InstituteMaterialController extends Controller
{
    public function index(): View
    {
        $institute = ManagedInstitute::current();
        abort_unless($institute, 404);

        $byApproval = $institute->materials()->reorder()
            ->selectRaw('approval_status, count(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        return view('backend.institute.materials.index', [
            'institute' => $institute,
            'materials' => $institute->materials()->withCount('enquiries')->paginate(15),
            'counts' => [
                'total' => (int) $byApproval->sum(),
                'pending' => (int) ($byApproval[InstituteMaterial::APPROVAL_PENDING] ?? 0),
                'approved' => (int) ($byApproval[InstituteMaterial::APPROVAL_APPROVED] ?? 0),
                'declined' => (int) ($byApproval[InstituteMaterial::APPROVAL_DECLINED] ?? 0),
            ],
            'categories' => InstituteMaterial::CATEGORIES,
            'conditions' => InstituteMaterial::CONDITIONS,
            'genders' => InstituteMaterial::GENDERS,
            'seasons' => InstituteMaterial::SEASONS,
            'uniformItems' => InstituteMaterial::UNIFORM_ITEMS,
            'statuses' => InstituteMaterial::STATUSES,
            'setItemKinds' => InstituteMaterial::SET_ITEM_KINDS,
            'byAdmin' => ManagedInstitute::fromAdmin() !== null,
            // A book seller without the seller membership: the payment popup for For Sale items
            'listingFee' => $this->chargesListingFee($institute) ? EduSellerFee::state($institute->user) : null,
            // A book seller: the "For school" suggestions (schools on SoilnWater, and the names used before)
            'schoolSuggestions' => $institute->isBookSellerProfile() ? $this->schoolSuggestions() : collect(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $institute = ManagedInstitute::current();
        abort_unless($institute, 404);

        $this->checkPriceNotAboveMrp($request);

        // A book seller's For Sale item without the seller membership: paid for on its own (the fee
        // per listing, and the high price charge when the price is more than the set % of the MRP)
        $quote = $this->shopQuote($request, $institute, null);
        $paysForListing = $quote !== null && $quote['total'] > 0;
        if ($paysForListing && ($ask = $this->askForListingFee($request, $institute, $quote))) {
            return $ask;
        }

        $validated = $request->validate(
            [...$this->rules($request), ...($paysForListing ? EduListingFee::rules() : [])],
            [...$this->messages(), ...EduListingFee::messages()]
        );
        $data = $this->attributesFrom($validated);
        $photos = $this->storePhotos($request, []);

        $material = $institute->materials()->create([
            ...$data,
            'photos' => $photos,
            'status' => $validated['status'] ?? 'available',
            ...$this->approvalAfterChange(),
        ]);
        if ($paysForListing) {
            EduListingFee::record($institute->user, $material, $quote, $request->file('fee_screenshot'), $request->input('fee_reference'), $request->input('fee_note'));
        }
        $this->askAdminsToReview($material, 'New', $paysForListing ? $quote['formatted'] : null);

        return response()->json([
            'ok' => true,
            'message' => match (true) {
                $this->byAdmin() => 'Listing added and published.',
                $paysForListing => 'Listing and its payment of '.$quote['formatted'].' sent. It will show to parents once an admin verifies the payment and approves it.',
                default => 'Listing added. It will show to parents once an admin approves it.',
            },
            'html' => view('backend.institute.partials.material-item', compact('material'))->render(),
        ]);
    }

    public function update(Request $request, InstituteMaterial $material): JsonResponse
    {
        $this->authorizeMaterial($material);

        // Only marking it available / out of stock / hidden, from the list: no new approval needed
        if (array_diff($request->keys(), ['status', '_token', '_method']) === []) {
            $validated = $request->validate(['status' => ['required', Rule::in(array_keys(InstituteMaterial::STATUSES))]]);
            $material->update($validated);

            return response()->json([
                'ok' => true,
                'message' => 'Marked as '.strtolower($material->statusLabel()).'.',
                'html' => view('backend.institute.partials.material-item', ['material' => $material->loadCount('enquiries')])->render(),
            ]);
        }

        // A book seller without the seller membership: the fee per listing when it is made For Sale
        // now (or its payment was declined), and the high price charge not paid yet, e.g. for a price
        // raised above the set % of the MRP (EduListingFee::quoteForShopItem)
        $this->checkPriceNotAboveMrp($request);
        $institute = ManagedInstitute::current();
        $quote = $institute ? $this->shopQuote($request, $institute, $material) : null;
        $paysForListing = $quote !== null && $quote['total'] > 0;
        if ($paysForListing && ($ask = $this->askForListingFee($request, $institute, $quote))) {
            return $ask;
        }

        $validated = $request->validate(
            [...$this->rules($request), ...($paysForListing ? EduListingFee::rules() : [])],
            [...$this->messages(), ...EduListingFee::messages()]
        );
        $data = $this->attributesFrom($validated);

        // The photos it keeps (only its own), then the new ones; the removed ones are deleted
        $current = array_values(array_filter((array) ($material->photos ?? []), 'is_string'));
        $keep = array_values(array_intersect($current, (array) $request->input('keep_photos', [])));
        $photos = $this->storePhotos($request, $keep);
        foreach (array_diff($current, $keep) as $removed) {
            InstituteFileUploader::deleteIfExists($removed);
        }

        $material->update([
            ...$data,
            'photos' => $photos,
            'status' => $validated['status'] ?? $material->status,
            ...$this->approvalAfterChange(),
        ]);
        if ($paysForListing) {
            EduListingFee::record($institute->user, $material, $quote, $request->file('fee_screenshot'), $request->input('fee_reference'), $request->input('fee_note'));
        }
        $this->askAdminsToReview($material, 'Updated', $paysForListing ? $quote['formatted'] : null);

        return response()->json([
            'ok' => true,
            'message' => match (true) {
                $this->byAdmin() => 'Listing updated.',
                $paysForListing => 'Listing and its payment of '.$quote['formatted'].' sent. The changes show to parents once an admin verifies the payment and approves them.',
                default => 'Listing updated. The changes show to parents once an admin approves them.',
            },
            'html' => view('backend.institute.partials.material-item', ['material' => $material->loadCount('enquiries')])->render(),
        ]);
    }

    public function destroy(InstituteMaterial $material): JsonResponse
    {
        $this->authorizeMaterial($material);

        foreach ((array) ($material->photos ?? []) as $path) {
            InstituteFileUploader::deleteIfExists(is_string($path) ? $path : null);
        }
        $material->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Listing deleted.',
        ]);
    }

    /** Approved schools' names and the school names already used on listings, A–Z */
    private function schoolSuggestions(): \Illuminate\Support\Collection
    {
        return \App\Models\Institute::query()
            ->where('status', 'approved')
            ->whereHas('user', fn ($user) => $user->where('role', 'school'))
            ->whereNotNull('institution_name')
            ->limit(500)
            ->pluck('institution_name')
            ->merge(InstituteMaterial::query()->whereNotNull('school_name')->distinct()->limit(500)->pluck('school_name'))
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** @return array<string, mixed> */
    private function rules(Request $request): array
    {
        $category = (string) $request->input('category');
        $isDonation = $request->input('listing_type') === 'donate';

        return [
            'category' => ['required', Rule::in(array_keys(InstituteMaterial::CATEGORIES))],
            'listing_type' => ['required', Rule::in(array_keys(InstituteMaterial::LISTING_TYPES))],
            'title' => ['required', 'string', 'max:255'],
            'class_label' => [in_array($category, ['book', 'book_set'], true) ? 'required' : 'nullable', 'string', 'max:120'],
            // (a book seller: the school whose list it is, e.g. "St. Joseph's Academy, Dehradun")
            'school_name' => ['nullable', 'string', 'max:160'],
            'subject' => ['nullable', 'string', 'max:120'],
            'author' => ['nullable', 'string', 'max:255'],
            'publisher' => ['nullable', 'string', 'max:255'],
            'edition' => ['nullable', 'string', 'max:60'],
            'board' => ['nullable', 'string', 'max:80'],
            'isbn' => ['nullable', 'string', 'max:20', 'regex:/^[0-9Xx\- ]+$/'],
            'set_items' => [$category === 'book_set' ? 'required' : 'nullable', 'array', 'max:40'],
            'set_items.*.kind' => ['nullable', Rule::in(array_keys(InstituteMaterial::SET_ITEM_KINDS))],
            'set_items.*.name' => ['nullable', 'string', 'max:255'],
            'set_items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'set_items.*.author' => ['nullable', 'string', 'max:255'],
            'set_items.*.publisher' => ['nullable', 'string', 'max:255'],
            'set_items.*.edition' => ['nullable', 'string', 'max:120'],
            'item_type' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', Rule::in(array_keys(InstituteMaterial::GENDERS))],
            'sizes' => ['nullable', 'string', 'max:160'],
            'season' => ['nullable', Rule::in(array_keys(InstituteMaterial::SEASONS))],
            'brand' => ['nullable', 'string', 'max:120'],
            'item_condition' => ['required', Rule::in(array_keys(InstituteMaterial::CONDITIONS))],
            'mrp' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'price' => [$isDonation ? 'nullable' : 'required', 'numeric', 'min:0', 'max:9999999'],
            'donation_for' => [$isDonation ? 'required' : 'nullable', Rule::in(array_keys(InstituteMaterial::DONATION_FOR))],
            'handover' => [$isDonation ? 'required' : 'nullable', Rule::in(array_keys(InstituteMaterial::HANDOVER))],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(array_keys(InstituteMaterial::STATUSES))],
            'photos' => ['nullable', 'array', 'max:'.InstituteMaterial::MAX_PHOTOS],
            // (nullable: a form sent with no photo chosen has one empty entry)
            'photos.*' => ['nullable', 'image', new SafeUploadedImage(4096, ['jpg', 'jpeg', 'png', 'webp'])],
            'keep_photos' => ['nullable', 'array'],
            'keep_photos.*' => ['string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'category.required' => 'Choose what kind of item it is.',
            'title.required' => 'Give the item a name.',
            'class_label.required' => 'Write which class the book or set is for.',
            'set_items.required' => 'Add the items in the set.',
            'set_items.*.quantity.min' => 'Each item in the set needs a quantity of at least 1.',
            'set_items.*.quantity.integer' => 'Each item\'s quantity must be a whole number.',
            'price.required' => 'Write the selling price, or choose "Free (donation)".',
            'donation_for.required' => 'Choose who the donation is for.',
            'handover.required' => 'Choose how the item is handed over.',
            'price.numeric' => 'The selling price must be a number.',
            'mrp.numeric' => 'The original price (MRP) must be a number.',
            'isbn.regex' => 'The ISBN can only have numbers, X and dashes.',
            'photos.max' => 'You can add up to '.InstituteMaterial::MAX_PHOTOS.' photos.',
            'photos.*.image' => 'Each photo must be an image (JPG, PNG or WebP).',
        ];
    }

    /**
     * The saved fields from the validated input: only the ones for its category (the others
     * cleared), no price for a donation.
     *
     * @return array<string, mixed>
     */
    private function attributesFrom(array $validated): array
    {
        $category = $validated['category'];
        $fieldsFor = [
            'book' => ['subject', 'author', 'publisher', 'edition', 'board', 'isbn'],
            'book_set' => ['board'],
            'notebook' => ['brand', 'sizes'],
            'uniform' => ['item_type', 'gender', 'sizes', 'season'],
            'stationery' => ['brand', 'sizes'],
            'bag_shoes' => ['brand', 'sizes', 'gender'],
            'other' => ['brand'],
        ][$category] ?? [];

        $data = [
            'category' => $category,
            'listing_type' => $validated['listing_type'],
            'title' => trim($validated['title']),
            'class_label' => $this->clean($validated['class_label'] ?? null),
            'school_name' => $this->clean($validated['school_name'] ?? null),
            'item_condition' => $validated['item_condition'],
            'mrp' => $validated['mrp'] ?? null,
            'price' => $validated['listing_type'] === 'donate' ? null : ($validated['price'] ?? null),
            // (a donation only)
            'donation_for' => $validated['listing_type'] === 'donate' ? ($validated['donation_for'] ?? null) : null,
            'handover' => $validated['listing_type'] === 'donate' ? ($validated['handover'] ?? null) : null,
            'quantity' => $validated['quantity'] ?? null,
            'description' => $this->clean($validated['description'] ?? null),
        ];

        foreach (['subject', 'author', 'publisher', 'edition', 'board', 'isbn', 'item_type', 'gender', 'sizes', 'season', 'brand'] as $field) {
            $data[$field] = in_array($field, $fieldsFor, true) ? $this->clean($validated[$field] ?? null) : null;
        }

        $data['set_items'] = null;
        if ($category === 'book_set') {
            $books = collect($validated['set_items'] ?? [])
                ->filter(fn ($row) => is_array($row) && filled($row['name'] ?? null))
                ->map(fn (array $row) => [
                    'kind' => array_key_exists((string) ($row['kind'] ?? ''), InstituteMaterial::SET_ITEM_KINDS) ? (string) $row['kind'] : 'book',
                    'name' => trim((string) $row['name']),
                    'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
                    'author' => $this->clean($row['author'] ?? null),
                    'publisher' => $this->clean($row['publisher'] ?? null),
                    'edition' => $this->clean($row['edition'] ?? null),
                ])
                ->values()
                ->all();

            if ($books === []) {
                throw ValidationException::withMessages(['set_items' => 'Add at least one item to the set.']);
            }
            $data['set_items'] = $books;
        }

        return $data;
    }

    /**
     * The photos to keep, then the new uploads (no more than MAX_PHOTOS in all).
     *
     * @param  list<string>  $keep
     * @return list<string>
     */
    private function storePhotos(Request $request, array $keep): array
    {
        $uploads = array_values(array_filter((array) $request->file('photos', [])));
        if (count($keep) + count($uploads) > InstituteMaterial::MAX_PHOTOS) {
            throw ValidationException::withMessages([
                'photos' => 'You can have up to '.InstituteMaterial::MAX_PHOTOS.' photos. Remove some before adding more.',
            ]);
        }

        $paths = $keep;
        foreach ($uploads as $file) {
            $paths[] = InstituteFileUploader::storeImage($file, 'materials');
        }

        return $paths;
    }

    /** @return array<string, mixed> approved for an admin's change, waiting for one otherwise */
    private function approvalAfterChange(): array
    {
        if ($this->byAdmin()) {
            // (an employee managing it is not in the users table)
            $reviewer = request()->user();

            return [
                'approval_status' => InstituteMaterial::APPROVAL_APPROVED,
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer instanceof \App\Models\User ? $reviewer->id : null,
                'review_note' => null,
            ];
        }

        return [
            'approval_status' => InstituteMaterial::APPROVAL_PENDING,
            'reviewed_at' => null,
            'reviewed_by' => null,
            'review_note' => null,
        ];
    }

    /** Tells the admins a school's listing waits for approval (not for an admin's own change) */
    private function askAdminsToReview(InstituteMaterial $material, string $what, ?string $paid = null): void
    {
        if ($this->byAdmin()) {
            return;
        }

        $material->loadMissing('institute');
        \App\Services\EduExchangeNotifier::admins(
            $what.' '.strtolower($material->institute?->roleLabel() ?? 'school').' listing awaiting approval',
            $material->title.' ('.($material->institute?->displayName() ?? 'school').') has been submitted and needs approval'
                .($paid ? ', with a payment of '.$paid.' to verify' : '').'.',
            route('admin.approvals.index', ['module' => 'school-materials']),
            'approval',
            array_filter(['Listing' => $material->title, 'Shop' => $material->institute?->displayName(), 'Payment' => $paid])
        );
    }

    /**
     * Does this shop pay for its For Sale items? A book seller's own portal, without the seller
     * membership (not schools, not the admin managing a shop, not associate sellers; and not when only
     * the membership is charged: book sellers are not limited without it)
     */
    private function chargesListingFee(Institute $institute): bool
    {
        return ! $this->byAdmin()
            && $institute->isBookSellerProfile()
            && ! $institute->isAssociateSeller()
            && ! EduSellerFee::hasPaid($institute->user)
            && EduListingFee::state()['available'];
    }

    /** For Sale: the selling price can never be more than the MRP (checked before what the item costs is worked out) */
    private function checkPriceNotAboveMrp(Request $request): void
    {
        if ($request->input('listing_type') !== 'donate') {
            $request->validate(['price' => [EduListingFee::notAboveOriginal($request->input('mrp'), 'original price (MRP)')]]);
        }
    }

    /** What this For Sale item costs the shop (null: nothing charged here) */
    private function shopQuote(Request $request, Institute $institute, ?InstituteMaterial $material): ?array
    {
        if ($request->input('listing_type') !== 'sell' || ! $this->chargesListingFee($institute) || ! $institute->user) {
            return null;
        }

        return EduListingFee::quoteForShopItem($institute->user, $material, $request->input('price'), $request->input('mrp'), $request->input('item_condition'));
    }

    /**
     * Without the payment: the page shows the payment popup (pay for this item, or take the
     * membership), with what is due; with one for an amount no longer due: the popup says so
     */
    private function askForListingFee(Request $request, Institute $institute, array $quote): ?JsonResponse
    {
        if (! $request->hasFile('fee_screenshot')) {
            return response()->json([
                'message' => 'Please pay '.$quote['formatted'].' for this item (or take the seller membership) to put it up For Sale.',
                'fee_required' => true,
                'fee_state' => EduSellerFee::state($institute->user)['mode'],
                'fee_quote' => $quote,
            ], 402);
        }
        if (EduListingFee::amountChanged($request->input('fee_total'), $quote)) {
            return response()->json([
                'message' => 'The amount to pay is now '.$quote['formatted'].'.',
                'errors' => ['fee_total' => ['The amount to pay for this item is now '.$quote['formatted'].'. Please check it and pay that amount.']],
                'fee_quote' => $quote,
            ], 422);
        }

        return null;
    }

    private function byAdmin(): bool
    {
        return ManagedInstitute::fromAdmin() !== null;
    }

    private function clean(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }

    private function authorizeMaterial(InstituteMaterial $material): void
    {
        $institute = ManagedInstitute::current();
        abort_unless($institute instanceof Institute && (int) $material->institute_id === (int) $institute->id, 404);
    }
}
