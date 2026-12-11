@extends('backend.layouts.app')
@section('title', 'Edu Exchange Reported Listings')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
  .edr-thumb { width: 56px; height: 56px; border-radius: 8px; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; color: #64748b; flex: 0 0 56px; }
  .edr-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .edr-details { white-space: pre-line; max-width: 360px; }
</style>
@endpush

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Education · Edu Exchange</p>
      <h2 class="admin-title mb-1">Reported Listings</h2>
      <p class="text-secondary mb-0">Listings visitors reported (fake, prohibited, duplicate, scam and so on). Dismiss a report, mark it handled, or hide the listing: it is declined, leaves Edu Exchange, and its owner is told why.</p>
    </div>
    @if ($openCount > 0 && $status !== 'open')
      <a href="{{ route('admin.edu-exchange-reports.index') }}" class="btn btn-warning"><i class="fa-regular fa-flag me-1"></i> {{ $openCount }} open</a>
    @endif
  </div>

  <ul class="nav nav-pills mb-3 gap-1">
    @foreach (['open' => 'Open ('.$openCount.')', 'resolved' => 'Action taken', 'dismissed' => 'Dismissed', '' => 'All'] as $key => $label)
      <li class="nav-item">
        <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('admin.edu-exchange-reports.index', ['status' => $key]) }}">{{ $label }}</a>
      </li>
    @endforeach
  </ul>

  <div class="chart-card p-3 p-lg-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle w-100 mb-0">
        <thead>
          <tr>
            <th>Listing</th>
            <th>Reason</th>
            <th>Reported by</th>
            <th>When</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($reports as $report)
            @php
              $listing = $report->listing;
              $adminUrl = \App\Http\Controllers\Admin\EduListingReportController::adminUrl($listing);
              $statusBadge = match ($report->status) { 'resolved' => 'success', 'dismissed' => 'secondary', default => 'danger' };
            @endphp
            <tr>
              <td>
                @if ($listing)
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
              </td>
              <td>
                <strong>{{ $report->reasonLabel() }}</strong>
                @if ($report->details)<div class="small text-secondary edr-details">{{ $report->details }}</div>@endif
              </td>
              <td>
                {{ $report->user?->full_name ?: $report->user?->name ?: '—' }}
                @if ($report->user?->email)<div class="small text-secondary">{{ $report->user->email }}</div>@endif
              </td>
              <td class="text-nowrap">{{ $report->created_at?->format('d M Y') }}<div class="small text-secondary">{{ $report->created_at?->diffForHumans() }}</div></td>
              <td>
                <span class="badge bg-{{ $statusBadge }}">{{ $report->statusLabel() }}</span>
                @if ($report->admin_note)<div class="small text-secondary edr-details">{{ $report->admin_note }}</div>@endif
                @if ($report->handled_at)<div class="small text-secondary">{{ $report->handled_at->format('d M Y') }}</div>@endif
              </td>
              <td class="text-end">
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
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">{{ $status === 'open' ? 'No open reports. All clear!' : 'Nothing here.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($reports->hasPages())
      <div class="mt-3">{{ $reports->links() }}</div>
    @endif
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
  var texts = {
    hide: { title: 'Hide this listing?', label: 'Reason (the owner sees it)', button: 'Hide listing', color: '#d33', placeholder: 'e.g. Photos do not match the item.' },
    resolve: { title: 'Mark this report handled?', label: 'Note (only staff see it)', button: 'Mark handled', color: '#198754', placeholder: 'e.g. Spoke to the seller; price corrected.' },
    dismiss: { title: 'Dismiss this report?', label: 'Note (only staff see it)', button: 'Dismiss', color: '#6c757d', placeholder: 'e.g. The listing is fine.' }
  };

  function notify(type, message) {
    if (window.toastr) window.toastr[type](message);
    else alert(message);
  }

  document.addEventListener('click', function (event) {
    var button = event.target.closest('.js-edr-action');
    if (!button) return;
    var text = texts[button.dataset.action];
    Swal.fire({
      title: text.title,
      input: 'textarea',
      inputLabel: text.label,
      inputPlaceholder: text.placeholder,
      inputAttributes: { maxlength: 500 },
      showCancelButton: true,
      confirmButtonColor: text.color,
      confirmButtonText: text.button
    }).then(function (result) {
      if (!result.isConfirmed) return;
      button.disabled = true;
      fetch(button.dataset.url, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ action: button.dataset.action, note: result.value || '' })
      }).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (data) {
          if (!r.ok) throw new Error(data.message || 'Could not update it. Please try again.');
          return data;
        });
      }).then(function (data) {
        notify('success', data.message || 'Updated.');
        setTimeout(function () { window.location.reload(); }, 700);
      }).catch(function (e) {
        button.disabled = false;
        notify('error', e.message);
      });
    });
  });
})();
</script>
@endpush
