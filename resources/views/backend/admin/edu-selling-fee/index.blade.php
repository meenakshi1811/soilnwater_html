@extends('backend.layouts.app')
@section('title', 'Edu Exchange Selling Fee')

@section('content')
@php
  $offered = $plans->filter(fn ($plan) => $plan->is_active && (float) $plan->amount > 0);
  $isOn = $price->is_active && $offered->isNotEmpty();
  $postIsOn = $postPrice->is_active && (float) $postPrice->amount > 0;
  $postBase = round((float) $postPrice->amount / 1.18, 2);
@endphp
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Education · Edu Exchange</p>
      <h2 class="admin-title mb-1">Selling Fee</h2>
      <p class="text-secondary mb-0">Two ways to post items For Sale (UPI QR, then a payment screenshot): a seller membership plan, or a fee for each For Sale listing. The payment popups always show the plans and amounts set here.</p>
    </div>
    <a href="{{ route('admin.premium-payments.index') }}" class="btn btn-outline-secondary">
      <i class="fa-solid fa-credit-card me-1"></i> Payment proofs
      @if ($pendingProofs > 0)<span class="badge bg-warning text-dark ms-1">{{ $pendingProofs }} pending</span>@endif
    </a>
  </div>

  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  <div class="row g-4">
    {{-- The seller membership: on or off, and its plans --}}
    <div class="col-12">
      <div class="chart-card p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h5 class="mb-1">Seller Membership plans</h5>
            <div class="text-secondary small">Members and book sellers pick a plan: no charges on their For Sale listings while it lasts and until its listings are used. Prices incl. 18% GST.</div>
          </div>
          <span class="badge {{ $isOn ? 'bg-success' : 'bg-secondary' }}">{{ $isOn ? 'Active ('.$offered->count().' '.\Illuminate\Support\Str::plural('plan', $offered->count()).' offered)' : 'Off' }}</span>
        </div>

        <form method="POST" action="{{ route('admin.edu-exchange-fee.update') }}" class="d-flex flex-wrap align-items-center gap-3 mb-3">
          @csrf
          @method('PUT')
          <div class="form-check form-switch mb-0">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="sellingFeeActive" name="is_active" value="1" @checked($price->is_active)>
            <label class="form-check-label" for="sellingFeeActive">Offer the seller membership (turn off to stop offering it; members who have it keep it until it ends)</label>
          </div>
          <button type="submit" class="btn btn-sm btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Save</button>
        </form>

        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead>
              <tr>
                <th>Plan</th>
                <th>Price</th>
                <th>Lasts for</th>
                <th>For Sale listings</th>
                <th>Members</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($plans as $plan)
                @php($planOpen = $errors->getBag('plan'.$plan->id)->any())
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $plan->name }}</div>
                    @if ($plan->description)<div class="text-secondary small">{{ $plan->description }}</div>@endif
                  </td>
                  <td class="fw-semibold">{{ $plan->formatted_amount }}</td>
                  <td>{{ \App\Models\EduSellerPlan::validityLabel($plan->duration_days) }}</td>
                  <td>{{ $plan->listing_limit ? number_format($plan->listing_limit) : 'Unlimited' }}</td>
                  <td>{{ number_format($planMembers[$plan->id] ?? 0) }}</td>
                  <td><span class="badge {{ $plan->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $plan->is_active ? 'Offered' : 'Hidden' }}</span></td>
                  <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#planEdit{{ $plan->id }}" aria-expanded="{{ $planOpen ? 'true' : 'false' }}" aria-controls="planEdit{{ $plan->id }}"><i class="fa-solid fa-pen"></i> Edit</button>
                    <form method="POST" action="{{ route('admin.edu-exchange-fee.plans.destroy', $plan) }}" class="d-inline" data-confirm="Delete the plan &ldquo;{{ $plan->name }}&rdquo;? Members who already took it keep it until it ends." onsubmit="return confirm(this.dataset.confirm);">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                    </form>
                  </td>
                </tr>
                <tr class="collapse @if($planOpen) show @endif" id="planEdit{{ $plan->id }}">
                  <td colspan="7" class="bg-light">
                    @include('backend.admin.edu-selling-fee.plan-form', ['plan' => $plan])
                  </td>
                </tr>
              @empty
                <tr><td colspan="7" class="text-secondary">No plans yet. Add one below to offer the seller membership.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>

        @php($newOpen = $errors->getBag('newPlan')->any())
        <div class="mt-3">
          <button type="button" class="btn btn-outline-success" data-bs-toggle="collapse" data-bs-target="#planNew" aria-expanded="{{ $newOpen ? 'true' : 'false' }}" aria-controls="planNew"><i class="fa-solid fa-plus me-1"></i> Add a plan</button>
          <div class="collapse mt-3 @if($newOpen) show @endif" id="planNew">
            <div class="border rounded p-3">
              @include('backend.admin.edu-selling-fee.plan-form', ['plan' => null])
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="chart-card p-3 p-lg-4">
        <h5 class="mb-3">How it works</h5>
        <ol class="mb-3 small">
          <li>A member (or a book seller) without the membership submits an item For Sale.</li>
          <li>A popup shows the UPI QR with both choices: pay for this listing, or pick a membership plan; they upload the payment screenshot.</li>
          <li>A listing's payment comes with the listing: approving the listing (Approval Center or Member Listings) verifies it, declining declines it. The membership is verified under <a href="{{ route('admin.premium-payments.index') }}">Premium Payments</a> (type "Edu Exchange Seller").</li>
          <li>For a New item, a selling price more than the set limit of the original price / MRP (e.g. 60%: more than 0.60 × the original price, so more than ₹180 for ₹300) adds the high price charge, a percentage of the selling price. Used items (Like New, Good, Fair…) are never charged it. The form says so under the Selling Price, and the popup lists each part.</li>
          <li>Members are notified either way. With a membership they post For Sale with no charges until the plan ends or its For Sale listings are used up (declined listings do not count); their listings are shown until the plan ends (at least 30 days) instead of 30 days. Then they can pay per listing or take a plan again. A changed plan or price applies to new payments only.</li>
        </ol>
        <div class="d-flex gap-4">
          <div><div class="fs-4 fw-bold">{{ number_format($paidSellers) }}</div><div class="text-secondary small">Members who paid</div></div>
          <div><div class="fs-4 fw-bold">{{ number_format($pendingProofs) }}</div><div class="text-secondary small">Proofs waiting</div></div>
          <div><div class="fs-4 fw-bold">{{ number_format($paidListings) }}</div><div class="text-secondary small">Paid listings</div></div>
          <div><div class="fs-4 fw-bold">{{ number_format($pendingListingProofs) }}</div><div class="text-secondary small">Listing payments waiting</div></div>
        </div>
      </div>
    </div>

    {{-- The fee per For Sale listing, without the membership --}}
    <div class="col-lg-6">
      <div class="chart-card p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <div class="text-secondary small">Fee per For Sale listing (without the membership)</div>
            <div class="fs-2 fw-bold">{{ \App\Models\PremiumPrice::formatAmount($postPrice->amount) }}</div>
            <div class="text-secondary small">Incl. 18% GST (base {{ \App\Models\PremiumPrice::formatAmount($postBase) }}) · for each listing, members and book sellers</div>
          </div>
          <span class="badge {{ $postIsOn ? 'bg-success' : 'bg-secondary' }}">{{ $postIsOn ? 'Active' : 'Off' }}</span>
        </div>

        <form method="POST" action="{{ route('admin.edu-exchange-fee.update') }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="fee" value="post">
          <div class="mb-3">
            <label for="postFeeAmount" class="form-label fw-semibold">Fee per listing (₹, incl. GST) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">₹</span>
              <input type="number" id="postFeeAmount" name="post_amount" class="form-control @error('post_amount') is-invalid @enderror" value="{{ old('post_amount', number_format((float) $postPrice->amount, 2, '.', '')) }}" min="0" step="0.01" required>
              @error('post_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          <div class="form-check form-switch mb-3">
            <input type="hidden" name="post_is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="postFeeActive" name="post_is_active" value="1" @checked(old('post_is_active', $postPrice->is_active))>
            <label class="form-check-label" for="postFeeActive">Charge a fee per listing (turn off to offer only the membership)</label>
          </div>
          <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Save</button>
        </form>
      </div>
    </div>

    {{-- The high price charge, without the membership --}}
    <div class="col-lg-6">
      <div class="chart-card p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <div class="text-secondary small">High price charge (without the membership)</div>
            <div class="fs-2 fw-bold">{{ \App\Support\EduListingFee::percentLabel($markup['percent']) }} <small class="fs-6 fw-normal text-secondary">of the selling price</small></div>
            <div class="text-secondary small">New items only, when the selling price is more than {{ \App\Support\EduListingFee::percentLabel($markup['limit']) }} of the original price / MRP · members and book sellers</div>
          </div>
          <span class="badge {{ $markup['active'] ? 'bg-success' : 'bg-secondary' }}">{{ $markup['active'] ? 'Active' : 'Off' }}</span>
        </div>

        <form method="POST" action="{{ route('admin.edu-exchange-fee.update') }}">
          @csrf
          @method('PUT')
          <input type="hidden" name="fee" value="markup">
          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="markupPercent" class="form-label fw-semibold">Charge (% of the selling price) <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="number" id="markupPercent" name="markup_percent" class="form-control @error('markup_percent') is-invalid @enderror" value="{{ old('markup_percent', $markup['percent']) }}" min="0" max="100" step="0.01" required>
                <span class="input-group-text">%</span>
                @error('markup_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
            <div class="col-sm-6">
              <label for="markupLimit" class="form-label fw-semibold">When the selling price is more than <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="number" id="markupLimit" name="markup_limit" class="form-control @error('markup_limit') is-invalid @enderror" value="{{ old('markup_limit', $markup['limit']) }}" min="0" max="100" step="0.01" required>
                <span class="input-group-text">% of the original price</span>
                @error('markup_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>
          <div class="form-check form-switch mb-3">
            <input type="hidden" name="markup_is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="markupActive" name="markup_is_active" value="1" @checked(old('markup_is_active', $markupOn))>
            <label class="form-check-label" for="markupActive">Charge it (only New items with an original price / MRP)</label>
          </div>
          <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Save</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
