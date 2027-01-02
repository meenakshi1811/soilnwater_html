@php([$payoutTone, $payoutLabel] = ['paid' => ['success', 'Paid'], 'partly_paid' => ['info', 'Partly paid']][$status] ?? ['warning', 'Pending'])
<span class="badge text-bg-{{ $payoutTone }}">{{ $payoutLabel }}</span>
