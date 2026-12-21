@extends('backend.layouts.app')

@section('title', 'Book Seller Dashboard')

@section('content')
<div class="admin-panel ems-page">
    <div class="ems-hero mb-4 d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <p class="ems-kicker mb-1">Book Seller Panel</p>
            <h2 class="admin-title mb-1">Welcome, {{ $institute->displayName() }}</h2>
            <p class="mb-0 text-secondary">Sell or donate books, uniforms and stationery to students through Edu Exchange.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ $portalRoute('materials.index') }}" class="btn btn-primary ems-btn-primary"><i class="fa-solid fa-plus me-1"></i> Add a listing</a>
            <a href="{{ $institute->sellerListingsUrl() }}" target="_blank" class="btn btn-outline-primary">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View my items in Edu Exchange
            </a>
        </div>
    </div>

    {{-- The Edu Exchange seller membership (the selling fee): only when it is charged --}}
    @if($membership && ($membership['mode'] ?? '') !== 'paid')
        <div class="chart-card mb-4 border-warning js-ex-membership-card">
            @if($membership['mode'] === 'pending')
                <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-clock text-warning"></i><span>Your seller membership payment is under review. You will be notified once it is verified.</span></div>
            @else
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="text-warning fs-4"><i class="fa-solid fa-crown"></i></span>
                        <div>
                            <h5 class="mb-1">Edu Exchange Seller Membership</h5>
                            <p class="mb-0 text-secondary small">{{ count($membership['plans'] ?? []) > 1 ? 'Plans '.$membership['from'] : $membership['formatted'] }}: post items For Sale on Edu Exchange with no charges while your plan lasts.@if(! empty($membership['current'])) Your {{ $membership['current']['plan'] }} membership's For Sale listings are used up.@endif</p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-warning js-ex-membership-open"><i class="fa-solid fa-crown me-1"></i> Take membership</button>
                </div>
            @endif
        </div>
    @elseif($membership && ! empty($membership['current']))
        <div class="chart-card mb-4 border-success">
            <div class="d-flex align-items-start gap-3">
                <span class="text-success fs-4"><i class="fa-solid fa-crown"></i></span>
                <div>
                    <h5 class="mb-1">Edu Exchange Seller Membership: {{ $membership['current']['plan'] }}</h5>
                    <p class="mb-0 text-secondary small">Valid {{ $membership['current']['validity'] }} · {{ ucfirst($membership['current']['listings']) }}. Post items For Sale with no charges.</p>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        @foreach($stats as $stat)
            <div class="col-md-6 col-xl-3">
                <a href="{{ $portalRoute($stat['route']) }}" class="chart-card text-decoration-none d-block h-100 p-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-secondary small">{{ $stat['label'] }}</div>
                            <div class="fs-3 fw-bold text-dark">{{ number_format($stat['value']) }}</div>
                            <div class="small text-muted">{{ $stat['detail'] }}</div>
                        </div>
                        <span class="text-primary"><i class="fa-solid {{ $stat['icon'] }} fa-lg"></i></span>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="chart-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Recent listings</h5>
                    <a href="{{ $portalRoute('materials.index') }}" class="small">Manage all</a>
                </div>
                @forelse($recent as $item)
                    <div class="d-flex align-items-center gap-3 py-2 {{ $loop->last ? '' : 'border-bottom' }}">
                        @if($item->coverUrl())
                            <img src="{{ $item->coverUrl() }}" alt="" width="48" height="48" class="rounded border object-fit-cover flex-shrink-0">
                        @else
                            <span class="rounded border bg-light d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:48px;height:48px"><i class="fa-solid {{ $item->categoryIcon() }} text-secondary"></i></span>
                        @endif
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $item->title }}</div>
                            <div class="small text-muted">{{ $item->categoryLabel() }} · {{ $item->priceLabel() ?? "Price on request" }} · {{ $item->enquiries_count }} {{ \Illuminate\Support\Str::plural('enquiry', $item->enquiries_count) }}</div>
                        </div>
                        @php
                            $badge = match ($item->approval_status) {
                                'approved' => ['Approved', 'success'],
                                'declined' => ['Declined', 'danger'],
                                default => ['Pending', 'warning'],
                            };
                        @endphp
                        <span class="badge text-bg-{{ $badge[1] }}">{{ $badge[0] }}</span>
                    </div>
                @empty
                    <p class="text-muted mb-3">You have not listed anything yet.</p>
                    <a href="{{ $portalRoute('materials.index') }}" class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-plus me-1"></i> Add your first listing</a>
                @endforelse
            </div>
        </div>
        <div class="col-lg-4">
            <div class="chart-card h-100">
                <h5 class="mb-3">Quick actions</h5>
                <div class="d-grid gap-2">
                    <a href="{{ $portalRoute('materials.index') }}" class="btn btn-outline-primary text-start"><i class="fa-solid fa-book me-2"></i>Books &amp; Uniforms</a>
                    <a href="{{ $portalRoute('enquiries.index') }}" class="btn btn-outline-secondary text-start"><i class="fa-solid fa-envelope-open-text me-2"></i>Enquiries</a>
                    <a href="{{ $portalRoute('profile.edit') }}" class="btn btn-outline-secondary text-start"><i class="fa-solid fa-store me-2"></i>Shop profile</a>
                    <a href="{{ route('edu-exchange.index') }}" target="_blank" class="btn btn-outline-success text-start"><i class="fa-solid fa-arrow-right-arrow-left me-2"></i>Browse Edu Exchange</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($membership && in_array($membership['mode'] ?? '', ['can_submit', 'pending'], true))
    @push('styles')
        <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/premium-page.css') }}">
    @endpush
    @push('scripts')
        @include('frontend.edu-exchange.partials.selling-fee-modal', ['fee' => $membership, 'context' => 'book_seller'])
        <script src="{{ \App\Support\AssetVersion::url('assets/js/edu-seller-membership.js') }}" defer></script>
    @endpush
@endif
