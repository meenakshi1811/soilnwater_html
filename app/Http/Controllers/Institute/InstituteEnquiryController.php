<?php

namespace App\Http\Controllers\Institute;

use App\Http\Controllers\Controller;
use App\Support\ManagedInstitute;
use Illuminate\View\View;

class InstituteEnquiryController extends Controller
{
    public function index(): View
    {
        // (the owner's own, or the one an admin manages: an associate book seller's)
        $institute = ManagedInstitute::current();
        abort_unless($institute, 404);

        // (an admin looking does not mark them seen for the owner, except for an associate seller,
        // whose enquiries only the admin reads)
        if (! ManagedInstitute::fromAdmin() || $institute->is_associate) {
            $institute->enquiries()->where('status', 'new')->update(['status' => 'seen']);
        }

        $enquiries = $institute->enquiries()->with(['user:id,name,email', 'material:id,title'])->paginate(20);

        return view('backend.institute.enquiries.index', compact('institute', 'enquiries'));
    }
}
