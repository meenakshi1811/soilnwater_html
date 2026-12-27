{{-- The Education Hub's "Who are you?" pages: students & parents, teachers & tutors, institutions.
     Everything on them is edited by the admin (Admin → Education Hub Pages; App\Support\EducationHubPages
     turns it into $page, and $contact for the contact window). Top to bottom: a green breadcrumb bar,
     the hero (title and a photo), why join, "Collaborate with Us", the panels, sign up, a video and
     contact, quick links and questions. A section left empty is not shown. --}}
@extends('frontend.layouts.app')
@section('meta_title', $page['meta_title'].' | Education Hub | SoilnWater')
@section('meta_description', $page['meta_description'])

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/education-hub.css') }}">
@endpush

@section('content')
@php
    $contactEmail = $contact['email'];
    // a link: to its page, or (['contact' => subject]) the contact window, an email without JavaScript
    $linkAttrs = fn (array $item): string => isset($item['contact'])
        ? 'href="mailto:'.e($contactEmail).'?subject='.rawurlencode($item['contact']).'" data-eh-contact="'.e($item['contact']).'"'
        : 'href="'.e($item['url']).'"';
    $photo = $page['photo'];
    $video = $page['video'];
    $help = $page['help'];
    $why = $page['why'];
    $whyGrid = \App\Support\EducationHubPages::whyGrid(count($why));
    $quickCount = count($page['quick']);
    // phones under 420px: more than five tiles in two rows
    $quickSmall = $quickCount > 5 ? (int) ceil($quickCount / 2) : max(1, $quickCount);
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
                @if($page['brand_line'] !== '' || $page['brand_word'] !== '')
                    <p class="eh-ap-hero__brandline">{{ $page['brand_line'] }} @if($page['brand_word'] !== '')<span class="eh-ap-hero__brand">{{ $page['brand_word'] }}</span>@endif</p>
                @endif
                @if($page['lead'] !== '')
                    <p class="eh-ap-hero__lead">{{ $page['lead'] }}</p>
                @endif
                @if($page['words'])
                    <p class="eh-ap-hero__words">
                        @foreach($page['words'] as $word)
                            <span>{{ $word }}</span>@if(! $loop->last)<i class="eh-ap-hero__dot" aria-hidden="true">&bull;</i>@endif
                        @endforeach
                    </p>
                @endif
                @if($page['text'] !== '')
                    <p class="eh-ap-hero__text">{{ $page['text'] }}</p>
                @endif
            </div>
        </div>
    </header>

    <div class="eh-ap-container eh-ap-body">
        {{-- Why join: what the hub offers them, each to its page --}}
        @if($why)
            <section class="eh-ap-why" @if($page['why_title'] !== '') aria-labelledby="ehApWhyTitle" @endif>
                @if($page['why_title'] !== '')
                    <h2 class="eh-ap-why__title" id="ehApWhyTitle">{{ $page['why_title'] }}</h2>
                @endif
                <ul class="eh-ap-why__list" style="--why-cols-s: {{ $whyGrid['cols']['s'] }}; --why-cols-m: {{ $whyGrid['cols']['m'] }}; --why-cols-w: {{ $whyGrid['cols']['w'] }}">
                    @foreach($why as $item)
                        <li style="{{ $whyGrid['cells'][$loop->index] }}">
                            <a {!! $linkAttrs($item) !!} class="eh-ap-why__item eh-ap-tone--{{ $item['tone'] }}">
                                <span class="eh-ap-why__icon" aria-hidden="true">
                                    <i class="fa-solid {{ $item['icon'] }}"></i>
                                    @if($item['badge'] !== '')<b>{{ $item['badge'] }}</b>@endif
                                </span>
                                <strong>{{ $item['label'] }}</strong>
                                @if($item['text'] !== '')<small>{{ $item['text'] }}</small>@endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Collaborate with Us --}}
        @if($page['collab'])
            @php $collab = $page['collab']; @endphp
            <section class="eh-ap-collab" aria-labelledby="ehApCollabTitle">
                <div class="eh-ap-collab__label">
                    <span class="eh-ap-collab__icon" aria-hidden="true"><i class="fa-solid fa-handshake"></i></span>
                    <h2 id="ehApCollabTitle">{{ $collab['label'] }} @if($collab['label_accent'] !== '')<span>{{ $collab['label_accent'] }}</span>@endif</h2>
                </div>
                <div class="eh-ap-collab__body">
                    @if($collab['title'] !== '')<h3>{{ $collab['title'] }}</h3>@endif
                    @if($collab['intro'] !== '')<p>{{ $collab['intro'] }}</p>@endif
                    @if($collab['items'])
                        <ul class="eh-ap-checks">
                            @foreach($collab['items'] as $point)
                                <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>{{ $point }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="eh-ap-collab__art" aria-hidden="true">
                    <i class="fa-solid fa-laptop"></i>
                    <span><i class="fa-solid fa-arrow-up"></i></span>
                </div>
            </section>
        @endif

        {{-- Panels, e.g. the institutions' listing and partnership programme --}}
        @if($page['panels'])
            <div class="eh-ap-panels">
                @foreach($page['panels'] as $panel)
                    <section class="eh-ap-panel eh-ap-panel--{{ $panel['tone'] }}" aria-labelledby="ehApPanel{{ $loop->index }}">
                        <div class="eh-ap-panel__head">
                            <span class="eh-ap-panel__icon" aria-hidden="true"><i class="fa-solid {{ $panel['icon'] }}"></i></span>
                            <div>
                                <h2 id="ehApPanel{{ $loop->index }}">{{ $panel['title'] }}</h2>
                                @if($panel['intro'] !== '')<p>{{ $panel['intro'] }}</p>@endif
                            </div>
                        </div>
                        @if($panel['items'])
                            <ul class="eh-ap-checks">
                                @foreach($panel['items'] as $point)
                                    <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>{{ $point }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                        @if($panel['button'])
                            <a {!! $linkAttrs($panel['button']) !!} class="eh-ap-panel__btn">
                                @if($panel['button']['icon'] !== '')<i class="fa-solid {{ $panel['button']['icon'] }}" aria-hidden="true"></i>@endif
                                <span>{{ $panel['button']['label'] }}</span>
                                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        {{-- Sign up (or their dashboard), and log in or become a partner --}}
        @if($page['cta'])
            @php $primary = $page['cta']['primary']; $secondary = $page['cta']['secondary']; @endphp
            <div class="eh-ap-cta">
                @if($primary)
                    <a {!! $linkAttrs($primary) !!} class="eh-ap-cta__primary">
                        @if($primary['icon'] !== '')<i class="fa-solid {{ $primary['icon'] }} eh-ap-cta__icon" aria-hidden="true"></i>@endif
                        <span>{{ $primary['label'] }}</span>
                        <span class="eh-ap-cta__chev" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                    </a>
                @endif
                @if($primary && $secondary)
                    <span class="eh-ap-cta__divider" aria-hidden="true"></span>
                @endif
                @if($secondary)
                    <a {!! $linkAttrs($secondary) !!} class="eh-ap-cta__secondary">
                        @if($secondary['icon'] !== '')<i class="fa-solid {{ $secondary['icon'] }}" aria-hidden="true"></i>@endif
                        <span>{{ $secondary['label'] }}</span>
                        @isset($secondary['contact'])<i class="fa-solid fa-chevron-right eh-ap-cta__small-chev" aria-hidden="true"></i>@endisset
                    </a>
                @endif
            </div>
        @endif

        {{-- The video ("Coming soon" until it has a link) and contact --}}
        @if($video || $help)
            <div class="eh-ap-media{{ $video && $help ? '' : ' eh-ap-media--single' }}">
                @if($video)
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
                @endif

                @if($help)
                    <section class="eh-ap-help" aria-labelledby="ehApHelpTitle">
                        <span class="eh-ap-help__icon" aria-hidden="true"><i class="fa-solid fa-headset"></i></span>
                        <div class="eh-ap-help__copy">
                            <h2 id="ehApHelpTitle">{{ $help['title'] }}</h2>
                            @if($help['text'] !== '')<p>{{ $help['text'] }}</p>@endif
                            <a {!! $linkAttrs(['contact' => $help['subject']]) !!} class="eh-ap-help__btn">
                                <i class="fa-regular fa-envelope" aria-hidden="true"></i> {{ $help['button'] }} <i class="fa-solid fa-chevron-right eh-ap-cta__small-chev" aria-hidden="true"></i>
                            </a>
                        </div>
                    </section>
                @endif
            </div>
        @endif

        @if($page['quick'])
            <section class="eh-ap-quick" @if($page['quick_title'] !== '') aria-labelledby="ehApQuickTitle" @endif>
                @if($page['quick_title'] !== '')
                    <h2 class="eh-ap-heading" id="ehApQuickTitle">{{ $page['quick_title'] }}</h2>
                @endif
                <ul class="eh-ap-quick__list{{ $quickCount > 5 ? ' is-split' : '' }}" style="--eh-ap-cols: {{ $quickCount }}; --eh-ap-cols-s: {{ $quickSmall }}">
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
        @endif

        @if($page['faqs'])
            <section class="eh-ap-faqs" id="ehApFaqs" aria-labelledby="ehApFaqsTitle">
                <h2 class="eh-ap-heading" id="ehApFaqsTitle">{{ $page['faqs_title'] }}</h2>
                @foreach($page['faqs'] as $faq)
                    <details class="eh-ap-faq">
                        <summary>{{ $faq['q'] }} <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </section>
        @endif
    </div>

    {{-- Contact Us, Become a Partner, enquiries: phone and email (there is no contact page) --}}
    <dialog class="eh-ap-dialog" id="ehApContact" aria-labelledby="ehApContactTitle">
        <div class="eh-ap-dialog__box">
            <form method="dialog"><button type="submit" class="eh-ap-dialog__close" aria-label="Close"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button></form>
            <h2 id="ehApContactTitle">{{ $contact['title'] }}</h2>
            <p class="eh-ap-dialog__subject js-eh-ap-subject"></p>
            @if($contact['tel'] !== '')
                <a class="eh-ap-dialog__row" href="tel:{{ $contact['tel'] }}">
                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                    <span><strong>Call us</strong><small>{{ $contact['phone'] }}</small></span>
                </a>
            @endif
            @if($contactEmail !== '')
                <a class="eh-ap-dialog__row js-eh-ap-mail" href="mailto:{{ $contactEmail }}">
                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                    <span><strong>Email us</strong><small>{{ $contactEmail }}</small></span>
                </a>
            @endif
            @if($contact['hours'] !== '')
                <p class="eh-ap-dialog__hours"><i class="fa-solid fa-clock" aria-hidden="true"></i> {{ $contact['hours'] }}</p>
            @endif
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
        var mail = dialog.querySelector('.js-eh-ap-mail');
        if (mail) {
            mail.href = 'mailto:' + email + '?subject=' + encodeURIComponent(subject);
        }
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
