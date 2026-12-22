<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\EduDonationController as FrontendEduDonationController;
use App\Models\EduDonation;
use App\Models\EduFavourite;
use App\Services\EduExchangeNotifier;
use App\Support\EduListingFee;
use App\Support\EduSellerFee;
use App\Support\InstituteFileUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * My Listings (any signed-in member): their Edu Exchange listings (Post a Listing, and donations and
 * requests from the Donate form), the review status, messages people sent, availability (Reserved,
 * Sold / Given away / Received), reposting an expired listing (paid the same way as posting it),
 * deleting; and their saved items.
 */
class EduDonationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('backend.edu-donations.index', [
            // The Edu Exchange seller membership, for every kind of member: its plans and "Take membership",
            // the payment under review, or their current plan (only when the membership is offered)
            'membership' => EduSellerFee::isRequired() || EduSellerFee::membership($user) !== null
                ? EduSellerFee::state($user)
                : null,
            // (reposting a For Sale listing costs the same as posting it: the payment popup)
            'sellerFee' => EduSellerFee::state($user),
            // (the seller membership: listings are shown until it ends, not 30 days; null: no end date)
            'sellerMember' => \App\Support\EduSellerFee::hasPaid($user) || \App\Support\EduSellerFee::membership($user) !== null,
            'sellerShownUntil' => \App\Support\EduSellerFee::listingShownUntil($user),
            'donations' => EduDonation::query()
                ->where('user_id', $user->id)
                ->with('enquiries')
                ->latest()
                ->paginate(10),
            'saved' => EduFavourite::query()
                ->where('user_id', $user->id)
                ->with('listing')
                ->latest()
                ->get()
                ->filter(fn (EduFavourite $favourite) => $favourite->listing !== null),
            'tab' => $request->string('tab')->toString() === 'saved' ? 'saved' : 'listings',
        ]);
    }

    /** Available again, Reserved, or completed (sold, given away, exchanged, received): only "Available" is shown */
    public function status(Request $request, EduDonation $donation): RedirectResponse
    {
        $this->authorizeOwner($request, $donation);
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(EduDonation::STATUSES))]])['status'];

        $donation->update([
            'status' => $status,
            'completed_at' => $status === 'closed' ? now() : null,
        ]);
        FrontendEduDonationController::forgetStats();

        return back()->with('status', match ($status) {
            'open' => '"'.$donation->title.'" is available again.',
            'reserved' => '"'.$donation->title.'" is marked Reserved and hidden from others.',
            default => '"'.$donation->title.'" is marked '.$donation->statusLabel().'. Thank you!',
        });
    }

    /** (the old "Renew" button: a repost now) */
    public function renew(Request $request, EduDonation $donation): JsonResponse|RedirectResponse
    {
        return $this->repost($request, $donation);
    }

    /**
     * Repost an expired listing: shown again for the days it was posted for (or the usual time). It
     * costs the same as posting it: a For Sale listing without the seller membership pays the fee per
     * listing (and the high price charge, if any) by UPI with the payment screenshot, and then waits
     * for the admin to verify the payment and approve it; everything else is shown again at once.
     */
    public function repost(Request $request, EduDonation $donation): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($request, $donation);
        if (! $donation->canRepost()) {
            return $this->repostReply($request, 'Only an expired listing that is not marked completed can be reposted.', 422);
        }
        $user = $request->user();

        // For Sale without the membership: the same payment as posting it
        if ($donation->mode === 'sale' && ! EduListingFee::sellsFree($user)) {
            $quote = EduListingFee::payPerPost() ? EduListingFee::quote($user, $donation->price, $donation->original_price, $donation->item_condition) : null;

            if (! $quote) {
                // (only the seller membership is charged: take it first)
                $state = EduSellerFee::state($user);

                return $this->repostReply($request, $state['mode'] === 'pending'
                    ? 'Your seller membership payment is being verified. You can repost For Sale items once an admin confirms it.'
                    : 'Please take a seller membership plan ('.$state['from'].') to repost items For Sale.', 402, ['fee_required' => true]);
            }

            if ($quote['total'] > 0) {
                if (! $request->hasFile('fee_screenshot')) {
                    return $this->repostReply($request, 'Please pay '.$quote['formatted'].' to repost this listing (or take a seller membership plan).', 402, ['fee_required' => true, 'fee_quote' => $quote]);
                }
                if (EduListingFee::amountChanged($request->input('fee_total'), $quote)) {
                    return response()->json([
                        'message' => 'The amount to pay is now '.$quote['formatted'].'.',
                        'errors' => ['fee_total' => ['The amount to pay for this repost is now '.$quote['formatted'].'. Please check it and pay that amount.']],
                        'fee_quote' => $quote,
                    ], 422);
                }
                $request->validate(EduListingFee::rules(), EduListingFee::messages());

                // Sent for review with its payment: shown once the admin verifies it and approves it
                EduListingFee::record($user, $donation, $quote, $request->file('fee_screenshot'), $request->input('fee_reference'), $request->input('fee_note'));
                $donation->update([
                    'approval_status' => EduDonation::APPROVAL_PENDING,
                    'reposted_at' => now(),
                    'review_note' => null,
                ]);
                FrontendEduDonationController::forgetStats();

                EduExchangeNotifier::admins(
                    'Edu Exchange repost awaiting approval',
                    '"'.$donation->title.'" ('.($user->full_name ?: $user->name).') was reposted with a payment of '.$quote['formatted'].' to verify.',
                    route('admin.edu-donations.show', $donation),
                    'approval',
                    ['Listing' => $donation->title, 'Payment' => $quote['formatted']]
                );
                EduExchangeNotifier::user(
                    $user,
                    'Repost sent for review',
                    'Your repost of "'.$donation->title.'" and its payment of '.$quote['formatted'].' have been sent for review. It will show in Edu Exchange again once the admin verifies the payment and approves it.',
                    route('user.edu-donations.index'),
                    'reviewed',
                    'My Listings'
                );

                return $this->repostReply($request, 'Your repost and its payment of '.$quote['formatted'].' have been sent for review. It will show again once the admin verifies the payment.');
            }
        }

        // Free to repost: shown again at once
        $donation->update([
            'expires_at' => EduDonation::shownUntilFor($user, $donation->show_days),
            'reposted_at' => now(),
        ]);
        FrontendEduDonationController::forgetStats();
        EduSellerFee::forget($user->id);
        $until = $donation->expires_at ? $donation->expires_at->format('d M Y') : null;
        EduExchangeNotifier::user(
            $user,
            'Your listing is reposted',
            'Your '.$donation->kindNoun().' "'.$donation->title.'" is shown in Edu Exchange again'.($until ? ' until '.$until : '').'.',
            route('user.edu-donations.index'),
            'reviewed',
            'My Listings',
            array_filter(['Listing' => $donation->title, 'Shown until' => $until])
        );

        return $this->repostReply($request, '"'.$donation->title.'" is reposted and shown again'.($until ? ' until '.$until : '').'.');
    }

    private function repostReply(Request $request, string $message, int $status = 200, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'ok' => $status < 300] + $extra, $status);
        }

        return back()->with($status < 300 ? 'status' : 'error', $message);
    }

    public function destroy(Request $request, EduDonation $donation): RedirectResponse
    {
        $this->authorizeOwner($request, $donation);

        foreach ((array) $donation->photos as $path) {
            InstituteFileUploader::deleteIfExists($path);
        }
        $title = $donation->title;
        $donation->delete();
        FrontendEduDonationController::forgetStats();

        return redirect()->route('user.edu-donations.index')->with('status', '"'.$title.'" was deleted.');
    }

    public function unsave(Request $request, EduFavourite $favourite): RedirectResponse
    {
        abort_unless($favourite->user_id === $request->user()->id, 403);
        $favourite->delete();

        return redirect()->route('user.edu-donations.index', ['tab' => 'saved'])->with('status', 'Removed from your saved items.');
    }

    private function authorizeOwner(Request $request, EduDonation $donation): void
    {
        abort_unless($donation->user_id === $request->user()->id, 403);
    }
}
