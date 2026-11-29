@php
    $cards = $cards ?? [];
    $viewAllUrl = $viewAllUrl ?? route('frontend.service_providers.index');
@endphp

@if(count($cards) > 0)
    <section class="homepage-popular-services" aria-label="Popular services">
        <div class="homepage-popular-services__shell">
            <header class="homepage-popular-services__head">
                <div class="homepage-popular-services__head-main">
                    <span class="homepage-popular-services__head-icon" aria-hidden="true">
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                    </span>
                    <div class="homepage-popular-services__head-copy">
                        <h2 class="homepage-popular-services__title">
                            Popular <span class="homepage-popular-services__title-accent">Services</span> Near&nbsp;You
                        </h2>
                    </div>
                </div>
                <a class="homepage-popular-services__see-all" href="{{ $viewAllUrl }}">
                    Explore more <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </header>

            <div class="homepage-popular-services__grid">
                @foreach($cards as $card)
                    {{-- The picture only: no name or tags under it (those stay on the Offers, Ads and Community cards) --}}
                    <a href="{{ $card['url'] }}" class="homepage-popular-services-card homepage-popular-services-card--image-only" aria-label="{{ $card['link_label'] ?? $card['category_label'] }}">
                        <div class="homepage-popular-services-card__media">
                            {{-- The same picture, blurred, fills the card around the whole picture (same file: no extra download) --}}
                            <img class="homepage-popular-services-card__backdrop" src="{{ $card['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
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
