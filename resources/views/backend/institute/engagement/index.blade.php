@extends('backend.layouts.app')

@section('title', 'Profile engagement')

@section('content')
<div class="admin-panel ems-page institute-portal">
    <div class="ems-hero mb-4">
        <p class="ems-kicker mb-1">{{ $institute->roleLabel() }}</p>
        <h2 class="admin-title mb-1">Followers &amp; activity</h2>
        <p class="mb-0 text-secondary">Track follows, bookmarks, brochure downloads, and compare actions from your public profile.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="chart-card h-100 p-3">
                <div class="text-secondary small">Followers</div>
                <div class="fs-3 fw-bold">{{ number_format($institute->followers_count) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="chart-card h-100 p-3">
                <div class="text-secondary small">Bookmarks</div>
                <div class="fs-3 fw-bold">{{ number_format($institute->bookmarks_count) }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="chart-card h-100 p-3">
                <div class="text-secondary small">Brochure downloads</div>
                <div class="fs-3 fw-bold">{{ number_format($brochureDownloads) }}</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chart-card h-100 p-3">
                <div class="text-secondary small">Helpful votes — Yes</div>
                <div class="fs-3 fw-bold">{{ number_format($helpfulYes) }}</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="chart-card h-100 p-3">
                <div class="text-secondary small">Helpful votes — No</div>
                <div class="fs-3 fw-bold">{{ number_format($helpfulNo) }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="chart-card">
                <h5 class="mb-3">Followers</h5>
                <div class="table-responsive">
                    <table id="instituteFollowersTable" class="table table-bordered align-middle w-100 mb-0 table-mobile-cards">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Contact</th>
                        </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="chart-card">
                <h5 class="mb-3">Recent activity</h5>
                <ul class="list-group list-group-flush">
                    @forelse($recentActivity as $activity)
                        <li class="list-group-item px-0">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <strong>{{ str_replace('_', ' ', ucfirst($activity->action)) }}</strong>
                                    @if($activity->user)
                                        <div class="small text-secondary">By {{ $activity->user->name }}</div>
                                    @endif
                                </div>
                                <span class="small text-muted text-nowrap">{{ $activity->created_at?->diffForHumans() }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-secondary">No activity logged yet.</li>
                    @endforelse
                </ul>
            </div>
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

    // (its rows come from this same page's URL: InstituteEngagementPortalController::index)
    $('#instituteFollowersTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: @json(url()->current()),
        columns: [
            { data: 'name', name: 'users.name' },
            { data: 'contact', name: 'users.email', orderable: false }
        ],
        order: [],
        pageLength: 15,
        lengthMenu: [15, 25, 50, 100],
        language: { search: 'Search:', searchPlaceholder: 'Name, email, phone', emptyTable: 'No followers yet.' }
    });
})(window.jQuery);
</script>
@endpush
