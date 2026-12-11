<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PremiumPaymentSubmission;
use App\Models\PremiumPrice;
use App\Support\EduSellerFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin > Edu Exchange > Selling Fee: the one-time fee a member pays before posting items For Sale
 * (EduSellerFee). The amount and on/off are the "Edu Exchange Seller" row of Premium Prices, so
 * either page changes the same price; the popup on Post a Listing always shows the current one.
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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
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
}
