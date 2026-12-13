<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\EduDonationCampaign;
use App\Rules\SafeUploadedImage;
use App\Support\InstituteFileUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin > Edu Exchange > Donation Campaigns ("Create donation campaigns" in the spec): campaigns
 * shown under /edu-exchange/campaigns. Members donate to one from its page, and its progress counts
 * their approved donations.
 */
class EduDonationCampaignController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $campaigns = EduDonationCampaign::query()
            ->withDonatedQuantity()
            ->withCount(['donations as pending_count' => fn ($q) => $q->where('approval_status', EduDonation::APPROVAL_PENDING)])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', '%'.$search.'%')
                ->orWhere('beneficiary', 'like', '%'.$search.'%')
                ->orWhere('location', 'like', '%'.$search.'%')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('backend.admin.edu-campaigns.index', [
            'campaigns' => $campaigns,
            'search' => $search,
            'canAdd' => $this->actorCan('add'),
            'canWrite' => $this->actorCan('write'),
            'canDelete' => $this->actorCan('delete'),
        ]);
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
