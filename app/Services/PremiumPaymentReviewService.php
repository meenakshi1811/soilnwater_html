<?php

namespace App\Services;

use App\Mail\PremiumPaymentSubmittedMail;
use App\Models\Consultant;
use App\Models\PremiumPaymentSubmission;
use App\Models\ServiceProvider;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class PremiumPaymentReviewService
{
    public static function approve(PremiumPaymentSubmission $submission, User $admin, ?string $adminNote = null): void
    {
        if (! $submission->isPending()) {
            throw new InvalidArgumentException('This payment submission has already been reviewed.');
        }

        $profile = $submission->resolveProfile();
        if (! $profile) {
            throw new InvalidArgumentException('The linked profile could not be found.');
        }

        $submission->update([
            'status' => PremiumPaymentSubmission::STATUS_APPROVED,
            'admin_note' => $adminNote,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
            // (the seller membership starts now and lasts as long as its plan says)
            ...($submission->isEduSellerFee() ? ['membership_ends_at' => \App\Support\EduSellerFee::endsAtFor($submission)] : []),
        ]);

        // The payment for one For Sale listing: the listing still waits for its own approval
        if ($submission->isEduListingFee()) {
            \App\Support\EduListingFee::afterPaymentReview($submission, true, $adminNote);

            return;
        }

        // (Edu Exchange's selling fee: the approved payment itself is what lets them sell)
        if (! $submission->isEduSellerFee()) {
            $profile->update(['is_premium' => true]);
        } else {
            // The seller membership: the member's listings are no longer limited to 30 days, but
            // shown until the membership ends (no end: until they mark them Sold)
            $endsAt = $submission->membership_ends_at;
            \App\Models\EduDonation::query()
                ->where('user_id', $submission->user_id)
                ->whereNotNull('expires_at')
                ->when($endsAt, fn ($query) => $query->where('expires_at', '<', $endsAt))
                ->update(['expires_at' => $endsAt]);
            \App\Support\EduSellerFee::forget($submission->user_id);
            \App\Http\Controllers\Frontend\EduDonationController::forgetStats();
        }

        $plan = $submission->sellerPlan();
        // (the seller membership: by email too)
        if ($submission->isEduSellerFee()) {
            EduExchangeNotifier::user(
                $submission->user,
                'Seller membership verified',
                'Your Edu Exchange seller membership'.($plan ? ' ('.$plan['name'].')' : '').' payment has been verified. You can now post items For Sale with no charges'
                    .($submission->membership_ends_at ? ' until '.$submission->membership_ends_at->format('j M Y') : '')
                    .(! empty($plan['listing_limit']) ? ', up to '.\App\Models\EduSellerPlan::listingsLabel((int) $plan['listing_limit']) : '').'.',
                route('user.edu-donations.index'),
                'reviewed',
                'My Edu Listings',
                array_filter([
                    'Plan' => $submission->sellerPlanLabel(),
                    'Amount' => \App\Models\PremiumPrice::formatAmount($submission->expected_amount),
                    'Valid until' => $submission->membership_ends_at ? $submission->membership_ends_at->format('j M Y') : 'No end date',
                ])
            );

            return;
        }

        PortalNotificationService::notifyUser(
            $submission->user,
            $submission->isEduSellerFee() ? 'Edu Exchange seller membership verified' : 'Premium activated',
            $submission->isEduSellerFee()
                ? 'Your Edu Exchange seller membership'.($plan ? ' ('.$plan['name'].')' : '').' payment has been verified. You can now post items For Sale with no charges'
                    .($submission->membership_ends_at ? ' until '.$submission->membership_ends_at->format('j M Y') : '')
                    .(! empty($plan['listing_limit']) ? ', up to '.\App\Models\EduSellerPlan::listingsLabel((int) $plan['listing_limit']) : '').'.'
                : 'Your premium payment has been verified. Your '.$submission->profileTypeLabel().' profile is now premium.',
            self::ownerDashboardUrl($submission),
            'reviewed'
        );
    }

    public static function reject(PremiumPaymentSubmission $submission, User $admin, ?string $adminNote = null): void
    {
        if (! $submission->isPending()) {
            throw new InvalidArgumentException('This payment submission has already been reviewed.');
        }

        $submission->update([
            'status' => PremiumPaymentSubmission::STATUS_REJECTED,
            'admin_note' => $adminNote,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ]);

        // The payment for one For Sale listing: the listing is declined with it
        if ($submission->isEduListingFee()) {
            \App\Support\EduListingFee::afterPaymentReview($submission, false, $adminNote);

            return;
        }

        if ($submission->isEduSellerFee()) {
            EduExchangeNotifier::user(
                $submission->user,
                'Seller membership payment declined',
                'Your Edu Exchange seller membership payment proof could not be verified.'.($adminNote ? ' Note: '.$adminNote : '').' Please check it and submit the payment again if needed.',
                route('user.edu-donations.index'),
                'reviewed',
                'My Edu Listings',
                array_filter(['Plan' => $submission->sellerPlanLabel(), 'Note' => $adminNote])
            );

            return;
        }

        PortalNotificationService::notifyUser(
            $submission->user,
            $submission->isEduSellerFee() ? 'Edu Exchange selling fee declined' : 'Premium payment declined',
            ($submission->isEduSellerFee()
                ? 'Your Edu Exchange selling fee payment proof could not be verified.'
                : 'Your premium payment proof could not be verified.').' Please review the note and submit again if needed.',
            $submission->isEduSellerFee()
                ? route('edu-exchange.post', ['type' => 'sale'])
                : route('frontend.premium.show', $submission->profile_type),
            'reviewed'
        );
    }

    public static function notifyAdminsOfSubmission(PremiumPaymentSubmission $submission): void
    {
        $profileName = $submission->profileDisplayName();

        PortalNotificationService::notifyAdmins(
            $submission->isEduSellerFee() ? 'Edu Exchange selling fee proof submitted' : 'Premium payment proof submitted',
            ($submission->user?->full_name ?: ($submission->user?->name ?? 'A user'))
                .' submitted payment proof for '.$submission->profileTypeLabel().' "'.$profileName.'".',
            route('admin.premium-payments.show', $submission),
            'approval'
        );

        $adminEmail = config('services.email.admin_email');
        if (! $adminEmail) {
            $adminEmail = User::query()->where('role', 'admin')->value('email');
        }

        if ($adminEmail) {
            Mail::to($adminEmail)->send(new PremiumPaymentSubmittedMail($submission->fresh(['user'])));
        }
    }

    public static function ownerDashboardUrl(PremiumPaymentSubmission $submission): string
    {
        return match ($submission->profile_type) {
            'vendor' => route('vendor.dashboard'),
            'consultant' => route('consultant.dashboard'),
            'service' => route('service_provider.dashboard'),
            \App\Models\PremiumPaymentSubmission::TYPE_EDU_SELLER => route('edu-exchange.post', ['type' => 'sale']),
            \App\Models\PremiumPaymentSubmission::TYPE_EDU_SELL_POST, \App\Models\PremiumPaymentSubmission::TYPE_EDU_SHOP_POST => ($listing = $submission->resolveProfile()) instanceof \App\Models\EduDonation || $listing instanceof \App\Models\InstituteMaterial
                ? \App\Support\EduListingFee::ownerUrl($listing)
                : route('edu-exchange.index'),
            default => route('frontend.premium.show', $submission->profile_type),
        };
    }

    /**
     * @return array{profile: Vendor|Consultant|ServiceProvider, profile_type: string}|null
     */
    public static function resolveProfileForUser(User $user, string $type): ?array
    {
        return match ($type) {
            'vendor' => $user->isVendor() && $user->vendor
                ? ['profile' => $user->vendor, 'profile_type' => 'vendor']
                : null,
            'consultant' => $user->isConsultant() && $user->consultant
                ? ['profile' => $user->consultant, 'profile_type' => 'consultant']
                : null,
            'service' => $user->isServiceProvider() && $user->serviceProvider
                ? ['profile' => $user->serviceProvider, 'profile_type' => 'service']
                : null,
            default => null,
        };
    }
}
