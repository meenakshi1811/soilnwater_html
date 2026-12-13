{{-- A donation campaign card: $campaign (EduDonationCampaign, with donated_quantity) --}}
@php
    $status = $campaign->statusLabel();
    $percent = $campaign->progressPercent();
@endphp
<article class="ex-card ex-item">
    <a href="{{ $campaign->publicUrl() }}" class="ex-item__media" aria-label="{{ $campaign->title }}">
        <span class="ex-badge ex-badge--donate">{{ $campaign->itemTypeLabel() }}</span>
        <span class="ex-campaign-status {{ $status === 'Open' ? 'is-open' : '' }}">{{ $status }}</span>
        @if($campaign->imageUrl())
            <img src="{{ $campaign->imageUrl() }}" alt="" class="ex-art__img" loading="lazy">
        @else
            <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $campaign->itemTypeIcon() }}"></i></span>
        @endif
    </a>
    <h3 class="ex-item__title" title="{{ $campaign->title }}"><a href="{{ $campaign->publicUrl() }}">{{ $campaign->title }}</a></h3>
    <p class="ex-campaign__summary">{{ $campaign->summary }}</p>
    <div class="ex-progress" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $percent }}% of the target"><span style="width: {{ $percent }}%"></span></div>
    <div class="ex-progress__text"><span><strong>{{ number_format($campaign->donatedQuantity()) }}</strong> of {{ number_format($campaign->target_quantity) }} items</span><span>{{ $percent }}%</span></div>
    @if($campaign->beneficiary || $campaign->location)
        <div class="ex-item__loc mt-2" title="{{ collect([$campaign->beneficiary, $campaign->location])->filter()->implode(', ') }}"><i class="fa-solid fa-location-dot"></i>{{ collect([$campaign->beneficiary, $campaign->location])->filter()->implode(', ') }}</div>
    @endif
    @if($campaign->ends_on && $status === 'Open')
        <div class="ex-item__loc"><i class="fa-regular fa-calendar"></i>Ends {{ $campaign->ends_on->format('d M Y') }}</div>
    @endif
    <div class="ex-item__actions">
        <a href="{{ $campaign->publicUrl() }}" class="ex-btn ex-btn--outline-green ex-btn--sm">{{ $status === 'Open' ? 'Donate Now' : 'View Campaign' }} <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</article>
