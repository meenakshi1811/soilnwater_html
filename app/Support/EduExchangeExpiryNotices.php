<?php

namespace App\Support;

use App\Models\EduDonation;
use App\Models\PremiumPaymentSubmission;
use App\Services\EduExchangeNotifier;
use Carbon\CarbonInterface;

/**
 * Edu Exchange's notices about time running out, each in the portal and by email, sent once
 * (php artisan edu-exchange:expiry-notices, every hour by the scheduler):
 * - a listing about to expire, and one that has expired (with Repost)
 * - a seller membership about to end, and one that has ended
 * How early the "ends soon" reminder goes depends on how long it lasts (remindDaysFor()): a yearly
 * plan a month before, a monthly plan or a 30-day listing a week before, and so on.
 * Notices for things that ended long ago (more than LATE_DAYS) are not sent, e.g. on the first run.
 */
final class EduExchangeExpiryNotices
{
    /**
     * How many days before the end the reminder goes, by how long it lasts (in days): the first
     * row it reaches, e.g. a yearly plan (365) 30 days before, a monthly one (30) 7 days before
     */
    public const REMIND_BEFORE = [
        365 => 30, // yearly or longer: 1 month before
        180 => 15, // half-yearly: 15 days before
        90 => 10,  // quarterly: 10 days before
        28 => 7,   // monthly (and a 30-day listing): 1 week before
        14 => 3,   // 2 weeks or more: 3 days before
        0 => 1,    // shorter: 1 day before
    ];

    public const LATE_DAYS = 7;

    /** @return array{expiring: int, expired: int, membership_ending: int, membership_ended: int} */
    public static function run(): array
    {
        return [
            'expiring' => self::expiringListings(),
            'expired' => self::expiredListings(),
            'membership_ending' => self::endingMemberships(),
            'membership_ended' => self::endedMemberships(),
        ];
    }

    private static function listings()
    {
        return EduDonation::query()
            ->with('user')
            ->where('approval_status', EduDonation::APPROVAL_APPROVED)
            ->where('status', '!=', 'closed')
            ->whereNotNull('expires_at');
    }

    /** How many days before the end to send the reminder, for something that lasts $periodDays */
    public static function remindDaysFor(?float $periodDays): int
    {
        foreach (self::REMIND_BEFORE as $atLeast => $before) {
            if (($periodDays ?? 0) >= $atLeast) {
                return $before;
            }
        }

        return 1;
    }

    /** Is it time for the "ends soon" reminder? (the period ran from $from to $endsAt) */
    private static function dueForReminder(CarbonInterface $endsAt, ?CarbonInterface $from, ?float $periodDays = null): bool
    {
        $periodDays ??= $from ? $from->diffInDays($endsAt, true) : null;

        return $endsAt->copy()->subDays(self::remindDaysFor($periodDays))->lessThanOrEqualTo(now());
    }

    /** e.g. "in 7 days", "tomorrow", "today" */
    private static function inDays(CarbonInterface $endsAt): string
    {
        $days = (int) ceil(now()->diffInHours($endsAt, true) / 24);

        return match (true) {
            $days <= 0 => 'today',
            $days === 1 => 'tomorrow',
            default => 'in '.$days.' days',
        };
    }

    private static function expiringListings(): int
    {
        $count = 0;
        self::listings()
            ->whereNull('expiry_reminded_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(max(self::REMIND_BEFORE)))
            ->chunkById(100, function ($listings) use (&$count) {
                foreach ($listings as $listing) {
                    // (shown since it was approved or last reposted)
                    $from = collect([$listing->reviewed_at, $listing->reposted_at])->filter()->max();
                    if (! self::dueForReminder($listing->expires_at, $from, $from ? null : 30)) {
                        continue;
                    }
                    $when = $listing->expires_at->format('j M Y, g:i A');
                    EduExchangeNotifier::user(
                        $listing->user,
                        'Your listing expires soon',
                        'Your '.$listing->kindNoun().' "'.$listing->title.'" will stop showing in Edu Exchange '.self::inDays($listing->expires_at).', on '.$when.'. '
                            .'After that you can repost it from My Listings'.self::costNote($listing).'.',
                        route('user.edu-donations.index'),
                        'reminder',
                        'My Listings',
                        ['Listing' => $listing->title, 'Expires on' => $when]
                    );
                    $listing->forceFill(['expiry_reminded_at' => now()])->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }

    private static function expiredListings(): int
    {
        $count = 0;
        self::listings()
            ->whereNull('expired_notified_at')
            ->where('expires_at', '<=', now())
            ->where('expires_at', '>=', now()->subDays(self::LATE_DAYS))
            ->chunkById(100, function ($listings) use (&$count) {
                foreach ($listings as $listing) {
                    EduExchangeNotifier::user(
                        $listing->user,
                        'Your listing has expired',
                        'Your '.$listing->kindNoun().' "'.$listing->title.'" is no longer shown in Edu Exchange. '
                            .'Repost it from My Listings to show it again'.self::costNote($listing).'.',
                        route('user.edu-donations.index'),
                        'reminder',
                        'Repost from My Listings',
                        ['Listing' => $listing->title, 'Expired on' => $listing->expires_at->format('j M Y')]
                    );
                    $listing->forceFill(['expired_notified_at' => now()])->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }

    /** (a For Sale repost costs the same as posting it, without the seller membership) */
    private static function costNote(EduDonation $listing): string
    {
        if ($listing->mode !== 'sale' || EduListingFee::sellsFree($listing->user)) {
            return '';
        }
        $quote = EduListingFee::payPerPost() ? EduListingFee::quote($listing->user, $listing->price, $listing->original_price, $listing->item_condition) : null;

        return $quote && $quote['total'] > 0
            ? ' (reposting costs '.$quote['formatted'].', the same as posting it, or free with a seller membership plan)'
            : ' (For Sale reposts need a seller membership plan)';
    }

    private static function memberships()
    {
        return PremiumPaymentSubmission::query()
            ->with('user')
            ->where('profile_type', EduSellerFee::TYPE)
            ->where('status', PremiumPaymentSubmission::STATUS_APPROVED)
            ->whereNotNull('membership_ends_at');
    }

    private static function endingMemberships(): int
    {
        $count = 0;
        self::memberships()
            ->whereNull('membership_reminded_at')
            ->where('membership_ends_at', '>', now())
            ->where('membership_ends_at', '<=', now()->addDays(max(self::REMIND_BEFORE)))
            ->chunkById(100, function ($payments) use (&$count) {
                foreach ($payments as $payment) {
                    // (how long the plan lasts; or from when it was verified)
                    $days = $payment->sellerPlan()['duration_days'] ?? null;
                    if (! self::dueForReminder($payment->membership_ends_at, $payment->reviewed_at, $days ? (float) $days : null)) {
                        continue;
                    }
                    $plan = $payment->sellerPlan()['name'] ?? 'Seller Membership';
                    EduExchangeNotifier::user(
                        $payment->user,
                        'Your seller membership ends soon',
                        'Your Edu Exchange seller membership ('.$plan.') ends '.self::inDays($payment->membership_ends_at).', on '.$payment->membership_ends_at->format('j M Y').'. '
                            .'After that, For Sale listings are charged again: take a plan again to keep posting with no charges.',
                        route('user.edu-donations.index'),
                        'reminder',
                        'See membership plans',
                        ['Plan' => $payment->sellerPlanLabel(), 'Ends on' => $payment->membership_ends_at->format('j M Y')]
                    );
                    $payment->forceFill(['membership_reminded_at' => now()])->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }

    private static function endedMemberships(): int
    {
        $count = 0;
        self::memberships()
            ->whereNull('membership_ended_notified_at')
            ->where('membership_ends_at', '<=', now())
            ->where('membership_ends_at', '>=', now()->subDays(self::LATE_DAYS))
            ->chunkById(100, function ($payments) use (&$count) {
                foreach ($payments as $payment) {
                    $plan = $payment->sellerPlan()['name'] ?? 'Seller Membership';
                    EduExchangeNotifier::user(
                        $payment->user,
                        'Your seller membership has ended',
                        'Your Edu Exchange seller membership ('.$plan.') ended on '.$payment->membership_ends_at->format('j M Y').'. '
                            .'Take a plan again to keep posting For Sale with no charges.',
                        route('user.edu-donations.index'),
                        'reminder',
                        'See membership plans',
                        ['Plan' => $payment->sellerPlanLabel(), 'Ended on' => $payment->membership_ends_at->format('j M Y')]
                    );
                    $payment->forceFill(['membership_ended_notified_at' => now()])->saveQuietly();
                    $count++;
                }
            });

        return $count;
    }
}
