<?php

namespace App\Services;

use App\Mail\ListingPaymentSubmittedMail;
use App\Mail\StudyMaterialSaleMail;
use App\Models\ListingPaymentSubmission;
use App\Models\Offer;
use App\Models\StudyMaterial;
use App\Models\StudyMaterialPurchase;
use App\Models\TeacherEarning;
use App\Models\User;
use App\Models\UserAd;
use App\Services\OfferPriceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class ListingPaymentReviewService
{
    public static function approve(ListingPaymentSubmission $submission, User $admin, ?string $adminNote = null): void
    {
        if (! $submission->isPending()) {
            throw new InvalidArgumentException('This payment submission has already been reviewed.');
        }

        $listing = $submission->resolveListing();
        if (! $listing) {
            throw new InvalidArgumentException('The linked listing could not be found.');
        }

        $earning = DB::transaction(fn (): ?TeacherEarning => self::activate($submission, $listing, $admin, $adminNote));

        PortalNotificationService::notifyUser(
            $submission->user,
            'Payment verified',
            $submission->listing_type === ListingPaymentSubmission::TYPE_STUDY_MATERIAL
                ? 'Your payment for the study material "'.$submission->listingDisplayName().'" has been verified. You can now read and download all of it.'
                : 'Your payment for the '.strtolower($submission->listingTypeLabel()).' "'.$submission->listingDisplayName().'" has been verified. It is now active.',
            self::ownerListingUrl($submission),
            'reviewed'
        );

        if ($listing instanceof StudyMaterial) {
            self::mailBuyer($submission, 'Your study material is ready', 'Your payment was verified. You can now read and download all of "'.$listing->title.'".', 'Open study material');
        }
        if ($earning) {
            TeacherPayoutService::notifySale($earning);
        }
    }

    /** Marks the payment verified and gives the user what they paid for; a teacher's sale is returned. */
    private static function activate(ListingPaymentSubmission $submission, UserAd|Offer|StudyMaterial $listing, User $admin, ?string $adminNote): ?TeacherEarning
    {
        // (two admins at the same time: only the first one's review counts)
        if (! ListingPaymentSubmission::query()->whereKey($submission->id)->lockForUpdate()->first()?->isPending()) {
            throw new InvalidArgumentException('This payment submission has already been reviewed.');
        }

        $submission->update([
            'status' => ListingPaymentSubmission::STATUS_APPROVED,
            'admin_note' => $adminNote,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ]);

        if ($listing instanceof UserAd) {
            $listing->update([
                'status' => 'approved',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $adminNote,
            ]);
        } elseif ($listing instanceof Offer) {
            $listing->update([
                'status' => 'active',
                'approval_status' => 'approved',
                'approval_reviewed_at' => now(),
                'approval_reviewed_by' => $admin->id,
            ]);
        } elseif ($listing instanceof StudyMaterial) {
            StudyMaterialPurchase::query()->updateOrCreate(
                [
                    'user_id' => $submission->user_id,
                    'study_material_id' => $listing->id,
                ],
                [
                    'listing_payment_submission_id' => $submission->id,
                    'granted_at' => now(),
                ]
            );

            return TeacherPayoutService::recordSale($submission, $listing);
        }

        return null;
    }

    public static function reject(ListingPaymentSubmission $submission, User $admin, ?string $adminNote = null): void
    {
        if (! $submission->isPending()) {
            throw new InvalidArgumentException('This payment submission has already been reviewed.');
        }

        $submission->update([
            'status' => ListingPaymentSubmission::STATUS_REJECTED,
            'admin_note' => $adminNote,
            'reviewed_at' => now(),
            'reviewed_by' => $admin->id,
        ]);

        PortalNotificationService::notifyUser(
            $submission->user,
            'Payment declined',
            $submission->listing_type === ListingPaymentSubmission::TYPE_STUDY_MATERIAL
                ? 'Your payment proof for the study material "'.$submission->listingDisplayName().'" could not be verified.'.($adminNote ? ' Reason: '.$adminNote : '').' You can submit it again from the material\'s page.'
                : 'Your payment proof for the '.strtolower($submission->listingTypeLabel()).' "'.$submission->listingDisplayName().'" could not be verified. Please review the note and submit again if needed.',
            self::ownerListingUrl($submission),
            'reviewed'
        );

        if ($submission->listing_type === ListingPaymentSubmission::TYPE_STUDY_MATERIAL) {
            self::mailBuyer(
                $submission,
                'Your payment could not be verified',
                'We could not verify your payment proof for "'.$submission->listingDisplayName().'". You can submit it again from the material\'s page.',
                'Submit again',
                $adminNote ? ['Reason' => $adminNote] : []
            );
        }
    }

    /** Tells the buyer their proof was received, and how long it takes. */
    public static function notifyBuyerOfSubmission(ListingPaymentSubmission $submission): void
    {
        $message = 'We received your payment proof for "'.$submission->listingDisplayName().'". It opens for you as soon as the admin verifies the payment.';

        PortalNotificationService::notifyUser($submission->user, 'Payment proof received', $message, self::ownerListingUrl($submission), 'engagement');
        self::mailBuyer($submission, 'We received your payment proof', $message, 'View study material');
    }

    /** @param  array<string, string>  $extra */
    private static function mailBuyer(ListingPaymentSubmission $submission, string $subject, string $message, string $button, array $extra = []): void
    {
        TeacherPayoutService::mail($submission->user?->email, new StudyMaterialSaleMail(
            $subject,
            $submission->user?->full_name ?: $submission->user?->name,
            $message,
            array_filter([
                'Study material' => $submission->listingDisplayName(),
                'Amount' => TeacherPayoutService::money($submission->amount),
                'Transaction reference' => $submission->transaction_reference,
            ]) + $extra,
            $button,
            self::ownerListingUrl($submission)
        ));
    }

    public static function notifyAdminsOfSubmission(ListingPaymentSubmission $submission): void
    {
        $userName = $submission->user?->full_name ?: ($submission->user?->name ?? 'A user');

        PortalNotificationService::notifyAdmins(
            'Payment proof submitted',
            $userName.' submitted payment proof for the '.$submission->listingTypeLabel().' "'.$submission->listingDisplayName().'".',
            route('admin.listing-payments.show', $submission),
            'approval'
        );

        $adminEmail = config('services.email.admin_email');
        if (! $adminEmail) {
            $adminEmail = User::query()->where('role', 'admin')->value('email');
        }

        if ($adminEmail) {
            // (the proof is saved and the admins notified: a mail server error must not fail the buyer's form)
            try {
                Mail::to($adminEmail)->send(new ListingPaymentSubmittedMail($submission->fresh(['user'])));
            } catch (\Throwable $exception) {
                Log::error('Failed to send listing payment mail', ['submission' => $submission->id, 'error' => $exception->getMessage()]);
            }
        }
    }

    public static function ownerListingUrl(ListingPaymentSubmission $submission): string
    {
        return match ($submission->listing_type) {
            ListingPaymentSubmission::TYPE_AD => route('ads.index'),
            ListingPaymentSubmission::TYPE_OFFER => route('offers.index'),
            ListingPaymentSubmission::TYPE_STUDY_MATERIAL => ($slug = StudyMaterial::query()->whereKey($submission->listing_id)->value('slug'))
                ? route('study-materials.show', $slug)
                : route('study-materials.purchases'),
            default => route('home'),
        };
    }

    /**
     * Compute the payable amount (incl. 5% GST) for a paid offer.
     */
    public static function offerAmount(Offer $offer): float
    {
        $appliedPrice = OfferPriceService::resolveAppliedPrice(
            (int) $offer->category_id,
            (int) ($offer->subcategory_id ?? 0)
        );

        if ($appliedPrice <= 0) {
            return 0.0;
        }

        $days = 1;
        if ($offer->valid_until) {
            $days = max(1, Carbon::today()->diffInDays(Carbon::parse($offer->valid_until)->startOfDay()) + 1);
        }

        $subtotal = $appliedPrice * $days;

        return round($subtotal * 1.05, 2);
    }
}
