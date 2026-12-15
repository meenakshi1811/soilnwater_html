{{-- What an Edu Exchange listing's payment is made of (EduListingFee::quote(), saved with it): the fee
     per listing and the high price charge, as the member saw them in the payment popup.
     Params: payment (PremiumPaymentSubmission) --}}
@php($feeLines = $payment->breakdown['lines'] ?? [])
@if ($feeLines !== [])
  <ul class="list-unstyled small mb-0">
    @foreach ($feeLines as $line)
      <li class="d-flex justify-content-between gap-2 {{ $loop->last ? '' : 'mb-1' }}">
        <span>
          {{ $line['label'] ?? '' }}
          @if (! empty($line['detail']))<span class="d-block text-muted">{{ $line['detail'] }}</span>@endif
        </span>
        <span class="fw-semibold text-nowrap">{{ \App\Models\PremiumPrice::formatAmount($line['amount'] ?? 0) }}</span>
      </li>
    @endforeach
  </ul>
@endif
