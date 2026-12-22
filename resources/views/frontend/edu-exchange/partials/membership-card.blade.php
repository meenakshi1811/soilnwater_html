{{-- The Edu Exchange seller membership, for any member (My Edu Listings) and a book seller's dashboard:
     the plans and a "Take membership" button (it opens selling-fee-modal, edu-seller-membership.js),
     the payment under review, or the member's current plan. Only when the membership is offered.
     Params: membership (EduSellerFee::state(), or null) --}}
@if ($membership && ($membership['mode'] ?? '') !== 'paid')
    <div class="chart-card mb-4 border-warning js-ex-membership-card">
        @if ($membership['mode'] === 'pending')
            <div class="d-flex align-items-center gap-2"><i class="fa-solid fa-clock text-warning"></i><span>Your seller membership payment is under review. You will be notified once it is verified.</span></div>
        @else
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex align-items-start gap-3">
                    <span class="text-warning fs-4"><i class="fa-solid fa-crown"></i></span>
                    <div>
                        <h5 class="mb-1">Edu Exchange Seller Membership</h5>
                        <p class="mb-1 text-secondary small">{{ count($membership['plans'] ?? []) > 1 ? 'Plans '.$membership['from'] : $membership['formatted'] }}: post items For Sale on Edu Exchange with no posting charges while your plan lasts.@if (! empty($membership['current'])) Your {{ $membership['current']['plan'] }} membership's For Sale listings are used up.@endif</p>
                        @if (! empty($membership['plans']))
                            <ul class="list-unstyled small mb-0">
                                @foreach ($membership['plans'] as $plan)
                                    <li><i class="fa-solid fa-check text-success me-1"></i><strong>{{ $plan['name'] }}</strong> {{ $plan['formatted'] }} · {{ $plan['validity'] }} · {{ $plan['listings'] }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
                <button type="button" class="btn btn-warning js-ex-membership-open"><i class="fa-solid fa-crown me-1"></i> Take membership</button>
            </div>
        @endif
    </div>
@elseif ($membership && ! empty($membership['current']))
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
