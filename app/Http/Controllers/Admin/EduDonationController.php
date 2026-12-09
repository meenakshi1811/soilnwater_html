<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Frontend\EduDonationController as FrontendEduDonationController;
use App\Models\EduDonation;
use App\Models\User;
use App\Services\PortalNotificationService;
use App\Support\InstituteFileUploader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin > Education > Donations & Requests: what members send from /edu-exchange/donate. Each one
 * waits here until approved (then donations show in Edu Exchange, requests under Wanted Items).
 */
class EduDonationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $mode = $request->string('mode')->toString();
        $search = trim($request->string('q')->toString());

        $query = EduDonation::query()->with('user')->withCount('enquiries');
        if (in_array($status, [EduDonation::APPROVAL_PENDING, EduDonation::APPROVAL_APPROVED, EduDonation::APPROVAL_DECLINED], true)) {
            $query->where('approval_status', $status);
        }
        if (array_key_exists($mode, EduDonation::MODES)) {
            $query->where('mode', $mode);
        }
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $like)
                ->orWhere('city', 'like', $like)
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like)));
        }

        return view('backend.admin.edu-donations.index', [
            'donations' => $query
                // Waiting ones first
                ->orderByRaw('CASE WHEN approval_status = ? THEN 0 ELSE 1 END', [EduDonation::APPROVAL_PENDING])
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => ['status' => $status, 'mode' => $mode, 'q' => $search],
            'pendingCount' => EduDonation::query()->where('approval_status', EduDonation::APPROVAL_PENDING)->count(),
            'canApprove' => $this->actorCan('approve'),
            'canDelete' => $this->actorCan('delete'),
        ]);
    }

    public function show(EduDonation $donation): View
    {
        $donation->load(['user', 'enquiries']);

        return view('backend.admin.edu-donations.show', [
            'donation' => $donation,
            'reviewer' => $donation->reviewed_by ? User::query()->find($donation->reviewed_by) : null,
            'canApprove' => $this->actorCan('approve'),
            'canDelete' => $this->actorCan('delete'),
        ]);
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

        $donation->update([
            'approval_status' => $approved ? EduDonation::APPROVAL_APPROVED : EduDonation::APPROVAL_DECLINED,
            'reviewed_at' => now(),
            // (an employee reviewing is not in the users table)
            'reviewed_by' => $reviewer instanceof User ? $reviewer->id : null,
            'review_note' => $approved || $note === '' ? null : mb_substr($note, 0, 500),
        ]);
        FrontendEduDonationController::forgetStats();

        $donation->loadMissing('user');
        PortalNotificationService::notifyOwnerOfReview(
            $donation->user,
            'Your '.strtolower($donation->modeLabel()),
            '"'.$donation->title.'"',
            $approved ? 'approved' : 'declined',
            $approved ? $donation->publicUrl() : route('user.edu-donations.index'),
            $approved ? null : $donation->review_note
        );

        return response()->json([
            'message' => $donation->modeLabel().' '.($approved ? 'approved: it is now live in Edu Exchange.' : 'declined.'),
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
