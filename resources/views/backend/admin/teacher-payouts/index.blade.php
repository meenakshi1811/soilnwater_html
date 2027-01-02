@extends('backend.layouts.app')
@section('title', 'Teacher Payouts')

@php
  use App\Services\TeacherPayoutService as Payouts;
@endphp

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
    <div>
      <p class="ems-kicker mb-1">Payments</p>
      <h2 class="admin-title mb-1">Teacher Payouts</h2>
      <p class="mb-0 text-secondary">Paid study material sold in {{ $month->format('F Y') }}. Transfer each teacher's share to their bank account, then record it here.</p>
    </div>
    <form method="GET" class="d-flex gap-2 align-items-end">
      <div>
        <label class="form-label mb-1" for="payoutMonth">Month</label>
        <input type="month" id="payoutMonth" name="month" class="form-control" value="{{ $month->format('Y-m') }}" max="{{ now()->format('Y-m') }}" onchange="this.form.submit()">
      </div>
      <noscript><button class="btn btn-outline-primary">Show</button></noscript>
    </form>
  </div>

  @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  <div class="row g-3 mb-4">
    @foreach([
      ['Sales', Payouts::money($teachers->sum('gross')), $teachers->sum('sales').' verified '.\Illuminate\Support\Str::plural('payment', $teachers->sum('sales'))],
      ['Commission', Payouts::money($teachers->sum('commission')), 'At the rate of each sale'],
      ['To be paid', Payouts::money($teachers->sum('due')), $teachers->where('due_sales', '>', 0)->count().' teacher(s) pending'],
      ['Paid', Payouts::money($teachers->sum('paid')), 'Recorded for this month'],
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
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead><tr><th>Teacher</th><th>Sales</th><th class="text-end">Amount</th><th class="text-end">Commission</th><th class="text-end">Teacher's share</th><th class="text-end">Paid</th><th class="text-end">To be paid</th><th>Status</th><th>Bank details</th><th></th></tr></thead>
        <tbody>
          @forelse($teachers as $row)
            <tr>
              <td class="fw-semibold">{{ $row['name'] }}</td>
              <td>{{ $row['sales'] }}</td>
              <td class="text-end">{{ Payouts::money($row['gross']) }}</td>
              <td class="text-end">{{ Payouts::money($row['commission']) }}</td>
              <td class="text-end">{{ Payouts::money($row['net']) }}</td>
              <td class="text-end">{{ Payouts::money($row['paid']) }}</td>
              <td class="text-end fw-semibold">{{ Payouts::money($row['due']) }}</td>
              <td>@include('backend.partials.payout-status', ['status' => $row['status']])</td>
              <td>
                @if(! $row['educator_id'])
                  <span class="text-muted">Account deleted</span>
                @elseif(isset($withBank[$row['educator_id']]))
                  <span class="text-success">Added</span>
                @else
                  <span class="text-danger">Missing</span>
                @endif
              </td>
              <td class="text-end">
                @if($row['educator_id'])
                  <a href="{{ route('admin.teacher-payouts.show', [$row['educator_id'], 'month' => $month->format('Y-m')]) }}" class="btn btn-sm {{ $row['due_sales'] ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $row['due_sales'] ? 'Pay' : 'View' }}</a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="text-secondary">No study material was sold in {{ $month->format('F Y') }}.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="chart-card">
    <h5 class="mb-1">Commission</h5>
    <p class="small text-secondary">What SoilnWater keeps of each sale. A change counts for payments verified from then on; earlier sales keep their rate.</p>
    <form method="POST" action="{{ route('admin.teacher-payouts.commission') }}" class="d-flex flex-wrap gap-2 align-items-center">
      @csrf
      @method('PUT')
      <div class="input-group" style="max-width:180px">
        <input type="number" name="commission" aria-label="Commission in percent" class="form-control" min="0" max="90" step="0.01" value="{{ old('commission', $commission) }}" required>
        <span class="input-group-text">%</span>
      </div>
      <button type="submit" class="btn btn-outline-primary">Save</button>
    </form>
  </div>
</div>
@endsection
