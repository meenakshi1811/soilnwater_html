<?php

namespace App\Support;

use App\Models\PremiumPaymentSubmission;
use App\Models\PremiumPrice;
use App\Models\User;

/**
 * Edu Exchange's selling fee: a member pays it once (UPI QR, then uploads the payment screenshot),
 * an admin verifies it under Premium Payments, and from then on they can post items For Sale. The
 * same flow, records and notifications as premium membership (PremiumPaymentSubmission, type
 * "edu_seller"). The amount is set under Admin > Premium Prices; marked inactive there, selling is free.
 */
final class EduSellerFee
{
    public const TYPE = PremiumPaymentSubmission::TYPE_EDU_SELLER;

    public static function price(): PremiumPrice
    {
        PremiumPrice::amountFor(self::TYPE); // (creates the row the first time)

        return PremiumPrice::query()->where('profile_type', self::TYPE)->firstOrFail();
    }

    public static function isRequired(): bool
    {
        $price = self::price();

        return $price->is_active && (float) $price->amount > 0;
    }

    /** May this member post items For Sale? */
    public static function hasAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ((method_exists($user, 'isAdmin') && $user->isAdmin()) || ! self::isRequired()) {
            return true;
        }

        return PremiumPaymentSubmission::query()
            ->where('user_id', $user->id)
            ->where('profile_type', self::TYPE)
            ->where('status', PremiumPaymentSubmission::STATUS_APPROVED)
            ->exists();
    }

    /**
     * Has this member taken the seller membership (paid the selling fee, verified by an admin)? Their
     * listings are not limited to 30 days. (Unlike hasAccess(): free selling does not count.)
     */
    public static function hasPaid(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        return PremiumPaymentSubmission::query()
            ->where('user_id', $user->id)
            ->where('profile_type', self::TYPE)
            ->where('status', PremiumPaymentSubmission::STATUS_APPROVED)
            ->exists();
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
     * way to post For Sale without the membership; "membership": the one-time membership is offered.
     *
     * @return array{mode: string, amount: float, formatted: string, member: bool, membership: bool, post: array{required: bool, amount: float, formatted: string}, submitted_at?: mixed, last_rejected_note?: ?string}
     */
    public static function state(?User $user): array
    {
        $amount = (float) self::price()->amount;
        // ("member": took the seller membership, so their listings have no 30-day limit)
        $base = [
            'amount' => $amount,
            'formatted' => PremiumPrice::formatAmount($amount),
            'member' => self::hasPaid($user),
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
}
