@extends('frontend.layouts.app')
@section('meta_title', 'Donation Campaigns: Give Back to Education | Edu Exchange')
@section('meta_description', 'Support a donation campaign: give books, uniforms, stationery and more to schools, NGOs and students who need them.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
{{-- Donation campaigns set up by the SoilnWater team (EduCampaignController::index) --}}
<div class="ex-page ex-pdp-page">
    <div class="ex-pdp-band">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.give-back')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <a href="{{ route('edu-exchange.give-back') }}">Give Back to Education</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>Donation Campaigns</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        <div class="ex-panel__head mt-4">
            <div>
                <h1 class="ex-pdp__title mb-1"><i class="fa-solid fa-bullhorn ex-ink--green" aria-hidden="true"></i> Donation Campaigns</h1>
                <p class="text-secondary mb-0">Pick a campaign and donate the items it needs. Every approved donation counts toward its target.</p>
            </div>
            <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green"><i class="fa-solid fa-heart"></i>Donate an Item</a>
        </div>

        @if($campaigns->isEmpty())
            <div class="ex-card ex-empty mt-3">
                <i class="fa-solid fa-bullhorn" aria-hidden="true"></i>
                <h3>No campaigns right now</h3>
                <p>New donation campaigns will be shown here. You can still donate an item directly.</p>
                <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--outline-green">Donate an Item</a>
            </div>
        @else
            {{-- (more cards load as the visitor scrolls: edu-exchange-scroll.js) --}}
            <div data-ex-scroll>
                <div class="ex-listings ex-campaigns mt-3" data-ex-scroll-grid data-next-page-url="{{ $campaigns->nextPageUrl() }}">
                    @foreach($campaigns as $campaign)
                        @include('frontend.edu-exchange.partials.campaign-card', ['campaign' => $campaign])
                    @endforeach
                </div>
                @include('frontend.edu-exchange.partials.scroll-more', ['page' => $campaigns, 'noun' => 'campaigns'])
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange-scroll.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange-scroll.js')) }}" defer></script>
@endpush
