{{-- One cell of the Donation Campaigns DataTable (EduDonationCampaignController::data): $column, $campaign --}}
@switch($column)
  @case('campaign')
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
    @break

  @case('progress')
    <div class="small mb-1">{{ number_format($campaign->donatedQuantity()) }} / {{ number_format($campaign->target_quantity) }} items ({{ $campaign->progressPercent() }}%)</div>
    <div class="progress edc-progress"><div class="progress-bar bg-success" style="width: {{ $campaign->progressPercent() }}%"></div></div>
    @if ($campaign->pending_count > 0)
      <a href="{{ route('admin.edu-donations.index', ['status' => 'pending']) }}" class="small text-warning">{{ $campaign->pending_count }} waiting for review</a>
    @endif
    @break

  @case('status')
    @php
      $status = $campaign->statusLabel();
      $badge = $status === 'Open' ? 'bg-success' : ($status === 'Hidden' ? 'bg-secondary' : ($status === 'Ended' ? 'bg-dark' : 'bg-info text-dark'));
    @endphp
    <span class="badge {{ $badge }}">{{ $status }}</span>
    @break

  @case('actions')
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
      @if (! $canWrite && ! $canDelete)
        <span class="text-secondary small">—</span>
      @endif
    </div>
    @break
@endswitch
