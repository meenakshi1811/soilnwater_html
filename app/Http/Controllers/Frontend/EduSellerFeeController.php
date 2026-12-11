<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\PremiumPaymentSubmission;
use App\Services\PremiumPaymentReviewService;
use App\Support\EduSellerFee;
use App\Support\PremiumPaymentFileUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Edu Exchange's selling fee: the member's payment proof (screenshot) from the Post a Listing
 * popup, for an admin to verify under Premium Payments, the same as a premium membership payment.
 */
class EduSellerFeeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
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

        $submission = PremiumPaymentSubmission::query()->create([
            'user_id' => $user->id,
            'profile_type' => EduSellerFee::TYPE,
            'profile_id' => $user->id,
            'expected_amount' => number_format((float) EduSellerFee::price()->amount, 2, '.', ''),
            'screenshot_path' => PremiumPaymentFileUploader::storeScreenshot($request->file('screenshot')),
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'user_note' => $validated['user_note'] ?? null,
            'status' => PremiumPaymentSubmission::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        PremiumPaymentReviewService::notifyAdminsOfSubmission($submission);

        return response()->json([
            'message' => 'Payment proof submitted successfully. Admin will verify it shortly; we will notify you, then you can post items For Sale.',
            'status' => PremiumPaymentSubmission::STATUS_PENDING,
        ]);
    }
}
