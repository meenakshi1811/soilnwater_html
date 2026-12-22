<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EduSellerPlan;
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
 * - the seller membership (EduSellerFee): on or off (the "Edu Exchange Seller" premium price's
 *   switch), and its plans (EduSellerPlan), each with its price, how long it lasts and how many For
 *   Sale listings it covers
 * - the fee per For Sale listing for members and book sellers without the membership (EduListingFee:
 *   the "Edu Exchange Sale Listing" premium price), verified while approving the listing
 * - with it, the high price charge: a percentage of the selling price when it is more than the set
 *   limit (% of the original price / MRP)
 * Either this page or Premium Prices changes the same prices (the plans: only here); the payment
 * popups always show the current ones.
 */
class EduSellingFeeController extends Controller
{
    public function index(): View
    {
        $paid = fn () => PremiumPaymentSubmission::query()->where('profile_type', EduSellerFee::TYPE);

        return view('backend.admin.edu-selling-fee.index', [
            'price' => EduSellerFee::price(),
            'plans' => EduSellerPlan::query()->ordered()->get(),
            'planMembers' => PremiumPaymentSubmission::query()
                ->where('profile_type', EduSellerFee::TYPE)
                ->where('status', PremiumPaymentSubmission::STATUS_APPROVED)
                ->whereNotNull('edu_seller_plan_id')
                ->selectRaw('edu_seller_plan_id, count(*) as total')
                ->groupBy('edu_seller_plan_id')
                ->pluck('total', 'edu_seller_plan_id'),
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

        // The seller membership: on or off (its prices: the plans)
        EduSellerFee::price()->update(['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', match (true) {
            EduSellerFee::isRequired() => 'Seller membership is on: members can take one of the active plans.',
            EduSellerFee::price()->is_active => 'Seller membership is on, but no plan is active: add or turn on a plan to offer it.',
            default => 'Seller membership turned off: it is not offered. Members who have it keep it until it ends.',
        });
    }

    /** A new seller membership plan */
    public function storePlan(Request $request): RedirectResponse
    {
        $plan = EduSellerPlan::query()->create($this->planFields($request));

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', 'Plan "'.$plan->name.'" added ('.$plan->formatted_amount.').');
    }

    /** A plan's changes: for payments from now on (members keep what they paid for) */
    public function updatePlan(Request $request, EduSellerPlan $plan): RedirectResponse
    {
        $plan->update($this->planFields($request, $plan));

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', 'Plan "'.$plan->name.'" updated. Members who already took it keep what they paid for.');
    }

    public function destroyPlan(EduSellerPlan $plan): RedirectResponse
    {
        $name = $plan->name;
        $plan->delete();

        return redirect()->route('admin.edu-exchange-fee.index')->with('status', 'Plan "'.$name.'" deleted. Members who already took it keep it until it ends.');
    }

    /** @return array<string, mixed> */
    private function planFields(Request $request, ?EduSellerPlan $plan = null): array
    {
        $bag = $plan ? 'plan'.$plan->id : 'newPlan';
        $validated = $request->validateWithBag($bag, [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:1', 'max:99999999.99'],
            'duration_value' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'duration_unit' => ['nullable', 'in:days,months,years'],
            'listing_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'name.required' => 'Please enter the plan name.',
            'amount.required' => 'Please enter the plan price.',
            'amount.min' => 'The plan price must be at least ₹1.',
            'duration_value.min' => 'Enter how long the plan lasts, or leave it empty for no end date.',
            'listing_limit.min' => 'Enter how many For Sale listings it covers, or leave it empty for no limit.',
        ]);

        // (how long it lasts, in days: a month is 30 days, a year 365; empty: no end date)
        $value = $validated['duration_value'] ?? null;
        $days = $value ? (int) $value * match ($validated['duration_unit'] ?? 'days') { 'months' => 30, 'years' => 365, default => 1 } : null;

        return [
            'name' => trim($validated['name']),
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            'amount' => number_format((float) $validated['amount'], 2, '.', ''),
            'duration_days' => $days,
            'listing_limit' => $validated['listing_limit'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];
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

    /** The high price charge: its percentage of the selling price, and the limit (% of the original price) */
    private function updateMarkup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'markup_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'markup_limit' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'markup_percent.required' => 'Please enter the charge (% of the selling price).',
            'markup_percent.max' => 'The charge cannot be more than 100% of the selling price.',
            'markup_limit.required' => 'Please enter the % of the original price a selling price may reach before it is charged.',
            'markup_limit.max' => 'The limit cannot be more than 100%: a selling price is never more than the original price.',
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
            ? 'High price charge updated: without the seller membership, a selling price more than '.EduListingFee::percentLabel($markup['limit']).' of the original price is charged '.EduListingFee::percentLabel($markup['percent']).' of the selling price.'
            : 'High price charge turned off.');
    }
}
