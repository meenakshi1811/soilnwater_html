{{-- Bank details for study material payouts: a form of its own, after the profile form --}}
@php
  $bankErrors = $errors->getBag('bank');
  $bankFields = [
    'account_holder_name' => ['Account holder name', true, 'As in your bank passbook', 'text'],
    'bank_name' => ['Bank name', true, 'e.g. State Bank of India', 'text'],
    'branch_name' => ['Branch', false, 'e.g. Civil Lines, Jaipur', 'text'],
  ];
@endphp
<section id="edu-section-bank" class="edu-profile-section mt-4">
  <header class="edu-profile-section__head">
    <span class="edu-profile-section__icon edu-profile-section__icon--green"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
    <div>
      <h3 class="edu-profile-section__title">Bank details</h3>
      <p class="edu-profile-section__desc">Where we send what you earn from paid study material, once a month. Only you and the SoilnWater admin can see them; they are never on your public profile.</p>
    </div>
  </header>

  @if(session('bank_status'))<div class="alert alert-success">{{ session('bank_status') }}</div>@endif
  @if($bankErrors->any())<div class="alert alert-danger">Please check the bank details below. Enter the account number again before you save.</div>@endif

  <form method="POST" action="{{ route('educator.bank-details.update') }}" autocomplete="off">
    @csrf
    @method('PUT')
    <div class="row g-3">
      @foreach($bankFields as $field => [$label, $required, $placeholder, $type])
        <div class="col-md-6">
          <label class="form-label" for="bank_{{ $field }}">{{ $label }}{{ $required ? ' *' : '' }}</label>
          <input type="{{ $type }}" id="bank_{{ $field }}" name="{{ $field }}" maxlength="120" class="form-control {{ $bankErrors->has($field) ? 'is-invalid' : '' }}" value="{{ old($field, $bankAccount?->{$field}) }}" placeholder="{{ $placeholder }}" @required($required)>
          <div class="invalid-feedback">{{ $bankErrors->first($field) }}</div>
        </div>
      @endforeach

      <div class="col-md-6">
        <label class="form-label" for="bank_account_type">Account type *</label>
        <select id="bank_account_type" name="account_type" class="form-select">
          @foreach(\App\Models\EducatorBankAccount::ACCOUNT_TYPES as $value => $label)
            <option value="{{ $value }}" @selected(old('account_type', $bankAccount?->account_type) === $value)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="bank_account_number">Account number{{ $bankAccount ? '' : ' *' }}</label>
        <input type="text" inputmode="numeric" id="bank_account_number" name="account_number" maxlength="24" class="form-control {{ $bankErrors->has('account_number') ? 'is-invalid' : '' }}" placeholder="{{ $bankAccount ? 'Saved: '.$bankAccount->maskedNumber().' (leave empty to keep)' : '9 to 18 digits' }}" @required(! $bankAccount)>
        <div class="invalid-feedback">{{ $bankErrors->first('account_number') }}</div>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="bank_account_number_confirmation">Account number again{{ $bankAccount ? '' : ' *' }}</label>
        <input type="text" inputmode="numeric" id="bank_account_number_confirmation" name="account_number_confirmation" maxlength="24" class="form-control" @required(! $bankAccount)>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="bank_ifsc_code">IFSC code *</label>
        <input type="text" id="bank_ifsc_code" name="ifsc_code" maxlength="11" class="form-control text-uppercase {{ $bankErrors->has('ifsc_code') ? 'is-invalid' : '' }}" value="{{ old('ifsc_code', $bankAccount?->ifsc_code) }}" placeholder="e.g. SBIN0001234" required>
        <div class="invalid-feedback">{{ $bankErrors->first('ifsc_code') }}</div>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="bank_upi_id">UPI ID <span class="text-muted fw-normal">(optional)</span></label>
        <input type="text" id="bank_upi_id" name="upi_id" maxlength="120" class="form-control {{ $bankErrors->has('upi_id') ? 'is-invalid' : '' }}" value="{{ old('upi_id', $bankAccount?->upi_id) }}" placeholder="e.g. name@bank">
        <div class="invalid-feedback">{{ $bankErrors->first('upi_id') }}</div>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="bank_pan_number">PAN <span class="text-muted fw-normal">(optional)</span></label>
        <input type="text" id="bank_pan_number" name="pan_number" maxlength="10" class="form-control text-uppercase {{ $bankErrors->has('pan_number') ? 'is-invalid' : '' }}" placeholder="{{ $bankAccount?->pan_number ? 'Saved (leave empty to keep)' : 'e.g. ABCDE1234F' }}">
        <div class="invalid-feedback">{{ $bankErrors->first('pan_number') }}</div>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i> Save bank details</button>
      <a href="{{ route('educator.earnings.index') }}" class="btn btn-outline-secondary">My earnings</a>
    </div>
  </form>
</section>
