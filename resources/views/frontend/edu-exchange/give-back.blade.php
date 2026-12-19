@extends('frontend.layouts.app')
@section('meta_title', 'Give Back to Education – Donate Educational Items | SoilnWater')
@section('meta_description', 'Donate books, uniforms, stationery and other educational items to support students and schools in need.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // Live content (EduExchangeController::giveBack): the newest free items, members' approved
    // requests, the latest completed donation / request as a success story, and the impact numbers.
    // Each tile opens its category's free items (cat: an EduExchangeCategories key, with the count
    // of free items now) and has a Donate button (type: the donate form's item type).
    $donateTypes = [
        ['title' => 'Books', 'type' => 'book', 'cat' => 'book', 'img' => 'give-books', 'text' => '(Textbooks, Reference, Story Books)', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['title' => 'Uniforms & Dresses', 'type' => 'uniform', 'cat' => 'uniform', 'img' => 'give-uniforms', 'text' => '(School / College)', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['title' => 'Stationery', 'type' => 'stationery', 'cat' => 'stationery', 'img' => 'give-stationery', 'text' => '(Notebooks, Pens, Art Supplies)', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['title' => 'Study Equipment', 'type' => 'equipment', 'cat' => 'equipment', 'img' => 'give-equipment', 'text' => '(Calculators, Tablets, Accessories)', 'icon' => 'fa-laptop', 'tone' => 'slate'],
        ['title' => 'Lab & Science Kits', 'type' => 'other', 'cat' => 'lab', 'img' => 'give-lab', 'text' => '(For Schools & Labs)', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['title' => 'Sports Items', 'type' => 'other', 'cat' => 'sports', 'img' => 'give-sports', 'text' => '(Balls, Kits, Accessories)', 'icon' => 'fa-futbol', 'tone' => 'orange'],
        ['title' => 'School Essentials', 'type' => 'other', 'cat' => 'essentials', 'img' => 'give-essentials', 'text' => '(Bags, Lunch Boxes, Water Bottles)', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['title' => 'Other Items', 'type' => 'other', 'cat' => 'other', 'img' => 'give-others', 'text' => '(Teaching Aids, Furniture, etc.)', 'icon' => 'fa-ellipsis', 'tone' => 'sky'],
    ];

    $requestOrg = fn ($item) => match ($item->donation_for) {
        'school' => $item->requester_name ? 'For '.\Illuminate\Support\Str::limit($item->requester_name, 40) : 'For a school / college',
        'ngo' => $item->requester_name ? 'For '.\Illuminate\Support\Str::limit($item->requester_name, 40) : 'For an NGO / organisation',
        'other' => $item->donation_note ? 'For '.\Illuminate\Support\Str::limit($item->donation_note, 40) : 'For others',
        default => 'For a student / family',
    };
    $requestTone = ['book' => 'orange', 'uniform' => 'sky', 'stationery' => 'amber', 'equipment' => 'slate'];

    $impactStats = [
        ['value' => number_format($impact['items']), 'label' => 'Items Donated', 'img' => 'impact-book', 'icon' => 'fa-book-open'],
        ['value' => number_format($impact['students']), 'label' => 'Students Benefited', 'img' => 'impact-people', 'icon' => 'fa-users'],
        ['value' => number_format($impact['institutions']), 'label' => 'Schools & NGOs Supported', 'img' => 'impact-school', 'icon' => 'fa-school'],
        ['value' => number_format($impact['available']), 'label' => 'Free Items Available Now', 'img' => 'impact-leaf', 'icon' => 'fa-leaf'],
    ];
@endphp

<div class="ex-page">
    {{-- Back button and breadcrumb --}}
    <div class="ex-pdp-band ex-backband">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.index')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>Give Back to Education</span>
            </nav>
        </div>
    </div>

    {{-- Hero --}}
    <section class="ex-hero ex-hero--wide-art">
        <div class="ex-container ex-hero__inner">
            <div>
                {{-- (the hands on the left, the title, text and ticks beside them, as in the design) --}}
                <div class="ex-hero__brand ex-hero__brand--stack">
                    <span class="ex-hands" aria-hidden="true"><img src="{{ asset('assets/images/edu-exchange/icon-give-hands.webp') }}" alt="" class="ex-pic"></span>
                    <div>
                        <h1 class="ex-hero__title">Give Back to Education</h1>
                        <p class="ex-hero__text">Donate books, uniforms, stationery and other educational items to support students and schools in need.</p>
                        <ul class="ex-hero__checks">
                            <li><i class="fa-solid fa-circle-check"></i>Share</li>
                            <li><i class="fa-solid fa-circle-check"></i>Reuse</li>
                            <li><i class="fa-solid fa-circle-check"></i>Support Learning</li>
                        </ul>
                    </div>
                </div>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-give-back', 'box' => true, 'position' => 'center'])
        </div>
    </section>

    <div class="ex-container">
        {{-- What can be donated --}}
        <section class="ex-section ex-give">
            <div class="ex-give__head">
                <h2>Donate Educational Items</h2>
                <p>Tap a category to see the free items available, or Donate to give your own and help a student continue their learning journey.</p>
            </div>
            <div class="ex-give__grid">
                @foreach ($donateTypes as $type)
                    @php $freeCount = (int) ($freeCounts[$type['cat']] ?? 0); @endphp
                    {{-- (the whole tile opens the free items; the Donate button sits above that link) --}}
                    <div class="ex-give__item">
                        <img src="{{ asset('assets/images/edu-exchange/'.$type['img'].'.webp') }}" alt="" class="ex-pic">
                        <a href="{{ route('edu-exchange.give-back.items', ['category' => $type['cat']]) }}" class="ex-give__link"><strong>{{ $type['title'] }}</strong></a>
                        <span>{{ $type['text'] }}</span>
                        <span class="ex-give__count{{ $freeCount > 0 ? ' has-items' : '' }}">{{ $freeCount > 0 ? number_format($freeCount).' free '.($freeCount === 1 ? 'item' : 'items') : 'No free items yet' }}</span>
                        <a href="{{ route('edu-exchange.donate', ['type' => $type['type']]) }}" class="ex-give__donate" aria-label="Donate {{ $type['title'] }}"><i class="fa-solid fa-plus" aria-hidden="true"></i>Donate</a>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Available for Free: the newest free items (they are in Edu Exchange's Marketplace too) --}}
        <section class="ex-card ex-panel ex-free" id="free-items">
            <div class="ex-panel__head">
                <h2 class="ex-panel__title"><i class="fa-solid fa-gift" aria-hidden="true"></i>Available for Free</h2>
                @if ($free->total() > 0)
                    <a href="{{ route('edu-exchange.give-back.items') }}" class="ex-panel__more">View All ({{ number_format($free->total()) }}) <i class="fa-solid fa-arrow-right"></i></a>
                @endif
            </div>
            @if ($free->isEmpty())
                <div class="ex-empty ex-empty--compact">
                    <i class="fa-solid fa-gift" aria-hidden="true"></i>
                    <h3>No free items right now</h3>
                    <p>Have books, uniforms or stationery you no longer need? Donate them and a student nearby can use them.</p>
                    <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-plus"></i>Donate an Item</a>
                </div>
            @else
                <div class="ex-listings">
                    @foreach ($free as $item)
                        @include('frontend.edu-exchange.partials.listing-card', ['item' => $item, 'savedKeys' => $savedKeys])
                    @endforeach
                </div>
            @endif
        </section>

        <div class="ex-trio">
            {{-- Ready to donate --}}
            <section class="ex-ready">
                <div class="ex-ready__head">
                    <span class="ex-hands" aria-hidden="true"><img src="{{ asset('assets/images/edu-exchange/icon-ready-hands.webp') }}" alt="" class="ex-pic"></span>
                    <h2>Ready to Donate?</h2>
                </div>
                <p>List your items and make a real difference in a student's life.</p>
                <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green ex-btn--lg"><i class="fa-solid fa-plus"></i>Donate an Item</a>
                <i class="fa-solid fa-leaf ex-ready__leaf" aria-hidden="true"></i>
            </section>

            {{-- Donation requests --}}
            <section class="ex-card ex-panel">
                <div class="ex-panel__head">
                    <h2 class="ex-panel__title"><img src="{{ asset('assets/images/edu-exchange/icon-requests.webp') }}" alt="" class="ex-pic">Donation Requests</h2>
                    {{-- (Give Back's own list of donation requests: Wanted listings looking to buy stay in Edu Exchange) --}}
                    <a href="{{ route('edu-exchange.give-back.items', ['show' => 'requests']) }}" class="ex-panel__more">View All <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-requests">
                    @forelse ($requests as $item)
                        <a href="{{ $item->publicUrl() }}" class="ex-request">
                            <div class="ex-request__thumb">
                                @if ($item->coverUrl())
                                    <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                @else
                                    <span class="ex-art ex-tone--{{ $requestTone[$item->item_type] ?? 'green' }}" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                @endif
                            </div>
                            <div>
                                <h3>{{ $item->title }}</h3>
                                <div class="ex-request__org">{{ $requestOrg($item) }}</div>
                                <div class="ex-request__loc"><i class="fa-solid fa-location-dot"></i>{{ collect([$item->city, $item->state])->filter()->implode(', ') }}</div>
                            </div>
                            <div class="ex-request__need">
                                <span class="ex-pill">Needs {{ $item->categoryLabel() }}</span>
                                <span class="ex-request__count">{{ number_format((int) $item->quantity) }} {{ (int) $item->quantity === 1 ? 'Item' : 'Items' }}</span>
                            </div>
                        </a>
                    @empty
                        <div class="ex-request ex-request--empty">
                            <div>
                                <h3>No requests right now</h3>
                                <div class="ex-request__org">Need an educational item? Request a donation and members who can help will contact you.</div>
                            </div>
                            <div class="ex-request__need">
                                <a href="{{ route('edu-exchange.donate', ['mode' => 'request']) }}" class="ex-btn ex-btn--outline-green ex-btn--sm">Request Donation</a>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Success story --}}
            <section class="ex-card ex-panel">
                <div class="ex-panel__head">
                    <h2 class="ex-panel__title"><img src="{{ asset('assets/images/edu-exchange/icon-trophy.webp') }}" alt="" class="ex-pic">Success Stories</h2>
                    <a href="{{ route('edu-exchange.stories') }}" class="ex-panel__more">View All <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-story">
                    <div class="ex-story__art">
                        @if ($story && $story->coverUrl())
                            <img src="{{ $story->coverUrl() }}" alt="{{ $story->title }}" class="ex-art__img" loading="lazy">
                        @else
                            @include('frontend.edu-exchange.partials.art', ['key' => 'story-rural-school', 'icon' => 'fa-children', 'tone' => 'green', 'alt' => 'Students with donated books'])
                        @endif
                    </div>
                    <div>
                        @if ($story)
                            <h3>{{ $story->title }}</h3>
                            <p>{{ \App\Support\EduRichText::plain($story->description, 140) }} <strong>({{ $story->statusLabel() }}{{ $story->city ? ', '.$story->city : '' }})</strong></p>
                            <a href="{{ $story->publicUrl() }}" class="ex-btn ex-btn--outline-green">Read Story <i class="fa-solid fa-arrow-right"></i></a>
                        @else
                            <h3>Your story could be the first</h3>
                            <p>When a donation reaches a student or a request is fulfilled, it is shown here to inspire others.</p>
                            <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--outline-green">Donate an Item <i class="fa-solid fa-arrow-right"></i></a>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        {{-- Impact --}}
        <section class="ex-impact" aria-label="Our impact so far">
            <div class="ex-impact__title"><img src="{{ asset('assets/images/edu-exchange/impact-chart.webp') }}" alt="" class="ex-pic">Our Impact So Far</div>
            @foreach ($impactStats as $stat)
                <div class="ex-impact__stat">
                    <img src="{{ asset('assets/images/edu-exchange/'.$stat['img'].'.webp') }}" alt="" class="ex-pic">
                    <div>
                        <strong>{{ $stat['value'] }}</strong>
                        <span>{{ $stat['label'] }}</span>
                    </div>
                </div>
            @endforeach
        </section>
    </div>
</div>

@include('frontend.edu-exchange.partials.signin-modal', ['text' => 'Please sign in first to save items. Saved items are kept under My Listings.'])
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
@endpush
