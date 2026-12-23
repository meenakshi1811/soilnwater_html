<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PremiumPaymentSubmission extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /** Edu Exchange's selling fee: profile_id is the member's user id */
    public const TYPE_EDU_SELLER = 'edu_seller';

    /** Edu Exchange's per-listing fee for a member's For Sale listing: profile_id is the edu_donations id */
    public const TYPE_EDU_SELL_POST = 'edu_sell_post';

    /** The per-listing fee for a book seller's For Sale shop item: profile_id is the institute_materials id */
    public const TYPE_EDU_SHOP_POST = 'edu_shop_post';

    public const LISTING_FEE_TYPES = [self::TYPE_EDU_SELL_POST, self::TYPE_EDU_SHOP_POST];

    protected $fillable = [
        'user_id',
        'profile_type',
        'profile_id',
        'edu_seller_plan_id',
        'expected_amount',
        'breakdown',
        'screenshot_path',
        'transaction_reference',
        'user_note',
        'status',
        'admin_note',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'membership_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            // (an Edu Exchange listing's payment: what it is made of, EduListingFee::quote())
            'breakdown' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            // (the seller membership: when it ends, once verified; null: no end)
            'membership_ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** The seller membership's plan, as it was when this payment was made (EduSellerPlan::snapshot()) */
    public function sellerPlan(): ?array
    {
        $plan = $this->isEduSellerFee() ? ($this->breakdown['plan'] ?? null) : null;

        return is_array($plan) ? $plan : null;
    }

    /** e.g. "Yearly · 1 year · 20 For Sale listings" (a payment from before the plans: no end, no limit) */
    public function sellerPlanLabel(): string
    {
        $plan = $this->sellerPlan() ?? ['name' => 'Seller Membership', 'duration_days' => null, 'listing_limit' => null];

        return $plan['name'].' · '.EduSellerPlan::validityLabel($plan['duration_days'] ?? null).' · '.EduSellerPlan::listingsLabel($plan['listing_limit'] ?? null);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isEduSellerFee(): bool
    {
        return $this->profile_type === self::TYPE_EDU_SELLER;
    }

    /** A payment for one For Sale listing (reviewed together with the listing) */
    public function isEduListingFee(): bool
    {
        return in_array($this->profile_type, self::LISTING_FEE_TYPES, true);
    }

    public function profileTypeLabel(): string
    {
        return match ($this->profile_type) {
            'vendor' => 'Vendor',
            'consultant' => 'Consultant',
            'service' => 'Service Provider',
            self::TYPE_EDU_SELLER => 'Edu Exchange Seller',
            self::TYPE_EDU_SELL_POST => 'Edu Exchange Sale Listing',
            self::TYPE_EDU_SHOP_POST => 'Book Seller Sale Item',
            default => ucfirst($this->profile_type),
        };
    }

    /** (resolveProfile(), looked up once) */
    private bool $profileResolved = false;

    private Vendor|Consultant|ServiceProvider|User|EduDonation|InstituteMaterial|null $resolvedProfile = null;

    public function resolveProfile(): Vendor|Consultant|ServiceProvider|User|EduDonation|InstituteMaterial|null
    {
        if (! $this->profileResolved) {
            $this->resolvedProfile = $this->findProfile();
            $this->profileResolved = true;
        }

        return $this->resolvedProfile;
    }

    private function findProfile(): Vendor|Consultant|ServiceProvider|User|EduDonation|InstituteMaterial|null
    {
        return match ($this->profile_type) {
            'vendor' => Vendor::query()->find($this->profile_id),
            'consultant' => Consultant::query()->find($this->profile_id),
            'service' => ServiceProvider::query()->find($this->profile_id),
            self::TYPE_EDU_SELLER => User::query()->find($this->profile_id),
            self::TYPE_EDU_SELL_POST => EduDonation::query()->find($this->profile_id),
            self::TYPE_EDU_SHOP_POST => InstituteMaterial::query()->with('institute')->find($this->profile_id),
            default => null,
        };
    }

    public function profileDisplayName(): string
    {
        $profile = $this->resolveProfile();

        if (! $profile) {
            return 'Unknown profile';
        }

        if ($profile instanceof EduDonation) {
            return '"'.$profile->title.'" (Edu Exchange listing #'.$profile->id.')';
        }

        if ($profile instanceof InstituteMaterial) {
            return '"'.$profile->title.'" ('.($profile->institute?->displayName() ?: 'Book seller').' shop item)';
        }

        if ($profile instanceof User) {
            return ($profile->full_name ?: $profile->name).' (Edu Exchange member)';
        }

        if (method_exists($profile, 'publicDisplayName')) {
            return $profile->publicDisplayName();
        }

        return $profile->display_name ?? $profile->company_name ?? 'Unknown profile';
    }

    /**
     * Until when what this payment bought lasts, for the admin's Payments list and page:
     * - Premium (vendor, consultant, service provider): no end date
     * - Edu Exchange seller membership: its end (membership_ends_at), set when it is verified
     * - a For Sale listing's payment: until the listing stops showing (its expires_at); once the
     *   listing is reposted with a new payment, that payment covers it from then on
     * - a book seller's shop item: no end date (shown while the item is listed)
     * state: pending | declined | active | expired | no_end | replaced | waiting | closed | gone
     *
     * @return array{state: string, label: string, date: ?CarbonInterface, note: ?string}
     */
    public function validity(): array
    {
        $out = fn (string $state, string $label, ?CarbonInterface $date = null, ?string $note = null): array => compact('state', 'label', 'date', 'note');
        $dated = fn (?CarbonInterface $date, ?string $note = null): array => $date
            ? ($date->isPast() ? $out('expired', 'Expired', $date, $note) : $out('active', 'Active', $date, $note))
            : $out('no_end', 'No end date', null, $note);

        if ($this->status === self::STATUS_REJECTED) {
            return $out('declined', 'Not applicable (declined)');
        }

        if ($this->isEduSellerFee()) {
            if ($this->isPending()) {
                $days = $this->sellerPlan()['duration_days'] ?? null;

                return $out('pending', $days ? 'Starts once verified ('.EduSellerPlan::validityLabel((int) $days).')' : 'Starts once verified (no end date)');
            }

            return $dated($this->membership_ends_at);
        }

        if ($this->isEduListingFee()) {
            $listing = $this->resolveProfile();
            if (! $listing) {
                return $out('gone', 'Listing deleted');
            }
            if ($listing instanceof InstituteMaterial) {
                return $this->isPending()
                    ? $out('pending', 'Starts once verified (no end date)')
                    : $out('no_end', 'No end date', null, 'Shown while the item is listed');
            }
            if ($this->isPending()) {
                return $out('pending', 'Set when the listing is approved');
            }
            $newer = self::query()
                ->where('profile_type', $this->profile_type)
                ->where('profile_id', $this->profile_id)
                ->where('status', self::STATUS_APPROVED)
                ->where('id', '>', $this->id)
                ->value('id');
            if ($newer) {
                return $out('replaced', 'Ended (reposted)', null, 'Reposted with payment #'.$newer);
            }
            if ($listing->approval_status === EduDonation::APPROVAL_PENDING) {
                return $out('waiting', 'Listing awaiting approval');
            }
            if ($listing->approval_status === EduDonation::APPROVAL_DECLINED) {
                return $out('declined', 'Listing declined');
            }
            if ($listing->status === 'closed') {
                return $out('closed', 'Listing completed', $listing->expires_at, 'Marked as Sold / completed');
            }

            return $dated($listing->expires_at, 'When the listing stops showing');
        }

        // Premium profiles: no end date
        return $this->isPending() ? $out('pending', 'Starts once verified (no end date)') : $out('no_end', 'No end date');
    }

    /** The validity as a badge and date, for the admin's Payments list and page */
    public function validityHtml(bool $withNote = false): string
    {
        $validity = $this->validity();
        $badge = match ($validity['state']) {
            'active' => 'success',
            'expired', 'replaced' => 'danger',
            'no_end' => 'info',
            'pending', 'waiting' => 'warning',
            default => 'secondary',
        };
        $date = $validity['date'];
        $when = $date ? $date->copy()->timezone(config('app.timezone'))->format('d M Y') : null;
        $ago = match (true) {
            ! $date => null,
            $validity['state'] === 'expired' => 'ended '.$date->diffForHumans(),
            $validity['state'] === 'active' => $date->diffForHumans(['syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1]).' left',
            default => null,
        };

        return '<div class="small">'
            .($when ? '<div class="fw-semibold">'.e($when).'</div>' : '')
            .'<span class="badge text-bg-'.$badge.'">'.e($validity['label']).'</span>'
            .($ago ? '<div class="text-muted">'.e($ago).'</div>' : '')
            .($withNote && $validity['note'] ? '<div class="text-muted">'.e($validity['note']).'</div>' : '')
            .'</div>';
    }

    public function screenshotUrl(): string
    {
        return asset($this->screenshot_path);
    }
}
