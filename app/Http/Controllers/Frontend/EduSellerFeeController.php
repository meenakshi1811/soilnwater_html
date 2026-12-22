<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduSellerPlan;
use App\Models\PremiumPaymentSubmission;
use App\Services\PremiumPaymentReviewService;
use App\Support\EduSellerFee;
use App\Support\PremiumPaymentFileUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Edu Exchange's seller membership: the member's payment proof (screenshot) for the plan they picked
 * in the payment popup, for an admin to verify under Premium Payments, the same as a premium
 * membership payment. The plan is kept with the payment (its price, how long it lasts, how many
 * listings it covers), so a later change to the plan does not change what was paid for.
 */
class EduSellerFeeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['nullable', 'integer'],
            'screenshot' => ['required', 'image', 'max:5120'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'user_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'screenshot.required' => 'Please upload a payment screenshot.',
        ]);

        $user = $request->user();

        if (EduSellerFee::hasAccess($user)) {
            return response()->json(['message' => 'You can already post items For Sale.', 'status' => 'paid'], 422);
        }
        if (EduSellerFee::pendingFor($user)) {
            return response()->json([
                'message' => 'You already have a pending payment confirmation. Please wait for admin verification.',
            ], 422);
        }

        // The plan picked (the only one, when there is just one)
        $plans = EduSellerFee::plans();
        $plan = $plans->firstWhere('id', (int) ($validated['plan_id'] ?? 0)) ?? ($plans->count() === 1 ? $plans->first() : null);
        if (! $plan instanceof EduSellerPlan) {
            return response()->json([
                'message' => $plans->isEmpty() ? 'The seller membership is not offered right now.' : 'Please choose a membership plan.',
                'errors' => ['plan_id' => ['Please choose a membership plan.']],
            ], 422);
        }

        $submission = PremiumPaymentSubmission::query()->create([
            'user_id' => $user->id,
            'profile_type' => EduSellerFee::TYPE,
            'profile_id' => $user->id,
            'edu_seller_plan_id' => $plan->id,
            'breakdown' => ['plan' => $plan->snapshot()],
            'expected_amount' => number_format((float) $plan->amount, 2, '.', ''),
            'screenshot_path' => PremiumPaymentFileUploader::storeScreenshot($request->file('screenshot')),
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'user_note' => $validated['user_note'] ?? null,
            'status' => PremiumPaymentSubmission::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        PremiumPaymentReviewService::notifyAdminsOfSubmission($submission);
        // (the member's own "received" notice, in the portal and by email)
        \App\Services\EduExchangeNotifier::user(
            $user,
            'Seller membership payment received',
            'We have received your payment proof for the '.$plan->name.' plan ('.$plan->formatted_amount.'). The admin will verify it shortly, and your seller membership starts once it is verified.',
            route('user.edu-donations.index'),
            'reviewed',
            'My Edu Listings',
            ['Plan' => $submission->sellerPlanLabel(), 'Amount' => $plan->formatted_amount]
        );

        return response()->json([
            'message' => 'Payment proof for '.$plan->name.' ('.$plan->formatted_amount.') submitted successfully. Admin will verify it shortly; we will notify you, then you can post items For Sale.',
            'status' => PremiumPaymentSubmission::STATUS_PENDING,
        ]);
    }
}
