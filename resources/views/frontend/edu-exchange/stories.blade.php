@extends('frontend.layouts.app')
@section('meta_title', 'Success Stories: Donations That Reached Students | Edu Exchange')
@section('meta_description', 'Books, uniforms and other educational items given away and requests fulfilled by the SoilnWater community.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
{{-- Members' donations given away and requests fulfilled (EduListingController::stories) --}}
<div class="ex-page ex-pdp-page">
    <div class="ex-pdp-band">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.give-back')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <a href="{{ route('edu-exchange.give-back') }}">Give Back to Education</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>Success Stories</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        <div class="ex-panel__head mt-4">
            <div>
                <h1 class="ex-pdp__title mb-1"><i class="fa-solid fa-trophy ex-ink--green" aria-hidden="true"></i> Success Stories</h1>
                <p class="text-secondary mb-0">Donations that reached students and requests the community fulfilled. Thank you for giving back.</p>
            </div>
            <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green"><i class="fa-solid fa-heart"></i>Donate an Item</a>
        </div>

        @if($stories->isEmpty())
            <div class="ex-card ex-empty mt-3">
                <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                <h3>No stories yet</h3>
                <p>When a donation is given away or a request is fulfilled, it is shown here.</p>
                <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--outline-green">Donate an Item</a>
            </div>
        @else
            <div class="ex-listings ex-listings--four mt-3">
                @foreach($stories as $item)
                    <article class="ex-card ex-item">
                        <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                            <span class="ex-badge {{ $item->isRequest() ? 'ex-badge--sale' : 'ex-badge--donate' }}">{{ $item->statusLabel() }}</span>
                            @if($item->coverUrl())
                                <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                            @else
                                <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                            @endif
                        </a>
                        <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                        <div class="ex-item__meta">{{ $item->categoryLabel() }} · Qty {{ number_format((int) $item->quantity) }}</div>
                        <div class="ex-item__loc" title="{{ $item->listerLine() }}"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
                        @php $doneOn = $item->completed_at ?? $item->updated_at; @endphp
                        @if($doneOn)
                            <div class="ex-item__loc"><i class="fa-regular fa-calendar-check"></i>{{ $doneOn->format('d M Y') }}</div>
                        @endif
                        <div class="ex-item__actions">
                            <a href="{{ $item->publicUrl() }}" class="ex-btn ex-btn--outline-green ex-btn--sm">Read Story <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </article>
                @endforeach
            </div>
            @if($stories->hasPages())
                <div class="ex-pagination">{{ $stories->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
