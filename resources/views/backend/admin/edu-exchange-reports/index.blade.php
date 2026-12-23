@extends('backend.layouts.app')
@section('title', 'Edu Exchange Reported Listings')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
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

  <div class="chart-card">
    <div class="table-responsive">
      <table id="eduReportsTable" class="table table-bordered align-middle w-100">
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
      </table>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
(function ($) {
  if (!$ || !$.fn.DataTable) return;

  // (handling a report reloads it, on the same page)
  window.eduReportsTable = $('#eduReportsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: @json(route('admin.edu-exchange-reports.data')),
      // (the chosen tab: open, action taken, dismissed or all)
      data: function (d) { d.status = @json($status); }
    },
    columns: [
      { data: 'listing_cell', name: 'listing_id', orderable: false },
      { data: 'reason_cell', name: 'reason', orderable: false },
      { data: 'reporter', name: 'user_id', orderable: false },
      { data: 'when', name: 'created_at', className: 'text-nowrap' },
      { data: 'status_badge', name: 'status', orderable: false, searchable: false },
      { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' }
    ],
    order: [[3, 'desc']],
    language: {
      search: 'Search:',
      searchPlaceholder: 'Listing, reason, reporter',
      emptyTable: @json($status === 'open' ? 'No open reports. All clear!' : 'Nothing here.')
    }
  });
})(window.jQuery);
</script>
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
        if (window.eduReportsTable) window.eduReportsTable.ajax.reload(null, false);
        else setTimeout(function () { window.location.reload(); }, 700);
      }).catch(function (e) {
        button.disabled = false;
        notify('error', e.message);
      });
    });
  });
})();
</script>
@endpush
