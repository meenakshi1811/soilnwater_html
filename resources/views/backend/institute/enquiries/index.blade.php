@extends('backend.layouts.app')

@section('title', 'Institute Enquiries')

@section('content')
<div class="admin-panel ems-page">
    @includeWhen($managedInstitute ?? null, 'backend.institute.partials.admin-manage-bar')
    <div class="ems-hero mb-4">
        <p class="ems-kicker mb-1">{{ $institute->roleLabel() }}</p>
        <h2 class="admin-title mb-1">Enquiries</h2>
        <p class="mb-0 text-secondary">{{ $institute->isBookSellerProfile() ? 'Messages from students and parents about your Edu Exchange listings.' : 'Messages received from your public profile.' }}</p>
    </div>

    <div class="chart-card">
        <div class="table-responsive">
            <table id="instituteEnquiriesTable" class="table table-bordered align-middle w-100 table-mobile-cards">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>From</th>
                    <th>Subject</th>
                    <th>Message</th>
                    <th>Contact</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script>
(function ($) {
    if (!$ || !$.fn.DataTable) return;

    // (its rows come from this same page's URL: InstituteEnquiryController::index)
    $('#instituteEnquiriesTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: @json(url()->current()),
        columns: [
            { data: 'date', name: 'created_at', className: 'text-nowrap' },
            { data: 'status_badge', name: 'status', orderable: false, searchable: false },
            { data: 'from', name: 'name', orderable: false },
            { data: 'subject_cell', name: 'subject', orderable: false },
            { data: 'message_cell', name: 'message', orderable: false },
            { data: 'contact', name: 'email', orderable: false }
        ],
        order: [[0, 'desc']],
        language: { search: 'Search:', searchPlaceholder: 'Name, subject, message', emptyTable: 'No enquiries yet.' }
    });
})(window.jQuery);
</script>
@endpush
