@extends('frontend.layouts.app')
@section('meta_title', $campaign->title.' – Donation Campaign | Edu Exchange')
@section('meta_description', \Illuminate\Support\Str::limit($campaign->summary, 160))
@if($campaign->imageUrl())
    @section('meta_image', $campaign->imageUrl())
@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // A donation campaign (EduCampaignController::show)
    $status = $campaign->statusLabel();
    $isOpen = $status === 'Open';
    $percent = $campaign->progressPercent();
    $donated = $campaign->donatedQuantity();
    $donateUrl = route('edu-exchange.donate', array_filter(['campaign' => $campaign->id, 'type' => $campaign->item_type])).'#exDonateForm';
    $whatsAppText = 'Support this donation campaign on SoilnWater: "'.$campaign->title.'" '.$campaign->publicUrl();
@endphp

<div class="ex-page ex-pdp-page">
    <div class="ex-pdp-band">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.campaigns.index')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <a href="{{ route('edu-exchange.campaigns.index') }}">Donation Campaigns</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>{{ \Illuminate\Support\Str::limit($campaign->title, 60) }}</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        @unless($isOpen)
            <div class="ex-pdp-alert ex-pdp-alert--warn" role="status">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                @if($status === 'Ended')
                    This campaign has ended. Thank you to everyone who donated! You can still donate an item directly.
                @else
                    This campaign {{ strtolower($status) }}. Donations open on that day.
                @endif
            </div>
        @endunless

        <div class="ex-pdp">
            <div class="ex-card ex-pdp__gallery">
                <div class="ex-pdp__stage">
                    <span class="ex-pdp__ribbon is-donate"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i>Donation Campaign</span>
                    @if($campaign->imageUrl())
                        <img src="{{ $campaign->imageUrl() }}" alt="{{ $campaign->title }}">
                    @else
                        <span class="ex-pdp__placeholder" aria-hidden="true"><i class="fa-solid {{ $campaign->itemTypeIcon() }}"></i></span>
                    @endif
                </div>
            </div>

            <div class="ex-card ex-pdp__info">
                <div class="ex-pdp__chips">
                    <span class="ex-pdp__chip"><i class="fa-solid {{ $campaign->itemTypeIcon() }}" aria-hidden="true"></i>{{ $campaign->itemTypeLabel() }}</span>
                    <span class="ex-pdp__chip"><i class="fa-solid fa-circle-dot" aria-hidden="true"></i>{{ $status }}</span>
                    @if($campaign->location)
                        <span class="ex-pdp__chip"><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $campaign->location }}</span>
                    @endif
                </div>
                <h1 class="ex-pdp__title">{{ $campaign->title }}</h1>
                <p class="text-secondary mb-0">{{ $campaign->summary }}</p>

                <div class="ex-campaign-progress">
                    <div class="ex-progress ex-progress--lg" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $percent }}% of the target"><span style="width: {{ $percent }}%"></span></div>
                    <div class="ex-progress__text">
                        <span><strong>{{ number_format($donated) }}</strong> of {{ number_format($campaign->target_quantity) }} items donated</span>
                        <span>{{ $percent }}% · {{ number_format($donorCount) }} {{ $donorCount === 1 ? 'donor' : 'donors' }}</span>
                    </div>
                </div>

                <div class="ex-pdp__highlights">
                    @if($campaign->beneficiary)
                        <div class="ex-pdp__fact">
                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                            <span><small>Donations go to</small>{{ $campaign->beneficiary }}</span>
                        </div>
                    @endif
                    <div class="ex-pdp__fact">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        <span><small>{{ $campaign->ends_on ? 'Runs until' : 'Runs' }}</small>{{ $campaign->ends_on ? $campaign->ends_on->format('d M Y') : 'Until the target is met' }}</span>
                    </div>
                </div>

                <div class="ex-pdp__actions">
                    @if($isOpen)
                        <a href="{{ $donateUrl }}" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-heart"></i>Donate to this campaign</a>
                    @else
                        <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-heart"></i>Donate an Item</a>
                    @endif
                    <div class="ex-pdp__quick">
                        <a href="https://wa.me/?text={{ rawurlencode($whatsAppText) }}" target="_blank" rel="noopener" class="ex-btn ex-btn--whatsapp"><i class="fa-brands fa-whatsapp"></i>Share</a>
                        <a href="{{ route('edu-exchange.campaigns.index') }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-bullhorn"></i>All campaigns</a>
                    </div>
                </div>

                <ul class="ex-pdp__trust">
                    <li><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>Run by SoilnWater</li>
                    <li><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>For educational use only</li>
                    <li><i class="fa-solid fa-handshake" aria-hidden="true"></i>Donations reviewed before counting</li>
                </ul>
            </div>
        </div>

        <div class="ex-pdp ex-pdp--lower">
            <div class="ex-pdp__main">
                <section class="ex-card ex-pdp__section">
                    <h2 class="ex-pdp__heading"><i class="fa-solid fa-align-left" aria-hidden="true"></i>About this campaign</h2>
                    <div class="ex-pdp__description ex-richtext">{{ \App\Support\EduRichText::render($campaign->description ?: $campaign->summary) }}</div>
                </section>
            </div>

            <aside class="ex-card ex-pdp__enquiry">
                <div class="ex-pdp__enquiry-head">
                    <span class="ex-pdp__enquiry-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                    <div>
                        <h2>How to donate</h2>
                        <p>Three quick steps.</p>
                    </div>
                </div>
                <ol class="ex-campaign-steps mb-3">
                    <li>Click <strong>Donate to this campaign</strong> and fill in the item details.</li>
                    <li>The SoilnWater team reviews and approves your donation.</li>
                    <li>Hand the items over as arranged. Your donation counts toward the target.</li>
                </ol>
                @if($isOpen)
                    <a href="{{ $donateUrl }}" class="ex-btn ex-btn--outline-green ex-btn--block"><i class="fa-solid fa-heart"></i>Donate now</a>
                @endif
            </aside>
        </div>

        @if($donations->isNotEmpty())
            <section class="ex-section ex-pdp__more">
                <div class="ex-panel__head">
                    <h2 class="ex-pdp__heading mb-0"><i class="fa-solid fa-heart" aria-hidden="true"></i>Recent donations</h2>
                </div>
                <div class="ex-listings ex-listings--four">
                    @foreach($donations as $item)
                        @php $linkable = $item->isPubliclyVisible() || $item->isCompletedStory(); @endphp
                        <article class="ex-card ex-item">
                            <a @if($linkable) href="{{ $item->publicUrl() }}" @endif class="ex-item__media" aria-label="{{ $item->title }}">
                                <span class="ex-badge ex-badge--donate">{{ $item->status === 'open' ? 'Free' : $item->statusLabel() }}</span>
                                @if($item->coverUrl())
                                    <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                @else
                                    <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                @endif
                            </a>
                            <h3 class="ex-item__title" title="{{ $item->title }}">@if($linkable)<a href="{{ $item->publicUrl() }}">{{ $item->title }}</a>@else{{ $item->title }}@endif</h3>
                            <div class="ex-item__meta">{{ $item->categoryLabel() }} · Qty {{ number_format((int) $item->quantity) }}</div>
                            <div class="ex-item__loc"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($others->isNotEmpty())
            <section class="ex-section ex-pdp__more">
                <div class="ex-panel__head">
                    <h2 class="ex-pdp__heading mb-0"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i>More campaigns</h2>
                    <a href="{{ route('edu-exchange.campaigns.index') }}" class="ex-panel__more">View all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-listings ex-campaigns">
                    @foreach($others as $other)
                        @include('frontend.edu-exchange.partials.campaign-card', ['campaign' => $other])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection
