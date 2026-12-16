<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\InstituteMaterial;
use App\Services\EduListingChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Chat on SoilnWater" on an Edu Exchange item (every shown listing has Platform Chat): a member's
 * listing, or a school's / book seller's item. Opens the member's private chat with the lister in the
 * Community Chat widget (see EduListingChatService).
 */
class EduListingChatController extends Controller
{
    public function start(Request $request, EduDonation $donation, EduListingChatService $chats): JsonResponse|RedirectResponse
    {
        return $this->startFor($request, $donation, $chats);
    }

    /** A school's or book seller's item */
    public function startForMaterial(Request $request, InstituteMaterial $material, EduListingChatService $chats): JsonResponse|RedirectResponse
    {
        return $this->startFor($request, $material, $chats);
    }

    private function startFor(Request $request, EduDonation|InstituteMaterial $listing, EduListingChatService $chats): JsonResponse|RedirectResponse
    {
        abort_unless($listing->isPubliclyVisible(), 404);
        $user = $request->user();
        $lister = $listing->chatLister();

        $error = match (true) {
            $lister !== null && $user->id === $lister->id => 'This is your own listing.',
            ! $listing->canChat() => 'This listing is not taking messages right now.',
            ! $lister || $lister->isChatBlocked() => 'This '.($listing instanceof EduDonation ? 'member' : 'seller').' cannot chat right now. Please send an enquiry instead.',
            default => null,
        };
        if ($error) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $error], 422);
            }

            return redirect()->to($listing->publicUrl())->with('error', $error);
        }

        $topic = $chats->open($listing, $user);
        $url = route('discussions.messenger', $topic);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'topic_id' => $topic->id, 'url' => $url]);
        }

        return redirect()->to($url);
    }
}
