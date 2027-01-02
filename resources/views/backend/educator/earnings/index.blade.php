@extends('backend.layouts.app')
@section('title', 'My Earnings')

@php
  use App\Services\TeacherPayoutService as Payouts;
@endphp

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
      <p class="ems-kicker mb-1">Educator Portal</p>
      <h2 class="admin-title mb-1">My earnings</h2>
      <p class="mb-0 text-secondary">Sales of your paid study material. We keep {{ Payouts::percent($commission) }} commission and send you the rest once a month.</p>
    </div>
    <a href="{{ Payouts::bankDetailsUrl() }}" class="btn btn-outline-primary">{{ $bankAccount ? 'Bank details' : 'Add bank details' }}</a>
  </div>

  @unless($bankAccount)
    <div class="alert alert-warning">Add your <a href="{{ Payouts::bankDetailsUrl() }}" class="alert-link">bank details</a>, so we can pay you for your sales.</div>
  @endunless

  <div class="row g-3 mb-4">
    @foreach([
      ['Total sales', Payouts::money($totals['sales']), 'Verified payments of buyers'],
      ['To be paid', Payouts::money($totals['due']), 'Your share, not paid out yet'],
      ['Paid to you', Payouts::money($totals['paid']), $bankAccount ? 'To '.$bankAccount->label() : 'All payouts so far'],
      ['Payments being verified', $waiting, 'They count as sales once verified'],
    ] as [$label, $value, $detail])
      <div class="col-sm-6 col-xl-3">
        <div class="chart-card h-100 p-3">
          <div class="text-secondary small">{{ $label }}</div>
          <div class="fs-3 fw-bold">{{ $value }}</div>
          <div class="small text-muted">{{ $detail }}</div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="chart-card mb-4">
    <h5 class="mb-3">Month by month</h5>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Month</th><th>Sales</th><th class="text-end">Amount</th><th class="text-end">Commission</th><th class="text-end">Your share</th><th class="text-end">Paid</th><th>Status</th></tr></thead>
        <tbody>
          @forelse($months as $row)
            <tr>
              <td>{{ $row['month']->format('F Y') }}</td>
              <td>{{ $row['sales'] }}</td>
              <td class="text-end">{{ Payouts::money($row['gross']) }}</td>
              <td class="text-end">{{ Payouts::money($row['commission']) }}</td>
              <td class="text-end">{{ Payouts::money($row['net']) }}</td>
              <td class="text-end">{{ Payouts::money($row['paid']) }}</td>
              <td>@include('backend.partials.payout-status', ['status' => $row['status']])</td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-secondary">No sales yet. Turn on "This is a paid study material" when you upload or edit one.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if($payouts->isNotEmpty())
    <div class="chart-card mb-4">
      <h5 class="mb-3">Payouts</h5>
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead><tr><th>Paid on</th><th>For</th><th class="text-end">Amount</th><th>Method</th><th>Reference</th><th>Paid to</th><th>Note</th></tr></thead>
          <tbody>
            @foreach($payouts as $payout)
              <tr>
                <td>{{ $payout->paid_on->format('d M Y') }}</td>
                <td>{{ $payout->period_month->format('F Y') }}</td>
                <td class="text-end fw-semibold">{{ Payouts::money($payout->amount) }}</td>
                <td>{{ $payout->methodLabel() }}</td>
                <td>{{ $payout->reference ?: '—' }}</td>
                <td>{{ $payout->paid_to ?: '—' }}</td>
                <td>{{ $payout->note ?: '—' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  @if($sales->isNotEmpty())
    <div class="chart-card">
      <h5 class="mb-3">Sales</h5>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Date</th><th>Study material</th><th class="text-end">Amount</th><th class="text-end">Commission</th><th class="text-end">Your share</th><th>Status</th></tr></thead>
          <tbody>
            @foreach($sales as $sale)
              <tr>
                <td>{{ $sale->earned_at->format('d M Y') }}</td>
                <td>{{ $sale->material_title }}</td>
                <td class="text-end">{{ Payouts::money($sale->gross_amount) }}</td>
                <td class="text-end">{{ Payouts::money($sale->commission_amount) }} ({{ Payouts::percent($sale->commission_percent) }})</td>
                <td class="text-end">{{ Payouts::money($sale->net_amount) }}</td>
                <td>@include('backend.partials.payout-status', ['status' => $sale->payout ? 'paid' : 'pending'])</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      {{ $sales->links('pagination::bootstrap-5') }}
    </div>
  @endif
</div>
@endsection
