@extends('backend.layouts.app')
@section('title', 'Edu Exchange Selling Fee')

@section('content')
@php
  $isOn = $price->is_active && (float) $price->amount > 0;
  $total = (float) $price->amount;
  $base = round($total / 1.18, 2);
@endphp
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Education · Edu Exchange</p>
      <h2 class="admin-title mb-1">Selling Fee</h2>
      <p class="text-secondary mb-0">The one-time fee a member pays (UPI QR, then a payment screenshot) before they can post items For Sale. The Post a Listing payment popup always shows the amount set here.</p>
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
    <div class="col-lg-6">
      <div class="chart-card p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <div class="text-secondary small">Current selling fee</div>
            <div class="fs-2 fw-bold">{{ \App\Models\PremiumPrice::formatAmount($price->amount) }}</div>
            <div class="text-secondary small">Incl. 18% GST (base {{ \App\Models\PremiumPrice::formatAmount($base) }}) · one-time per member</div>
          </div>
          <span class="badge {{ $isOn ? 'bg-success' : 'bg-secondary' }}">{{ $isOn ? 'Active' : 'Off (selling is free)' }}</span>
        </div>

        <form method="POST" action="{{ route('admin.edu-exchange-fee.update') }}">
          @csrf
          @method('PUT')
          <div class="mb-3">
            <label for="sellingFeeAmount" class="form-label fw-semibold">Fee amount (₹, incl. GST) <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text">₹</span>
              <input type="number" id="sellingFeeAmount" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', number_format((float) $price->amount, 2, '.', '')) }}" min="0" step="0.01" required>
              @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          <div class="form-check form-switch mb-3">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="sellingFeeActive" name="is_active" value="1" @checked(old('is_active', $price->is_active))>
            <label class="form-check-label" for="sellingFeeActive">Charge the fee (turn off to let members sell for free)</label>
          </div>
          <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> Save</button>
        </form>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="chart-card p-3 p-lg-4">
        <h5 class="mb-3">How it works</h5>
        <ol class="mb-3 small">
          <li>A member chooses For Sale on Post a Listing and submits.</li>
          <li>If they have not paid, a popup shows this amount and the UPI QR; they upload the payment screenshot.</li>
          <li>You verify it under <a href="{{ route('admin.premium-payments.index') }}">Premium Payments</a> (type "Edu Exchange Seller"). The member is notified.</li>
          <li>From then on they can post items For Sale. A changed amount applies to new payments only.</li>
        </ol>
        <div class="d-flex gap-4">
          <div><div class="fs-4 fw-bold">{{ number_format($paidSellers) }}</div><div class="text-secondary small">Members who paid</div></div>
          <div><div class="fs-4 fw-bold">{{ number_format($pendingProofs) }}</div><div class="text-secondary small">Proofs waiting</div></div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
