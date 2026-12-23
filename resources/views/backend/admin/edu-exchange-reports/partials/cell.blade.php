{{-- One cell of the Reported Listings DataTable (EduListingReportController::data): $column, $report --}}
@php($listing = $report->listing)
@switch($column)
  @case('listing')
    @if ($listing)
      @php($adminUrl = \App\Http\Controllers\Admin\EduListingReportController::adminUrl($listing))
      <div class="d-flex align-items-center gap-2">
        <span class="edr-thumb">
          @if ($listing->coverUrl())
            <img src="{{ $listing->coverUrl() }}" alt="">
          @else
            <i class="fa-solid {{ $listing->categoryIcon() }}" aria-hidden="true"></i>
          @endif
        </span>
        <div>
          <a href="{{ $adminUrl ?? $listing->publicUrl() }}" class="fw-semibold">{{ $listing->title }}</a>
          <div class="small text-secondary">
            {{ $listing instanceof \App\Models\EduDonation ? 'Member · '.$listing->modeLabel() : 'School / seller listing' }}
            · {{ $listing->listerLine() }}
            @if ($listing->approval_status === 'declined') · <span class="text-danger">Hidden</span>@endif
          </div>
          <a href="{{ $listing->publicUrl() }}" target="_blank" rel="noopener" class="small">View on site <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
        </div>
      </div>
    @else
      <span class="text-secondary">The listing was deleted.</span>
    @endif
    @break

  @case('reason')
    <strong>{{ $report->reasonLabel() }}</strong>
    @if ($report->details)<div class="small text-secondary edr-details">{{ $report->details }}</div>@endif
    @break

  @case('reporter')
    {{ $report->user?->full_name ?: $report->user?->name ?: '—' }}
    @if ($report->user?->email)<div class="small text-secondary">{{ $report->user->email }}</div>@endif
    @break

  @case('when')
    {{ $report->created_at?->format('d M Y') }}<div class="small text-secondary">{{ $report->created_at?->diffForHumans() }}</div>
    @break

  @case('status')
    @php($statusBadge = match ($report->status) { 'resolved' => 'success', 'dismissed' => 'secondary', default => 'danger' })
    <span class="badge bg-{{ $statusBadge }}">{{ $report->statusLabel() }}</span>
    @if ($report->admin_note)<div class="small text-secondary edr-details">{{ $report->admin_note }}</div>@endif
    @if ($report->handled_at)<div class="small text-secondary">{{ $report->handled_at->format('d M Y') }}</div>@endif
    @break

  @case('actions')
    @if ($canHandle && $report->status === 'open')
      <div class="d-flex gap-2 justify-content-end flex-wrap">
        @if ($listing && $listing->approval_status !== 'declined')
          <button type="button" class="btn btn-sm btn-danger js-edr-action" data-action="hide" data-url="{{ route('admin.edu-exchange-reports.handle', $report) }}">Hide listing</button>
        @endif
        <button type="button" class="btn btn-sm btn-outline-success js-edr-action" data-action="resolve" data-url="{{ route('admin.edu-exchange-reports.handle', $report) }}">Mark handled</button>
        <button type="button" class="btn btn-sm btn-outline-secondary js-edr-action" data-action="dismiss" data-url="{{ route('admin.edu-exchange-reports.handle', $report) }}">Dismiss</button>
      </div>
    @else
      <span class="text-secondary small">—</span>
    @endif
    @break
@endswitch
