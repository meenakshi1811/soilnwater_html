<?php

namespace App\Http\Controllers\Institute;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\InstituteEngagement;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class InstituteEngagementPortalController extends Controller
{
    /** The page, and its Followers DataTable's rows (the same URL, asked by the table) */
    public function index(Request $request): View|JsonResponse
    {
        $institute = auth()->user()->institute;
        abort_unless($institute, 404);

        if ($request->ajax()) {
            return $this->followersData($request, $institute);
        }

        $institute->loadCount(['followers', 'bookmarks']);

        $recentActivity = $institute->engagements()
            ->with('user:id,name,email')
            ->latest()
            ->limit(30)
            ->get();

        $brochureDownloads = $institute->engagements()
            ->where('action', InstituteEngagement::ACTION_BROCHURE_DOWNLOAD)
            ->count();

        $helpfulYes = $institute->profileFeedbacks()->where('vote', 'yes')->count();
        $helpfulNo = $institute->profileFeedbacks()->where('vote', 'no')->count();

        return view('backend.institute.engagement.index', compact(
            'institute',
            'recentActivity',
            'brochureDownloads',
            'helpfulYes',
            'helpfulNo',
        ));
    }

    /** The Followers DataTable: its search box looks in the name, email and phone; the newest first */
    private function followersData(Request $request, Institute $institute): JsonResponse
    {
        $search = trim((string) $request->input('search.value', ''));
        $query = User::query()
            ->join('institute_followers', 'institute_followers.user_id', '=', 'users.id')
            ->where('institute_followers.institute_id', $institute->id)
            ->select('users.id', 'users.name', 'users.email', 'users.phone_number');

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search): void {
                if ($search === '') {
                    return;
                }
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn ($q) => $q->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like)
                    ->orWhere('users.phone_number', 'like', $like));
            })
            ->order(function ($query) use ($request): void {
                // (only "Name" sorts; otherwise the newest followers first)
                if ($request->filled('order.0.column')) {
                    $query->orderBy('users.name', $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc');

                    return;
                }
                $query->orderByDesc('institute_followers.created_at');
            })
            ->addColumn('contact', fn (User $follower): string => view('backend.institute.engagement.partials.follower-contact', compact('follower'))->render())
            ->rawColumns(['contact'])
            // (only what the table shows)
            ->only(['id', 'name', 'contact'])
            ->make(true);
    }
}
