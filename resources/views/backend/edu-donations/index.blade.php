@extends('backend.layouts.app')
@section('title', 'My Donations & Requests')

@push('styles')
<style>
  .edd-item { display: grid; grid-template-columns: 96px minmax(0, 1fr); gap: 1rem; }
  .edd-item + .edd-item { margin-top: 1rem; }
  .edd-thumb { width: 96px; height: 96px; border-radius: 10px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #64748b; font-size: 1.6rem; }
  .edd-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .edd-title { font-weight: 700; font-size: 1.05rem; margin-bottom: 0.25rem; }
  .edd-meta { color: #64748b; font-size: 0.85rem; }
  .edd-enquiry { border-top: 1px dashed #e2e8f0; padding-top: 0.6rem; margin-top: 0.6rem; font-size: 0.88rem; }
  .edd-enquiry + .edd-enquiry { margin-top: 0.4rem; }
  @media (max-width: 575.98px) { .edd-item { grid-template-columns: 1fr; } .edd-thumb { width: 100%; height: 160px; } }
</style>
@endpush

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Edu Exchange</p>
      <h2 class="admin-title mb-1">My Donations &amp; Requests</h2>
      <p class="text-secondary mb-0">What you have offered or asked for. Each one is reviewed by the SoilnWater team before it shows in Edu Exchange.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="{{ route('edu-exchange.donate') }}" class="btn btn-success"><i class="fa-solid fa-gift me-1"></i> Donate items</a>
      <a href="{{ route('edu-exchange.donate', ['mode' => 'request']) }}" class="btn btn-outline-success"><i class="fa-solid fa-hand-holding-heart me-1"></i> Request items</a>
    </div>
  </div>

  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  @forelse ($donations as $donation)
    @php
      $approval = $donation->approval_status;
      $badge = $approval === 'approved' ? 'success' : ($approval === 'declined' ? 'danger' : 'warning');
    @endphp
    <div class="chart-card p-3 mb-3">
      <div class="edd-item">
        <a href="{{ $donation->publicUrl() }}" class="edd-thumb" aria-label="{{ $donation->title }}">
          @if ($donation->coverUrl())
            <img src="{{ $donation->coverUrl() }}" alt="">
          @else
            <i class="fa-solid {{ $donation->categoryIcon() }}" aria-hidden="true"></i>
          @endif
        </a>
        <div>
          <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
              <div class="mb-1">
                <span class="badge {{ $donation->isRequest() ? 'bg-info text-dark' : 'bg-success' }}">{{ $donation->modeLabel() }}</span>
                <span class="badge bg-{{ $badge }}{{ $badge === 'warning' ? ' text-dark' : '' }}">{{ $donation->approvalLabel() }}</span>
                @if ($donation->status === 'closed')
                  <span class="badge bg-secondary">Closed</span>
                @endif
              </div>
              <div class="edd-title"><a href="{{ $donation->publicUrl() }}" class="text-reset">{{ $donation->title }}</a></div>
              <div class="edd-meta">
                {{ $donation->categoryLabel() }} · {{ $donation->conditionLabel() }} · Qty {{ $donation->quantity }} · {{ $donation->locationLabel() }}
                · Sent {{ $donation->created_at?->format('d M Y') }}
              </div>
              @if ($approval === 'declined' && $donation->review_note)
                <div class="text-danger small mt-1"><i class="fa-solid fa-circle-info me-1"></i>Reason: {{ $donation->review_note }}</div>
              @endif
            </div>
            <div class="d-flex gap-2 align-items-start flex-wrap">
              <a href="{{ $donation->publicUrl() }}" class="btn btn-sm btn-outline-secondary">View</a>
              @if ($approval === 'approved')
                <form method="POST" action="{{ route('user.edu-donations.toggle', $donation) }}">
                  @csrf
                  <button type="submit" class="btn btn-sm {{ $donation->status === 'open' ? 'btn-outline-warning' : 'btn-outline-success' }}">
                    {{ $donation->status === 'open' ? ($donation->isRequest() ? 'Mark as received' : 'Mark as given away') : 'Reopen' }}
                  </button>
                </form>
              @endif
              <form method="POST" action="{{ route('user.edu-donations.destroy', $donation) }}" onsubmit="return confirm('Delete this {{ strtolower($donation->modeLabel()) }}? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </div>
          </div>

          @if ($donation->enquiries->isNotEmpty())
            <div class="mt-2">
              <strong class="small">{{ $donation->isRequest() ? 'People who can help' : 'People interested' }} ({{ $donation->enquiries->count() }})</strong>
              @foreach ($donation->enquiries as $enquiry)
                <div class="edd-enquiry">
                  <strong>{{ $enquiry->name }}</strong>
                  · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $enquiry->phone) }}">{{ $enquiry->phone }}</a>
                  @if ($enquiry->email) · <a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a>@endif
                  <span class="text-secondary"> · {{ $enquiry->created_at?->diffForHumans() }}</span>
                  @if ($enquiry->message)<div class="text-secondary">{{ $enquiry->message }}</div>@endif
                </div>
              @endforeach
            </div>
          @endif
        </div>
      </div>
    </div>
  @empty
    <div class="chart-card p-4 text-center">
      <i class="fa-solid fa-hand-holding-heart fs-2 text-secondary mb-2"></i>
      <h5>No donations or requests yet</h5>
      <p class="text-secondary">Give books, uniforms or stationery you no longer need, or ask for something you need.</p>
      <a href="{{ route('edu-exchange.donate') }}" class="btn btn-success">Donate or request items</a>
    </div>
  @endforelse

  @if ($donations->hasPages())
    <div class="mt-3">{{ $donations->links() }}</div>
  @endif
</div>
@endsection
