<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PremiumPaymentSubmission;
use App\Models\PremiumPrice;
use App\Support\EduListingFee;
use App\Support\EduSellerFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin > Edu Exchange > Selling Fee: the two ways to post items For Sale, both paid by UPI QR and
 * a payment screenshot that an admin verifies:
 * - the seller membership, a one-time fee (EduSellerFee: the "Edu Exchange Seller" premium price)
 * - the fee per For Sale listing for members and book sellers without the membership (EduListingFee:
 *   the "Edu Exchange Sale Listing" premium price), verified while approving the listing
 * - with it, the high price charge: a percentage of the selling price when it is more than the set
 *   limit above the original price / MRP
 * Either this page or Premium Prices changes the same prices; the payment popups always show the
 * current ones.
 */
class EduSellingFeeController extends Controller
{
    public function index(): View
    {
        $paid = fn () => PremiumPaymentSubmission::query()->where('profile_type', EduSellerFee::TYPE);

        return view('backend.admin.edu-selling-fee.index', [
            'price' => EduSellerFee::price(),
            'paidSellers' => $paid()->where('status', PremiumPaymentSubmission::STATUS_APPROVED)->distinct()->count('user_id'),
            'pendingProofs' => $paid()->where('status', PremiumPaymentSubmission::STATUS_PENDING)->count(),
            'postPrice' => EduListingFee::price(),
            'markup' => EduListingFee::markup(),
            'markupOn' => EduListingFee::markupPrice()->is_active,
            'paidListings' => PremiumPaymentSubmission::query()->whereIn('profile_type', PremiumPaymentSubmission::LISTING_FEE_TYPES)->where('status', PremiumPaymentSubmission::STATUS_APPROVED)->count(),
            'pendingListingProofs' => PremiumPaymentSubmission::query()->whereIn('profile_type', PremiumPaymentSubmission::LISTING_FEE_TYPES)->where('status', PremiumPaymentSubmission::STATUS_PENDING)->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->input('fee') === 'post') {
            return $this->updatePostFee($request);
        }
        if ($request->input('fee') === 'markup') {
            return $this->updateMarkup($request);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'amount.required' => 'Please enter the selling fee.',
        ]);

        EduSellerFee::price()->update([
            'amount' => number_format((float) $validated['amount'], 2, '.', ''),
            'is_active' => $request->boolean('is_active'),
        ]);

        $fee = EduSellerFee::price();

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', $fee->is_active && (float) $fee->amount > 0
            ? 'Selling fee updated: members pay '.PremiumPrice::formatAmount($fee->amount).' once before posting items For Sale.'
            : 'Selling fee turned off: members can post items For Sale for free.');
    }

    /** The fee per For Sale listing (without the seller membership) */
    private function updatePostFee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'post_amount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'post_amount.required' => 'Please enter the fee per listing.',
        ]);

        EduListingFee::price()->update([
            'amount' => number_format((float) $validated['post_amount'], 2, '.', ''),
            'is_active' => $request->boolean('post_is_active'),
        ]);

        $fee = EduListingFee::price();

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', $fee->is_active && (float) $fee->amount > 0
            ? 'Fee per listing updated: without the seller membership, each For Sale listing costs '.PremiumPrice::formatAmount($fee->amount).'.'
            : 'Fee per listing turned off.');
    }

    /** The high price charge: its percentage of the selling price, and the limit above the original price */
    private function updateMarkup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'markup_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'markup_limit' => ['required', 'numeric', 'min:0', 'max:1000'],
        ], [
            'markup_percent.required' => 'Please enter the charge (% of the selling price).',
            'markup_percent.max' => 'The charge cannot be more than 100% of the selling price.',
            'markup_limit.required' => 'Please enter how far above the original price a selling price may go.',
        ]);

        EduListingFee::markupPrice()->update([
            'amount' => number_format((float) $validated['markup_percent'], 2, '.', ''),
            'is_active' => $request->boolean('markup_is_active'),
        ]);
        EduListingFee::markupLimitPrice()->update([
            'amount' => number_format((float) $validated['markup_limit'], 2, '.', ''),
        ]);

        $markup = EduListingFee::markup();

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', $markup['active']
            ? 'High price charge updated: without the seller membership, a selling price more than '.EduListingFee::percentLabel($markup['limit']).' above the original price is charged '.EduListingFee::percentLabel($markup['percent']).' of the selling price.'
            : 'High price charge turned off.');
    }
}
