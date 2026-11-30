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
        ['title' => 'Books', 'text' => '(Textbooks, Reference, Story Books)', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['title' => 'Uniforms & Dresses', 'text' => '(School / College)', 'icon' => 'fa-shirt', 'tone' => 'blue'],
        ['title' => 'Stationery', 'text' => '(Notebooks, Pens, Art Supplies)', 'icon' => 'fa-pencil', 'tone' => 'amber'],
        ['title' => 'Study Equipment', 'text' => '(Calculators, Tablets, Accessories)', 'icon' => 'fa-laptop', 'tone' => 'slate'],
        ['title' => 'Lab & Science Kits', 'text' => '(For Schools & Labs)', 'icon' => 'fa-flask', 'tone' => 'purple'],
        ['title' => 'Sports Items', 'text' => '(Balls, Kits, Accessories)', 'icon' => 'fa-futbol', 'tone' => 'orange'],
        ['title' => 'School Essentials', 'text' => '(Bags, Lunch Boxes, Water Bottles)', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
        ['title' => 'Other Items', 'text' => '(Teaching Aids, Furniture, etc.)', 'icon' => 'fa-ellipsis', 'tone' => 'sky'],
    ];

    $requests = [
        ['key' => 'request-school-library', 'icon' => 'fa-building-columns', 'tone' => 'amber', 'title' => 'Books for School Library', 'org' => 'Govt. Inter College, Dehradun', 'verified' => false, 'location' => 'Dehradun, Uttarakhand', 'need' => 'Needs Books', 'count' => '12 Items'],
        ['key' => 'request-uniforms', 'icon' => 'fa-children', 'tone' => 'sky', 'title' => 'Uniforms for Underprivileged Students', 'org' => 'Sahyog Learning Centre (NGO)', 'verified' => true, 'location' => 'Dehradun, Uttarakhand', 'need' => 'Needs Uniforms', 'count' => '20 Sets'],
        ['key' => 'request-stationery', 'icon' => 'fa-book', 'tone' => 'orange', 'title' => 'Stationery for Rural Students', 'org' => 'Vidya Vikas Foundation', 'verified' => true, 'location' => 'Haridwar, Uttarakhand', 'need' => 'Needs Stationery', 'count' => '50+ Items'],
    ];

    $impact = [
        ['value' => '1,250+', 'label' => 'Items Donated', 'icon' => 'fa-book-open'],
        ['value' => '850+', 'label' => 'Students Benefited', 'icon' => 'fa-users'],
        ['value' => '35+', 'label' => 'Schools & NGOs Supported', 'icon' => 'fa-school'],
        ['value' => '2,200+ kg', 'label' => 'Items Reused (Waste Reduced)', 'icon' => 'fa-leaf'],
    ];
@endphp

<div class="ex-page">
    {{-- Hero --}}
    <section class="ex-hero">
        <div class="ex-container ex-hero__inner">
            <div>
                <div class="ex-hero__brand">
                    <span class="ex-hands" aria-hidden="true"><i class="fa-solid fa-hand-holding"></i><i class="fa-solid fa-heart"></i></span>
                    <h1 class="ex-hero__title">Give Back to Education</h1>
                </div>
                <p class="ex-hero__text mt-2">Donate books, uniforms, stationery and other educational items to support students and schools in need.</p>
                <ul class="ex-hero__checks">
                    <li><i class="fa-solid fa-circle-check"></i>Share</li>
                    <li><i class="fa-solid fa-circle-check"></i>Reuse</li>
                    <li><i class="fa-solid fa-circle-check"></i>Support Learning</li>
                </ul>
            </div>
            @include('frontend.edu-exchange.partials.hero-art', ['key' => 'hero-give-back', 'box' => true])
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
                        <i class="fa-solid {{ $type['icon'] }} ex-ink--{{ $type['tone'] }}" aria-hidden="true"></i>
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
                    <span class="ex-hands" aria-hidden="true"><i class="fa-solid fa-hand-holding"></i><i class="fa-solid fa-heart"></i></span>
                    <h2>Ready to Donate?</h2>
                </div>
                <p>List your items and make a real difference in a student's life.</p>
                <a href="{{ route('edu-exchange.donate') }}" class="ex-btn ex-btn--green ex-btn--lg"><i class="fa-solid fa-plus"></i>Donate an Item</a>
                <i class="fa-solid fa-leaf ex-ready__leaf" aria-hidden="true"></i>
            </section>

            {{-- Donation requests --}}
            <section class="ex-card ex-panel">
                <div class="ex-panel__head">
                    <h2 class="ex-panel__title"><i class="fa-solid fa-users"></i>Donation Requests</h2>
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
                    <h2 class="ex-panel__title"><i class="fa-solid fa-trophy"></i>Success Stories</h2>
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
            <div class="ex-impact__title"><i class="fa-solid fa-chart-column"></i>Our Impact So Far</div>
            @foreach ($impact as $stat)
                <div class="ex-impact__stat">
                    <i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i>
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
