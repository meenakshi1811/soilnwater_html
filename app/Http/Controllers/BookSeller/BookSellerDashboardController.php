<?php

namespace App\Http\Controllers\BookSeller;

use App\Http\Controllers\Controller;
use App\Models\InstituteMaterial;
use App\Support\ManagedInstitute;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** A book seller's portal home: their listings and enquiries at a glance */
class BookSellerDashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $institute = ManagedInstitute::current($request);
        abort_unless($institute, 404);

        $byApproval = $institute->materials()->reorder()
            ->selectRaw('approval_status, count(*) as total')
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');

        $live = $institute->materials()->reorder()->publiclyVisible()->count();
        $newEnquiries = $institute->enquiries()->reorder()->where('status', 'new')->count();
        $totalEnquiries = $institute->enquiries()->reorder()->count();

        // The Edu Exchange seller membership (the selling fee): offered in a popup once per login
        // to a book seller who has not taken it (no restriction without it)
        $user = $request->user();
        $membership = null;
        if ($user && $user->isBookSeller() && \App\Support\EduSellerFee::isRequired()) {
            $membership = \App\Support\EduSellerFee::state($user);
            $membership['popup'] = $membership['mode'] === 'can_submit' && ! $request->session()->get('edu_seller_popup_seen');
            if ($membership['popup']) {
                $request->session()->put('edu_seller_popup_seen', true);
            }
        }

        return view('backend.institute.book-seller.dashboard', [
            'institute' => $institute,
            'membership' => $membership,
            'stats' => [
                [
                    'label' => 'Live listings',
                    'value' => $live,
                    'detail' => 'Visible in Edu Exchange',
                    'route' => 'materials.index',
                    'icon' => 'fa-store',
                ],
                [
                    'label' => 'Waiting for approval',
                    'value' => (int) ($byApproval[InstituteMaterial::APPROVAL_PENDING] ?? 0),
                    'detail' => 'An admin checks each listing',
                    'route' => 'materials.index',
                    'icon' => 'fa-hourglass-half',
                ],
                [
                    'label' => 'New enquiries',
                    'value' => $newEnquiries,
                    'detail' => number_format($totalEnquiries).' in all',
                    'route' => 'enquiries.index',
                    'icon' => 'fa-envelope-open-text',
                ],
                [
                    'label' => 'Declined',
                    'value' => (int) ($byApproval[InstituteMaterial::APPROVAL_DECLINED] ?? 0),
                    'detail' => 'Edit and send again',
                    'route' => 'materials.index',
                    'icon' => 'fa-circle-exclamation',
                ],
            ],
            'recent' => $institute->materials()->withCount('enquiries')->limit(5)->get(),
        ]);
    }
}
