{{-- One cell of the Member Listings DataTable (EduDonationController::data): $column, $donation --}}
@switch($column)
  @case('item')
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
    @break

  @case('type')
    <span class="badge {{ $donation->isRequest() ? 'bg-info text-dark' : 'bg-success' }}">{{ $donation->modeLabel() }}</span>@if ($donation->isFromPostListing())<div class="small text-secondary">Post a Listing</div>@endif
    @break

  @case('member')
    {{ $donation->user?->full_name ?: $donation->user?->name ?: '—' }}
    @if ($donation->user?->email)<div class="small text-secondary">{{ $donation->user->email }}</div>@endif
    @break

  @case('status')
    @php
      $approval = $donation->approval_status;
      $badge = $approval === 'approved' ? 'success' : ($approval === 'declined' ? 'danger' : 'warning');
    @endphp
    <span class="badge bg-{{ $badge }}{{ $badge === 'warning' ? ' text-dark' : '' }}">{{ $donation->approvalLabel() }}</span>
    @if ($donation->status !== 'open')<span class="badge bg-secondary">{{ $donation->statusLabel() }}</span>@elseif ($approval === 'approved' && $donation->isExpired())<span class="badge bg-secondary">Expired</span>@endif
    @break

  @case('actions')
    <div class="d-flex gap-2 justify-content-end flex-wrap">
      <a href="{{ route('admin.edu-donations.show', $donation) }}" class="btn btn-sm btn-outline-secondary">View</a>
      @if ($canApprove && $donation->approval_status !== 'approved')
        <button type="button" class="btn btn-sm btn-success js-edd-approve" data-url="{{ route('admin.edu-donations.approve', $donation) }}">Approve</button>
      @endif
      @if ($canApprove && $donation->approval_status !== 'declined')
        <button type="button" class="btn btn-sm btn-outline-warning js-edd-decline" data-url="{{ route('admin.edu-donations.decline', $donation) }}">Decline</button>
      @endif
      @if ($canDelete)
        <button type="button" class="btn btn-sm btn-outline-danger js-edd-delete" data-url="{{ route('admin.edu-donations.destroy', $donation) }}">Delete</button>
      @endif
    </div>
    @break
@endswitch
