@php
    $cards = $cards ?? [];
    $viewAllUrl = $viewAllUrl ?? route('frontend.businesses.hub');
@endphp

@if(count($cards) > 0)
    <section class="homepage-popular-near" aria-label="Popular businesses near you">
        <div class="homepage-popular-near__shell">
            <header class="homepage-popular-near__head">
                <div class="homepage-popular-near__head-main">
                    <span class="homepage-popular-near__pin" aria-hidden="true">
                        <i class="fa-solid fa-location-dot"></i>
                        <span class="homepage-popular-near__pin-wave homepage-popular-near__pin-wave--1"></span>
                        <span class="homepage-popular-near__pin-wave homepage-popular-near__pin-wave--2"></span>
                        <span class="homepage-popular-near__pin-wave homepage-popular-near__pin-wave--3"></span>
                    </span>
                    <div class="homepage-popular-near__head-copy">
                        <h2 class="homepage-popular-near__title">
                            Popular <span class="homepage-popular-near__title-accent">Businesses</span> Near&nbsp;You
                        </h2>
                    </div>
                </div>
                <a class="homepage-popular-near__see-all" href="{{ $viewAllUrl }}">
                    Explore more <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </header>

            <div class="homepage-popular-near__grid">
                @foreach($cards as $card)
                    {{-- The picture only: no name or tags under it (those stay on the Offers, Ads and Community cards) --}}
                    <a href="{{ $card['url'] }}" class="homepage-popular-near-card homepage-popular-near-card--image-only" aria-label="{{ $card['link_label'] ?? $card['category_label'] }}">
                        <div class="homepage-popular-near-card__media">
                            {{-- The same picture, blurred, fills the card around the whole picture (same file: no extra download) --}}
                            <img class="homepage-popular-near-card__backdrop" src="{{ $card['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
                            <img
                                src="{{ $card['image'] }}"
                                alt=""
                                loading="lazy"
                                decoding="async"
                                width="640"
                                height="360"
                            >
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
