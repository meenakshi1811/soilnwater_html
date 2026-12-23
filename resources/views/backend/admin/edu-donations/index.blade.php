@extends('backend.layouts.app')
@section('title', 'Edu Exchange Member Listings')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
  .edd-thumb { width: 56px; height: 56px; border-radius: 8px; background: #f1f5f9; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; color: #64748b; flex: 0 0 56px; }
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

  {{-- Filters (the table's own search box looks in the title, city and member) --}}
  <div class="chart-card p-3 mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <label for="eddStatus" class="form-label mb-1">Status</label>
        <select id="eddStatus" class="form-select js-edd-filter">
          <option value="">All</option>
          <option value="pending" @selected($filters['status'] === 'pending')>Waiting for approval</option>
          <option value="approved" @selected($filters['status'] === 'approved')>Approved</option>
          <option value="declined" @selected($filters['status'] === 'declined')>Declined</option>
        </select>
      </div>
      <div class="col-md-4">
        <label for="eddMode" class="form-label mb-1">Type</label>
        <select id="eddMode" class="form-select js-edd-filter">
          <option value="">All types</option>
          @foreach (\App\Models\EduDonation::MODES as $key => $label)
            <option value="{{ $key }}" @selected($filters['mode'] === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <button type="button" class="btn btn-light w-100 js-edd-reset">Reset</button>
      </div>
    </div>
  </div>

  <div class="chart-card">
    <div class="table-responsive">
      <table id="eduDonationsTable" class="table table-bordered align-middle w-100 js-edd-list">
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

  var status = document.getElementById('eddStatus');
  var mode = document.getElementById('eddMode');

  // (approving, declining or deleting reloads it, on the same page: review-script)
  window.eduListTable = $('#eduDonationsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: @json(route('admin.edu-donations.data')),
      data: function (d) {
        d.status = status.value;
        d.mode = mode.value;
      }
    },
    columns: [
      { data: 'item', name: 'title', orderable: false },
      { data: 'type', name: 'mode', orderable: false, searchable: false },
      { data: 'member', name: 'user_id', orderable: false },
      { data: 'location', name: 'city', orderable: false },
      { data: 'status_badge', name: 'approval_status', orderable: false, searchable: false },
      { data: 'messages', name: 'enquiries_count', orderable: false, searchable: false },
      { data: 'sent', name: 'created_at', className: 'text-nowrap' },
      { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' }
    ],
    // (none at first: the ones waiting for approval come first)
    order: [],
    language: { search: 'Search:', searchPlaceholder: 'Title, city, member', emptyTable: 'Nothing here yet.' }
  });

  $('.js-edd-filter').on('change', function () { window.eduListTable.ajax.reload(); });
  $('.js-edd-reset').on('click', function () {
    status.value = '';
    mode.value = '';
    window.eduListTable.search('').ajax.reload();
  });
})(window.jQuery);
</script>
@include('backend.admin.edu-donations.partials.review-script')
@endpush
