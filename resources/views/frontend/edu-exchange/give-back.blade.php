@extends('frontend.layouts.app')
@section('meta_title', 'Give Back to Education – Donate Educational Items | SoilnWater')
@section('meta_description', 'Donate books, uniforms, stationery and other educational items to support students and schools in need.')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // Static content for now (no database yet)
    $donateTypes = [
        ['title' => 'Books', 'img' => 'give-books', 'text' => '(Textbooks, Reference, Story Books)', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['title' => 'Uniforms & Dresses', 'img' => 'give-uniforms', 'text' => '(School / College)', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['title' => 'Stationery', 'img' => 'give-stationery', 'text' => '(Notebooks, Pens, Art Supplies)', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['title' => 'Study Equipment', 'img' => 'give-equipment', 'text' => '(Calculators, Tablets, Accessories)', 'icon' => 'fa-laptop', 'tone' => 'slate'],
        ['title' => 'Lab & Science Kits', 'img' => 'give-lab', 'text' => '(For Schools & Labs)', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['title' => 'Sports Items', 'img' => 'give-sports', 'text' => '(Balls, Kits, Accessories)', 'icon' => 'fa-futbol', 'tone' => 'orange'],
        ['title' => 'School Essentials', 'img' => 'give-essentials', 'text' => '(Bags, Lunch Boxes, Water Bottles)', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['title' => 'Other Items', 'img' => 'give-others', 'text' => '(Teaching Aids, Furniture, etc.)', 'icon' => 'fa-ellipsis', 'tone' => 'sky'],
    ];

    $requests = [
        ['key' => 'request-school-library', 'icon' => 'fa-building-columns', 'tone' => 'amber', 'title' => 'Books for School Library', 'org' => 'Govt. Inter College, Dehradun', 'verified' => false, 'location' => 'Dehradun, Uttarakhand', 'need' => 'Needs Books', 'count' => '12 Items'],
        ['key' => 'request-uniforms', 'icon' => 'fa-children', 'tone' => 'sky', 'title' => 'Uniforms for Underprivileged Students', 'org' => 'Sahyog Learning Centre (NGO)', 'verified' => true, 'location' => 'Dehradun, Uttarakhand', 'need' => 'Needs Uniforms', 'count' => '20 Sets'],
        ['key' => 'request-stationery', 'icon' => 'fa-book', 'tone' => 'orange', 'title' => 'Stationery for Rural Students', 'org' => 'Vidya Vikas Foundation', 'verified' => true, 'location' => 'Haridwar, Uttarakhand', 'need' => 'Needs Stationery', 'count' => '50+ Items'],
    ];

    $impact = [
        ['value' => '1,250+', 'label' => 'Items Donated', 'img' => 'impact-book', 'icon' => 'fa-book-open'],
        ['value' => '850+', 'label' => 'Students Benefited', 'img' => 'impact-people', 'icon' => 'fa-users'],
        ['value' => '35+', 'label' => 'Schools & NGOs Supported', 'img' => 'impact-school', 'icon' => 'fa-school'],
        ['value' => '2,200+ kg', 'label' => 'Items Reused (Waste Reduced)', 'img' => 'impact-leaf', 'icon' => 'fa-leaf'],
    ];
@endphp

<div class="ex-page">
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
                <p>Choose what you want to donate and help a student continue their learning journey.</p>
            </div>
            <div class="ex-give__grid">
                @foreach ($donateTypes as $type)
                    <a href="{{ route('edu-exchange.donate') }}" class="ex-give__item">
                        <img src="{{ asset('assets/images/edu-exchange/'.$type['img'].'.webp') }}" alt="" class="ex-pic">
                        <strong>{{ $type['title'] }}</strong>
                        <span>{{ $type['text'] }}</span>
                    </a>
                @endforeach
            </div>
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
                    <a href="#" class="ex-panel__more">View All <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-requests">
                    @foreach ($requests as $request)
                        <article class="ex-request">
                            <div class="ex-request__thumb">
                                @include('frontend.edu-exchange.partials.art', ['key' => $request['key'], 'icon' => $request['icon'], 'tone' => $request['tone'], 'alt' => ''])
                            </div>
                            <div>
                                <h3>{{ $request['title'] }}</h3>
                                <div class="ex-request__org">@if ($request['verified'])<i class="fa-solid fa-circle-check"></i>@endif{{ $request['org'] }}</div>
                                <div class="ex-request__loc"><i class="fa-solid fa-location-dot"></i>{{ $request['location'] }}</div>
                            </div>
                            <div class="ex-request__need">
                                <span class="ex-pill">{{ $request['need'] }}</span>
                                <span class="ex-request__count">{{ $request['count'] }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- Success story --}}
            <section class="ex-card ex-panel">
                <div class="ex-panel__head">
                    <h2 class="ex-panel__title"><img src="{{ asset('assets/images/edu-exchange/icon-trophy.webp') }}" alt="" class="ex-pic">Success Stories</h2>
                    <a href="#" class="ex-panel__more">View All <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-story">
                    <div class="ex-story__art">
                        @include('frontend.edu-exchange.partials.art', ['key' => 'story-rural-school', 'icon' => 'fa-children', 'tone' => 'green', 'alt' => 'Students with donated books'])
                    </div>
                    <div>
                        <h3>200+ Books Donated to Rural School</h3>
                        <p>With the support of SoilnWater community, a rural school library received over 200 books, helping 100+ students.</p>
                        <a href="#" class="ex-btn ex-btn--outline-green">Read Story <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            </section>
        </div>

        {{-- Impact --}}
        <section class="ex-impact" aria-label="Our impact so far">
            <div class="ex-impact__title"><img src="{{ asset('assets/images/edu-exchange/impact-chart.webp') }}" alt="" class="ex-pic">Our Impact So Far</div>
            @foreach ($impact as $stat)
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
@endsection
