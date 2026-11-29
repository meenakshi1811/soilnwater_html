@php
    $cards = $cards ?? [];
    $viewAllUrl = $viewAllUrl ?? route('schools.index');
@endphp

@if(count($cards) > 0)
    <section class="homepage-education-knowledge" aria-label="Education and knowledge">
        <div class="homepage-education-knowledge__shell">
            <header class="homepage-education-knowledge__head">
                <div class="homepage-education-knowledge__head-main">
                    <span class="homepage-education-knowledge__head-icon" aria-hidden="true">
                        <i class="fa-solid fa-graduation-cap"></i>
                        <span class="homepage-education-knowledge__spark homepage-education-knowledge__spark--a"></span>
                        <span class="homepage-education-knowledge__spark homepage-education-knowledge__spark--b"></span>
                        <span class="homepage-education-knowledge__spark homepage-education-knowledge__spark--c"></span>
                    </span>
                    <div class="homepage-education-knowledge__head-copy">
                        <h2 class="homepage-education-knowledge__title">
                            Education &amp; <span class="homepage-education-knowledge__title-accent">Knowledge</span>
                        </h2>
                        <p class="homepage-education-knowledge__subtitle">
                            Learn, build skills and stay informed
                        </p>
                    </div>
                </div>
                <a class="homepage-education-knowledge__see-all" href="{{ $viewAllUrl }}">
                    @include('frontend.partials.homepage-promo-see-all-label') <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </header>

            <div class="homepage-education-knowledge__grid">
                @foreach($cards as $card)
                    {{-- The picture only: no name or tags under it (those stay on the Offers, Ads and Community cards) --}}
                    <a href="{{ $card['url'] }}" class="homepage-education-knowledge-card homepage-education-knowledge-card--image-only" aria-label="{{ $card['link_label'] ?? $card['category_label'] }}">
                        <div class="homepage-education-knowledge-card__media">
                            {{-- The same picture, blurred, fills the card around the whole picture (same file: no extra download) --}}
                            <img class="homepage-education-knowledge-card__backdrop" src="{{ $card['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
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
