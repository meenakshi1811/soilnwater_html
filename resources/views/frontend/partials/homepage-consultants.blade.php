@php
    $cards = $cards ?? [];
    $viewAllUrl = $viewAllUrl ?? route('frontend.consultants.index');
@endphp

@if(count($cards) > 0)
    <section class="homepage-consultants" aria-label="Expert consultants">
        <div class="homepage-consultants__shell">
            <header class="homepage-consultants__head">
                <div class="homepage-consultants__head-main">
                    <span class="homepage-consultants__head-icon" aria-hidden="true">
                        <i class="fa-solid fa-user-tie"></i>
                    </span>
                    <div class="homepage-consultants__head-copy">
                        <h2 class="homepage-consultants__title">
                            Expert <span class="homepage-consultants__title-accent">Consultants</span> Near&nbsp;You
                        </h2>
                    </div>
                </div>
                <div class="homepage-consultants__head-actions">
                    <a class="homepage-consultants__see-all" href="{{ $viewAllUrl }}">
                        Explore more <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
            </header>

            <div class="homepage-consultants__grid">
                @foreach($cards as $card)
                    {{-- The picture only: no name or tags under it (those stay on the Offers, Ads and Community cards) --}}
                    <a href="{{ $card['url'] }}" class="homepage-consultants-card homepage-consultants-card--image-only" aria-label="{{ $card['link_label'] ?? $card['category_label'] }}">
                        <div class="homepage-consultants-card__media">
                            {{-- The same picture, blurred, fills the card around the whole picture (same file: no extra download) --}}
                            <img class="homepage-consultants-card__backdrop" src="{{ $card['image'] }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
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
