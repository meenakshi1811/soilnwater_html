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
     * @return array{mode: string, amount: float, formatted: string, submitted_at?: mixed, last_rejected_note?: ?string}
     */
    public static function state(?User $user): array
    {
        $amount = (float) self::price()->amount;
        $base = ['amount' => $amount, 'formatted' => PremiumPrice::formatAmount($amount)];

        if (! $user) {
            return ['mode' => 'guest'] + $base;
        }
        if (self::hasAccess($user)) {
            return ['mode' => 'paid'] + $base;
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
