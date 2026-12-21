{{-- A seller membership plan's form (Admin > Edu Exchange > Selling Fee): a new plan, or one to edit.
     Params: plan (EduSellerPlan|null). Its errors come in its own bag: newPlan, or plan{id}. --}}
@php
  $bag = $plan ? 'plan'.$plan->id : 'newPlan';
  $planErrors = $errors->getBag($bag);
  // (this form's last submitted values only when it was this form that failed)
  $value = fn (string $field, $current) => $planErrors->any() ? old($field, $current) : $current;
  $days = $plan?->duration_days;
  [$durationValue, $durationUnit] = match (true) {
      ! $days => [null, 'months'],
      $days % 365 === 0 => [intdiv($days, 365), 'years'],
      $days % 30 === 0 => [intdiv($days, 30), 'months'],
      default => [$days, 'days'],
  };
  $id = $plan ? 'plan'.$plan->id : 'newPlan';
@endphp
<form method="POST" action="{{ $plan ? route('admin.edu-exchange-fee.plans.update', $plan) : route('admin.edu-exchange-fee.plans.store') }}" class="row g-3">
  @csrf
  @if ($plan) @method('PUT') @endif

  @if ($planErrors->any())
    <div class="col-12"><div class="alert alert-danger mb-0 py-2 small">{{ $planErrors->first() }}</div></div>
  @endif

  <div class="col-md-5">
    <label for="{{ $id }}Name" class="form-label fw-semibold">Plan name <span class="text-danger">*</span></label>
    <input type="text" id="{{ $id }}Name" name="name" class="form-control @if($planErrors->has('name')) is-invalid @endif" maxlength="80" value="{{ $value('name', $plan?->name) }}" placeholder="e.g. Monthly, Yearly, Lifetime" required>
  </div>
  <div class="col-md-3">
    <label for="{{ $id }}Amount" class="form-label fw-semibold">Price (₹, incl. GST) <span class="text-danger">*</span></label>
    <div class="input-group">
      <span class="input-group-text">₹</span>
      <input type="number" id="{{ $id }}Amount" name="amount" class="form-control @if($planErrors->has('amount')) is-invalid @endif" min="1" step="0.01" value="{{ $value('amount', $plan ? number_format((float) $plan->amount, 2, '.', '') : null) }}" required>
    </div>
  </div>
  <div class="col-md-4">
    <label for="{{ $id }}Duration" class="form-label fw-semibold">Lasts for</label>
    <div class="input-group">
      <input type="number" id="{{ $id }}Duration" name="duration_value" class="form-control @if($planErrors->has('duration_value')) is-invalid @endif" min="1" max="3650" step="1" value="{{ $value('duration_value', $durationValue) }}" placeholder="No end">
      <select name="duration_unit" class="form-select" aria-label="Unit">
        @foreach (['days' => 'Days', 'months' => 'Months', 'years' => 'Years'] as $unit => $label)
          <option value="{{ $unit }}" @selected($value('duration_unit', $durationUnit) === $unit)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="form-text">Empty: no end date. A month is 30 days, a year 365.</div>
  </div>
  <div class="col-md-4">
    <label for="{{ $id }}Limit" class="form-label fw-semibold">For Sale listings</label>
    <input type="number" id="{{ $id }}Limit" name="listing_limit" class="form-control @if($planErrors->has('listing_limit')) is-invalid @endif" min="1" step="1" value="{{ $value('listing_limit', $plan?->listing_limit) }}" placeholder="Unlimited">
    <div class="form-text">Empty: no limit while the plan lasts.</div>
  </div>
  <div class="col-md-6">
    <label for="{{ $id }}Description" class="form-label fw-semibold">Short description</label>
    <input type="text" id="{{ $id }}Description" name="description" class="form-control" maxlength="500" value="{{ $value('description', $plan?->description) }}" placeholder="e.g. Best for book sellers">
  </div>
  <div class="col-md-2">
    <label for="{{ $id }}Order" class="form-label fw-semibold">Order</label>
    <input type="number" id="{{ $id }}Order" name="sort_order" class="form-control" min="0" max="9999" step="1" value="{{ $value('sort_order', $plan?->sort_order ?? 0) }}">
  </div>
  <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2">
    <div class="form-check form-switch mb-0">
      <input type="hidden" name="is_active" value="0">
      <input class="form-check-input" type="checkbox" role="switch" id="{{ $id }}Active" name="is_active" value="1" @checked($value('is_active', $plan?->is_active ?? true))>
      <label class="form-check-label" for="{{ $id }}Active">Offer this plan</label>
    </div>
    <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk me-1"></i> {{ $plan ? 'Save plan' : 'Add plan' }}</button>
  </div>
</form>
