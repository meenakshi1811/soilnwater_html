<?php

namespace App\Models;

use App\Support\EduExchangeCategories;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A member's Edu Exchange listing: one table for every listing type (its mode), as the Edu Exchange
 * brief recommends. Donations and requests come from /edu-exchange/donate; sale, donation, exchange
 * and wanted listings from Post a Listing. An admin reviews each one (Admin > Member Listings);
 * approved, it is shown for 30 days: requests on Wanted Items, the others in the Edu Exchange grid.
 * Cards and pages use the same methods as InstituteMaterial.
 *
 * (Named EduDonation because donations came first.)
 */
class EduDonation extends Model
{
    public const MAX_PHOTOS = 5;

    public const MAX_LISTING_PHOTOS = 8;

    /** How long an approved listing is shown (it can be renewed) */
    public const SHOWN_FOR_DAYS = 30;

    /** The most days a member can choose to show a listing when the seller membership has no end date */
    public const MAX_SHOW_DAYS = 365;

    /**
     * Until when a listing approved now is shown: the days the member chose on Post a Listing ($days,
     * at most what they may have now: maxShowDaysFor()), or else 30 days, or for a member with the
     * seller membership until it ends (at least 30 days; no limit, null, when it has no end): EduSellerFee
     */
    public static function shownUntilFor(?User $owner, ?int $days = null): ?\Illuminate\Support\Carbon
    {
        if ($days !== null && $days > 0) {
            return now()->addDays(min($days, self::maxShowDaysFor($owner)));
        }

        return \App\Support\EduSellerFee::listingShownUntil($owner);
    }

    /**
     * The most days a member can choose to show a listing: 30, or with the seller membership until it
     * ends (at least 30), or 365 when it has no end
     */
    public static function maxShowDaysFor(?User $owner): int
    {
        $until = \App\Support\EduSellerFee::listingShownUntil($owner);
        if ($until === null) {
            return self::MAX_SHOW_DAYS;
        }

        return max(self::SHOWN_FOR_DAYS, min(self::MAX_SHOW_DAYS, (int) floor(abs(now()->diffInDays($until)))));
    }

    /** The listing type: key => label */
    public const MODES = [
        'sale' => 'For Sale',
        'donate' => 'Donation',
        'exchange' => 'Exchange',
        'request' => 'Wanted',
    ];

    /** The Donate / Request form's item types: key (a main category) => [label, icon, image] */
    public const TYPES = [
        'book' => ['Books', 'fa-book', 'give-books'],
        'uniform' => ['Uniforms & Dresses', 'fa-shirt', 'give-uniforms'],
        'stationery' => ['Stationery', 'fa-pencil', 'give-stationery'],
        'equipment' => ['Equipment & Gadgets', 'fa-laptop', 'give-equipment'],
        'other' => ['Other Items', 'fa-box-open', 'give-others'],
    ];

    /** (the first five as InstituteMaterial::CONDITIONS, so one Condition filter covers both) */
    public const CONDITIONS = [
        'new' => 'New',
        'like_new' => 'Like New',
        'good' => 'Good',
        'fair' => 'Fair',
        'used' => 'Usable',
        'needs_repair' => 'Needs Minor Repair',
        'any' => 'Any condition',
    ];

    /** The Donate / Request form's conditions */
    public const DONATE_FORM_CONDITIONS = ['new', 'like_new', 'good', 'used', 'needs_repair'];

    /** Post a Listing's conditions ("Any": only for Wanted) */
    public const LISTING_CONDITIONS = ['new', 'like_new', 'good', 'fair', 'any'];

    public const DONATION_FOR = [
        'individual' => 'Individual Student / Family',
        'school' => 'School / College',
        'ngo' => 'NGO / Organisation',
        'open' => 'Open Donation',
        'other' => 'Other',
    ];

    /** Handover: the Donate form's (pickup, deliver, courier) and Post a Listing's (pickup, shipping, both) */
    public const HANDOVER = [
        'pickup' => ['Pickup from Me', 'Recipient can collect', 'fa-person-walking'],
        'deliver' => ['I Can Deliver', 'Within my city', 'fa-box-open'],
        'courier' => ['Courier / Shipping', 'By arrangement', 'fa-truck-fast'],
        'shipping' => ['Shipping Only', 'Delivered / shipped', 'fa-truck-fast'],
        'both' => ['Pickup & Shipping', 'Either way', 'fa-people-carry-box'],
    ];

    /** A Wanted listing's handover, said from the requester's side */
    public const WANTED_HANDOVER = [
        'pickup' => 'I will collect it',
        'shipping' => 'Deliver / ship to me',
        'both' => 'Either way',
        // (the Request form's)
        'deliver' => 'Deliver to me (within my city)',
        'courier' => 'Courier / shipping to me',
    ];

    public const CONTACT = [
        'chat' => 'Platform Enquiry',
        'phone' => 'Show Phone Number',
        'both' => 'Enquiry and Call / WhatsApp',
    ];

    /**
     * The forms' required "no responsibility" box (Post a Listing and Donate / Request): every
     * listing has Platform Chat, so every member accepts this when posting
     */
    public const PLATFORM_TERMS = 'I understand that SoilnWater is only a platform that connects members. SoilnWater is not responsible for any fraud, loss, payment, item quality or handover between members, and I deal with other members at my own risk. Chats on SoilnWater are deleted automatically after 30 days.';

    /** Shown on the Request Donation form and Wanted Items: only items may be asked for, never money */
    public const NO_MONEY_REQUESTS = 'Requests for money are not allowed. You can only ask for educational items such as books, uniforms, stationery and learning materials. Requests asking for cash, UPI or bank transfers, or fees will be declined.';

    /** The note shown with "Chat on SoilnWater" on the listing page */
    public const PLATFORM_CHAT_DISCLAIMER = 'Platform Chat is provided only to help members connect. SoilnWater is not responsible for the conversations, deals, payments, items or handovers between members. Chats are deleted automatically 30 days after they start.';

    /** open: shown; reserved / closed (sold, given away, received): hidden */
    public const STATUSES = [
        'open' => 'Available',
        'reserved' => 'Reserved',
        'closed' => 'Completed',
    ];

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_DECLINED = 'declined';

    protected $fillable = [
        'user_id',
        'mode',
        'source',
        'campaign_id',
        'item_type',
        'subcategory',
        'brand',
        'class_label',
        'board',
        'edition',
        'title',
        'description',
        'request_reason',
        'item_condition',
        'quantity',
        'price',
        'original_price',
        'negotiable',
        'photos',
        'verification_documents',
        'donation_for',
        'donation_note',
        'requester_name',
        'exchange_for',
        'exchange_category',
        'item_value',
        'cash_difference',
        'budget',
        'needed_by',
        'accept_donation',
        'handover',
        'delivery_paid_by',
        'delivery_charge',
        'state',
        'city',
        'pincode',
        'contact_preference',
        'allow_platform_chat',
        'phone',
        'approval_status',
        'status',
        'review_note',
        'reviewed_at',
        'reviewed_by',
        'expires_at',
        'show_days',
        'reposted_at',
        'expiry_reminded_at',
        'expired_notified_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'verification_documents' => 'array',
            'quantity' => 'integer',
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'item_value' => 'decimal:2',
            'budget' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'negotiable' => 'boolean',
            'cash_difference' => 'boolean',
            'accept_donation' => 'boolean',
            'allow_platform_chat' => 'boolean',
            'needed_by' => 'date',
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'show_days' => 'integer',
            'reposted_at' => 'datetime',
            'expiry_reminded_at' => 'datetime',
            'expired_notified_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Platform Chat: on for every listing; others can chat with the lister while it is shown */
    public function canChat(): bool
    {
        return $this->isPubliclyVisible();
    }

    /** Who others chat with about it */
    public function chatLister(): ?User
    {
        return $this->user;
    }

    /** Where "Chat" starts a chat with the lister (null: no chat for it now) */
    public function chatUrl(): ?string
    {
        return $this->canChat() ? route('edu-exchange.listings.chat', $this) : null;
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(EduDonationEnquiry::class)->latest();
    }

    /** The donation campaign it was given to (Give Back to Education), if any */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EduDonationCampaign::class, 'campaign_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(EduListingReport::class, 'listing');
    }

    /** What visitors may see: approved, available, and not past its 30 days */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('approval_status'), self::APPROVAL_APPROVED)
            ->where($this->qualifyColumn('status'), 'open')
            ->where(fn (Builder $shown) => $shown
                ->whereNull($this->qualifyColumn('expires_at'))
                ->orWhere($this->qualifyColumn('expires_at'), '>', now()));
    }

    public function scopeDonations(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('mode'), 'donate');
    }

    public function scopeRequests(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('mode'), 'request');
    }

    /**
     * The two kinds of request: "donation" (Give Back's Request Donation form: asking for a
     * free donation) and "buy" (Post a Listing's Wanted: looking to buy, with a budget)
     */
    public const REQUEST_KINDS = [
        'donation' => 'Needs a donation',
        'buy' => 'Looking to buy',
    ];

    /** Requests asking for a free donation (the Request Donation form) */
    public function scopeDonationRequests(Builder $query): Builder
    {
        return $query->requests()->where(fn (Builder $q) => $q->where($this->qualifyColumn('source'), '!=', 'post_form')->orWhereNull($this->qualifyColumn('source')));
    }

    /** Wanted listings from Post a Listing: looking to buy */
    public function scopeWantedToBuy(Builder $query): Builder
    {
        return $query->requests()->where($this->qualifyColumn('source'), 'post_form');
    }

    public function isWantedToBuy(): bool
    {
        return $this->isRequest() && $this->isFromPostListing();
    }

    public function isDonationRequest(): bool
    {
        return $this->isRequest() && ! $this->isFromPostListing();
    }

    /** "Needs a donation" / "Looking to buy" (null when not a request) */
    public function requestKindLabel(): ?string
    {
        if (! $this->isRequest()) {
            return null;
        }

        return self::REQUEST_KINDS[$this->isWantedToBuy() ? 'buy' : 'donation'];
    }

    /** What the Edu Exchange grid shows: for sale, donations and exchanges (requests have their own page) */
    public function scopeOffers(Builder $query): Builder
    {
        return $query->whereIn($this->qualifyColumn('mode'), ['sale', 'donate', 'exchange']);
    }

    public function isRequest(): bool
    {
        return $this->mode === 'request';
    }

    public function isSale(): bool
    {
        return $this->mode === 'sale';
    }

    public function isExchange(): bool
    {
        return $this->mode === 'exchange';
    }

    public function isFromPostListing(): bool
    {
        return $this->source === 'post_form';
    }

    /* The same as InstituteMaterial, for the Edu Exchange cards */

    public function isDonation(): bool
    {
        return $this->mode === 'donate';
    }

    public function isAvailable(): bool
    {
        return $this->status === 'open';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Can its owner repost it: approved, expired, and not marked Sold / Given away */
    public function canRepost(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED && $this->isExpired() && $this->status !== 'closed';
    }

    public function isPubliclyVisible(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED && $this->status === 'open' && ! $this->isExpired();
    }

    /** A completed donation or fulfilled request stays visible as a success story */
    public function isCompletedStory(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED && $this->status === 'closed' && in_array($this->mode, ['donate', 'request'], true);
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->mode] ?? 'Listing';
    }

    /** For messages: "donation", "request", "listing for sale", "exchange listing" */
    public function kindNoun(): string
    {
        return match ($this->mode) {
            'donate' => 'donation',
            'request' => 'request',
            'sale' => 'listing for sale',
            'exchange' => 'exchange listing',
            default => 'listing',
        };
    }

    /** The card's badge: [label, class] */
    public function badge(): array
    {
        return match ($this->mode) {
            'donate' => ['Donate', 'ex-badge--donate'],
            'exchange' => ['Exchange', 'ex-badge--exchange'],
            'request' => $this->isWantedToBuy() ? [self::REQUEST_KINDS['buy'], 'ex-badge--wanted'] : [self::REQUEST_KINDS['donation'], 'ex-badge--donate'],
            default => ['For Sale', 'ex-badge--sale'],
        };
    }

    public function categoryLabel(): string
    {
        return EduExchangeCategories::label($this->item_type);
    }

    public function categoryIcon(): string
    {
        return EduExchangeCategories::icon($this->item_type);
    }

    /** "Books · Textbooks" */
    public function categoryLine(): string
    {
        return $this->categoryLabel().($this->subcategory ? ' · '.$this->subcategory : '');
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->item_condition] ?? 'Good';
    }

    /** New or used (For Sale – New / For Sale – Used) */
    public function usageLabel(): string
    {
        return $this->item_condition === 'new' ? 'New' : 'Used';
    }

    public function donationForLabel(): ?string
    {
        // "Other": what the member typed in (kept in donation_note)
        if ($this->donation_for === 'other') {
            return trim((string) $this->donation_note) ?: 'Other';
        }

        return self::DONATION_FOR[$this->donation_for] ?? null;
    }

    public function handoverLabel(): ?string
    {
        if ($this->isRequest() && isset(self::WANTED_HANDOVER[$this->handover])) {
            return self::WANTED_HANDOVER[$this->handover];
        }

        return self::HANDOVER[$this->handover][0] ?? null;
    }

    public function statusLabel(): string
    {
        if ($this->status === 'closed') {
            return match ($this->mode) {
                'sale' => 'Sold',
                'donate' => 'Given away',
                'exchange' => 'Exchanged',
                'request' => 'Received',
                default => 'Completed',
            };
        }

        return self::STATUSES[$this->status] ?? 'Available';
    }

    public function approvalLabel(): string
    {
        return match ($this->approval_status) {
            self::APPROVAL_APPROVED => 'Approved',
            self::APPROVAL_DECLINED => 'Declined',
            default => 'Waiting for approval',
        };
    }

    /** "₹450" for sale, "Free" for a donation, null otherwise */
    public function priceLabel(): ?string
    {
        return match ($this->mode) {
            'sale' => InstituteMaterial::formatRupees($this->price),
            'donate' => 'Free',
            default => null,
        };
    }

    /** For sale with Shipping or Both: who pays the delivery charges (Post a Listing) */
    public const DELIVERY_PAID_BY = [
        'seller' => 'Free delivery (seller pays)',
        'buyer' => 'Buyer pays delivery charges',
    ];

    /**
     * Whether the item is sent and the delivery charges question applies: a sale with Shipping or
     * Both, or a donation / request by Courier / Shipping ("seller" is then the donor, "buyer" the
     * one receiving it)
     */
    public function hasDeliveryCharges(): bool
    {
        if ($this->delivery_paid_by === null) {
            return false;
        }

        return $this->isSale()
            ? in_array($this->handover, ['shipping', 'both'], true)
            : in_array($this->mode, ['donate', 'request'], true) && $this->handover === 'courier';
    }

    /** Whether the one receiving the item pays the delivery / courier charge */
    public function receiverPaysDelivery(): bool
    {
        return $this->hasDeliveryCharges() && $this->delivery_paid_by === 'buyer' && (float) $this->delivery_charge > 0;
    }

    /**
     * A sale: "Free delivery" or "Delivery ₹60". A donation / request: who pays the courier, e.g.
     * "Courier ₹60 (recipient pays)". Null when the item is not sent.
     */
    public function deliveryChargeLabel(): ?string
    {
        if (! $this->hasDeliveryCharges()) {
            return null;
        }
        $charge = InstituteMaterial::formatRupees($this->delivery_charge);

        if (! $this->isSale()) {
            if (! $this->receiverPaysDelivery()) {
                return $this->isRequest() ? 'Courier charges paid by the donor' : 'Free courier (donor pays)';
            }

            return 'Courier '.$charge.($this->isRequest() ? ' (requester pays)' : ' (recipient pays)');
        }
        if (! $this->receiverPaysDelivery()) {
            return 'Free delivery';
        }

        return 'Delivery '.$charge;
    }

    /** The price plus the delivery charge the buyer pays (null when there is none to add) */
    public function totalWithDeliveryLabel(): ?string
    {
        if (! $this->isSale() || ! $this->receiverPaysDelivery() || $this->price === null) {
            return null;
        }

        return InstituteMaterial::formatRupees((float) $this->price + (float) $this->delivery_charge);
    }

    /** The original price, when more than the selling price (shown struck through) */
    public function mrpLabel(): ?string
    {
        if (! $this->isSale() || $this->original_price === null || ($this->price !== null && (float) $this->original_price <= (float) $this->price)) {
            return null;
        }

        return InstituteMaterial::formatRupees($this->original_price);
    }

    public function budgetLabel(): ?string
    {
        return $this->budget !== null ? 'Budget up to '.InstituteMaterial::formatRupees($this->budget) : null;
    }

    /** The card's price line: [text, extra class] */
    public function cardPrice(): array
    {
        return match ($this->mode) {
            'donate' => ['Free (Donation)', 'ex-item__price--donate'],
            'exchange' => ['Exchange'.($this->exchange_for ? ': '.$this->exchange_for : ''), 'ex-item__price--exchange'],
            'request' => [$this->budgetLabel() ?? 'Wanted', 'ex-item__price--wanted'],
            default => [$this->priceLabel() ?? 'Ask for price', ''],
        };
    }

    /** Where a request's verification documents are kept: private (not under public/), for admins only */
    public const DOCUMENTS_DISK = 'local';

    public const MAX_DOCUMENTS = 3;

    /**
     * A request's verification documents (only admins can open them)
     *
     * @return list<array{path: string, name: string}>
     */
    public function verificationDocuments(): array
    {
        return collect($this->verification_documents ?? [])
            ->filter(fn ($doc) => is_array($doc) && filled($doc['path'] ?? null))
            ->map(fn ($doc) => ['path' => (string) $doc['path'], 'name' => (string) ($doc['name'] ?? basename((string) $doc['path']))])
            ->values()
            ->all();
    }

    protected static function booted(): void
    {
        // A new end date (approved, renewed or reposted): its "about to expire" and "expired" notices
        // are sent again for it (EduExchangeExpiryNotices)
        static::saving(function (self $listing): void {
            if ($listing->exists && $listing->isDirty('expires_at')) {
                $listing->expiry_reminded_at = null;
                $listing->expired_notified_at = null;
            }
        });

        // (the verification documents go with the listing)
        static::deleted(function (self $listing): void {
            foreach ($listing->verificationDocuments() as $doc) {
                try {
                    \Illuminate\Support\Facades\Storage::disk(self::DOCUMENTS_DISK)->delete($doc['path']);
                } catch (\Throwable) {
                    // (a missing file: nothing to delete)
                }
            }
        });
    }

    /** @return list<string> */
    public function photoUrls(): array
    {
        return collect($this->photos ?? [])
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->map(fn (string $path) => asset($path))
            ->values()
            ->all();
    }

    public function coverUrl(): ?string
    {
        return $this->photoUrls()[0] ?? null;
    }

    /** The member's first name and city, e.g. "Priya, Dehradun" (no surname or contact on cards) */
    public function listerLine(): string
    {
        $name = trim((string) ($this->user?->full_name ?: $this->user?->name));
        $first = $name !== '' ? strtok($name, ' ') : 'A member';

        return trim($first.($this->city ? ', '.$this->city : ''), ', ');
    }

    public function listerIcon(): string
    {
        return 'fa-user';
    }

    public function cardExtra(): ?string
    {
        return collect([
            $this->class_label,
            $this->quantity > 1 ? 'Qty '.$this->quantity : null,
        ])->filter()->implode(' · ') ?: null;
    }

    public function locationLabel(): string
    {
        return collect([$this->city, $this->state])->filter()->implode(', ').($this->pincode ? ' - '.$this->pincode : '');
    }

    public function wantsCalls(): bool
    {
        return in_array($this->contact_preference, ['phone', 'both'], true);
    }

    /** The phone to show visitors (only when the member chose to show it) */
    public function publicPhone(): ?string
    {
        return $this->wantsCalls() && filled($this->phone) ? $this->phone : null;
    }

    /** Label => value pairs for the details table (blank ones left out) */
    public function detailRows(): array
    {
        $request = $this->isRequest();

        return array_filter([
            'Listing type' => $this->modeLabel(),
            'Category' => $this->categoryLine(),
            ($request ? 'Acceptable condition' : 'Condition') => $this->conditionLabel(),
            ($request ? 'Quantity needed' : 'Quantity') => number_format((int) $this->quantity),
            'Brand / Publisher' => $this->brand,
            'Class / Course' => $this->class_label,
            'Board / University' => $this->board,
            'Edition / Year' => $this->edition,
            'Original price' => $this->isSale() ? InstituteMaterial::formatRupees($this->original_price) : null,
            'Price' => $this->isSale() ? ($this->priceLabel().($this->negotiable ? ' (negotiable)' : '')) : null,
            'Wants in exchange' => $this->isExchange() ? $this->exchange_for : null,
            'Accepts items from' => $this->isExchange() ? ($this->exchange_category && $this->exchange_category !== 'any' ? EduExchangeCategories::label($this->exchange_category) : 'Any category') : null,
            'Approx. value' => $this->isExchange() ? InstituteMaterial::formatRupees($this->item_value) : null,
            'Cash difference' => $this->isExchange() && $this->cash_difference ? 'Open to adding or taking a cash difference' : null,
            'Budget' => $request ? InstituteMaterial::formatRupees($this->budget) : null,
            'Needed by' => $request ? $this->needed_by?->format('d M Y') : null,
            'Donated items welcome' => $request && $this->accept_donation ? 'Yes' : null,
            ($request ? 'Requesting for' : 'Donation for') => in_array($this->mode, ['donate', 'request'], true) ? $this->donationForLabel() : null,
            'Recipient' => $this->isDonation() && $this->donation_for !== 'other' ? $this->donation_note : null,
            ($this->donation_for === 'ngo' ? 'NGO / Organisation' : 'School / College') => $request ? $this->requester_name : null,
            ($request ? 'How they will get it' : 'Delivery / pickup') => $this->handoverLabel(),
            'Delivery charges' => $this->deliveryChargeLabel().($this->totalWithDeliveryLabel() ? ' (total with delivery '.$this->totalWithDeliveryLabel().')' : ''),
            'Location' => $this->locationLabel(),
            'Posted on' => $this->created_at?->format('d M Y'),
        ], fn ($value) => filled($value));
    }

    public function publicUrl(): string
    {
        return route('edu-exchange.listings.show', $this);
    }
}
