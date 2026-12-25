{{-- The Education Hub's "Who are you?" pages: students & parents, teachers & tutors, institutions
     (EducationHubController::audience, where each page's words and links are). Top to bottom: a
     green breadcrumb bar, the hero (title and a photo), why join, the teachers' "Collaborate with
     Us" or the institutions' two panels, sign up, a video and contact, quick links and questions. --}}
@extends('frontend.layouts.app')
@section('meta_title', $page['meta_title'].' | Education Hub | SoilnWater')
@section('meta_description', $page['meta_description'])

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/education-hub.css') }}">
@endpush

@section('content')
@php
    $contactEmail = 'soilnwaterworld@gmail.com';
    // a link: to its page, or (['contact' => subject]) the contact window, an email without JavaScript
    $linkAttrs = fn (array $item): string => isset($item['contact'])
        ? 'href="mailto:'.$contactEmail.'?subject='.rawurlencode($item['contact']).'" data-eh-contact="'.e($item['contact']).'"'
        : 'href="'.e($item['url']).'"';
    $whyCount = count($page['why']);
    $photo = asset($page['photo']);
    $video = $page['video'];
@endphp

<div class="eh-page eh-ap eh-ap--{{ $page['tone'] }}">
    {{-- Education Hub › For Students, and share --}}
    <nav class="eh-ap-crumbs" aria-label="Breadcrumb">
        <div class="eh-ap-container eh-ap-crumbs__inner">
            <a href="{{ route('education.hub') }}" class="eh-ap-crumbs__back" aria-label="Back to the Education Hub"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
            <ol class="eh-ap-crumbs__list">
                <li><a href="{{ route('education.hub') }}">Education Hub</a></li>
                <li aria-current="page">{{ $page['crumb'] }}</li>
            </ol>
            <button type="button" class="eh-ap-crumbs__share js-eh-ap-share" data-share-title="{{ $page['title'] }} | SoilnWater" aria-label="Share this page">
                <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>
                <span class="eh-ap-crumbs__copied" aria-live="polite"></span>
            </button>
        </div>
    </nav>

    <header class="eh-ap-hero">
        <div class="eh-ap-hero__photo" style="--eh-ap-photo: url('{{ $photo }}')" aria-hidden="true"></div>
        <div class="eh-ap-container eh-ap-hero__inner">
            <div class="eh-ap-hero__copy">
                <h1 class="eh-ap-hero__title">{{ $page['title'] }}</h1>
                @isset($page['brand_line'])
                    <p class="eh-ap-hero__brandline">{{ $page['brand_line'] }} <span class="eh-ap-hero__brand">SoilnWater</span></p>
                @endisset
                @isset($page['lead'])
                    <p class="eh-ap-hero__lead">{{ $page['lead'] }}</p>
                @endisset
                @isset($page['words'])
                    <p class="eh-ap-hero__words">
                        @foreach($page['words'] as $word)
                            <span>{{ $word }}</span>@if(! $loop->last)<i class="eh-ap-hero__dot" aria-hidden="true">&bull;</i>@endif
                        @endforeach
                    </p>
                @endisset
                @isset($page['text'])
                    <p class="eh-ap-hero__text">{{ $page['text'] }}</p>
                @endisset
            </div>
        </div>
    </header>

    <div class="eh-ap-container eh-ap-body">
        {{-- Why join: what the hub offers them, each to its page --}}
        <section class="eh-ap-why" aria-labelledby="ehApWhyTitle">
            <h2 class="eh-ap-why__title" id="ehApWhyTitle">{{ $page['why_title'] }}</h2>
            <ul class="eh-ap-why__list eh-ap-why__list--{{ $whyCount }}">
                @foreach($page['why'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="eh-ap-why__item eh-ap-tone--{{ $item['tone'] }}">
                            <span class="eh-ap-why__icon" aria-hidden="true">
                                <i class="fa-solid {{ $item['icon'] }}"></i>
                                @isset($item['badge'])<b>{{ $item['badge'] }}</b>@endisset
                            </span>
                            <strong>{{ $item['label'] }}</strong>
                            <small>{{ $item['text'] }}</small>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Teachers: Collaborate with Us --}}
        @isset($page['collab'])
            <section class="eh-ap-collab" aria-labelledby="ehApCollabTitle">
                <div class="eh-ap-collab__label">
                    <span class="eh-ap-collab__icon" aria-hidden="true"><i class="fa-solid fa-handshake"></i></span>
                    <h2 id="ehApCollabTitle">Collaborate <span>with Us</span></h2>
                </div>
                <div class="eh-ap-collab__body">
                    <h3>{{ $page['collab']['title'] }}</h3>
                    <p>{{ $page['collab']['intro'] }}</p>
                    <ul class="eh-ap-checks">
                        @foreach($page['collab']['items'] as $point)
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>{{ $point }}</span></li>
                        @endforeach
                    </ul>
                </div>
                <div class="eh-ap-collab__art" aria-hidden="true">
                    <i class="fa-solid fa-laptop"></i>
                    <span><i class="fa-solid fa-arrow-up"></i></span>
                </div>
            </section>
        @endisset

        {{-- Institutions: the listing, and the partnership programme --}}
        @isset($page['panels'])
            <div class="eh-ap-panels">
                @foreach($page['panels'] as $panel)
                    <section class="eh-ap-panel eh-ap-panel--{{ $panel['tone'] }}" aria-labelledby="ehApPanel{{ $loop->index }}">
                        <div class="eh-ap-panel__head">
                            <span class="eh-ap-panel__icon" aria-hidden="true"><i class="fa-solid {{ $panel['icon'] }}"></i></span>
                            <div>
                                <h2 id="ehApPanel{{ $loop->index }}">{{ $panel['title'] }}</h2>
                                <p>{{ $panel['intro'] }}</p>
                            </div>
                        </div>
                        <ul class="eh-ap-checks">
                            @foreach($panel['items'] as $point)
                                <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>{{ $point }}</span></li>
                            @endforeach
                        </ul>
                        <a {!! $linkAttrs($panel['button']) !!} class="eh-ap-panel__btn">
                            <i class="fa-solid {{ $panel['button']['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $panel['button']['label'] }}</span>
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    </section>
                @endforeach
            </div>
        @endisset

        {{-- Sign up (or their dashboard), and log in or become a partner --}}
        @isset($page['cta'])
            <div class="eh-ap-cta">
                <a href="{{ $page['cta']['primary']['url'] }}" class="eh-ap-cta__primary">
                    <i class="fa-solid {{ $page['cta']['primary']['icon'] }} eh-ap-cta__icon" aria-hidden="true"></i>
                    <span>{{ $page['cta']['primary']['label'] }}</span>
                    <span class="eh-ap-cta__chev" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                </a>
                @if($page['cta']['secondary'])
                    <span class="eh-ap-cta__divider" aria-hidden="true"></span>
                    <a {!! $linkAttrs($page['cta']['secondary']) !!} class="eh-ap-cta__secondary">
                        <i class="fa-solid {{ $page['cta']['secondary']['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $page['cta']['secondary']['label'] }}</span>
                        @isset($page['cta']['secondary']['contact'])<i class="fa-solid fa-chevron-right eh-ap-cta__small-chev" aria-hidden="true"></i>@endisset
                    </a>
                @endif
            </div>
        @endisset

        {{-- The video (config services.education_hub.videos; "Coming soon" until there is one) and contact --}}
        <div class="eh-ap-media">
            @if($video['url'])
                <a href="{{ $video['url'] }}" class="eh-ap-video" target="_blank" rel="noopener">
            @else
                <div class="eh-ap-video is-soon">
            @endif
                <span class="eh-ap-video__thumb" style="--eh-ap-photo: url('{{ $photo }}')" aria-hidden="true"></span>
                <span class="eh-ap-video__play" aria-hidden="true"><i class="fa-solid fa-play"></i></span>
                <span class="eh-ap-video__title">{{ $video['title'] }}</span>
                <span class="eh-ap-video__badge">{{ $video['url'] ? 'Watch video' : 'Coming soon' }}</span>
            @if($video['url'])
                </a>
            @else
                </div>
            @endif

            <section class="eh-ap-help" aria-labelledby="ehApHelpTitle">
                <span class="eh-ap-help__icon" aria-hidden="true"><i class="fa-solid fa-headset"></i></span>
                <div class="eh-ap-help__copy">
                    <h2 id="ehApHelpTitle">{{ $page['help']['title'] }}</h2>
                    <p>{{ $page['help']['text'] }}</p>
                    <a {!! $linkAttrs(['contact' => $page['help']['subject']]) !!} class="eh-ap-help__btn">
                        <i class="fa-regular fa-envelope" aria-hidden="true"></i> Contact Us <i class="fa-solid fa-chevron-right eh-ap-cta__small-chev" aria-hidden="true"></i>
                    </a>
                </div>
            </section>
        </div>

        <section class="eh-ap-quick" aria-labelledby="ehApQuickTitle">
            <h2 class="eh-ap-heading" id="ehApQuickTitle">{{ $page['quick_title'] }}</h2>
            <ul class="eh-ap-quick__list" style="--eh-ap-cols: {{ count($page['quick']) }}">
                @foreach($page['quick'] as $item)
                    <li>
                        <a {!! $linkAttrs($item) !!} class="eh-ap-quick__item eh-ap-tone--{{ $item['tone'] }}">
                            <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        @isset($page['faqs'])
            <section class="eh-ap-faqs" id="ehApFaqs" aria-labelledby="ehApFaqsTitle">
                <h2 class="eh-ap-heading" id="ehApFaqsTitle">Frequently Asked Questions</h2>
                @foreach($page['faqs'] as $faq)
                    <details class="eh-ap-faq">
                        <summary>{{ $faq['q'] }} <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </section>
        @endisset
    </div>

    {{-- Contact Us, Become a Partner, enquiries: phone and email (there is no contact page) --}}
    <dialog class="eh-ap-dialog" id="ehApContact" aria-labelledby="ehApContactTitle">
        <div class="eh-ap-dialog__box">
            <form method="dialog"><button type="submit" class="eh-ap-dialog__close" aria-label="Close"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></form>
            <h2 id="ehApContactTitle">Contact SoilnWater</h2>
            <p class="eh-ap-dialog__subject js-eh-ap-subject"></p>
            <a class="eh-ap-dialog__row" href="tel:+917055533011">
                <i class="fa-solid fa-phone" aria-hidden="true"></i>
                <span><strong>Call us</strong><small>+91 7055533011</small></span>
            </a>
            <a class="eh-ap-dialog__row js-eh-ap-mail" href="mailto:{{ $contactEmail }}">
                <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                <span><strong>Email us</strong><small>{{ $contactEmail }}</small></span>
            </a>
            <p class="eh-ap-dialog__hours"><i class="fa-solid fa-clock" aria-hidden="true"></i> Mon&ndash;Sat, 9 AM &ndash; 6 PM IST</p>
        </div>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var dialog = document.getElementById('ehApContact');
    var email = @json($contactEmail);

    // Contact Us and the enquiry buttons: the window with phone and email (the email's subject says what about)
    document.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-eh-contact]');
        if (!trigger || !dialog || typeof dialog.showModal !== 'function') {
            return;
        }
        event.preventDefault();
        var subject = trigger.getAttribute('data-eh-contact') || '';
        var about = subject.replace(/^Education Hub:\s*/, '');
        dialog.querySelector('.js-eh-ap-subject').textContent = about ? 'About: ' + about.charAt(0).toUpperCase() + about.slice(1) : '';
        dialog.querySelector('.js-eh-ap-mail').href = 'mailto:' + email + '?subject=' + encodeURIComponent(subject);
        dialog.showModal();
    });

    // a click on the dimmed page around it closes it
    if (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }

    // Share: the phone's share sheet, or the link copied
    var share = document.querySelector('.js-eh-ap-share');
    if (share) {
        share.addEventListener('click', function () {
            var url = window.location.href.split('#')[0];
            if (navigator.share) {
                navigator.share({ title: share.getAttribute('data-share-title') || document.title, url: url }).catch(function () {});
                return;
            }
            var done = function () {
                var note = share.querySelector('.eh-ap-crumbs__copied');
                note.textContent = 'Link copied';
                share.classList.add('is-copied');
                window.setTimeout(function () { note.textContent = ''; share.classList.remove('is-copied'); }, 1800);
            };
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(done, function () {});
            }
        });
    }
})();
</script>
@endpush
