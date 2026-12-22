<?php

namespace App\Support;

use App\Models\EduDonation;
use App\Models\PremiumPaymentSubmission;
use App\Services\EduExchangeNotifier;

/**
 * Edu Exchange's notices about time running out, each in the portal and by email, sent once
 * (php artisan edu-exchange:expiry-notices, every hour by the scheduler):
 * - a listing about to expire (REMIND_DAYS before), and one that has expired (with Repost)
 * - a seller membership about to end, and one that has ended
 * Notices for things that ended long ago (more than LATE_DAYS) are not sent, e.g. on the first run.
 */
final class EduExchangeExpiryNotices
{
    public const REMIND_DAYS = 3;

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

    private static function expiringListings(): int
    {
        $count = 0;
        self::listings()
            ->whereNull('expiry_reminded_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(self::REMIND_DAYS))
            ->chunkById(100, function ($listings) use (&$count) {
                foreach ($listings as $listing) {
                    $when = $listing->expires_at->format('j M Y, g:i A');
                    EduExchangeNotifier::user(
                        $listing->user,
                        'Your listing expires soon',
                        'Your '.$listing->kindNoun().' "'.$listing->title.'" will stop showing in Edu Exchange on '.$when.'. '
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
            ->where('membership_ends_at', '<=', now()->addDays(self::REMIND_DAYS))
            ->chunkById(100, function ($payments) use (&$count) {
                foreach ($payments as $payment) {
                    $plan = $payment->sellerPlan()['name'] ?? 'Seller Membership';
                    EduExchangeNotifier::user(
                        $payment->user,
                        'Your seller membership ends soon',
                        'Your Edu Exchange seller membership ('.$plan.') ends on '.$payment->membership_ends_at->format('j M Y').'. '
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
