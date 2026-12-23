<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\EduDonationCampaign;
use App\Rules\SafeUploadedImage;
use App\Support\InstituteFileUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Admin > Edu Exchange > Donation Campaigns ("Create donation campaigns" in the spec): campaigns
 * shown under /edu-exchange/campaigns. Members donate to one from its page, and its progress counts
 * their approved donations.
 */
class EduDonationCampaignController extends Controller
{
    public function index(): View
    {
        // (the list comes from data(), in a DataTable)
        return view('backend.admin.edu-campaigns.index', [
            'canAdd' => $this->actorCan('add'),
        ]);
    }

    /** The Donation Campaigns DataTable: its search box looks in the title, beneficiary and location */
    public function data(Request $request): JsonResponse
    {
        abort_unless($request->ajax(), 404);

        $search = trim((string) $request->input('search.value', ''));
        $canWrite = $this->actorCan('write');
        $canDelete = $this->actorCan('delete');

        $query = EduDonationCampaign::query()
            ->withDonatedQuantity()
            ->withCount(['donations as pending_count' => fn ($q) => $q->where('approval_status', EduDonation::APPROVAL_PENDING)]);

        // (the variables by name, not compact(): an arrow function only takes in those it names)
        $cell = fn (string $column) => fn (EduDonationCampaign $campaign): string => view('backend.admin.edu-campaigns.partials.cell', ['column' => $column, 'campaign' => $campaign, 'canWrite' => $canWrite, 'canDelete' => $canDelete])->render();

        return DataTables::eloquent($query)
            ->filter(function ($query) use ($search): void {
                if ($search === '') {
                    return;
                }
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn ($q) => $q->where('title', 'like', $like)
                    ->orWhere('beneficiary', 'like', $like)
                    ->orWhere('location', 'like', $like));
            })
            ->order(function ($query) use ($request): void {
                // (only "Dates" sorts, by the start date; otherwise the newest first)
                if ($request->filled('order.0.column')) {
                    $query->orderBy('starts_on', $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc');

                    return;
                }
                $query->latest();
            })
            ->addColumn('campaign', $cell('campaign'))
            ->addColumn('items', fn (EduDonationCampaign $campaign): string => $campaign->itemTypeLabel())
            ->addColumn('progress', $cell('progress'))
            ->addColumn('dates', fn (EduDonationCampaign $campaign): string => ($campaign->starts_on?->format('d M Y') ?? 'Now').' – '.($campaign->ends_on?->format('d M Y') ?? 'No end date'))
            ->addColumn('status_badge', $cell('status'))
            ->addColumn('actions', $cell('actions'))
            ->rawColumns(['campaign', 'progress', 'status_badge', 'actions'])
            // (only what the table shows)
            ->only(['id', 'campaign', 'items', 'progress', 'dates', 'status_badge', 'actions'])
            ->make(true);
    }

    public function create(): View
    {
        return view('backend.admin.edu-campaigns.form', ['campaign' => new EduDonationCampaign(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = EduDonationCampaign::uniqueSlug($data['title']);
        $data['created_by'] = Auth::guard('web')->id();
        if ($request->hasFile('image')) {
            $data['image_path'] = InstituteFileUploader::storeImage($request->file('image'), 'edu-campaigns');
        }

        EduDonationCampaign::query()->create($data);

        return redirect()->route('admin.edu-campaigns.index')->with('status', 'Campaign created.');
    }

    public function edit(EduDonationCampaign $campaign): View
    {
        return view('backend.admin.edu-campaigns.form', ['campaign' => $campaign]);
    }

    public function update(Request $request, EduDonationCampaign $campaign): RedirectResponse
    {
        $data = $this->validated($request);
        if ($data['title'] !== $campaign->title) {
            $data['slug'] = EduDonationCampaign::uniqueSlug($data['title'], $campaign->id);
        }
        if ($request->hasFile('image')) {
            InstituteFileUploader::deleteIfExists($campaign->image_path);
            $data['image_path'] = InstituteFileUploader::storeImage($request->file('image'), 'edu-campaigns');
        } elseif ($request->boolean('remove_image')) {
            InstituteFileUploader::deleteIfExists($campaign->image_path);
            $data['image_path'] = null;
        }

        $campaign->update($data);

        return redirect()->route('admin.edu-campaigns.index')->with('status', 'Campaign updated.');
    }

    /** The donations given to it stay; they just no longer belong to a campaign (nullOnDelete) */
    public function destroy(EduDonationCampaign $campaign): RedirectResponse
    {
        InstituteFileUploader::deleteIfExists($campaign->image_path);
        $campaign->delete();

        return redirect()->route('admin.edu-campaigns.index')->with('status', 'Campaign deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'item_type' => ['nullable', Rule::in(array_keys(EduDonation::TYPES))],
            'target_quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'beneficiary' => ['nullable', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:160'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'image' => ['nullable', 'image', new SafeUploadedImage(5120, ['jpg', 'jpeg', 'png', 'webp'])],
        ], [
            'ends_on.after_or_equal' => 'The end date cannot be before the start date.',
        ]);

        unset($data['image']);
        $data['title'] = trim($data['title']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function actorCan(string $action): bool
    {
        $actor = Auth::guard('employee')->user() ?? Auth::guard('web')->user();

        if ($actor && method_exists($actor, 'isAdmin') && $actor->isAdmin()) {
            return true;
        }

        return $actor && method_exists($actor, 'canModule') && $actor->canModule('edu_donations', $action);
    }
}
