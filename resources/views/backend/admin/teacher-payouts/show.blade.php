@extends('backend.layouts.app')
@section('title', 'Teacher Payout')

@php
  use App\Models\TeacherPayout;
  use App\Services\TeacherPayoutService as Payouts;

  $bank = $educator->bankAccount;
  $due = (float) ($summary['due'] ?? 0);
  $dueSales = (int) ($summary['due_sales'] ?? 0);
@endphp

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
      <p class="ems-kicker mb-1">Teacher Payouts · {{ $month->format('F Y') }}</p>
      <h2 class="admin-title mb-1">{{ $educator->display_name }}</h2>
      <p class="mb-0 text-secondary">{{ collect([$educator->email ?: $educator->user?->email, $educator->phone])->filter()->implode(' · ') }}</p>
    </div>
    <a href="{{ route('admin.teacher-payouts.index', ['month' => $month->format('Y-m')]) }}" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> All teachers</a>
  </div>

  @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <div class="row g-4">
    <div class="col-lg-5">
      <div class="chart-card mb-4">
        <h5 class="mb-3">Bank details</h5>
        @if($bank)
          <dl class="row mb-0">
            @foreach(array_filter([
              'Account holder' => $bank->account_holder_name,
              'Account number' => $bank->account_number,
              'IFSC' => $bank->ifsc_code,
              'Bank' => $bank->bank_name,
              'Branch' => $bank->branch_name,
              'Account type' => $bank->accountTypeLabel(),
              'UPI ID' => $bank->upi_id,
              'PAN' => $bank->pan_number,
              'Last changed' => $bank->updated_at?->format('d M Y, h:i A'),
            ]) as $label => $value)
              <dt class="col-5">{{ $label }}</dt><dd class="col-7 text-break">{{ $value }}</dd>
            @endforeach
          </dl>
        @else
          <p class="text-danger mb-0">This teacher has not added their bank details yet.</p>
        @endif
      </div>

      <div class="chart-card">
        <h5 class="mb-3">Record a payout</h5>
        @if($dueSales > 0)
          <p class="small text-secondary">{{ $dueSales }} unpaid {{ \Illuminate\Support\Str::plural('sale', $dueSales) }} in {{ $month->format('F Y') }}. Their share after commission is <strong>{{ Payouts::money($due) }}</strong>. Make the transfer first, then record it: the teacher is notified.</p>
          <form method="POST" action="{{ route('admin.teacher-payouts.store', $educator) }}" onsubmit="this.querySelector('[type=submit]').disabled = true">
            @csrf
            <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            <input type="hidden" name="expected_sales" value="{{ $dueSales }}">
            <div class="mb-3">
              <label class="form-label" for="payoutAmount">Amount transferred (₹)</label>
              <input type="number" id="payoutAmount" name="amount" class="form-control" min="0.01" step="0.01" value="{{ old('amount', number_format($due, 2, '.', '')) }}" required>
              <small class="text-muted">Settles all the unpaid sales of this month. If it differs from the share, say why in the note.</small>
            </div>
            <div class="mb-3">
              <label class="form-label" for="payoutMethod">Method</label>
              <select id="payoutMethod" name="method" class="form-select">
                @foreach(TeacherPayout::METHODS as $value => $label)
                  <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label" for="payoutReference">UTR / transaction number</label>
              <input type="text" id="payoutReference" name="reference" class="form-control" maxlength="120" value="{{ old('reference') }}">
            </div>
            <div class="mb-3">
              <label class="form-label" for="payoutDate">Paid on</label>
              <input type="date" id="payoutDate" name="paid_on" class="form-control" max="{{ now()->toDateString() }}" value="{{ old('paid_on', now()->toDateString()) }}" required>
            </div>
            <div class="mb-3">
              <label class="form-label" for="payoutNote">Note for the teacher <span class="text-muted fw-normal">(optional)</span></label>
              <textarea id="payoutNote" name="note" class="form-control" rows="2" maxlength="1000">{{ old('note') }}</textarea>
            </div>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-check me-1" aria-hidden="true"></i> Mark as paid</button>
          </form>
        @else
          <p class="text-secondary mb-0">{{ $summary ? 'All sales of '.$month->format('F Y').' are paid.' : 'No sales in '.$month->format('F Y').'.' }}</p>
        @endif
      </div>
    </div>

    <div class="col-lg-7">
      <div class="chart-card mb-4">
        <div class="d-flex justify-content-between mb-3">
          <h5 class="mb-0">Sales in {{ $month->format('F Y') }}</h5>
          @if($summary)@include('backend.partials.payout-status', ['status' => $summary['status']])@endif
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Study material</th><th class="text-end">Amount</th><th class="text-end">Commission</th><th class="text-end">Share</th><th>Status</th></tr></thead>
            <tbody>
              @forelse($earnings as $earning)
                <tr>
                  <td>{{ $earning->earned_at->format('d M') }}</td>
                  <td>
                    @if($earning->listing_payment_submission_id)
                      <a href="{{ route('admin.listing-payments.show', $earning->listing_payment_submission_id) }}">{{ $earning->material_title }}</a>
                    @else
                      {{ $earning->material_title }}
                    @endif
                  </td>
                  <td class="text-end">{{ Payouts::money($earning->gross_amount) }}</td>
                  <td class="text-end">{{ Payouts::money($earning->commission_amount) }}</td>
                  <td class="text-end">{{ Payouts::money($earning->net_amount) }}</td>
                  <td>@include('backend.partials.payout-status', ['status' => $earning->teacher_payout_id ? 'paid' : 'pending'])</td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-secondary">No sales.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="chart-card">
        <h5 class="mb-3">All payouts to this teacher</h5>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Paid on</th><th>For</th><th class="text-end">Amount</th><th>Details</th><th></th></tr></thead>
            <tbody>
              @forelse($payouts as $payout)
                <tr class="{{ $payout->isPaid() ? '' : 'text-decoration-line-through text-muted' }}">
                  <td>{{ $payout->paid_on->format('d M Y') }}</td>
                  <td>{{ $payout->period_month->format('M Y') }}</td>
                  <td class="text-end fw-semibold">{{ Payouts::money($payout->amount) }}</td>
                  <td class="small">{{ collect([$payout->methodLabel(), $payout->reference, $payout->paid_to, $payout->note, $payout->payer ? 'by '.$payout->payer->name : null])->filter()->implode(' · ') }}</td>
                  <td class="text-end">
                    @if($payout->isPaid())
                      <form method="POST" action="{{ route('admin.teacher-payouts.cancel', $payout) }}" onsubmit="return confirm('Cancel this payout record? Its sales become unpaid again and the teacher is notified.')">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">Cancel record</button>
                      </form>
                    @else
                      Cancelled
                    @endif
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-secondary">No payouts yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
