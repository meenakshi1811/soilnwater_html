<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\CommunityPost;
use App\Models\Consultant;
use App\Models\ConsultantService;
use App\Models\EduDonation;
use App\Models\Educator;
use App\Models\InstituteMaterial;
use App\Models\Offer;
use App\Models\PremiumPaymentSubmission;
use App\Models\ServiceProvider;
use App\Models\ServiceProviderService;
use App\Models\StudyMaterial;
use App\Models\UserAd;
use App\Models\Vendor;
use App\Models\VendorProduct;
use App\Services\PortalNotificationService;
use App\Support\ManagedInstitute;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ApprovalCenterController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->string('module')->toString();
        $approvals = $this->approvalItems();
        $moduleCounts = $approvals->groupBy('module_key')->map->count();

        return view('backend.admin.approvals.index', [
            'moduleCounts' => $moduleCounts,
            'activeModule' => $filter ?: 'all',
            'totalPendingApprovals' => $approvals->count(),
            'moduleFilters' => $this->moduleFilters(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        abort_unless($request->ajax(), 404);

        $filter = $request->string('module')->toString();
        $approvals = $this->approvalItems();

        if ($filter !== '' && $filter !== 'all') {
            $approvals = $approvals->where('module_key', $filter)->values();
        }

        $approvals = $approvals
            ->sortByDesc(fn (array $item) => $item['requested_at']?->timestamp ?? 0)
            ->values();

        return DataTables::of($approvals)
            ->addColumn('module_display', function (array $row): string {
                return '<span class="approval-module-badge bg-success-subtle text-success">'
                    .'<i class="fa-solid '.e($row['icon']).'" aria-hidden="true"></i> '
                    .e($row['module_label'])
                    .'</span>'
                    .'<div class="small text-muted mt-1">'.e($row['description']).'</div>';
            })
            ->addColumn('request_display', function (array $row): string {
                return '<div class="fw-semibold">'.e($row['title']).'</div>'
                    .'<div class="small text-muted">Request #'.e((string) $row['id']).'</div>';
            })
            ->editColumn('owner', fn (array $row): string => e($row['owner']))
            ->editColumn('requested_at', function (array $row): string {
                $timestamp = $row['requested_at'] ?? null;

                return $timestamp
                    ? $timestamp->timezone(config('app.timezone'))->format('d M Y, h:i A')
                    : '-';
            })
            ->addColumn('actions', function (array $row): string {
                return '<div class="d-inline-flex gap-2 flex-wrap justify-content-end">'
                    .'<a href="'.e($row['view_url']).'" class="btn btn-sm btn-outline-primary" title="View details">'
                    .'<i class="fa-solid fa-eye" aria-hidden="true"></i>'
                    .'</a>'
                    .'<button type="button" class="btn btn-sm btn-success js-review-approval" data-action-url="'.e($row['approve_url']).'" data-action-label="approve">Approve</button>'
                    .'<button type="button" class="btn btn-sm btn-outline-danger js-review-approval" data-action-url="'.e($row['decline_url']).'" data-action-label="decline">Decline</button>'
                    .'</div>';
            })
            ->rawColumns(['module_display', 'request_display', 'actions'])
            ->make(true);
    }

    public function approve(Request $request, string $type, int $id): JsonResponse
    {
        return $this->review($request, $type, $id, true);
    }

    public function decline(Request $request, string $type, int $id): JsonResponse
    {
        return $this->review($request, $type, $id, false);
    }

    private function approvalItems(): Collection
    {
        return collect()
            ->merge($this->pendingAds())
            ->merge($this->pendingOffers())
            ->merge($this->pendingVendorProducts())
            ->merge($this->pendingConsultantServices())
            ->merge($this->pendingServiceProviderServices())
            ->merge($this->pendingVendorPublicPages())
            ->merge($this->pendingConsultantPublicPages())
            ->merge($this->pendingServiceProviderPublicPages())
            ->merge($this->pendingCommunityPosts())
            ->merge($this->pendingPremiumPayments())
            ->merge($this->pendingEducatorAccounts())
            ->merge($this->pendingStudyMaterials())
            ->merge($this->pendingInstituteMaterials())
            ->merge($this->pendingEduDonations())
            ->merge($this->pendingChildProfiles());
    }

    private function pendingChildProfiles(): Collection
    {
        return ChildProfile::query()
            ->with(['parentUser:id,name,full_name', 'childUser:id,name,full_name'])
            ->where('status', 'pending')
            ->get()
            ->map(fn (ChildProfile $child): array => $this->makeItem(
                'child_profile',
                'child-profiles',
                'Child Profile',
                'fa-child',
                $child->id,
                $child->full_name,
                $child->parentUser?->full_name ?: ($child->parentUser?->name ?? 'Unknown parent'),
                'Child profile awaiting admin approval',
                $child->created_at,
                route('admin.child-profiles.show', $child)
            ));
    }

    private function pendingEducatorAccounts(): Collection
    {
        return Educator::query()
            ->with('user:id,name,full_name')
            ->where('status', 'pending')
            ->get()
            ->map(fn (Educator $educator): array => $this->makeItem(
                'educator',
                'educators',
                'Teacher / Tutor',
                'fa-chalkboard-user',
                $educator->id,
                $educator->display_name,
                $educator->user?->full_name ?: ($educator->user?->name ?? $educator->display_name),
                'Teacher / Tutor profile awaiting account approval',
                $educator->created_at,
                route('admin.educators.show', $educator)
            ));
    }

    private function pendingStudyMaterials(): Collection
    {
        return StudyMaterial::query()
            ->with(['educator:id,display_name', 'user:id,name,full_name'])
            ->where('status', 'pending')
            ->get()
            ->map(fn (StudyMaterial $material): array => $this->makeItem(
                'study_material',
                'study-materials',
                'Study Material',
                'fa-book-open',
                $material->id,
                $material->title,
                $material->educator?->display_name ?: ($material->user?->full_name ?: ($material->user?->name ?? 'Unknown educator')),
                'Study material awaiting approval',
                $material->created_at,
                route('admin.study-materials.index', ['status' => 'pending'])
            ));
    }

    /** Books, uniforms and other items schools, colleges and institutes sell or donate */
    private function pendingInstituteMaterials(): Collection
    {
        $materials = InstituteMaterial::query()
            ->with('institute.user')
            ->where('approval_status', InstituteMaterial::APPROVAL_PENDING)
            ->get()
            ->filter(fn (InstituteMaterial $material): bool => $material->institute !== null);
        $payments = $this->pendingListingFees(PremiumPaymentSubmission::TYPE_EDU_SHOP_POST, $materials->pluck('id'));

        return $materials
            ->map(fn (InstituteMaterial $material): array => $this->makeItem(
                'institute_material',
                'school-materials',
                'Books & uniforms (Edu Exchange)',
                'fa-book-open-reader',
                $material->id,
                $material->title,
                $material->institute->displayName(),
                $material->categoryLabel().' · '.($material->isDonation() ? 'Free (donation)' : ($material->priceLabel() ?? 'No price')).($material->class_label ? ' · '.$material->class_label : '')
                    .$this->listingFeeNote($payments->get($material->id)),
                $material->updated_at,
                // (paid for on its own: the payment page, with its screenshot and a link to the shop)
                $payments->has($material->id)
                    ? route('admin.premium-payments.show', $payments->get($material->id))
                    : ManagedInstitute::adminRoute($material->institute, 'materials.index')
            ))
            ->values();
    }

    /**
     * The waiting per-listing payments (For Sale without the seller membership) of these listings, by
     * listing id: they are reviewed with the listing, not as items of their own
     *
     * @return Collection<int, PremiumPaymentSubmission>
     */
    private function pendingListingFees(string $type, Collection $ids): Collection
    {
        if ($ids->isEmpty()) {
            return collect();
        }

        return PremiumPaymentSubmission::query()
            ->where('profile_type', $type)
            ->whereIn('profile_id', $ids)
            ->where('status', PremiumPaymentSubmission::STATUS_PENDING)
            ->orderBy('id')
            ->get()
            ->keyBy('profile_id');
    }

    private function listingFeeNote(?PremiumPaymentSubmission $payment): string
    {
        if (! $payment) {
            return '';
        }
        $parts = collect($payment->breakdown['lines'] ?? [])->map(fn (array $line) => $line['key'] === 'markup' ? 'high price charge' : 'listing fee')->implode(' + ');

        return ' · Paid '.\App\Models\PremiumPrice::formatAmount($payment->expected_amount).($parts !== '' ? ' ('.$parts.')' : '').': check the payment (approving verifies it)';
    }

    /** Members' donations and requests from /edu-exchange/donate */
    private function pendingEduDonations(): Collection
    {
        $donations = EduDonation::query()
            ->with('user')
            ->where('approval_status', EduDonation::APPROVAL_PENDING)
            ->get();
        $payments = $this->pendingListingFees(PremiumPaymentSubmission::TYPE_EDU_SELL_POST, $donations->pluck('id'));

        return $donations
            ->map(fn (EduDonation $donation): array => $this->makeItem(
                'edu_donation',
                'edu-donations',
                'Member listings (Edu Exchange)',
                'fa-hand-holding-heart',
                $donation->id,
                $donation->title,
                $donation->user?->full_name ?: $donation->user?->name ?: 'Member',
                $donation->modeLabel().' · '.$donation->categoryLabel().($donation->isSale() && $donation->priceLabel() ? ' · '.$donation->priceLabel() : '').' · Qty '.$donation->quantity.' · '.$donation->city
                    .$this->listingFeeNote($payments->get($donation->id)),
                $donation->created_at,
                route('admin.edu-donations.show', $donation)
            ))
            ->values();
    }

    private function pendingAds(): Collection
    {
        return UserAd::query()
            ->with('user:id,name,full_name')
            ->where('status', 'pending')
            ->get()
            ->map(fn (UserAd $ad): array => $this->makeItem(
                'ad',
                'ads',
                'Ad',
                'fa-rectangle-ad',
                $ad->id,
                $ad->title,
                $ad->user?->full_name ?: ($ad->user?->name ?? 'Unknown user'),
                'Ad submission',
                $ad->submitted_at ?: $ad->created_at,
                route('admin.ads.submissions.show', $ad)
            ));
    }

    private function pendingOffers(): Collection
    {
        return Offer::query()
            ->with('user:id,name,full_name')
            ->where('status', 'inactive')
            ->where('approval_status', 'pending')
            ->get()
            ->map(fn (Offer $offer): array => $this->makeItem(
                'offer',
                'offers',
                'Offer',
                'fa-tags',
                $offer->id,
                $offer->title,
                $offer->user?->full_name ?: ($offer->user?->name ?? 'Unknown user'),
                'Offer awaiting activation',
                $offer->updated_at ?: $offer->created_at,
                route('offers.edit', $offer)
            ));
    }

    private function pendingVendorProducts(): Collection
    {
        return VendorProduct::query()
            ->with('vendor:id,company_name,display_name')
            ->where(fn ($query) => $query->where('status', 'pending')->orWhereNull('status'))
            ->get()
            ->map(fn (VendorProduct $product): array => $this->makeItem(
                'vendor_product',
                'vendor-products',
                'Vendor Product',
                'fa-boxes-stacked',
                $product->id,
                $product->name,
                $product->vendor?->display_name ?: ($product->vendor?->company_name ?? 'Unknown vendor'),
                'Product from vendor',
                $product->updated_at ?: $product->created_at,
                route('admin.vendor-products.show', $product)
            ));
    }

    private function pendingConsultantServices(): Collection
    {
        return ConsultantService::query()
            ->with('consultant:id,company_name,display_name')
            ->where(fn ($query) => $query->where('status', 'pending')->orWhereNull('status'))
            ->get()
            ->map(fn (ConsultantService $service): array => $this->makeItem(
                'consultant_service',
                'consultant-services',
                'Consultant Service',
                'fa-user-tie',
                $service->id,
                $service->name,
                $service->consultant?->display_name ?: ($service->consultant?->company_name ?? 'Unknown consultant'),
                'Service from consultant',
                $service->updated_at ?: $service->created_at,
                route('admin.consultant-services.show', $service)
            ));
    }

    private function pendingServiceProviderServices(): Collection
    {
        return ServiceProviderService::query()
            ->with('service_provider:id,company_name,display_name')
            ->where(fn ($query) => $query->where('status', 'pending')->orWhereNull('status'))
            ->get()
            ->map(fn (ServiceProviderService $service): array => $this->makeItem(
                'service_provider_service',
                'service-provider-services',
                'Service Provider Service',
                'fa-screwdriver-wrench',
                $service->id,
                $service->name,
                $service->service_provider?->display_name ?: ($service->service_provider?->company_name ?? 'Unknown service provider'),
                'Service from service provider',
                $service->updated_at ?: $service->created_at,
                route('admin.service-provider-services.show', $service)
            ));
    }

    private function pendingVendorPublicPages(): Collection
    {
        return Vendor::query()
            ->where('public_page_status', 'pending')
            ->whereNotNull('pending_page_data')
            ->get()
            ->map(fn (Vendor $vendor): array => $this->makeItem(
                'vendor_public_page',
                'public-pages',
                'Vendor Public Page',
                'fa-store',
                $vendor->id,
                $vendor->display_name ?: $vendor->company_name,
                $vendor->company_name,
                'Public page request from vendor',
                $vendor->public_page_submitted_at ?: $vendor->updated_at,
                route('admin.vendors.public-page.review', $vendor)
            ));
    }

    private function pendingConsultantPublicPages(): Collection
    {
        return Consultant::query()
            ->where('public_page_status', 'pending')
            ->whereNotNull('pending_page_data')
            ->get()
            ->map(fn (Consultant $consultant): array => $this->makeItem(
                'consultant_public_page',
                'public-pages',
                'Consultant Public Page',
                'fa-user-tie',
                $consultant->id,
                $consultant->display_name ?: $consultant->company_name,
                $consultant->company_name,
                'Public page request from consultant',
                $consultant->public_page_submitted_at ?: $consultant->updated_at,
                route('admin.consultants.public-page.review', $consultant)
            ));
    }

    private function pendingPremiumPayments(): Collection
    {
        return PremiumPaymentSubmission::query()
            ->with('user:id,name,full_name')
            ->where('status', PremiumPaymentSubmission::STATUS_PENDING)
            // (a payment for one listing is reviewed with that listing)
            ->whereNotIn('profile_type', PremiumPaymentSubmission::LISTING_FEE_TYPES)
            ->get()
            ->map(fn (PremiumPaymentSubmission $submission): array => $this->makeItem(
                'premium_payment',
                'premium-payments',
                'Premium Payment',
                'fa-crown',
                $submission->id,
                $submission->profileTypeLabel().' payment proof',
                $submission->user?->full_name ?: ($submission->user?->name ?? 'Unknown user'),
                $submission->profileDisplayName(),
                $submission->submitted_at ?: $submission->created_at,
                route('admin.premium-payments.show', $submission)
            ));
    }

    private function pendingCommunityPosts(): Collection
    {
        return CommunityPost::query()
            ->with('user:id,name,full_name')
            ->pendingApproval()
            ->get()
            ->map(fn (CommunityPost $post): array => $this->makeItem(
                'community_post',
                'community-posts',
                'Community Post',
                'fa-pen-nib',
                $post->id,
                $post->title,
                $post->user?->full_name ?: ($post->user?->name ?? 'Unknown user'),
                $post->typeLabel().' awaiting publish approval',
                $post->submitted_at ?: $post->created_at,
                route('admin.community-posts.show', $post)
            ));
    }

    private function pendingServiceProviderPublicPages(): Collection
    {
        return ServiceProvider::query()
            ->where('public_page_status', 'pending')
            ->whereNotNull('pending_page_data')
            ->get()
            ->map(fn (ServiceProvider $serviceProvider): array => $this->makeItem(
                'service_provider_public_page',
                'public-pages',
                'Service Public Page',
                'fa-screwdriver-wrench',
                $serviceProvider->id,
                $serviceProvider->display_name ?: $serviceProvider->company_name,
                $serviceProvider->company_name,
                'Public page request from service provider',
                $serviceProvider->public_page_submitted_at ?: $serviceProvider->updated_at,
                route('admin.service_providers.public-page.review', $serviceProvider)
            ));
    }

    private function makeItem(string $type, string $moduleKey, string $moduleLabel, string $icon, int $id, string $title, string $owner, string $description, mixed $requestedAt, string $viewUrl): array
    {
        return [
            'type' => $type,
            'module_key' => $moduleKey,
            'module_label' => $moduleLabel,
            'icon' => $icon,
            'id' => $id,
            'title' => $title,
            'owner' => $owner,
            'description' => $description,
            'requested_at' => $requestedAt,
            'view_url' => $viewUrl,
            'approve_url' => route('admin.approvals.approve', [$type, $id]),
            'decline_url' => route('admin.approvals.decline', [$type, $id]),
        ];
    }

    private function moduleFilters(): array
    {
        return [
            'all' => 'All approvals',
            'ads' => 'Ads',
            'offers' => 'Offers',
            'vendor-products' => 'Vendor products',
            'consultant-services' => 'Consultant services',
            'service-provider-services' => 'Service services',
            'public-pages' => 'Public pages',
            'community-posts' => 'Community posts',
            'premium-payments' => 'Premium payments',
            'educators' => 'Teachers / Tutors',
            'study-materials' => 'Study materials',
            'school-materials' => 'Books & uniforms (Edu Exchange)',
            'edu-donations' => 'Member listings (Edu Exchange)',
            'child-profiles' => 'Child profiles',
        ];
    }

    private function review(Request $request, string $type, int $id, bool $approved): JsonResponse
    {
        abort_unless(array_key_exists($type, $this->reviewableTypes()), 404);

        return match ($type) {
            'ad' => $approved
                ? app(AdSubmissionController::class)->approve($request, UserAd::findOrFail($id))
                : app(AdSubmissionController::class)->reject($this->withDefaultReviewNote($request), UserAd::findOrFail($id)),
            'offer' => $this->reviewOffer(Offer::findOrFail($id), $approved),
            'vendor_product' => $approved
                ? app(VendorProductApprovalController::class)->approve(VendorProduct::findOrFail($id), $request)
                : app(VendorProductApprovalController::class)->reject(VendorProduct::findOrFail($id)),
            'consultant_service' => $approved
                ? app(ConsultantServiceApprovalController::class)->approve(ConsultantService::findOrFail($id), $request)
                : app(ConsultantServiceApprovalController::class)->reject(ConsultantService::findOrFail($id)),
            'service_provider_service' => $approved
                ? app(ServiceProviderServiceApprovalController::class)->approve(ServiceProviderService::findOrFail($id), $request)
                : app(ServiceProviderServiceApprovalController::class)->reject(ServiceProviderService::findOrFail($id)),
            'vendor_public_page' => $approved
                ? app(VendorController::class)->approvePublicPage($request, Vendor::findOrFail($id))
                : app(VendorController::class)->declinePublicPage(Vendor::findOrFail($id)),
            'consultant_public_page' => $approved
                ? app(ConsultantController::class)->approvePublicPage($request, Consultant::findOrFail($id))
                : app(ConsultantController::class)->declinePublicPage(Consultant::findOrFail($id)),
            'service_provider_public_page' => $approved
                ? app(ServiceProviderController::class)->approvePublicPage($request, ServiceProvider::findOrFail($id))
                : app(ServiceProviderController::class)->declinePublicPage(ServiceProvider::findOrFail($id)),
            'community_post' => $approved
                ? app(CommunityPostApprovalController::class)->approve($request, CommunityPost::findOrFail($id))
                : app(CommunityPostApprovalController::class)->decline($this->withDefaultReviewNote($request), CommunityPost::findOrFail($id)),
            'premium_payment' => $approved
                ? app(PremiumPaymentSubmissionController::class)->approve($request, PremiumPaymentSubmission::findOrFail($id))
                : app(PremiumPaymentSubmissionController::class)->reject($this->withDefaultReviewNote($request), PremiumPaymentSubmission::findOrFail($id)),
            'educator' => $approved
                ? app(EducatorController::class)->approve($request, Educator::findOrFail($id))
                : app(EducatorController::class)->reject($this->withEducatorRejectReason($request), Educator::findOrFail($id)),
            'study_material' => $approved
                ? app(StudyMaterialApprovalController::class)->approve(StudyMaterial::findOrFail($id))
                : app(StudyMaterialApprovalController::class)->reject(StudyMaterial::findOrFail($id)),
            'institute_material' => $this->reviewInstituteMaterial($request, InstituteMaterial::findOrFail($id), $approved),
            'edu_donation' => app(EduDonationController::class)->review($request, EduDonation::findOrFail($id), $approved),
            'child_profile' => $approved
                ? app(ChildProfileController::class)->approve(ChildProfile::findOrFail($id))
                : app(ChildProfileController::class)->reject($this->withDefaultReviewNote($request), ChildProfile::findOrFail($id)),
        };
    }


    private function withDefaultReviewNote(Request $request): Request
    {
        if (! $request->filled('review_note')) {
            $request->merge(['review_note' => 'Declined from Approval Center.']);
        }

        return $request;
    }

    private function withEducatorRejectReason(Request $request): Request
    {
        if (! $request->filled('reason')) {
            $request->merge([
                'reason' => $request->input('review_note') ?: 'Declined from Approval Center.',
            ]);
        }

        return $request;
    }

    private function reviewInstituteMaterial(Request $request, InstituteMaterial $material, bool $approved): JsonResponse
    {
        $reviewer = $request->user();
        $note = trim((string) $request->input('review_note', ''));

        // A book seller's For Sale item paid for on its own: approving it confirms its payment,
        // declining it declines the payment too (a declined payment cannot be approved)
        $paymentProblem = \App\Support\EduListingFee::reviewWithListing($material, $approved, $reviewer instanceof \App\Models\User ? $reviewer : null, $note ?: null);
        if ($paymentProblem) {
            return response()->json(['message' => $paymentProblem], 422);
        }

        $material->update([
            'approval_status' => $approved ? InstituteMaterial::APPROVAL_APPROVED : InstituteMaterial::APPROVAL_DECLINED,
            'reviewed_at' => now(),
            // (an employee reviewing is not in the users table)
            'reviewed_by' => $reviewer instanceof \App\Models\User ? $reviewer->id : null,
            'review_note' => $approved || $note === '' ? null : mb_substr($note, 0, 500),
        ]);

        // The school / book seller: in the portal and by email (not to an associate seller's placeholder address)
        $material->loadMissing('institute.user');
        $owner = $material->institute?->user;
        if ($owner) {
            \App\Services\EduExchangeNotifier::user(
                $owner,
                $approved ? 'Listing approved' : 'Listing declined',
                $approved
                    ? 'Your listing "'.$material->title.'" has been approved and is now shown in Edu Exchange.'
                    : 'Your listing "'.$material->title.'" has been declined.'.($material->review_note ? ' Reason: '.$material->review_note : ''),
                $owner->portalRoute('materials.index'),
                'reviewed',
                'Books & Uniforms',
                array_filter(['Listing' => $material->title, 'Reason' => $approved ? null : $material->review_note])
            );
        }

        return response()->json(['message' => 'Listing '.($approved ? 'approved' : 'declined').' successfully.']);
    }

    private function reviewOffer(Offer $offer, bool $approved): JsonResponse
    {
        $offer->update([
            'status' => $approved ? 'active' : 'inactive',
            'approval_status' => $approved ? 'approved' : 'declined',
            'approval_reviewed_at' => now(),
            'approval_reviewed_by' => request()->user()?->id,
        ]);

        PortalNotificationService::notifyOwnerOfReview(
            $offer->user,
            'Offer',
            $offer->title,
            $approved ? 'approved' : 'declined',
            route('offers.index')
        );

        return response()->json(['message' => 'Offer '.($approved ? 'approved' : 'declined').' successfully.']);
    }

    private function reviewableTypes(): array
    {
        return array_fill_keys([
            'ad',
            'offer',
            'vendor_product',
            'consultant_service',
            'service_provider_service',
            'vendor_public_page',
            'consultant_public_page',
            'service_provider_public_page',
            'community_post',
            'premium_payment',
            'educator',
            'study_material',
            'institute_material',
            'edu_donation',
            'child_profile',
        ], true);
    }
}
