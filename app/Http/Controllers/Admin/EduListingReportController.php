<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\EduDonationController as FrontendEduDonationController;
use App\Models\EduDonation;
use App\Models\EduListingReport;
use App\Models\InstituteMaterial;
use App\Models\User;
use App\Support\ManagedInstitute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Admin > Education > Edu Exchange Reports: "Report listing" reports on schools', sellers' and
 * members' listings. The admin dismisses one, or takes action (optionally hiding the listing:
 * declined, so it leaves Edu Exchange, and its owner is told why).
 */
class EduListingReportController extends Controller
{
    public function index(Request $request): View
    {
        // (the list comes from data(), in a DataTable, for the chosen tab)
        return view('backend.admin.edu-exchange-reports.index', [
            'status' => $this->statusFilter($request),
            'openCount' => EduListingReport::query()->where('status', 'open')->count(),
        ]);
    }

    /** The Reported Listings DataTable, for one tab: its search box looks in the reason, details, reporter and listing */
    public function data(Request $request): JsonResponse
    {
        abort_unless($request->ajax(), 404);

        $status = $this->statusFilter($request);
        $search = trim((string) $request->input('search.value', ''));
        $canHandle = $this->actorCan('approve');

        $query = EduListingReport::query()->with(['user', 'listing'])
            ->when($status !== '', fn ($query) => $query->where('status', $status));

        // (the variables by name, not compact(): an arrow function only takes in those it names)
        $cell = fn (string $column) => fn (EduListingReport $report): string => view('backend.admin.edu-exchange-reports.partials.cell', ['column' => $column, 'report' => $report, 'canHandle' => $canHandle])->render();

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search): void {
                if ($search === '') {
                    return;
                }
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                // (a reason's label, e.g. "Scam", as its key)
                $reasons = array_keys(array_filter(EduListingReport::REASONS, fn (string $label) => stripos($label, $search) !== false));
                $query->where(fn ($q) => $q->where('details', 'like', $like)
                    ->orWhere('admin_note', 'like', $like)
                    ->when($reasons !== [], fn ($q) => $q->orWhereIn('reason', $reasons))
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('full_name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orWhereHasMorph('listing', [EduDonation::class, InstituteMaterial::class], fn ($listing) => $listing->where('title', 'like', $like)));
            })
            ->order(function ($query) use ($request): void {
                // (only "When" sorts; otherwise the newest first)
                $query->orderBy('created_at', $request->filled('order.0.column') && $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc');
            })
            ->addColumn('listing_cell', $cell('listing'))
            ->addColumn('reason_cell', $cell('reason'))
            ->addColumn('reporter', $cell('reporter'))
            ->addColumn('when', $cell('when'))
            ->addColumn('status_badge', $cell('status'))
            ->addColumn('actions', $cell('actions'))
            ->rawColumns(['listing_cell', 'reason_cell', 'reporter', 'when', 'status_badge', 'actions'])
            // (only what the table shows)
            ->only(['id', 'listing_cell', 'reason_cell', 'reporter', 'when', 'status_badge', 'actions'])
            ->make(true);
    }

    /** The tab: open (the default), resolved, dismissed, or '' for all (?status= with nothing) */
    private function statusFilter(Request $request): string
    {
        $status = $request->string('status')->toString();

        return array_key_exists($status, EduListingReport::STATUSES) ? $status : ($request->has('status') ? '' : 'open');
    }

    public function handle(Request $request, EduListingReport $report): JsonResponse
    {
        abort_unless($this->actorCan('approve'), 403);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['dismiss', 'resolve', 'hide'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $note = trim((string) ($validated['note'] ?? '')) ?: null;
        $reviewer = $request->user();

        $report->update([
            'status' => $validated['action'] === 'dismiss' ? 'dismissed' : 'resolved',
            'admin_note' => $note,
            'handled_at' => now(),
            'handled_by' => $reviewer instanceof User ? $reviewer->id : null,
        ]);

        if ($validated['action'] === 'hide' && $report->listing) {
            $this->hideListing($report->listing, $note ?? 'Reported: '.$report->reasonLabel(), $reviewer);
        }

        return response()->json(['message' => match ($validated['action']) {
            'dismiss' => 'Report dismissed.',
            'hide' => 'Listing hidden from Edu Exchange and its owner told.',
            default => 'Report marked as handled.',
        }]);
    }

    /** Declined, so it leaves Edu Exchange; the owner is told why */
    private function hideListing(InstituteMaterial|EduDonation $listing, string $reason, mixed $reviewer): void
    {
        $listing->update([
            'approval_status' => 'declined',
            'review_note' => mb_substr($reason, 0, 500),
            'reviewed_at' => now(),
            'reviewed_by' => $reviewer instanceof User ? $reviewer->id : null,
        ]);
        FrontendEduDonationController::forgetStats();

        if ($listing instanceof EduDonation) {
            $listing->loadMissing('user');
            \App\Services\EduExchangeNotifier::user(
                $listing->user,
                'Listing removed',
                'Your listing "'.$listing->title.'" was reported and has been removed from Edu Exchange.'.($reason ? ' Reason: '.$reason : ''),
                route('user.edu-donations.index'),
                'reviewed',
                'My Listings',
                array_filter(['Listing' => $listing->title, 'Reason' => $reason])
            );

            return;
        }

        $listing->loadMissing('institute.user');
        $owner = $listing->institute?->user;
        if ($owner && ! $listing->institute->is_associate) {
            \App\Services\EduExchangeNotifier::user(
                $owner,
                'Listing removed',
                'Your shop item "'.$listing->title.'" was reported and has been removed from Edu Exchange.'.($reason ? ' Reason: '.$reason : ''),
                $owner->portalRoute('materials.index'),
                'reviewed',
                'Books & Uniforms',
                array_filter(['Item' => $listing->title, 'Reason' => $reason])
            );
        }
    }

    /** The admin can do anything; an employee what their role allows on "Edu Exchange Member Listings" */
    private function actorCan(string $action): bool
    {
        $actor = Auth::guard('employee')->user() ?? Auth::guard('web')->user();

        if ($actor && method_exists($actor, 'isAdmin') && $actor->isAdmin()) {
            return true;
        }

        return $actor && method_exists($actor, 'canModule') && $actor->canModule('edu_donations', $action);
    }

    /** Where an admin sees the reported listing */
    public static function adminUrl(InstituteMaterial|EduDonation|null $listing): ?string
    {
        if ($listing instanceof EduDonation) {
            return route('admin.edu-donations.show', $listing);
        }
        if ($listing instanceof InstituteMaterial && $listing->institute) {
            return ManagedInstitute::adminRoute($listing->institute, 'materials.index');
        }

        return null;
    }
}
