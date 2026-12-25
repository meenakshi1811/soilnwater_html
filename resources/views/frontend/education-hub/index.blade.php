@extends('frontend.layouts.app')
@section('meta_title', 'Education & Knowledge Hub | SoilnWater')
@section('meta_description', 'Study materials, teachers & tutors, schools, colleges, institutes, jobs and notices, all in one place on SoilnWater.')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/education-hub.css') }}">
@endpush

@section('content')
@php
    $categories = [
        ['label' => 'School Education', 'icon' => 'fa-book-open', 'tone' => 'blue', 'url' => route('schools.index')],
        ['label' => 'College & University', 'icon' => 'fa-graduation-cap', 'tone' => 'green', 'url' => route('colleges.index')],
        ['label' => 'Institutes', 'icon' => 'fa-building-columns', 'tone' => 'purple', 'url' => route('institutes.index')],
        // (skill and professional courses: the ones institutes offer, on the Courses page)
        ['label' => 'Skill Development', 'icon' => 'fa-screwdriver-wrench', 'tone' => 'orange', 'url' => route('education.courses', ['kind' => 'institute'])],
        // (the study materials, with the Subject filter)
        ['label' => 'Subjects', 'icon' => 'fa-atom', 'tone' => 'sky', 'url' => route('study-materials.notes')],
        ['label' => 'Courses & Online Learning', 'icon' => 'fa-laptop', 'badge' => 'fa-play', 'tone' => 'rose', 'url' => route('education.courses')],
        ['label' => 'Scholarships & Opportunities', 'icon' => 'fa-trophy', 'tone' => 'amber', 'url' => route('education.scholarships')],
        ['label' => 'Community & Discussion', 'icon' => 'fa-users', 'tone' => 'teal', 'url' => route('community.index')],
    ];

    $hubNav = [
        ['label' => 'Study Materials', 'icon' => 'fa-book-open', 'items' => [
            ['label' => 'Study Material Library', 'url' => route('study-materials.library')],
            ['label' => 'Notes', 'url' => route('study-materials.notes', ['material_type' => 'notes'])],
            ['label' => 'Question Papers', 'url' => route('study-materials.notes', ['material_type' => 'question_papers'])],
            ['label' => 'Solved Papers', 'url' => route('study-materials.notes', ['material_type' => 'sample_papers'])],
            ['label' => 'Worksheets', 'url' => route('study-materials.notes', ['material_type' => 'worksheets'])],
            ['label' => 'Assignments', 'url' => route('study-materials.notes', ['material_type' => 'assignments'])],
            ['label' => 'Reference Books', 'url' => route('study-materials.notes', ['material_type' => 'reference_books'])],
        ]],
        ['label' => 'Courses & Learning', 'icon' => 'fa-graduation-cap', 'items' => [
            ['label' => 'Coaching Institutes', 'url' => route('institutes.index', ['type' => 'coaching'])],
            ['label' => 'Colleges & Universities', 'url' => route('colleges.index')],
            ['label' => 'Skill Development', 'url' => route('education.courses', ['kind' => 'institute'])],
            ['label' => 'All Institutes', 'url' => route('institutes.index')],
        ]],
        ['label' => 'Teachers & Tutors', 'icon' => 'fa-chalkboard-user', 'url' => route('educator.index')],
        ['label' => 'Institutions', 'icon' => 'fa-building-columns', 'items' => [
            ['label' => 'Schools', 'url' => route('schools.index')],
            ['label' => 'Colleges', 'url' => route('colleges.index')],
            ['label' => 'Institutes', 'url' => route('institutes.index')],
        ]],
        ['label' => 'Jobs & Careers', 'icon' => 'fa-briefcase', 'url' => route('education.jobs')],
        ['label' => 'Projects & Innovation', 'icon' => 'fa-lightbulb', 'url' => route('community.index', ['type' => 'science-technology'])],
        ['label' => 'Community', 'icon' => 'fa-people-group', 'items' => [
            ['label' => 'Community Stories', 'url' => route('community.index')],
            ['label' => 'Ask a Question', 'url' => route('discussions.index')],
            ['label' => 'Student Corner', 'url' => route('community.index', ['type' => 'student-corner'])],
            ['label' => 'Career Guidance', 'url' => route('community.index', ['type' => 'career'])],
        ]],
    ];

    // A shop or seller of books, uniforms and stationery signs up (a book seller goes to their portal)
    $hubViewer = auth()->user();
    [$bookSellerUrl, $bookSellerLabel] = $hubViewer?->isBookSeller()
        ? [\App\Support\UserDashboard::url($hubViewer), 'My Book Seller Portal']
        : [route('register', ['role' => 'book_seller']), 'Sell as a Book Seller'];

    // "Who are you?": the hub is for students and parents, teachers and tutors, and institutions alike;
    // each card opens that one's page (EducationHubController::audience)
    $audiences = [
        ['title' => 'Are You a Student?', 'button' => 'Learn & Explore', 'icon' => 'fa-graduation-cap', 'tone' => 'blue', 'url' => route('education.for-students')],
        ['title' => 'Are You a Teacher / Tutor?', 'button' => 'Teach & Connect', 'icon' => 'fa-chalkboard-user', 'tone' => 'purple', 'url' => route('education.for-teachers')],
        ['title' => 'Are You an Institution?', 'button' => 'Promote & Grow', 'icon' => 'fa-school', 'tone' => 'green', 'url' => route('education.for-institutions')],
    ];

    // (art: public/assets/images/education-hub/art-*.webp)
    $features = [
        ['title' => 'Courses & Online Learning', 'text' => 'Academic, skill and professional courses.', 'art' => 'courses', 'tone' => 'blue', 'button' => 'Explore Courses', 'url' => route('education.courses')],
        ['title' => 'Jobs & Careers', 'text' => 'Jobs, internships, apprenticeships and teaching opportunities.', 'art' => 'jobs', 'tone' => 'purple', 'button' => 'Explore Jobs', 'url' => route('education.jobs')],
        // (in the place of the hidden "Projects & Innovation" card: Edu Exchange, the books & uniforms marketplace)
        ['title' => 'Edu Exchange', 'text' => 'Buy, sell, donate or exchange books, uniforms and stationery.', 'art' => 'exchange', 'tone' => 'orange', 'button' => 'Explore Edu Exchange', 'url' => route('edu-exchange.index')],
        ['title' => 'Scholarships', 'text' => 'Find scholarships, fellowships and financial support.', 'art' => 'scholarships', 'tone' => 'green', 'button' => 'View Scholarships', 'url' => route('education.scholarships')],
    ];

    // The hero's banner: a campus panorama (books on the left, the campus, students on the right)
    $heroPhoto = asset('assets/images/education-hub/hero-panorama.webp');

    // 1234 → 1.2K+, smaller numbers with a plus
    // The actual number (no "+"), shortened only from a thousand up
    $statCount = fn (int $count): string => \App\Models\StudyMaterial::formatCompactCount($count);
@endphp

<div class="eh-page">
    {{-- The hub's menu: a green bar (one button that opens it on phones) --}}
    <nav class="eh-nav js-eh-nav" aria-label="Education hub">
        <div class="eh-container">
            <button type="button" class="eh-nav__toggle js-eh-nav-toggle" aria-expanded="false" aria-controls="ehNavList">
                <span class="eh-nav__toggle-label"><i class="fa-solid fa-bars" aria-hidden="true"></i> Education Hub menu</span>
                <i class="fa-solid fa-chevron-down eh-nav__caret" aria-hidden="true"></i>
            </button>
            <ul class="eh-nav__list" id="ehNavList">
                <li class="eh-nav__item">
                    <details class="eh-nav__dropdown" id="ehAllCategories">
                        <summary class="eh-nav__link eh-nav__link--all">
                            <i class="fa-solid fa-bars" aria-hidden="true"></i>
                            <span>All Categories</span>
                            <i class="fa-solid fa-chevron-down eh-nav__caret" aria-hidden="true"></i>
                        </summary>
                        <ul class="eh-nav__menu">
                            @foreach($categories as $category)
                                <li><a href="{{ $category['url'] }}"><i class="fa-solid {{ $category['icon'] }}" aria-hidden="true"></i> {{ $category['label'] }}</a></li>
                            @endforeach
                            {{-- Edu Exchange: books, uniforms and stationery, and the sellers' sign-up --}}
                            <li><a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> Edu Exchange (Books &amp; Uniforms)</a></li>
                            <li><a href="{{ $bookSellerUrl }}"><i class="fa-solid fa-store" aria-hidden="true"></i> {{ $bookSellerLabel }}</a></li>
                        </ul>
                    </details>
                </li>
                @foreach($hubNav as $item)
                    <li class="eh-nav__item">
                        @if(! empty($item['items']))
                            <details class="eh-nav__dropdown">
                                <summary class="eh-nav__link">
                                    <span>{{ $item['label'] }}</span>
                                    <i class="fa-solid fa-chevron-down eh-nav__caret" aria-hidden="true"></i>
                                </summary>
                                <ul class="eh-nav__menu">
                                    @foreach($item['items'] as $sub)
                                        <li><a href="{{ $sub['url'] }}">{{ $sub['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            </details>
                        @else
                            <a href="{{ $item['url'] }}" class="eh-nav__link"><span>{{ $item['label'] }}</span></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>

    {{-- Hero: heading, who are you (students, teachers, institutions), search, a photo of students and the numbers --}}
    <section class="eh-hero" aria-labelledby="ehHeroTitle">
        {{-- the photo across the right, fading into the light background behind the text --}}
        <div class="eh-hero__bg" style="--eh-hero-photo: url('{{ $heroPhoto }}')" aria-hidden="true"></div>
        <div class="eh-container eh-hero__inner">
            <div class="eh-hero__copy">
                <div class="snw-back-line">@include('frontend.partials.back-button', ['fallback' => route('frontend.index')])</div>
                <span class="eh-hero__badge"><i class="fa-solid fa-book-open" aria-hidden="true"></i> Education Hub</span>
                <h1 class="eh-hero__title eh-hero__title--tagline" id="ehHeroTitle">Connect <span class="eh-hero__dot" aria-hidden="true">&bull;</span> Learn <span class="eh-hero__dot" aria-hidden="true">&bull;</span> Teach <span class="eh-hero__dot" aria-hidden="true">&bull;</span> Collaborate</h1>
                <p class="eh-hero__lead">A Unified Platform for Students, Educators and Educational Institutions</p>
                <p class="eh-hero__text">Access study resources, showcase your expertise, promote your institution and be part of a growing education community with SoilnWater.</p>

                {{-- Who are you? A card each for students, teachers and institutions, to their own page --}}
                <nav class="eh-audience" aria-labelledby="ehAudienceTitle">
                    <h2 class="eh-audience__title" id="ehAudienceTitle">Who Are You?</h2>
                    <ul class="eh-audience__list">
                        @foreach($audiences as $audience)
                            <li>
                                <a href="{{ $audience['url'] }}" class="eh-audience__card eh-audience__card--{{ $audience['tone'] }}">
                                    <span class="eh-audience__icon" aria-hidden="true"><i class="fa-solid {{ $audience['icon'] }}"></i></span>
                                    <strong class="eh-audience__name">{{ $audience['title'] }}</strong>
                                    <span class="eh-audience__btn">{{ $audience['button'] }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                <form class="eh-search" action="{{ route('education.search') }}" method="GET" role="search">
                    <i class="fa-solid fa-magnifying-glass eh-search__icon" aria-hidden="true"></i>
                    <label for="ehSearch" class="visually-hidden">Search the Education Hub</label>
                    <input type="search" id="ehSearch" name="q" class="eh-search__input" placeholder="Search notes, teachers, courses..." maxlength="150" autocomplete="off">
                    <button type="submit" class="eh-search__btn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</button>
                </form>
            </div>

            <ul class="eh-stats" aria-label="On SoilnWater">
                @foreach($stats as $stat)
                    <li>
                        <a href="{{ $stat['url'] }}" class="eh-stat">
                            <span class="eh-stat__icon eh-stat__icon--{{ $stat['tone'] }}"><i class="fa-solid {{ $stat['icon'] }}" aria-hidden="true"></i></span>
                            <span class="eh-stat__text">
                                <strong>{{ $statCount($stat['count']) }}</strong>
                                <small>{{ $stat['label'] }}</small>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <div class="eh-container">
        {{-- Edu Exchange: the books & uniforms marketplace (its listings, posting, donating, wanted items) --}}
        @php
            $exchangeStats = $eduExchangeStats ?? ['listings' => 0, 'donations' => 0, 'wanted' => 0];
            $exchangeNumbers = [
                ['count' => $exchangeStats['listings'], 'label' => 'Items Listed', 'icon' => 'fa-box-open', 'tone' => 'green'],
                ['count' => $exchangeStats['donations'], 'label' => 'Free Donations', 'icon' => 'fa-hand-holding-heart', 'tone' => 'red'],
                ['count' => $exchangeStats['wanted'], 'label' => 'Wanted Requests', 'icon' => 'fa-magnifying-glass', 'tone' => 'blue'],
            ];
        @endphp
        <section class="eh-section eh-exchange" aria-labelledby="ehExchangeTitle">
            <div class="eh-exchange__copy">
                <span class="eh-exchange__eyebrow"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i> Edu Exchange</span>
                <h2 class="eh-exchange__title" id="ehExchangeTitle">Books, Uniforms, Stationery &amp; More</h2>
                {{-- Edu Exchange's tagline (also on the Edu Exchange page) --}}
                <p class="eh-exchange__tagline"><i class="fa-solid fa-quote-left" aria-hidden="true"></i> One Student's Unused Books Can Be Another Student's Opportunity.</p>
                <p class="eh-exchange__text">Buy, sell, donate or exchange educational items with students, parents, teachers and institutions &mdash; <strong>New or Used.</strong></p>

                {{-- (only once something is listed: no row of zeros on a new site) --}}
                @if($exchangeStats['listings'] > 0)
                    <ul class="eh-exchange__stats" aria-label="On Edu Exchange">
                        @foreach($exchangeNumbers as $number)
                            <li class="eh-exchange__stat">
                                <span class="eh-exchange__stat-icon eh-exchange__stat-icon--{{ $number['tone'] }}" aria-hidden="true"><i class="fa-solid {{ $number['icon'] }}"></i></span>
                                <span><strong>{{ $statCount($number['count']) }}</strong> {{ $number['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="eh-exchange__actions">
                    <a href="{{ route('edu-exchange.index') }}#ex-listings" class="eh-exbtn eh-exbtn--primary"><i class="fa-solid fa-store" aria-hidden="true"></i> Explore Edu Exchange Listings <i class="fa-solid fa-arrow-right eh-exbtn__arrow" aria-hidden="true"></i></a>
                    <a href="{{ route('edu-exchange.post') }}" class="eh-exbtn eh-exbtn--green"><i class="fa-solid fa-plus" aria-hidden="true"></i> Post a Listing</a>
                    <a href="{{ route('edu-exchange.give-back') }}" class="eh-exbtn eh-exbtn--red"><i class="fa-solid fa-heart" aria-hidden="true"></i> Donate Items</a>
                    <a href="{{ route('edu-exchange.wanted') }}" class="eh-exbtn eh-exbtn--gray"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Wanted Items</a>
                </div>
            </div>
            <div class="eh-exchange__media" aria-hidden="true">
                <img src="{{ asset('assets/images/edu-exchange/hero-marketplace.webp') }}" alt="" loading="lazy" decoding="async">
            </div>
        </section>

        {{-- Explore by Category --}}
        <section class="eh-section" aria-labelledby="ehCategoriesTitle">
            <div class="eh-section__head">
                <h2 class="eh-section__title" id="ehCategoriesTitle">Explore by Category</h2>
                <a href="#ehAllCategories" class="eh-section__more js-eh-open-categories">View All Categories <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="eh-categories">
                @foreach($categories as $category)
                    <a href="{{ $category['url'] }}" class="eh-category eh-category--{{ $category['tone'] }}">
                        <span class="eh-category__icon" aria-hidden="true">
                            <i class="fa-solid {{ $category['icon'] }}"></i>
                            @isset($category['badge'])
                                {{-- (a small icon on the big one's screen, e.g. play on the laptop) --}}
                                <i class="fa-solid {{ $category['badge'] }} eh-category__badge"></i>
                            @endisset
                        </span>
                        <strong>{{ $category['label'] }}</strong>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Trending Study Materials: a tab per kind, its cards in a row that slides (arrows) --}}
        <section class="eh-section" aria-labelledby="ehTrendingTitle">
            <div class="eh-section__head">
                <h2 class="eh-section__title" id="ehTrendingTitle">Trending Study Materials</h2>
                <a href="{{ route('study-materials.notes', ['sort' => 'downloads']) }}" class="eh-section__more js-eh-trending-more">View All <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="eh-tabs" role="tablist" aria-label="Kinds of study material">
                @foreach($trendingTabs as $tab)
                    <button type="button" class="eh-tab {{ $loop->first ? 'is-active' : '' }}" role="tab" id="ehTab-{{ $tab['key'] }}" aria-controls="ehPanel-{{ $tab['key'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-more-url="{{ $tab['url'] }}" @unless($loop->first) tabindex="-1" @endunless>
                        <i class="fa-solid {{ $tab['icon'] }}" aria-hidden="true"></i> {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
            @foreach($trendingTabs as $tab)
                <div class="eh-tabpanel" role="tabpanel" id="ehPanel-{{ $tab['key'] }}" aria-labelledby="ehTab-{{ $tab['key'] }}" @unless($loop->first) hidden @endunless>
                    @if($tab['cards'] !== [])
                        <div class="eh-slider js-eh-slider">
                            <button type="button" class="eh-slider__arrow eh-slider__arrow--prev js-eh-slide" data-dir="-1" aria-label="Previous {{ strtolower($tab['label']) }}"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
                            <div class="eh-materials js-eh-slider-track">
                                @foreach($tab['cards'] as $card)
                                    <a href="{{ $card['url'] }}" class="eh-material">
                                        <span class="eh-material__media eh-material__media--{{ $tab['tint'] }}">
                                            @if($card['image'])
                                                <img src="{{ $card['image'] }}" alt="" loading="lazy" decoding="async">
                                            @else
                                                <i class="fa-solid {{ $tab['icon'] }}" aria-hidden="true"></i>
                                            @endif
                                        </span>
                                        <span class="eh-material__body">
                                            <span class="eh-material__head">
                                                <span class="eh-material__file eh-material__file--{{ $card['file']['tone'] }}">{{ $card['file']['label'] }}</span>
                                                <strong class="eh-material__title">{{ $card['title'] }}</strong>
                                            </span>
                                            {{-- (no spaces between the parts: the • between them comes from the stylesheet) --}}
                                            <span class="eh-material__meta">@foreach($card['meta'] as $part)<span>{{ $part }}</span>@endforeach</span>
                                            <span class="eh-material__foot">
                                                <span><i class="fa-regular fa-eye" aria-hidden="true"></i> {{ $card['views'] }} views</span>
                                                <span><i class="fa-solid fa-download" aria-hidden="true"></i> {{ $card['downloads'] }}</span>
                                            </span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                            <button type="button" class="eh-slider__arrow eh-slider__arrow--next js-eh-slide" data-dir="1" aria-label="Next {{ strtolower($tab['label']) }}"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
                        </div>
                    @else
                        <p class="eh-empty">{{ $tab['label'] }} will appear here soon.</p>
                    @endif
                </div>
            @endforeach
        </section>

        {{-- Teachers, institutions, announcements --}}
        <div class="eh-columns">
            <section class="eh-card eh-panel" aria-labelledby="ehTeachersTitle">
                <div class="eh-panel__head">
                    <h2 class="eh-panel__title" id="ehTeachersTitle"><i class="fa-solid fa-user-graduate" aria-hidden="true"></i> Featured Teachers &amp; Tutors</h2>
                    <a href="{{ route('educator.index') }}" class="eh-panel__more">View All <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                @if($topTeachers !== [])
                    <ul class="eh-people">
                        @foreach($topTeachers as $teacher)
                            <li class="eh-person">
                                <img src="{{ $teacher['photo'] }}" alt="" class="eh-person__photo" loading="lazy" width="60" height="60">
                                <span class="eh-person__body">
                                    <a href="{{ $teacher['url'] }}" class="eh-person__name">
                                        {{ $teacher['name'] }}
                                        @if($teacher['verified'])
                                            <i class="fa-solid fa-circle-check" aria-label="Profile reviewed by SoilnWater" title="Profile reviewed by SoilnWater"></i>
                                        @endif
                                    </a>
                                    <span class="eh-person__subject">{{ $teacher['subject'] }}</span>
                                    @if($teacher['detail'] !== '')
                                        <small>{{ $teacher['detail'] }}</small>
                                    @endif
                                </span>
                                <a href="{{ $teacher['url'] }}" class="eh-contact"><i class="fa-regular fa-envelope" aria-hidden="true"></i> Contact</a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="eh-empty">Teachers will appear here soon.</p>
                @endif
            </section>

            <section class="eh-card eh-panel" aria-labelledby="ehInstitutionsTitle">
                <div class="eh-panel__head">
                    <h2 class="eh-panel__title" id="ehInstitutionsTitle"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> Educational Institutions</h2>
                    <a href="{{ route('institutions.index') }}" class="eh-panel__more">View All <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                <ul class="eh-places">
                    @foreach($institutionRows as $row)
                        <li>
                            <a href="{{ $row['url'] }}" class="eh-place">
                                <span class="eh-place__photo eh-place__photo--{{ $row['tone'] }}">
                                    @if($row['image'])
                                        <img src="{{ $row['image'] }}" alt="" loading="lazy">
                                    @else
                                        <i class="fa-solid {{ $row['icon'] }}" aria-hidden="true"></i>
                                    @endif
                                </span>
                                <span class="eh-place__body">
                                    <strong>{{ $row['title'] }}</strong>
                                    <small>{{ $row['hint'] }}</small>
                                </span>
                                <i class="fa-solid fa-chevron-right eh-place__arrow" aria-hidden="true"></i>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="eh-card eh-panel" aria-labelledby="ehAnnouncementsTitle">
                <div class="eh-panel__head">
                    <h2 class="eh-panel__title" id="ehAnnouncementsTitle"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Announcements &amp; Updates</h2>
                    <a href="{{ route('education.notices') }}" class="eh-panel__more">View All <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                </div>
                @if($announcements->isNotEmpty())
                    {{-- All active notices moving upward (more than five; paused on hover); the list twice so it loops --}}
                    @php $tickerMoves = $announcements->count() > 5; @endphp
                    <div class="eh-ticker {{ $tickerMoves ? 'is-moving' : '' }}" style="--eh-ticker-time: {{ max(12, $announcements->count() * 4) }}s">
                        <div class="eh-ticker__track">
                            <ul class="eh-announcements">
                                @foreach($announcements as $announcement)
                                    @include('frontend.education-hub.partials.announcement-item', ['announcement' => $announcement])
                                @endforeach
                            </ul>
                            @if($tickerMoves)
                                <ul class="eh-announcements eh-ticker__copy" aria-hidden="true">
                                    @foreach($announcements as $announcement)
                                        @include('frontend.education-hub.partials.announcement-item', ['announcement' => $announcement, 'copy' => true])
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="eh-empty">No announcements right now.</p>
                @endif
            </section>
        </div>

        {{-- Courses, jobs, Edu Exchange, scholarships --}}
        <div class="eh-features">
            @foreach($features as $feature)
                <a href="{{ $feature['url'] }}" class="eh-feature eh-feature--{{ $feature['tone'] }}">
                    <img src="{{ asset('assets/images/education-hub/art-'.$feature['art'].'.webp') }}" alt="" class="eh-feature__art" loading="lazy">
                    <span class="eh-feature__body">
                        <strong>{{ $feature['title'] }}</strong>
                        <small>{{ $feature['text'] }}</small>
                        <span class="eh-feature__btn">{{ $feature['button'] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Ask & discuss, join the community: one strip, two halves --}}
        <div class="eh-banners">
            <div class="eh-banner eh-banner--green">
                <img src="{{ asset('assets/images/education-hub/art-ask.webp') }}" alt="" class="eh-banner__art" loading="lazy">
                <span class="eh-banner__body">
                    <strong>Ask &amp; Discuss <span>– Learn Together</span></strong>
                    <small>Ask academic questions, get expert answers, share ideas and discuss with the community.</small>
                </span>
                <a href="{{ route('discussions.index') }}" class="eh-banner__btn">Ask a Question <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="eh-banner eh-banner--blue">
                <img src="{{ asset('assets/images/education-hub/art-community.webp') }}" alt="" class="eh-banner__art" loading="lazy">
                <span class="eh-banner__body">
                    <strong>Join Our Learning Community</strong>
                    <small>Students • Parents • Teachers • Professionals • Hobbyists</small>
                </span>
                <a href="{{ auth()->check() ? route('community.index') : route('register') }}" class="eh-banner__btn">Join Community <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // Hub menus: one open at a time, closed by a click elsewhere or Escape, kept on screen
        var menus = document.querySelectorAll('.eh-nav__dropdown');
        menus.forEach(function (menu) {
            menu.addEventListener('toggle', function () {
                if (!menu.open) {
                    return;
                }
                menus.forEach(function (other) {
                    if (other !== menu) {
                        other.open = false;
                    }
                });
                var list = menu.querySelector('.eh-nav__menu');
                list.style.left = '';
                var overflow = list.getBoundingClientRect().right - (window.innerWidth - 8);
                if (overflow > 0 && getComputedStyle(list).position === 'absolute') {
                    list.style.left = (-overflow) + 'px';
                }
            });
        });
        document.addEventListener('click', function (event) {
            menus.forEach(function (menu) {
                if (menu.open && !menu.contains(event.target)) {
                    menu.open = false;
                }
            });
        });

        // Phones: the menu button opens and closes the whole menu
        var nav = document.querySelector('.js-eh-nav');
        var toggle = nav ? nav.querySelector('.js-eh-nav-toggle') : null;
        var setOpen = function (open) {
            if (!toggle) {
                return;
            }
            nav.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        if (toggle) {
            toggle.addEventListener('click', function () {
                setOpen(!nav.classList.contains('is-open'));
            });
            document.addEventListener('click', function (event) {
                if (nav.classList.contains('is-open') && !nav.contains(event.target)) {
                    setOpen(false);
                }
            });
        }
        // "View All Categories": opens the menu's All Categories list (every category, Edu Exchange too)
        var allCategories = document.getElementById('ehAllCategories');
        document.querySelectorAll('.js-eh-open-categories').forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (!allCategories) {
                    return;
                }
                event.preventDefault();
                // (not passed on: the click-elsewhere handlers above would close it again)
                event.stopPropagation();
                setOpen(true);
                allCategories.open = true;
                (nav || allCategories).scrollIntoView({ behavior: 'smooth', block: 'start' });
                var summary = allCategories.querySelector('summary');
                if (summary) {
                    summary.focus({ preventScroll: true });
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                menus.forEach(function (menu) {
                    menu.open = false;
                });
                setOpen(false);
            }
        });

        // Trending tabs: show a kind's cards; View All follows the tab
        var tabs = document.querySelectorAll('.eh-tab');
        var more = document.querySelector('.js-eh-trending-more');
        var select = function (tab) {
            tabs.forEach(function (other) {
                var on = other === tab;
                other.classList.toggle('is-active', on);
                other.setAttribute('aria-selected', on ? 'true' : 'false');
                other.tabIndex = on ? 0 : -1;
                document.getElementById(other.getAttribute('aria-controls')).hidden = !on;
            });
            if (more && tab.dataset.moreUrl) {
                more.href = tab.dataset.moreUrl;
            }
        };
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function () {
                select(tab);
            });
            tab.addEventListener('keydown', function (event) {
                var step = event.key === 'ArrowRight' ? 1 : (event.key === 'ArrowLeft' ? -1 : 0);
                if (step) {
                    var next = tabs[(index + step + tabs.length) % tabs.length];
                    select(next);
                    next.focus();
                }
            });
        });

        // Trending rows: the arrows slide by one card; an arrow fades at its end (and hides when all fit)
        document.querySelectorAll('.js-eh-slider').forEach(function (slider) {
            var track = slider.querySelector('.js-eh-slider-track');
            var prev = slider.querySelector('[data-dir="-1"]');
            var next = slider.querySelector('[data-dir="1"]');
            var update = function () {
                var max = track.scrollWidth - track.clientWidth - 2;
                slider.classList.toggle('is-static', max <= 0);
                prev.disabled = track.scrollLeft <= 2;
                next.disabled = track.scrollLeft >= max;
            };
            slider.querySelectorAll('.js-eh-slide').forEach(function (arrow) {
                arrow.addEventListener('click', function () {
                    var card = track.querySelector('.eh-material');
                    var step = card ? card.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0) : track.clientWidth;
                    track.scrollBy({ left: step * Number(arrow.dataset.dir), behavior: 'smooth' });
                });
            });
            track.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            update();
        });
        // (a tab shown later: its arrows set up once visible)
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                window.dispatchEvent(new Event('resize'));
            });
        });
    })();
</script>
@endpush
