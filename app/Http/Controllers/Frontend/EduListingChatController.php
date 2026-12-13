<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Services\EduListingChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Chat on SoilnWater" on a member's listing (one where the lister turned on Platform Chat): opens
 * the member's private chat with the lister in the Community Chat widget (see EduListingChatService).
 */
class EduListingChatController extends Controller
{
    public function start(Request $request, EduDonation $donation, EduListingChatService $chats): JsonResponse|RedirectResponse
    {
        abort_unless($donation->isPubliclyVisible(), 404);
        $user = $request->user();
        $donation->loadMissing('user');

        $error = match (true) {
            $user->id === $donation->user_id => 'This is your own listing.',
            ! $donation->canChat() => 'This member has not turned on Platform Chat for this listing.',
            ! $donation->user || $donation->user->isChatBlocked() => 'This member cannot chat right now. Please send an enquiry instead.',
            default => null,
        };
        if ($error) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $error], 422);
            }

            return redirect()->to($donation->publicUrl())->with('error', $error);
        }

        $topic = $chats->open($donation, $user);
        $url = route('discussions.messenger', $topic);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'topic_id' => $topic->id, 'url' => $url]);
        }

        return redirect()->to($url);
    }
}
