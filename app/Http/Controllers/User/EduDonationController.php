<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\EduDonationController as FrontendEduDonationController;
use App\Models\EduDonation;
use App\Models\EduFavourite;
use App\Support\InstituteFileUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * My Listings (any signed-in member): their Edu Exchange listings (Post a Listing, and donations and
 * requests from the Donate form), the review status, messages people sent, availability (Reserved,
 * Sold / Given away / Received), renewing after 30 days, deleting; and their saved items.
 */
class EduDonationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('backend.edu-donations.index', [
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

    /** Shown for another 30 days (with the seller membership: until it ends, or no limit) */
    public function renew(Request $request, EduDonation $donation): RedirectResponse
    {
        $this->authorizeOwner($request, $donation);
        abort_unless($donation->approval_status === EduDonation::APPROVAL_APPROVED, 403);

        $donation->update(['expires_at' => EduDonation::shownUntilFor($request->user())]);
        FrontendEduDonationController::forgetStats();

        return back()->with('status', '"'.$donation->title.'" is shown again'.($donation->expires_at ? ' until '.$donation->expires_at->format('d M Y') : '').'.');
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
