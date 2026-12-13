@extends('backend.layouts.app')
@section('title', 'Edu Exchange Donation Campaigns')

@push('styles')
<style>
  .edc-thumb { width: 56px; height: 56px; border-radius: 8px; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; color: #64748b; flex: 0 0 auto; }
  .edc-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .edc-progress { height: 8px; min-width: 120px; }
</style>
@endpush

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Education · Edu Exchange</p>
      <h2 class="admin-title mb-1">Donation Campaigns</h2>
      <p class="text-secondary mb-0">Campaigns shown on the Donate page under "View Donation Campaigns". Members donate to one from its page; its progress counts their approved donations.</p>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('edu-exchange.campaigns.index') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View on site</a>
      @if ($canAdd)
        <a href="{{ route('admin.edu-campaigns.create') }}" class="btn btn-success"><i class="fa-solid fa-plus me-1"></i> New campaign</a>
      @endif
    </div>
  </div>

  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  <form method="GET" class="chart-card p-3 mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-6">
        <label for="edcQ" class="form-label mb-1">Search</label>
        <input type="search" id="edcQ" name="q" value="{{ $search }}" class="form-control" placeholder="Title, beneficiary or location">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
        <a href="{{ route('admin.edu-campaigns.index') }}" class="btn btn-light">Reset</a>
      </div>
    </div>
  </form>

  <div class="chart-card p-3 p-lg-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle w-100 mb-0">
        <thead>
          <tr>
            <th>Campaign</th>
            <th>Items</th>
            <th>Progress</th>
            <th>Dates</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($campaigns as $campaign)
            @php
              $status = $campaign->statusLabel();
              $badge = $status === 'Open' ? 'bg-success' : ($status === 'Hidden' ? 'bg-secondary' : ($status === 'Ended' ? 'bg-dark' : 'bg-info text-dark'));
            @endphp
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <span class="edc-thumb">
                    @if ($campaign->imageUrl())
                      <img src="{{ $campaign->imageUrl() }}" alt="">
                    @else
                      <i class="fa-solid {{ $campaign->itemTypeIcon() }}" aria-hidden="true"></i>
                    @endif
                  </span>
                  <div>
                    <a href="{{ $campaign->publicUrl() }}" target="_blank" rel="noopener" class="fw-semibold">{{ $campaign->title }}</a>
                    <div class="small text-secondary">{{ collect([$campaign->beneficiary, $campaign->location])->filter()->implode(' · ') ?: \Illuminate\Support\Str::limit($campaign->summary, 70) }}</div>
                  </div>
                </div>
              </td>
              <td>{{ $campaign->itemTypeLabel() }}</td>
              <td>
                <div class="small mb-1">{{ number_format($campaign->donatedQuantity()) }} / {{ number_format($campaign->target_quantity) }} items ({{ $campaign->progressPercent() }}%)</div>
                <div class="progress edc-progress"><div class="progress-bar bg-success" style="width: {{ $campaign->progressPercent() }}%"></div></div>
                @if ($campaign->pending_count > 0)
                  <a href="{{ route('admin.edu-donations.index', ['status' => 'pending']) }}" class="small text-warning">{{ $campaign->pending_count }} waiting for review</a>
                @endif
              </td>
              <td class="text-nowrap small">
                {{ $campaign->starts_on?->format('d M Y') ?? 'Now' }} – {{ $campaign->ends_on?->format('d M Y') ?? 'No end date' }}
              </td>
              <td><span class="badge {{ $badge }}">{{ $status }}</span></td>
              <td class="text-end">
                <div class="d-flex gap-2 justify-content-end flex-wrap">
                  @if ($canWrite)
                    <a href="{{ route('admin.edu-campaigns.edit', $campaign->id) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                  @endif
                  @if ($canDelete)
                    <form method="POST" action="{{ route('admin.edu-campaigns.destroy', $campaign->id) }}" onsubmit="return confirm('Delete this campaign? Donations given to it are kept.');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">No campaigns yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($campaigns->hasPages())
      <div class="mt-3">{{ $campaigns->links() }}</div>
    @endif
  </div>
</div>
@endsection
