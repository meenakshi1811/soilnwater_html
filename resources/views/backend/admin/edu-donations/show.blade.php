@extends('backend.layouts.app')
@section('title', $donation->title.' · Edu Exchange Member Listings')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
  .edd-photos { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 0.75rem; }
  .edd-photos a { display: block; aspect-ratio: 1; border-radius: 10px; overflow: hidden; background: #f1f5f9; }
  .edd-photos img { width: 100%; height: 100%; object-fit: cover; }
  .edd-description p { margin: 0 0 0.5rem; }
  .edd-description ul, .edd-description ol { margin: 0 0 0.5rem; padding-left: 1.2rem; }
</style>
@endpush

@section('content')
@php
  $approval = $donation->approval_status;
  $badge = $approval === 'approved' ? 'success' : ($approval === 'declined' ? 'danger' : 'warning');
  $member = $donation->user;
  // Exactly the form the member filled in (Post a Listing: For Sale / Donate / Exchange / Wanted, or
  // the Donate / Request form): the same sections, fields, labels and order, nothing more or less
  $sections = \App\Support\EduListingFormFields::for($donation);
  $openReports = $openReports ?? 0;
@endphp
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
      <p class="ems-kicker mb-1">Edu Exchange · Member Listings</p>
      <h2 class="admin-title mb-1">{{ $donation->title }}</h2>
      <span class="badge {{ $donation->isRequest() ? 'bg-info text-dark' : 'bg-success' }}">{{ $donation->modeLabel() }}</span>
      <span class="badge bg-{{ $badge }}{{ $badge === 'warning' ? ' text-dark' : '' }}">{{ $donation->approvalLabel() }}</span>
      @if ($donation->status !== 'open')<span class="badge bg-secondary">{{ $donation->statusLabel() }} (by the member)</span>@endif
      @if ($approval === 'approved' && $donation->isExpired())<span class="badge bg-secondary">Expired</span>@endif
      @if ($openReports > 0)<a href="{{ route('admin.edu-exchange-reports.index') }}" class="badge bg-danger text-decoration-none">{{ $openReports }} open {{ $openReports === 1 ? 'report' : 'reports' }}</a>@endif
    </div>
    <div class="d-flex gap-2 flex-wrap">
      @if ($canApprove && $approval !== 'approved')
        <button type="button" class="btn btn-success js-edd-approve" data-url="{{ route('admin.edu-donations.approve', $donation) }}">Approve</button>
      @endif
      @if ($canApprove && $approval !== 'declined')
        <button type="button" class="btn btn-outline-warning js-edd-decline" data-url="{{ route('admin.edu-donations.decline', $donation) }}">Decline</button>
      @endif
      @if ($donation->isPubliclyVisible() || $donation->isCompletedStory())
        <a href="{{ $donation->publicUrl() }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View on site</a>
      @endif
      @if ($canDelete)
        <button type="button" class="btn btn-outline-danger js-edd-delete" data-url="{{ route('admin.edu-donations.destroy', $donation) }}">Delete</button>
      @endif
      <a href="{{ route('admin.edu-donations.index') }}" class="btn btn-light">Back to list</a>
    </div>
  </div>

  @if ($approval === 'declined' && $donation->review_note)
    <div class="alert alert-danger"><strong>Declined:</strong> {{ $donation->review_note }}</div>
  @endif

  <div class="row g-4">
    <div class="col-lg-8">
      <p class="text-secondary small mb-2"><i class="fa-solid fa-file-lines me-1"></i>Sent from the {{ $donation->isFromPostListing() ? 'Post a Listing' : 'Donate / Request' }} form, as filled in by the member:</p>
      @foreach ($sections as $section)
        <div class="chart-card mb-4">
          <h5 class="mb-3">{{ $section['title'] }}</h5>
          <dl class="row mb-0">
            @foreach ($section['fields'] as $field)
              @if ($field['type'] === 'photos')
                @if ($field['value'] !== [])
                  <div class="edd-photos col-12">
                    @foreach ($field['value'] as $photo)
                      <a href="{{ $photo }}" target="_blank" rel="noopener"><img src="{{ $photo }}" alt="Photo {{ $loop->iteration }}"></a>
                    @endforeach
                  </div>
                @else
                  <p class="text-secondary mb-0 col-12">No photos added.</p>
                @endif
              @elseif ($field['type'] === 'files')
                {{-- (private files: opened through the admin only) --}}
                <dt class="col-sm-4">{{ $field['label'] }}</dt>
                <dd class="col-sm-8">
                  @forelse ($field['value'] as $file)
                    <a href="{{ $file['url'] }}" target="_blank" rel="noopener" class="d-block"><i class="fa-solid fa-file-shield me-1"></i>{{ $file['name'] }}</a>
                  @empty
                    —
                  @endforelse
                </dd>
              @else
                <dt class="col-sm-4">{{ $field['label'] }}</dt>
                <dd class="col-sm-8{{ $field['type'] === 'description' ? ' edd-description' : '' }}">{{ filled($field['value']) ? $field['value'] : '—' }}</dd>
              @endif
            @endforeach
          </dl>
        </div>
      @endforeach

      <div class="chart-card mb-4">
        <h5 class="mb-3">Messages <span class="text-secondary small">({{ $donation->enquiries->count() }})</span></h5>
        @forelse ($donation->enquiries as $enquiry)
          <div class="border-bottom pb-2 mb-2">
            <strong>{{ $enquiry->name }}</strong> · {{ $enquiry->phone }}
            @if ($enquiry->email) · {{ $enquiry->email }}@endif
            <span class="text-secondary small"> · {{ $enquiry->created_at?->format('d M Y, h:i A') }}</span>
            @if ($enquiry->message)<div class="text-secondary">{{ $enquiry->message }}</div>@endif
          </div>
        @empty
          <p class="text-secondary mb-0">No messages yet.</p>
        @endforelse
      </div>
    </div>

    <div class="col-lg-4">
      <div class="chart-card mb-4">
        <h5 class="mb-3">Member</h5>
        @if ($member)
          <p class="mb-1 fw-semibold">{{ $member->full_name ?: $member->name }}</p>
          @if ($member->email)<p class="mb-1"><i class="fa-solid fa-envelope me-1 text-secondary"></i>{{ $member->email }}</p>@endif
          @if ($member->phone_number)<p class="mb-1"><i class="fa-solid fa-phone me-1 text-secondary"></i>{{ $member->phone_number }}</p>@endif
          <p class="mb-0 text-secondary small">Account: {{ ucfirst(str_replace('_', ' ', (string) $member->role)) }}</p>
        @else
          <p class="text-secondary mb-0">The account was deleted.</p>
        @endif
      </div>
      {{-- For Sale without the seller membership: the payment for this listing (Approve confirms it, Decline declines it) --}}
      @if ($listingPayment ?? null)
        @php
          $paymentBadge = ['pending' => ['warning text-dark', 'Waiting for verification'], 'approved' => ['success', 'Verified'], 'rejected' => ['danger', 'Declined']][$listingPayment->status] ?? ['secondary', ucfirst($listingPayment->status)];
        @endphp
        <div class="chart-card mb-4 border-warning">
          <h5 class="mb-3"><i class="fa-solid fa-tag me-1 text-warning"></i>Listing payment</h5>
          <dl class="row mb-2 small">
            <dt class="col-5">Status</dt><dd class="col-7"><span class="badge bg-{{ $paymentBadge[0] }}">{{ $paymentBadge[1] }}</span></dd>
            <dt class="col-5">Amount</dt><dd class="col-7 fw-semibold">{{ \App\Models\PremiumPrice::formatAmount($listingPayment->expected_amount) }}</dd>
            @if (! empty($listingPayment->breakdown['lines']))
              <dt class="col-5">Made of</dt><dd class="col-7">@include('backend.admin.partials.edu-listing-payment-lines', ['payment' => $listingPayment])</dd>
            @endif
            @if ($listingPayment->transaction_reference)
              <dt class="col-5">Transaction ref.</dt><dd class="col-7">{{ $listingPayment->transaction_reference }}</dd>
            @endif
            @if ($listingPayment->user_note)
              <dt class="col-5">Member's note</dt><dd class="col-7">{{ $listingPayment->user_note }}</dd>
            @endif
            <dt class="col-5">Submitted</dt><dd class="col-7">{{ $listingPayment->submitted_at?->format('d M Y, h:i A') ?? '—' }}</dd>
            @if ($listingPayment->admin_note && ! $listingPayment->isPending())
              <dt class="col-5">Admin note</dt><dd class="col-7">{{ $listingPayment->admin_note }}</dd>
            @endif
          </dl>
          <a href="{{ $listingPayment->screenshotUrl() }}" target="_blank" rel="noopener" class="d-block mb-2">
            <img src="{{ $listingPayment->screenshotUrl() }}" alt="Payment screenshot" class="img-fluid rounded border" style="max-height: 260px;">
          </a>
          @if ($listingPayment->isPending())
            <p class="small text-secondary mb-2">Check the payment before approving: <strong>Approve</strong> also verifies it, <strong>Decline</strong> also declines it.</p>
          @endif
          <a href="{{ route('admin.premium-payments.show', $listingPayment) }}" class="small"><i class="fa-solid fa-receipt me-1"></i>Open in Premium Payments</a>
        </div>
      @endif

      <div class="chart-card">
        <h5 class="mb-3">Review</h5>
        <dl class="row mb-0 small">
          <dt class="col-5">Sent</dt><dd class="col-7">{{ $donation->created_at?->format('d M Y, h:i A') }}</dd>
          <dt class="col-5">Reviewed</dt><dd class="col-7">{{ $donation->reviewed_at?->format('d M Y, h:i A') ?? '—' }}</dd>
          <dt class="col-5">Reviewed by</dt><dd class="col-7">{{ $reviewer?->name ?? ($donation->reviewed_at ? 'Staff' : '—') }}</dd>
          <dt class="col-5">Shown until</dt><dd class="col-7">{{ $donation->expires_at?->format('d M Y') ?? '—' }}</dd>
          @if ($donation->completed_at)
            <dt class="col-5">Completed</dt><dd class="col-7">{{ $donation->completed_at->format('d M Y') }}</dd>
          @endif
        </dl>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
@include('backend.admin.edu-donations.partials.review-script')
@endpush
