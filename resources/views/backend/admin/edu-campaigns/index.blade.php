@extends('backend.layouts.app')
@section('title', 'Edu Exchange Donation Campaigns')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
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

  <div class="chart-card">
    <div class="table-responsive">
      <table id="eduCampaignsTable" class="table table-bordered align-middle w-100">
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

  $('#eduCampaignsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: @json(route('admin.edu-campaigns.data')),
    columns: [
      { data: 'campaign', name: 'title', orderable: false },
      { data: 'items', name: 'item_type', orderable: false, searchable: false },
      { data: 'progress', name: 'target_quantity', orderable: false, searchable: false },
      { data: 'dates', name: 'starts_on', className: 'text-nowrap small' },
      { data: 'status_badge', name: 'is_active', orderable: false, searchable: false },
      { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' }
    ],
    // (none at first: the newest first)
    order: [],
    language: { search: 'Search:', searchPlaceholder: 'Title, beneficiary, location', emptyTable: 'No campaigns yet.' }
  });
})(window.jQuery);
</script>
@endpush
