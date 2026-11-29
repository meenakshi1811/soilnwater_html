@php
    $cards = $cards ?? [];
    $navLinks = $navLinks ?? [];
    $viewAllUrl = $viewAllUrl ?? route('study-materials.library');
@endphp

@if(count($cards) > 0)
    <section class="homepage-study-library" aria-label="Study material library">
        <div class="homepage-study-library__shell">
            <header class="homepage-study-library__head">
                <div class="homepage-study-library__head-main">
                    <span class="homepage-study-library__head-icon" aria-hidden="true">
                        <i class="fa-solid fa-book"></i>
                        <span class="homepage-study-library__spark homepage-study-library__spark--a"></span>
                        <span class="homepage-study-library__spark homepage-study-library__spark--b"></span>
                    </span>
                    <div class="homepage-study-library__head-copy">
                        <h2 class="homepage-study-library__title">
                            Study Material <span class="homepage-study-library__title-accent">Library</span>
                        </h2>
                        @if(count($navLinks) > 0)
                            <nav class="homepage-study-library__nav" aria-label="Study material categories">
                                @foreach($navLinks as $index => $link)
                                    @if($index > 0)
                                        <span class="homepage-study-library__nav-dot" aria-hidden="true">•</span>
                                    @endif
                                    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                                @endforeach
                            </nav>
                        @endif
                    </div>
                </div>
                <a class="homepage-study-library__see-all" href="{{ $viewAllUrl }}">
                    @include('frontend.partials.homepage-promo-see-all-label') <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </header>

            <div class="homepage-study-library__grid">
                @foreach($cards as $card)
                    {{-- The picture only: no name or tags under it (those stay on the Offers, Ads and Community cards) --}}
                    <a href="{{ $card['url'] }}" class="homepage-study-library-card homepage-study-library-card--image-only" aria-label="{{ $card['title'] }}">
                        <div class="homepage-study-library-card__media">
                            {{-- The same picture, blurred, fills the card around the whole picture (same file: no extra download) --}}
                            <img class="homepage-study-library-card__backdrop" src="{{ $card['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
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
