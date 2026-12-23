<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\EduDonationController as FrontendEduDonationController;
use App\Models\EduDonation;
use App\Models\User;
use App\Support\InstituteFileUploader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Admin > Education > Donations & Requests: what members send from /edu-exchange/donate. Each one
 * waits here until approved (then donations show in Edu Exchange, requests under Wanted Items).
 */
class EduDonationController extends Controller
{
    public function index(Request $request): View
    {
        return view('backend.admin.edu-donations.index', [
            // (the Status and Type filters; the list itself comes from data(), in a DataTable)
            'filters' => [
                'status' => $request->string('status')->toString(),
                'mode' => $request->string('mode')->toString(),
            ],
            'pendingCount' => EduDonation::query()->where('approval_status', EduDonation::APPROVAL_PENDING)->count(),
        ]);
    }

    /** The Member Listings DataTable: the Status and Type filters, its search box, and waiting ones first */
    public function data(Request $request): JsonResponse
    {
        abort_unless($request->ajax(), 404);

        $status = $request->string('status')->toString();
        $mode = $request->string('mode')->toString();
        $search = trim((string) $request->input('search.value', ''));
        $canApprove = $this->actorCan('approve');
        $canDelete = $this->actorCan('delete');

        $query = EduDonation::query()->with('user')->withCount('enquiries');
        if (in_array($status, [EduDonation::APPROVAL_PENDING, EduDonation::APPROVAL_APPROVED, EduDonation::APPROVAL_DECLINED], true)) {
            $query->where('approval_status', $status);
        }
        if (array_key_exists($mode, EduDonation::MODES)) {
            $query->where('mode', $mode);
        }

        // (the variables by name, not compact(): an arrow function only takes in those it names)
        $cell = fn (string $column) => fn (EduDonation $donation): string => view('backend.admin.edu-donations.partials.cell', ['column' => $column, 'donation' => $donation, 'canApprove' => $canApprove, 'canDelete' => $canDelete])->render();

        return DataTables::eloquent($query)
            ->filter(function (Builder $query) use ($search): void {
                if ($search === '') {
                    return;
                }
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn (Builder $q) => $q->where('title', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $like)->orWhere('full_name', 'like', $like)->orWhere('email', 'like', $like)));
            })
            ->order(function (Builder $query) use ($request): void {
                // (only "Sent" sorts; otherwise the ones waiting for approval first, newest first)
                if ($request->filled('order.0.column')) {
                    $query->orderBy('created_at', $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc');

                    return;
                }
                $query->orderByRaw('CASE WHEN approval_status = ? THEN 0 ELSE 1 END', [EduDonation::APPROVAL_PENDING])->latest();
            })
            ->addColumn('item', $cell('item'))
            ->addColumn('type', $cell('type'))
            ->addColumn('member', $cell('member'))
            ->addColumn('location', fn (EduDonation $donation): string => collect([$donation->city, $donation->state])->filter()->implode(', '))
            ->addColumn('status_badge', $cell('status'))
            ->addColumn('messages', fn (EduDonation $donation): int => (int) $donation->enquiries_count)
            ->addColumn('sent', fn (EduDonation $donation): string => $donation->created_at?->format('d M Y') ?? '—')
            ->addColumn('actions', $cell('actions'))
            ->rawColumns(['item', 'type', 'member', 'status_badge', 'actions'])
            // (only what the table shows)
            ->only(['id', 'item', 'type', 'member', 'location', 'status_badge', 'messages', 'sent', 'actions'])
            ->make(true);
    }

    public function show(EduDonation $donation): View
    {
        $donation->load(['user', 'enquiries']);

        return view('backend.admin.edu-donations.show', [
            'donation' => $donation,
            'reviewer' => $donation->reviewed_by ? User::query()->find($donation->reviewed_by) : null,
            'openReports' => $donation->reports()->where('status', 'open')->count(),
            // (a For Sale listing paid for on its own: its payment, confirmed with the listing)
            'listingPayment' => $donation->mode === 'sale' ? \App\Support\EduListingFee::paymentFor($donation) : null,
            'canApprove' => $this->actorCan('approve'),
            'canDelete' => $this->actorCan('delete'),
        ]);
    }

    /** A request's verification document (private: kept outside public/, shown to admins only) */
    public function document(EduDonation $donation, int $index): StreamedResponse
    {
        $doc = $donation->verificationDocuments()[$index] ?? null;
        $disk = Storage::disk(EduDonation::DOCUMENTS_DISK);
        abort_unless($doc && $disk->exists($doc['path']), 404);

        // (images and PDFs open in the browser; nothing else is accepted on upload)
        return $disk->response($doc['path'], $doc['name'], ['X-Content-Type-Options' => 'nosniff']);
    }

    public function approve(Request $request, EduDonation $donation): JsonResponse
    {
        return $this->review($request, $donation, true);
    }

    public function decline(Request $request, EduDonation $donation): JsonResponse
    {
        return $this->review($request, $donation, false);
    }

    public function destroy(EduDonation $donation): JsonResponse
    {
        foreach ((array) $donation->photos as $path) {
            InstituteFileUploader::deleteIfExists($path);
        }
        $donation->delete();
        FrontendEduDonationController::forgetStats();

        return response()->json(['ok' => true, 'message' => 'Deleted.', 'redirect' => route('admin.edu-donations.index')]);
    }

    /** Approve or decline (with a reason), and tell the member */
    public function review(Request $request, EduDonation $donation, bool $approved): JsonResponse
    {
        $note = trim((string) ($request->input('review_note') ?? $request->input('reason') ?? ''));
        $reviewer = $request->user();

        // A For Sale listing paid for on its own: approving it confirms its payment, declining it
        // declines the payment too (a declined payment cannot be approved)
        $paymentProblem = \App\Support\EduListingFee::reviewWithListing($donation, $approved, $reviewer instanceof User ? $reviewer : null, $note ?: null);
        if ($paymentProblem) {
            return response()->json(['message' => $paymentProblem], 422);
        }

        $donation->update([
            'approval_status' => $approved ? EduDonation::APPROVAL_APPROVED : EduDonation::APPROVAL_DECLINED,
            // Shown for the days the member chose, or 30 days from approval (the member can renew it);
            // with the seller membership until it ends
            'expires_at' => $approved ? EduDonation::shownUntilFor($donation->user, $donation->show_days) : $donation->expires_at,
            'reviewed_at' => now(),
            // (an employee reviewing is not in the users table)
            'reviewed_by' => $reviewer instanceof User ? $reviewer->id : null,
            'review_note' => $approved || $note === '' ? null : mb_substr($note, 0, 500),
        ]);
        FrontendEduDonationController::forgetStats();

        // The member: in the portal and by email
        $donation->loadMissing('user');
        $kind = ucfirst($donation->kindNoun());
        \App\Services\EduExchangeNotifier::user(
            $donation->user,
            $approved ? $kind.' approved' : $kind.' declined',
            $approved
                ? 'Your '.$donation->kindNoun().' "'.$donation->title.'" has been approved and is now shown in Edu Exchange'.($donation->expires_at ? ' until '.$donation->expires_at->format('j M Y') : '').'.'
                : 'Your '.$donation->kindNoun().' "'.$donation->title.'" has been declined.'.($donation->review_note ? ' Reason: '.$donation->review_note : ''),
            $approved ? $donation->publicUrl() : route('user.edu-donations.index'),
            'reviewed',
            $approved ? 'View listing' : 'My Listings',
            array_filter([
                'Listing' => $donation->title,
                'Shown until' => $approved && $donation->expires_at ? $donation->expires_at->format('j M Y') : null,
                'Reason' => $approved ? null : $donation->review_note,
            ])
        );

        return response()->json([
            'message' => ucfirst($donation->kindNoun()).' '.($approved ? 'approved: it is now live '.($donation->isRequest() ? 'under Wanted Items.' : 'in Edu Exchange.') : 'declined.'),
        ]);
    }

    /** The admin can do anything; an employee what their role allows on "Donations & Requests" */
    private function actorCan(string $action): bool
    {
        $actor = Auth::guard('employee')->user() ?? Auth::guard('web')->user();

        if ($actor && method_exists($actor, 'isAdmin') && $actor->isAdmin()) {
            return true;
        }

        return $actor && method_exists($actor, 'canModule') && $actor->canModule('edu_donations', $action);
    }
}
