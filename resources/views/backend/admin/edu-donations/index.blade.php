@extends('backend.layouts.app')
@section('title', 'Edu Exchange Member Listings')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
  .edd-thumb { width: 56px; height: 56px; border-radius: 8px; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; color: #64748b; }
  .edd-thumb img { width: 100%; height: 100%; object-fit: cover; }
</style>
@endpush

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Education · Edu Exchange</p>
      <h2 class="admin-title mb-1">Member Listings</h2>
      <p class="text-secondary mb-0">What members post (Post a Listing, and the Donate / Request form). Approved sale, donation and exchange listings show in Edu Exchange, and Wanted requests under Wanted Items, for {{ \App\Models\EduDonation::SHOWN_FOR_DAYS }} days.</p>
    </div>
    @if ($pendingCount > 0)
      <a href="{{ route('admin.edu-donations.index', ['status' => 'pending']) }}" class="btn btn-warning"><i class="fa-solid fa-hourglass-half me-1"></i> {{ $pendingCount }} waiting for review</a>
    @endif
  </div>

  <form method="GET" class="chart-card p-3 mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <label for="eddQ" class="form-label mb-1">Search</label>
        <input type="search" id="eddQ" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Title, city, member name or email">
      </div>
      <div class="col-md-3">
        <label for="eddStatus" class="form-label mb-1">Status</label>
        <select id="eddStatus" name="status" class="form-select">
          <option value="">All</option>
          <option value="pending" @selected($filters['status'] === 'pending')>Waiting for approval</option>
          <option value="approved" @selected($filters['status'] === 'approved')>Approved</option>
          <option value="declined" @selected($filters['status'] === 'declined')>Declined</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="eddMode" class="form-label mb-1">Type</label>
        <select id="eddMode" name="mode" class="form-select">
          <option value="">All types</option>
          @foreach (\App\Models\EduDonation::MODES as $key => $label)
            <option value="{{ $key }}" @selected($filters['mode'] === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
        <a href="{{ route('admin.edu-donations.index') }}" class="btn btn-light">Reset</a>
      </div>
    </div>
  </form>

  <div class="chart-card p-3 p-lg-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle w-100 mb-0 js-edd-list">
        <thead>
          <tr>
            <th>Item</th>
            <th>Type</th>
            <th>Member</th>
            <th>Location</th>
            <th>Status</th>
            <th>Messages</th>
            <th>Sent</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($donations as $donation)
            @php
              $approval = $donation->approval_status;
              $badge = $approval === 'approved' ? 'success' : ($approval === 'declined' ? 'danger' : 'warning');
            @endphp
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="edd-thumb">
                    @if ($donation->coverUrl())
                      <img src="{{ $donation->coverUrl() }}" alt="">
                    @else
                      <i class="fa-solid {{ $donation->categoryIcon() }}" aria-hidden="true"></i>
                    @endif
                  </span>
                  <div>
                    <a href="{{ route('admin.edu-donations.show', $donation) }}" class="fw-semibold">{{ $donation->title }}</a>
                    <div class="small text-secondary">{{ $donation->categoryLine() }} · {{ $donation->conditionLabel() }} · {{ $donation->cardPrice()[0] }} · Qty {{ $donation->quantity }}</div>
                  </div>
                </div>
              </td>
              <td><span class="badge {{ $donation->isRequest() ? 'bg-info text-dark' : 'bg-success' }}">{{ $donation->modeLabel() }}</span>@if ($donation->isFromPostListing())<div class="small text-secondary">Post a Listing</div>@endif</td>
              <td>
                {{ $donation->user?->full_name ?: $donation->user?->name ?: '—' }}
                @if ($donation->user?->email)<div class="small text-secondary">{{ $donation->user->email }}</div>@endif
              </td>
              <td>{{ collect([$donation->city, $donation->state])->filter()->implode(', ') }}</td>
              <td>
                <span class="badge bg-{{ $badge }}{{ $badge === 'warning' ? ' text-dark' : '' }}">{{ $donation->approvalLabel() }}</span>
                @if ($donation->status !== 'open')<span class="badge bg-secondary">{{ $donation->statusLabel() }}</span>@elseif ($approval === 'approved' && $donation->isExpired())<span class="badge bg-secondary">Expired</span>@endif
              </td>
              <td>{{ $donation->enquiries_count }}</td>
              <td class="text-nowrap">{{ $donation->created_at?->format('d M Y') }}</td>
              <td class="text-end">
                <div class="d-flex gap-2 justify-content-end flex-wrap">
                  <a href="{{ route('admin.edu-donations.show', $donation) }}" class="btn btn-sm btn-outline-secondary">View</a>
                  @if ($canApprove && $approval !== 'approved')
                    <button type="button" class="btn btn-sm btn-success js-edd-approve" data-url="{{ route('admin.edu-donations.approve', $donation) }}">Approve</button>
                  @endif
                  @if ($canApprove && $approval !== 'declined')
                    <button type="button" class="btn btn-sm btn-outline-warning js-edd-decline" data-url="{{ route('admin.edu-donations.decline', $donation) }}">Decline</button>
                  @endif
                  @if ($canDelete)
                    <button type="button" class="btn btn-sm btn-outline-danger js-edd-delete" data-url="{{ route('admin.edu-donations.destroy', $donation) }}">Delete</button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-secondary py-4">Nothing here yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($donations->hasPages())
      <div class="mt-3">{{ $donations->links() }}</div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
@include('backend.admin.edu-donations.partials.review-script')
@endpush
