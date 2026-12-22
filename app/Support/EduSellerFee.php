<?php

namespace App\Support;

use App\Models\EduDonation;
use App\Models\EduSellerPlan;
use App\Models\InstituteMaterial;
use App\Models\PremiumPaymentSubmission;
use App\Models\PremiumPrice;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Edu Exchange's seller membership: a member (or a book seller) picks one of the plans an admin set
 * up (EduSellerPlan: its price, how long it lasts, how many For Sale listings it covers), pays it by
 * UPI QR and uploads the payment screenshot; an admin verifies it under Premium Payments. While the
 * membership lasts and has listings left, they post For Sale with no charges, and their listings are
 * shown until the membership ends (no end: until they mark them Sold) instead of 30 days.
 *
 * The same flow, records and notifications as premium membership (PremiumPaymentSubmission, type
 * "edu_seller"; the plan is kept in its breakdown, the end date in membership_ends_at). The
 * "edu_seller" premium price's switch turns the membership on or off; its plans have the prices.
 * A payment from before the plans (no plan kept) is a membership with no end and no listing limit.
 */
final class EduSellerFee
{
    public const TYPE = PremiumPaymentSubmission::TYPE_EDU_SELLER;

    /** @var array<int, array<string, mixed>|null> (this request's memberships, by user id) */
    private static array $memberships = [];

    /** The membership's on/off switch (Admin > Edu Exchange > Selling Fee) */
    public static function price(): PremiumPrice
    {
        PremiumPrice::amountFor(self::TYPE); // (creates the row the first time)

        return PremiumPrice::query()->where('profile_type', self::TYPE)->firstOrFail();
    }

    /** Is the membership offered (switched on, with at least one plan)? */
    public static function isRequired(): bool
    {
        return self::price()->is_active && EduSellerPlan::query()->offered()->exists();
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, EduSellerPlan> */
    public static function plans()
    {
        return EduSellerPlan::query()->offered()->get();
    }

    /** May this member post items For Sale? (without paying for each listing, or when nothing is charged) */
    public static function hasAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return ! self::isRequired() || self::hasPaid($user);
    }

    /**
     * Can this member post For Sale with no charges now: a membership that has not ended and still has
     * listings left? (Unlike hasAccess(): free selling does not count.)
     */
    public static function hasPaid(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if (self::isAdmin($user)) {
            return true;
        }

        return (bool) (self::membership($user)['free'] ?? false);
    }

    /**
     * Until when a listing approved now is shown, for this owner: with a membership (even one whose
     * listings are used up), until it ends but at least the usual 30 days, or no limit (null) when it
     * has no end; without one, 30 days.
     */
    public static function listingShownUntil(?User $owner): ?Carbon
    {
        $usual = now()->addDays(EduDonation::SHOWN_FOR_DAYS);
        if ($owner && self::isAdmin($owner)) {
            return null;
        }
        $membership = $owner ? self::membership($owner) : null;
        if (! $membership) {
            return $usual;
        }

        return $membership['ends_at'] ? $membership['ends_at']->copy()->max($usual) : null;
    }

    /**
     * The member's current membership (verified, not ended), the one with listings left first.
     *
     * @return array{submission_id: int, plan: string, ends_at: ?Carbon, limit: ?int, used: ?int, left: ?int, free: bool, validity: string, listings: string}|null
     */
    public static function membership(User $user): ?array
    {
        if (array_key_exists($user->id, self::$memberships)) {
            return self::$memberships[$user->id];
        }

        $found = null;
        $payments = PremiumPaymentSubmission::query()
            ->where('user_id', $user->id)
            ->where('profile_type', self::TYPE)
            ->where('status', PremiumPaymentSubmission::STATUS_APPROVED)
            ->where(fn ($query) => $query->whereNull('membership_ends_at')->orWhere('membership_ends_at', '>', now()))
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->get();

        foreach ($payments as $payment) {
            $plan = is_array($payment->breakdown['plan'] ?? null) ? $payment->breakdown['plan'] : [];
            $limit = ! empty($plan['listing_limit']) ? (int) $plan['listing_limit'] : null;
            $used = $limit ? self::listingsPosted($user, $payment->reviewed_at ?? $payment->updated_at, $payment->membership_ends_at) : null;
            $info = [
                'submission_id' => $payment->id,
                'plan' => (string) ($plan['name'] ?? 'Seller Membership'),
                'ends_at' => $payment->membership_ends_at,
                'limit' => $limit,
                'used' => $used,
                'left' => $limit ? max(0, $limit - $used) : null,
                'free' => ! $limit || $used < $limit,
                'validity' => $payment->membership_ends_at ? 'until '.$payment->membership_ends_at->format('j M Y') : 'no end date',
                'listings' => $limit ? max(0, $limit - $used).' of '.$limit.' For Sale listings left' : 'unlimited For Sale listings',
            ];
            if ($info['free']) {
                $found = $info;
                break;
            }
            $found ??= $info;
        }

        return self::$memberships[$user->id] = $found;
    }

    /** (after a payment is verified, or a listing is posted: work the membership out again) */
    public static function forget(?int $userId = null): void
    {
        if ($userId === null) {
            self::$memberships = [];
        } else {
            unset(self::$memberships[$userId]);
        }
    }

    /** For Sale listings (members' and the shop's, not declined) posted or reposted from $from (until $until) */
    public static function listingsPosted(User $user, $from, $until = null): int
    {
        // (a listing reposted in the period counts too, once: a repost is posting it again)
        $inPeriod = fn ($query, string $column) => $query->where($column, '>=', $from)->when($until, fn ($query) => $query->where($column, '<=', $until));
        $members = EduDonation::query()
            ->where('user_id', $user->id)
            ->where('mode', 'sale')
            ->where('approval_status', '!=', EduDonation::APPROVAL_DECLINED)
            ->where(fn ($query) => $query->where(fn ($query) => $inPeriod($query, 'created_at'))->orWhere(fn ($query) => $inPeriod($query, 'reposted_at')))
            ->count();

        $shop = InstituteMaterial::query()
            ->whereHas('institute', fn ($query) => $query->where('user_id', $user->id))
            ->where('listing_type', 'sell')
            ->where('approval_status', '!=', InstituteMaterial::APPROVAL_DECLINED)
            ->where('created_at', '>=', $from)
            ->when($until, fn ($query) => $query->where('created_at', '<=', $until))
            ->count();

        return $members + $shop;
    }

    public static function pendingFor(User $user): ?PremiumPaymentSubmission
    {
        return PremiumPaymentSubmission::query()
            ->where('user_id', $user->id)
            ->where('profile_type', self::TYPE)
            ->where('status', PremiumPaymentSubmission::STATUS_PENDING)
            ->latest('id')
            ->first();
    }

    /**
     * For the Post a Listing page's payment popup.
     *
     * "mode": guest, paid (posts For Sale without paying: the membership, or no fee charged), pending
     * (the membership payment waits for the admin), can_submit. "post": the per-listing fee, the other
     * way to post For Sale without the membership; "membership": the membership is offered, "plans"
     * its plans ("amount" / "formatted": the cheapest, "from": "from ₹99" with more than one plan);
     * "current": the member's membership, if any.
     *
     * @return array<string, mixed>
     */
    public static function state(?User $user): array
    {
        $plans = self::plans()->map(fn (EduSellerPlan $plan) => $plan->toOffer())->values()->all();
        $amount = $plans === [] ? 0.0 : (float) min(array_column($plans, 'amount'));
        $formatted = PremiumPrice::formatAmount($amount);
        // ("member": posts For Sale with no charges now, so their listings have no 30-day limit)
        $base = [
            'amount' => $amount,
            'formatted' => $formatted,
            'from' => count($plans) > 1 ? 'from '.$formatted : $formatted,
            'plans' => $plans,
            'member' => self::hasPaid($user),
            'current' => $user && ! self::isAdmin($user) ? self::membership($user) : null,
            'membership' => self::isRequired(),
            'post' => EduListingFee::state(),
        ];

        if (! $user) {
            return ['mode' => 'guest'] + $base;
        }
        if (EduListingFee::sellsFree($user)) {
            return ['mode' => 'paid'] + $base;
        }
        if (! self::isRequired()) {
            // (only the per-listing fee is charged)
            return ['mode' => 'can_submit', 'last_rejected_note' => null] + $base;
        }
        if ($pending = self::pendingFor($user)) {
            return ['mode' => 'pending', 'submitted_at' => $pending->submitted_at] + $base;
        }

        $rejected = PremiumPaymentSubmission::query()
            ->where('user_id', $user->id)
            ->where('profile_type', self::TYPE)
            ->where('status', PremiumPaymentSubmission::STATUS_REJECTED)
            ->latest('id')
            ->first();

        return ['mode' => 'can_submit', 'last_rejected_note' => $rejected?->admin_note] + $base;
    }

    /** The end date of a membership verified now, for its plan (null: no end) */
    public static function endsAtFor(PremiumPaymentSubmission $payment): ?Carbon
    {
        $days = (int) ($payment->breakdown['plan']['duration_days'] ?? 0);

        return $days > 0 ? now()->addDays($days)->endOfDay() : null;
    }

    private static function isAdmin(User $user): bool
    {
        return method_exists($user, 'isAdmin') && $user->isAdmin();
    }
}
