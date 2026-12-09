<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A member's donation or request in Edu Exchange (/edu-exchange/donate): reviewed by an admin
 * (Admin > Donations & Requests), then shown in Edu Exchange (donations in the listings, requests
 * under Wanted Items). Cards and pages use the same methods as InstituteMaterial.
 */
class EduDonation extends Model
{
    public const MAX_PHOTOS = 5;

    public const MODES = [
        'donate' => 'Donation',
        'request' => 'Request',
    ];

    /** What it is: label, icon, image (assets/images/edu-exchange) */
    public const TYPES = [
        'book' => ['Books', 'fa-book', 'give-books'],
        'uniform' => ['Uniforms & Dresses', 'fa-shirt', 'give-uniforms'],
        'stationery' => ['Stationery', 'fa-pencil', 'give-stationery'],
        'equipment' => ['Equipment & Gadgets', 'fa-laptop', 'give-equipment'],
        'other' => ['Other Items', 'fa-box-open', 'give-others'],
    ];

    /** (the same keys as InstituteMaterial::CONDITIONS, so the Condition filter covers both) */
    public const CONDITIONS = [
        'new' => 'New',
        'like_new' => 'Like New',
        'good' => 'Good',
        'used' => 'Usable',
        'needs_repair' => 'Needs Minor Repair',
    ];

    public const DONATION_FOR = [
        'individual' => 'Individual Student / Family',
        'school' => 'School / College',
        'ngo' => 'NGO / Organisation',
        'open' => 'Open Donation',
    ];

    public const HANDOVER = [
        'pickup' => ['Pickup from Me', 'Recipient can collect', 'fa-person-walking'],
        'deliver' => ['I Can Deliver', 'Within my city', 'fa-box-open'],
        'courier' => ['Courier / Shipping', 'By arrangement', 'fa-truck-fast'],
    ];

    public const CONTACT = [
        'chat' => 'Platform Enquiry / Chat',
        'phone' => 'Show Phone Number',
    ];

    public const APPROVAL_PENDING = 'pending';

    public const APPROVAL_APPROVED = 'approved';

    public const APPROVAL_DECLINED = 'declined';

    protected $fillable = [
        'user_id',
        'mode',
        'item_type',
        'title',
        'description',
        'item_condition',
        'quantity',
        'photos',
        'donation_for',
        'handover',
        'state',
        'city',
        'pincode',
        'contact_preference',
        'phone',
        'approval_status',
        'status',
        'review_note',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'quantity' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(EduDonationEnquiry::class)->latest();
    }

    /** What visitors may see: approved by an admin and still open */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where($this->qualifyColumn('approval_status'), self::APPROVAL_APPROVED)
            ->where($this->qualifyColumn('status'), 'open');
    }

    public function scopeDonations(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('mode'), 'donate');
    }

    public function scopeRequests(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('mode'), 'request');
    }

    public function isRequest(): bool
    {
        return $this->mode === 'request';
    }

    /* The same as InstituteMaterial, for the Edu Exchange cards */

    public function isDonation(): bool
    {
        return ! $this->isRequest();
    }

    public function isAvailable(): bool
    {
        return $this->status === 'open';
    }

    public function isPubliclyVisible(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED && $this->status === 'open';
    }

    public function modeLabel(): string
    {
        return self::MODES[$this->mode] ?? 'Donation';
    }

    public function categoryLabel(): string
    {
        return self::TYPES[$this->item_type][0] ?? 'Item';
    }

    public function categoryIcon(): string
    {
        return self::TYPES[$this->item_type][1] ?? 'fa-box-open';
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->item_condition] ?? 'Good';
    }

    public function donationForLabel(): ?string
    {
        return self::DONATION_FOR[$this->donation_for] ?? null;
    }

    public function handoverLabel(): ?string
    {
        return self::HANDOVER[$this->handover][0] ?? null;
    }

    public function approvalLabel(): string
    {
        return match ($this->approval_status) {
            self::APPROVAL_APPROVED => 'Approved',
            self::APPROVAL_DECLINED => 'Declined',
            default => 'Waiting for approval',
        };
    }

    public function priceLabel(): ?string
    {
        return $this->isRequest() ? null : 'Free';
    }

    public function mrpLabel(): ?string
    {
        return null;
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
        return $this->quantity > 1 ? 'Qty '.$this->quantity : null;
    }

    public function locationLabel(): string
    {
        return collect([$this->city, $this->state])->filter()->implode(', ').($this->pincode ? ' - '.$this->pincode : '');
    }

    /** The phone to show visitors (only when the member chose "Show Phone Number") */
    public function publicPhone(): ?string
    {
        return $this->contact_preference === 'phone' && filled($this->phone) ? $this->phone : null;
    }

    /** Label => value pairs for the details table (blank ones left out) */
    public function detailRows(): array
    {
        return array_filter([
            'Category' => $this->categoryLabel(),
            ($this->isRequest() ? 'Acceptable condition' : 'Condition') => $this->conditionLabel(),
            'Quantity' => number_format((int) $this->quantity),
            ($this->isRequest() ? 'Requesting for' : 'Donation for') => $this->donationForLabel(),
            'Handover' => $this->handoverLabel(),
            'Location' => $this->locationLabel(),
        ], fn ($value) => filled($value));
    }

    public function publicUrl(): string
    {
        return route('edu-exchange.donations.show', $this);
    }
}
