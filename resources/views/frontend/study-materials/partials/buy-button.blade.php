{{-- Buy, log in to buy, or "under review", as the visitor's payment stands --}}
@php($buyClass = $class ?? '')
@switch($paymentState['mode'] ?? '')
    @case('login_required')
        <a href="{{ route('login') }}" class="sm-btn sm-btn-primary {{ $buyClass }}">Login to buy for {{ $material->formattedPrice() }}</a>
        @break
    @case('pending')
        <button type="button" class="sm-btn sm-btn-outline {{ $buyClass }}" disabled>Payment under review</button>
        @break
    @default
        <button type="button" class="sm-btn sm-btn-primary {{ $buyClass }}" data-bs-toggle="modal" data-bs-target="#studyMaterialPaymentModal">
            <i class="fa-solid fa-indian-rupee-sign me-1" aria-hidden="true"></i> Buy for {{ $material->formattedPrice() }}
        </button>
@endswitch
