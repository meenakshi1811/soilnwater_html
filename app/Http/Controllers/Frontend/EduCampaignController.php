<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\EduDonationCampaign;
use App\Support\EduExchangeScroll;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Give Back to Education > Donation Campaigns (the Donate page's "View Donation Campaigns"): the
 * campaigns admins set up (Admin\EduDonationCampaignController). A member donates to one from its
 * page: the Donate form with the campaign picked (EduDonationController::store).
 */
class EduCampaignController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $today = now()->toDateString();

        $campaigns = EduDonationCampaign::query()
            ->visible()
            ->withDonatedQuantity()
            // open ones first, then upcoming, then ended
            ->orderByRaw('case when ends_on is not null and ends_on < ? then 2 when starts_on is not null and starts_on > ? then 1 else 0 end', [$today, $today])
            ->orderByRaw('ends_on is null, ends_on')
            ->latest('id')
            ->paginate(12);

        // (the next cards, as the visitor scrolls)
        if (EduExchangeScroll::wants($request)) {
            return EduExchangeScroll::response($campaigns, 'frontend.edu-exchange.partials.campaign-card', 'campaign');
        }

        return view('frontend.edu-exchange.campaigns', ['campaigns' => $campaigns]);
    }

    public function show(EduDonationCampaign $campaign): View
    {
        abort_unless($campaign->is_active, 404);

        $given = fn () => $campaign->donations()
            ->where('mode', 'donate')
            ->where('approval_status', EduDonation::APPROVAL_APPROVED);

        return view('frontend.edu-exchange.campaign', [
            'campaign' => $campaign,
            'donorCount' => $given()->distinct()->count('user_id'),
            'donations' => $given()->with('user')->latest()->limit(8)->get(),
            'others' => EduDonationCampaign::query()->open()->whereKeyNot($campaign->id)
                ->withDonatedQuantity()->latest()->limit(3)->get(),
        ]);
    }

    /** The open campaign picked on the Donate form (?campaign=id), if any */
    public static function openCampaign(mixed $id): ?EduDonationCampaign
    {
        if (! is_numeric($id)) {
            return null;
        }

        return EduDonationCampaign::query()->open()->whereKey((int) $id)->first();
    }
}
