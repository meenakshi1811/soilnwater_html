<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\EduFavourite;
use App\Models\EduListingReport;
use App\Models\InstituteMaterial;
use App\Rules\SafeUploadedImage;
use App\Support\EduExchangeCategories;
use App\Support\EduListingFee;
use App\Support\EduSellerFee;
use App\Support\InstituteFileUploader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Members' Edu Exchange listings from Post a Listing (Sell, Donate, Exchange, Wanted; signed in, a
 * visitor gets a "Please sign in first" popup), Save (favourite) and Report on any listing, and the
 * Success Stories page (completed donations and fulfilled requests).
 */
class EduListingController extends Controller
{
    /**
     * The form's listing types => the stored mode. (No Donate: donations go through the Donate form,
     * EduDonationController; older Post a Listing donations stay as they are.)
     */
    private const TYPES = [
        'sale' => 'sale',
        'exchange' => 'exchange',
        'wanted' => 'request',
    ];

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $type = (string) $request->input('listing_type');

        // For Sale: the selling price can never be more than the original price (checked before what
        // the listing costs is worked out)
        if ($type === 'sale') {
            $request->validate(['price' => [EduListingFee::notAboveOriginal($request->input('original_price'))]]);
        }

        // For Sale without the seller membership: pay for this listing (the fee per listing, and the high
        // price charge when the selling price is more than the set % of the original price; the payment screenshot
        // comes with it, from the page's payment popup, and the admin confirms it while approving the
        // listing), or, when only the membership is charged, take the membership first
        $paysForListing = false;
        $quote = null;
        if ($type === 'sale' && ! EduListingFee::sellsFree($request->user())) {
            $state = EduSellerFee::state($request->user());
            $quote = EduListingFee::payPerPost() ? EduListingFee::quote($request->user(), $request->input('price'), $request->input('original_price'), $request->input('condition')) : null;

            if ($quote && $quote['total'] > 0 && $request->hasFile('fee_screenshot')) {
                // (the amount in the popup must still be the amount due)
                if (EduListingFee::amountChanged($request->input('fee_total'), $quote)) {
                    return response()->json([
                        'message' => 'The amount to pay is now '.$quote['formatted'].'.',
                        'errors' => ['fee_total' => ['The amount to pay for this listing is now '.$quote['formatted'].'. Please check it and pay that amount.']],
                        'fee_quote' => $quote,
                    ], 422);
                }
                $paysForListing = true;
            } elseif (! $quote || $quote['total'] > 0) {
                return response()->json([
                    'message' => match (true) {
                        $quote !== null => 'Please pay '.$quote['formatted'].' for this listing (or take the seller membership) to post it For Sale.',
                        $state['mode'] === 'pending' => 'Your seller membership payment is being verified. You can post items For Sale once an admin confirms it.',
                        default => 'Please take a seller membership plan ('.$state['from'].') to post items For Sale.',
                    },
                    'fee_required' => true,
                    'fee_state' => $state['mode'],
                    'fee_quote' => $quote,
                ], 402);
            }
            // (else: nothing to pay for this one, e.g. only the high price charge is on and the price is within the limit)
        }

        $this->normalisePhone($request);
        $category = (string) $request->input('category');
        $subcategories = EduExchangeCategories::MAIN[$category][2] ?? [];
        $wantsCalls = in_array('call', (array) $request->input('contact', []), true);
        $shipsForSale = $type === 'sale' && in_array($request->input('delivery'), ['shipping', 'both'], true);

        $validated = $request->validate([
            'listing_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'category' => ['required', Rule::in(array_keys(EduExchangeCategories::MAIN))],
            'subcategory' => ['nullable', 'string', Rule::in([...$subcategories, 'other'])],
            'subcategory_other' => ['nullable', 'required_if:subcategory,other', 'string', 'max:120'],
            'condition' => ['required', Rule::in($type === 'wanted' ? EduDonation::LISTING_CONDITIONS : array_diff(EduDonation::LISTING_CONDITIONS, ['any']))],
            'brand' => ['nullable', 'string', 'max:160'],
            'class_label' => ['nullable', 'string', 'max:120'],
            'board' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            // (how many days it is shown after approval; empty: the usual time)
            'show_days' => ['nullable', 'integer', 'min:1', 'max:'.EduDonation::maxShowDaysFor($request->user())],
            'price' => [$type === 'sale' ? 'required' : 'nullable', 'numeric', 'min:0', 'max:9999999'],
            'original_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'exchange_for' => [$type === 'exchange' ? 'required' : 'nullable', 'string', 'max:160'],
            'exchange_category' => ['nullable', Rule::in(['any', ...array_keys(EduExchangeCategories::MAIN)])],
            'item_value' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'needed_by' => ['nullable', 'date', 'after_or_equal:today'],
            'photos' => ['nullable', 'array', 'max:'.EduDonation::MAX_LISTING_PHOTOS],
            'photos.*' => ['nullable', 'image', new SafeUploadedImage(5120, ['jpg', 'jpeg', 'png', 'webp'])],
            'state' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'regex:/^[0-9]{6}$/'],
            'delivery' => ['required', Rule::in(['pickup', 'shipping', 'both'])],
            // For Sale sent by Shipping / Both: who pays the delivery charges, and the buyer's amount
            'delivery_paid_by' => [$shipsForSale ? 'required' : 'nullable', Rule::in(array_keys(EduDonation::DELIVERY_PAID_BY))],
            'delivery_charge' => [$shipsForSale && $request->input('delivery_paid_by') === 'buyer' ? 'required' : 'nullable', 'numeric', 'min:1', 'max:99999'],
            'contact' => ['required', 'array', 'min:1'],
            'contact.*' => [Rule::in(['chat', 'call'])],
            'phone' => [$wantsCalls ? 'required' : 'nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'confirm' => ['accepted'],
            // SoilnWater only connects members (every listing has Platform Chat)
            'platform_terms' => ['accepted'],
            // The payment for this listing (For Sale without the membership)
            ...($paysForListing ? EduListingFee::rules() : []),
        ], [
            ...EduListingFee::messages(),
            'title.required' => 'Please enter a listing title.',
            'category.required' => 'Please choose the main category.',
            'subcategory_other.required_if' => 'Please write the subcategory.',
            'condition.required' => 'Please choose the item condition.',
            'description.required' => 'Please add a description.',
            'description.min' => 'Please add a few more details in the description (at least 10 characters).',
            'price.required' => 'Please enter the selling price, or choose Donate.',
            'show_days.integer' => 'Please enter the number of days to show the listing.',
            'show_days.min' => 'Show the listing for at least 1 day.',
            'show_days.max' => 'You can show the listing for at most :max days.',
            'exchange_for.required' => 'Please write what you want in exchange.',
            'needed_by.after_or_equal' => 'The "needed by" date cannot be in the past.',
            'state.required' => 'Please select your state.',
            'city.required' => 'Please enter your city.',
            'pincode.regex' => 'PIN code must be 6 digits.',
            'delivery.required' => 'Please choose a delivery / pickup option.',
            'delivery_paid_by.required' => 'Please choose who pays the delivery charges.',
            'delivery_charge.required' => 'Please enter the delivery charge the buyer pays.',
            'delivery_charge.min' => 'The delivery charge must be at least ₹1 (or choose "I will pay").',
            'contact.required' => 'Choose at least one way to be contacted.',
            'phone.required' => 'Please enter your phone number, or untick Call / WhatsApp.',
            'phone.regex' => 'Please enter a valid 10-digit mobile number.',
            'confirm.accepted' => 'Please tick the confirmation box before submitting.',
            'platform_terms.accepted' => 'Please accept that SoilnWater is only a platform connecting members.',
            'photos.max' => 'You can add up to '.EduDonation::MAX_LISTING_PHOTOS.' photos.',
            'photos.*.image' => 'Each photo must be an image (JPG, PNG or WebP).',
        ]);

        $user = $request->user();
        $mode = self::TYPES[$validated['listing_type']];
        $contact = array_values(array_unique($validated['contact']));
        $subcategory = ($validated['subcategory'] ?? null) === 'other'
            ? trim((string) $validated['subcategory_other'])
            : ($validated['subcategory'] ?? null);

        $photos = [];
        foreach (array_slice(array_values(array_filter((array) $request->file('photos', []))), 0, EduDonation::MAX_LISTING_PHOTOS) as $file) {
            $photos[] = InstituteFileUploader::storeImage($file, 'edu-listings');
        }

        // Only the fields of its listing type are kept (with its payment, if it pays for itself)
        $listing = DB::transaction(fn () => tap(EduDonation::query()->create([
            'user_id' => $user->id,
            'mode' => $mode,
            'source' => 'post_form',
            'item_type' => $validated['category'],
            'subcategory' => $subcategory ?: null,
            'brand' => $this->clean($validated['brand'] ?? null),
            'class_label' => $this->clean($validated['class_label'] ?? null),
            'board' => $this->clean($validated['board'] ?? null),
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'item_condition' => $validated['condition'],
            'quantity' => $validated['quantity'],
            'show_days' => $validated['show_days'] ?? null,
            'price' => $mode === 'sale' ? $validated['price'] : null,
            'original_price' => $mode === 'sale' ? ($validated['original_price'] ?? null) : null,
            'negotiable' => $mode === 'sale' && $request->boolean('negotiable'),
            'photos' => $photos ?: null,
            'exchange_for' => $mode === 'exchange' ? trim((string) $validated['exchange_for']) : null,
            'exchange_category' => $mode === 'exchange' ? ($validated['exchange_category'] ?? 'any') : null,
            'item_value' => $mode === 'exchange' ? ($validated['item_value'] ?? null) : null,
            'cash_difference' => $mode === 'exchange' && $request->boolean('cash_difference'),
            'budget' => $mode === 'request' ? ($validated['budget'] ?? null) : null,
            'needed_by' => $mode === 'request' ? ($validated['needed_by'] ?? null) : null,
            'accept_donation' => $mode === 'request' && $request->boolean('accept_donation'),
            'handover' => $validated['delivery'],
            'delivery_paid_by' => $shipsForSale ? $validated['delivery_paid_by'] : null,
            'delivery_charge' => $shipsForSale && $validated['delivery_paid_by'] === 'buyer' ? $validated['delivery_charge'] : null,
            'state' => $validated['state'],
            'city' => trim($validated['city']),
            'pincode' => $validated['pincode'] ?? null,
            'contact_preference' => in_array('call', $contact, true) ? (in_array('chat', $contact, true) ? 'both' : 'phone') : 'chat',
            // (Platform Chat is on for everyone; this records the accepted "no responsibility" box)
            'allow_platform_chat' => true,
            // The number they gave for calls, else their account's (only admins see that one)
            'phone' => $validated['phone'] ?? ($user->phone_number ?: $user->whatsapp_number),
            'approval_status' => EduDonation::APPROVAL_PENDING,
            'status' => 'open',
        ]), function (EduDonation $listing) use ($paysForListing, $quote, $user, $request) {
            if ($paysForListing) {
                EduListingFee::record($user, $listing, $quote, $request->file('fee_screenshot'), $request->input('fee_reference'), $request->input('fee_note'));
            }
        }));

        $feeLabel = $paysForListing ? $quote['formatted'] : null;
        // The admins (portal and email), and the member's own "received" notice
        \App\Services\EduExchangeNotifier::admins(
            'Edu Exchange '.$listing->kindNoun().' awaiting approval',
            $listing->title.' ('.($user->full_name ?: $user->name).') has been submitted and needs approval'.($feeLabel ? ', with a payment of '.$feeLabel.' to verify' : '').'.',
            route('admin.edu-donations.show', $listing),
            'approval',
            array_filter(['Listing' => $listing->title, 'Type' => $listing->modeLabel(), 'Posted by' => $user->full_name ?: $user->name, 'Payment' => $feeLabel])
        );

        $message = match (true) {
            $mode === 'request' => 'Thank you! Your wanted request has been sent for review. It will show under Wanted Items once approved.',
            $paysForListing => 'Thank you! Your listing and its payment of '.$feeLabel.' have been sent for review. You will be notified once the admin verifies the payment and approves the listing.',
            ! empty($validated['show_days']) => 'Thank you! Your listing has been sent for review. It will show in Edu Exchange for '.$validated['show_days'].' '.($validated['show_days'] == 1 ? 'day' : 'days').' once approved.',
            EduSellerFee::hasPaid($user) => 'Thank you! Your listing has been sent for review. It will show in Edu Exchange once approved.',
            default => 'Thank you! Your listing has been sent for review. It will show in Edu Exchange for '.EduDonation::SHOWN_FOR_DAYS.' days once approved.',
        };

        \App\Services\EduExchangeNotifier::user(
            $user,
            ucfirst($listing->kindNoun()).' received',
            str_replace('Thank you! ', '', $message),
            route('user.edu-donations.index'),
            'reviewed',
            'My Listings',
            array_filter(['Listing' => $listing->title, 'Type' => $listing->modeLabel(), 'Payment' => $feeLabel])
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => route('user.edu-donations.index')]);
        }

        return redirect()->route('user.edu-donations.index')->with('status', $message);
    }

    /** Save / unsave an item (the heart / bookmark buttons) */
    public function toggleFavourite(Request $request): JsonResponse
    {
        $listing = $this->listingFrom($request);
        $user = $request->user();

        $existing = EduFavourite::query()
            ->where('user_id', $user->id)
            ->where('listing_type', $listing->getMorphClass())
            ->where('listing_id', $listing->getKey())
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['saved' => false, 'message' => 'Removed from your saved items.']);
        }

        EduFavourite::query()->create([
            'user_id' => $user->id,
            'listing_type' => $listing->getMorphClass(),
            'listing_id' => $listing->getKey(),
        ]);

        return response()->json(['saved' => true, 'message' => 'Saved. Find it under My Listings > Saved Items.']);
    }

    /** "Report listing": for an admin to check */
    public function report(Request $request): JsonResponse
    {
        $listing = $this->listingFrom($request);
        $validated = $request->validate([
            'reason' => ['required', Rule::in(array_keys(EduListingReport::REASONS))],
            'details' => ['nullable', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Please choose why you are reporting it.',
        ]);

        $user = $request->user();
        $alreadyOpen = EduListingReport::query()
            ->where('user_id', $user->id)
            ->where('listing_type', $listing->getMorphClass())
            ->where('listing_id', $listing->getKey())
            ->where('status', 'open')
            ->exists();
        if ($alreadyOpen) {
            return response()->json(['message' => 'You have already reported this listing. Our team is checking it.']);
        }

        $report = EduListingReport::query()->create([
            'user_id' => $user->id,
            'listing_type' => $listing->getMorphClass(),
            'listing_id' => $listing->getKey(),
            'reason' => $validated['reason'],
            'details' => trim((string) ($validated['details'] ?? '')) ?: null,
            'status' => 'open',
        ]);

        \App\Services\EduExchangeNotifier::admins(
            'Edu Exchange listing reported',
            '"'.$listing->title.'" was reported: '.$report->reasonLabel().'.',
            route('admin.edu-exchange-reports.index'),
            'approval',
            array_filter(['Listing' => $listing->title, 'Reason' => $report->reasonLabel(), 'Details' => $report->details])
        );

        return response()->json(['message' => 'Thank you. Our team will check this listing.']);
    }

    /** Success Stories: completed donations and fulfilled requests */
    public function stories(Request $request): View|JsonResponse
    {
        $stories = EduDonation::query()
            ->whereIn('mode', ['donate', 'request'])
            ->where('approval_status', EduDonation::APPROVAL_APPROVED)
            ->where('status', 'closed')
            ->with('user')
            ->orderByDesc(DB::raw('coalesce(completed_at, updated_at)'))
            ->paginate(18);

        // (the next cards, as the visitor scrolls)
        if (\App\Support\EduExchangeScroll::wants($request)) {
            return \App\Support\EduExchangeScroll::response($stories, 'frontend.edu-exchange.partials.story-card', 'item');
        }

        return view('frontend.edu-exchange.stories', ['stories' => $stories]);
    }

    /** The listing a Save / Report button is about: kind (material | listing) and id */
    private function listingFrom(Request $request): InstituteMaterial|EduDonation
    {
        $request->validate([
            'kind' => ['required', Rule::in(array_keys(EduFavourite::KINDS))],
            'id' => ['required', 'integer', 'min:1'],
        ]);

        /** @var class-string<Model> $model */
        $model = EduFavourite::KINDS[$request->input('kind')];

        return $model::query()->findOrFail((int) $request->input('id'));
    }

    /** The phone as 10 digits (without +91, spaces or dashes) */
    private function normalisePhone(Request $request): void
    {
        if (! $request->filled('phone')) {
            return;
        }

        $digits = preg_replace('/\D+/', '', (string) $request->input('phone'));
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }
        $request->merge(['phone' => $digits]);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
