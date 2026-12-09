<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\EduDonationController as FrontendEduDonationController;
use App\Models\EduDonation;
use App\Support\InstituteFileUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * My Donations & Requests (any signed-in member): what they sent from /edu-exchange/donate, its
 * review status, the messages people sent about it, and close / reopen / delete.
 */
class EduDonationController extends Controller
{
    public function index(Request $request): View
    {
        return view('backend.edu-donations.index', [
            'donations' => EduDonation::query()
                ->where('user_id', $request->user()->id)
                ->with('enquiries')
                ->latest()
                ->paginate(10),
        ]);
    }

    /** Close (given away / found) or reopen: a closed one leaves Edu Exchange */
    public function toggle(Request $request, EduDonation $donation): RedirectResponse
    {
        $this->authorizeOwner($request, $donation);

        $closing = $donation->status === 'open';
        $donation->update(['status' => $closing ? 'closed' : 'open']);
        FrontendEduDonationController::forgetStats();

        return back()->with('status', $closing
            ? '"'.$donation->title.'" is closed and no longer shown in Edu Exchange.'
            : '"'.$donation->title.'" is open again.');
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

    private function authorizeOwner(Request $request, EduDonation $donation): void
    {
        abort_unless($donation->user_id === $request->user()->id, 403);
    }
}
