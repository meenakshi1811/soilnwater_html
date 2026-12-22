<?php

namespace App\Support;

use App\Models\EduDonation;
use App\Models\InstituteMaterial;
use App\Models\PremiumPaymentSubmission;
use App\Models\PremiumPrice;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Edu Exchange's For Sale payments for someone without the seller membership (EduSellerFee): they can
 * still post an item For Sale by paying for that one listing: the same QR, with the payment
 * screenshot attached to the listing. The admin approves the listing and confirms the payment together.
 * What they pay (quote()), set under Admin > Edu Exchange > Selling Fee:
 * - the fee per listing ("Edu Exchange Sale Listing" premium price; inactive: none)
 * - the high price charge: a percentage of the selling price when the selling price is more than the
 *   set limit (60%) of the original price / MRP, e.g. more than ₹180 for ₹300 (premium price rows
 *   "edu_sell_markup": the percentage, and "edu_sell_markup_limit": the limit in %; inactive: none). New items only: a used
 *   one (Like New, Good, Fair...) is never charged it.
 * With the fee per listing off but the membership charged, only the membership lets them sell.
 *
 * The payments are PremiumPaymentSubmission rows (so they also show under Premium Payments): type
 * "edu_sell_post" for a member's listing (profile_id: the edu_donations id) and "edu_shop_post" for a
 * book seller's shop item (profile_id: the institute_materials id), with what they are made of in
 * "breakdown".
 */
final class EduListingFee
{
    public const PRICE_TYPE = 'edu_sell_post';

    public const MARKUP_TYPE = 'edu_sell_markup';

    public const MARKUP_LIMIT_TYPE = 'edu_sell_markup_limit';

    /** The only item condition the high price charge applies to (members' and shops' "New") */
    public const MARKUP_CONDITION = 'new';

    public const TYPE_LISTING = PremiumPaymentSubmission::TYPE_EDU_SELL_POST;

    public const TYPE_SHOP_ITEM = PremiumPaymentSubmission::TYPE_EDU_SHOP_POST;

    public static function price(): PremiumPrice
    {
        return self::row(self::PRICE_TYPE);
    }

    public static function markupPrice(): PremiumPrice
    {
        return self::row(self::MARKUP_TYPE);
    }

    public static function markupLimitPrice(): PremiumPrice
    {
        return self::row(self::MARKUP_LIMIT_TYPE);
    }

    private static function row(string $type): PremiumPrice
    {
        PremiumPrice::amountFor($type); // (creates the row the first time)

        return PremiumPrice::query()->where('profile_type', $type)->firstOrFail();
    }

    /** Is the fee per listing charged? */
    public static function isRequired(): bool
    {
        $price = self::price();

        return $price->is_active && (float) $price->amount > 0;
    }

    /** @return array{active: bool, percent: float, limit: float} the high price charge */
    public static function markup(): array
    {
        $price = self::markupPrice();

        return [
            'active' => $price->is_active && (float) $price->amount > 0,
            'percent' => (float) $price->amount,
            'limit' => max(0.0, (float) self::markupLimitPrice()->amount),
        ];
    }

    /**
     * Can someone without the membership pay for a For Sale listing on its own? (Not when only the
     * membership is charged: then it is the way to sell.)
     */
    public static function payPerPost(): bool
    {
        return self::isRequired() || ! EduSellerFee::isRequired();
    }

    /**
     * Can this person post For Sale without ever paying? (the membership, or nothing charged at all; with
     * the high price charge on, it depends on the price: quote())
     */
    public static function sellsFree(?User $user): bool
    {
        if (EduSellerFee::hasPaid($user)) {
            return true;
        }

        return ! self::isRequired() && ! EduSellerFee::isRequired() && ! self::markup()['active'];
    }

    /**
     * For the payment popup, the "Selling Price" field's note and the admin pages
     *
     * @return array{required: bool, available: bool, amount: float, formatted: string, markup: array{active: bool, percent: float, limit: float}}
     */
    public static function state(): array
    {
        $amount = (float) self::price()->amount;
        $markup = self::markup();

        return [
            'required' => self::isRequired(),
            // (paying for a listing is offered: a fee per listing or a high price charge is charged)
            'available' => self::payPerPost() && (self::isRequired() || $markup['active']),
            'amount' => self::isRequired() ? $amount : 0.0,
            'formatted' => PremiumPrice::formatAmount(self::isRequired() ? $amount : 0),
            'markup' => $markup,
        ];
    }

    /**
     * The high price charge for this price: for a New item, when the selling price is more than the
     * limit of the original price (more than limit × the original price: e.g. 60%, 0.60 × ₹300 = ₹180,
     * so a selling price above ₹180 for ₹300), the percentage of the selling price. Never for a used
     * item (Like New, Good, Fair...).
     *
     * @return array{charge: float, percent: float, limit: float, share: float}|null
     */
    public static function markupCharge(mixed $price, mixed $original, ?string $condition): ?array
    {
        $markup = self::markup();
        $price = is_numeric($price) ? (float) $price : 0.0;
        $original = is_numeric($original) ? (float) $original : 0.0;
        if (! $markup['active'] || $condition !== self::MARKUP_CONDITION
            || $price <= 0 || $original <= 0 || round($price, 2) <= round($original * $markup['limit'] / 100, 2)) {
            return null;
        }

        return [
            'charge' => round($price * $markup['percent'] / 100, 2),
            'percent' => $markup['percent'],
            'limit' => $markup['limit'],
            'share' => round($price / $original * 100, 1),
        ];
    }

    /**
     * What someone without the membership pays to put this item up For Sale (nothing with the
     * membership, or when only the membership is charged: see payPerPost()). $withListingFee: false
     * when it was already paid (a shop item edited); $markupPaid: the high price charge already paid.
     * $condition: the item's condition (the high price charge is for New items only).
     *
     * @return array{total: float, formatted: string, price: float, original: ?float, lines: list<array{key: string, label: string, detail: ?string, amount: float}>}
     */
    public static function quote(?User $user, mixed $price, mixed $original, ?string $condition, bool $withListingFee = true, float $markupPaid = 0.0): array
    {
        $lines = [];
        if (! EduSellerFee::hasPaid($user) && self::payPerPost()) {
            if ($withListingFee && self::isRequired()) {
                $lines[] = ['key' => 'listing', 'label' => 'Fee for this listing', 'detail' => null, 'amount' => (float) self::price()->amount];
            }
            $markup = self::markupCharge($price, $original, $condition);
            if ($markup && $markup['charge'] - $markupPaid > 0.004) {
                $lines[] = [
                    'key' => 'markup',
                    'label' => 'High price charge: '.self::percentLabel($markup['percent']).' of the selling price '.PremiumPrice::formatAmount($price),
                    'detail' => 'The selling price is '.self::percentLabel($markup['share']).' of the original price '.PremiumPrice::formatAmount($original)
                        .' (more than '.self::percentLabel($markup['limit']).')'
                        .($markupPaid > 0 ? '; '.PremiumPrice::formatAmount($markupPaid).' of it was paid before' : ''),
                    'amount' => round($markup['charge'] - $markupPaid, 2),
                ];
            }
        }
        $total = round(array_sum(array_column($lines, 'amount')), 2);

        return [
            'total' => $total,
            'formatted' => PremiumPrice::formatAmount($total),
            'price' => is_numeric($price) ? (float) $price : 0.0,
            'original' => is_numeric($original) && (float) $original > 0 ? (float) $original : null,
            'lines' => $lines,
        ];
    }

    /**
     * A validation rule for the selling price: it can never be more than the original price / MRP
     * (when one is given). Members' Post a Listing ("original_price") and book sellers' shop items ("mrp").
     */
    public static function notAboveOriginal(mixed $original, string $label = 'original price'): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($original, $label) {
            if (is_numeric($value) && is_numeric($original) && (float) $original > 0 && (float) $value > (float) $original) {
                $fail('The selling price cannot be more than the '.$label.' ('.PremiumPrice::formatAmount($original).').');
            }
        };
    }

    public static function percentLabel(float $percent): string
    {
        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.').'%';
    }

    /** The amount the browser showed in the popup no longer matches (a price or a fee changed) */
    public static function amountChanged(mixed $sent, array $quote): bool
    {
        return is_numeric($sent) && abs((float) $sent - $quote['total']) > 0.009;
    }

    /** The validation rules for the payment proof sent with the listing */
    public static function rules(): array
    {
        return [
            'fee_screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'fee_reference' => ['nullable', 'string', 'max:120'],
            'fee_note' => ['nullable', 'string', 'max:1000'],
            'fee_total' => ['nullable', 'numeric'],
        ];
    }

    public static function messages(): array
    {
        return [
            'fee_screenshot.required' => 'Please upload the payment screenshot for this listing.',
            'fee_screenshot.image' => 'The payment screenshot must be an image (JPG, PNG or WebP).',
            'fee_screenshot.max' => 'The payment screenshot must be 5 MB or smaller.',
        ];
    }

    /** Saves the payment proof sent with a listing (for the amount quoted), waiting for the admin */
    public static function record(User $user, EduDonation|InstituteMaterial $listing, array $quote, UploadedFile $screenshot, ?string $reference, ?string $note): PremiumPaymentSubmission
    {
        return PremiumPaymentSubmission::query()->create([
            'user_id' => $user->id,
            'profile_type' => $listing instanceof EduDonation ? self::TYPE_LISTING : self::TYPE_SHOP_ITEM,
            'profile_id' => $listing->id,
            'expected_amount' => number_format($quote['total'], 2, '.', ''),
            'breakdown' => ['price' => $quote['price'], 'original' => $quote['original'], 'lines' => $quote['lines']],
            'screenshot_path' => PremiumPaymentFileUploader::storeScreenshot($screenshot),
            'transaction_reference' => $reference ?: null,
            'user_note' => $note ?: null,
            'status' => PremiumPaymentSubmission::STATUS_PENDING,
            'submitted_at' => now(),
        ]);
    }

    /** The latest payment for a listing (null: posted without one) */
    public static function paymentFor(EduDonation|InstituteMaterial $listing): ?PremiumPaymentSubmission
    {
        return PremiumPaymentSubmission::query()
            ->where('profile_type', $listing instanceof EduDonation ? self::TYPE_LISTING : self::TYPE_SHOP_ITEM)
            ->where('profile_id', $listing->id)
            ->latest('id')
            ->first();
    }

    /** A shop item's payments that are waiting or confirmed */
    private static function livePayments(InstituteMaterial $material): \Illuminate\Support\Collection
    {
        return PremiumPaymentSubmission::query()
            ->where('profile_type', self::TYPE_SHOP_ITEM)
            ->where('profile_id', $material->id)
            ->whereIn('status', [PremiumPaymentSubmission::STATUS_PENDING, PremiumPaymentSubmission::STATUS_APPROVED])
            ->get();
    }

    /**
     * What a book seller pays for a shop item they add or edit For Sale (without the membership):
     * - the fee per listing: for a new For Sale item, one made For Sale now, or one whose payment was
     *   declined (items For Sale from before the fee, or already paid for, do not pay it again)
     * - the high price charge, less the part of it already paid (e.g. a price raised later)
     */
    public static function quoteForShopItem(User $owner, ?InstituteMaterial $material, mixed $price, mixed $mrp, ?string $condition): array
    {
        if (! $material) {
            return self::quote($owner, $price, $mrp, $condition);
        }

        $live = self::livePayments($material);
        $withListingFee = $live->isEmpty() && ($material->listing_type !== 'sell' || self::paymentFor($material) !== null);
        $markupPaid = (float) $live->sum(fn (PremiumPaymentSubmission $payment) => collect($payment->breakdown['lines'] ?? [])->where('key', 'markup')->sum('amount'));

        return self::quote($owner, $price, $mrp, $condition, $withListingFee, $markupPaid);
    }

    /**
     * The admin reviews the listing: approving it confirms its waiting payment, declining it declines
     * the payment (with the same reason). Returns an error when a declined payment blocks approval.
     */
    public static function reviewWithListing(EduDonation|InstituteMaterial $listing, bool $approved, ?User $reviewer, ?string $note): ?string
    {
        $payment = self::paymentFor($listing);
        if (! $payment) {
            return null;
        }
        if ($approved && $payment->status === PremiumPaymentSubmission::STATUS_REJECTED) {
            return 'The payment for this listing was declined, so it cannot be approved. Decline the listing instead.';
        }
        if ($payment->isPending()) {
            $payment->update([
                'status' => $approved ? PremiumPaymentSubmission::STATUS_APPROVED : PremiumPaymentSubmission::STATUS_REJECTED,
                'admin_note' => $approved ? 'Confirmed with the listing.' : ($note ?: 'Declined with the listing.'),
                'reviewed_at' => now(),
                'reviewed_by' => $reviewer?->id,
            ]);
        }

        return null;
    }

    /**
     * The payment reviewed on its own (Premium Payments): confirmed, the listing still waits for its
     * own approval; declined, the listing is declined too (it cannot be shown without the payment).
     */
    public static function afterPaymentReview(PremiumPaymentSubmission $submission, bool $approved, ?string $note): void
    {
        $listing = $submission->resolveProfile();
        if (! $listing instanceof EduDonation && ! $listing instanceof InstituteMaterial) {
            return;
        }
        $owner = $submission->user;
        $title = $listing->title;

        if ($approved) {
            \App\Services\EduExchangeNotifier::user(
                $owner,
                'Listing payment verified',
                'Your payment of '.PremiumPrice::formatAmount($submission->expected_amount).' for "'.$title.'" has been verified. The listing will show in Edu Exchange once it is approved.',
                self::ownerUrl($listing),
                'reviewed',
                'My Listings'
            );

            return;
        }

        $reason = 'The payment for this listing could not be verified'.($note ? ': '.$note : '.');
        if ($listing->approval_status === 'pending') {
            $listing->update([
                'approval_status' => 'declined',
                'reviewed_at' => now(),
                'reviewed_by' => $submission->reviewed_by,
                'review_note' => mb_substr($reason, 0, 500),
            ]);
        }
        \App\Services\EduExchangeNotifier::user(
            $owner,
            'Listing payment declined',
            $reason.' The listing "'.$title.'" was not published. Please post it again with a valid payment screenshot.',
            self::ownerUrl($listing),
            'reviewed',
            'My Listings'
        );
    }

    /** The listing's admin page (a shop item: the book seller's Books & Uniforms, managed by the admin) */
    public static function adminUrl(PremiumPaymentSubmission $submission): ?string
    {
        $listing = $submission->resolveProfile();

        return match (true) {
            $listing instanceof EduDonation => route('admin.edu-donations.show', $listing),
            $listing instanceof InstituteMaterial && $listing->institute !== null => ManagedInstitute::adminRoute($listing->institute, 'materials.index'),
            default => null,
        };
    }

    /** Where the owner sees the listing: My Listings, or the book seller's Books & Uniforms */
    public static function ownerUrl(EduDonation|InstituteMaterial $listing): string
    {
        if ($listing instanceof EduDonation) {
            return route('user.edu-donations.index');
        }
        $owner = $listing->institute?->user;

        return $owner ? $owner->portalRoute('materials.index') : route('edu-exchange.index');
    }
}
