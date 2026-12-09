@extends('frontend.layouts.app')
@section('meta_title', $donation->title.' – '.($donation->isRequest() ? 'Wanted' : 'Free donation').' | Edu Exchange')
@section('meta_description', \Illuminate\Support\Str::limit(($donation->isRequest() ? 'Wanted: ' : 'Free: ').$donation->title.' ('.$donation->categoryLabel().') in '.$donation->locationLabel().'.', 160))
@if($donation->coverUrl())
    @section('meta_image', $donation->coverUrl())
@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // A member's donation (shown in Edu Exchange) or request (under Wanted Items): EduDonationController::show
    $isRequest = $donation->isRequest();
    $photos = $donation->photoUrls();
    $whatsAppText = 'Hello, I saw "'.$donation->title.'" on SoilnWater Edu Exchange. '.$donation->publicUrl();
    $chips = [
        [$donation->categoryLabel(), $donation->categoryIcon()],
        [($isRequest ? 'Acceptable: ' : '').$donation->conditionLabel(), 'fa-certificate'],
        ['Qty '.number_format((int) $donation->quantity), 'fa-layer-group'],
    ];
    $memberName = $donation->listerLine();
@endphp

<div class="ex-page ex-pdp-page">
    {{-- Breadcrumb band --}}
    <div class="ex-pdp-band">
        <div class="ex-container">
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                @if($isRequest)
                    <a href="{{ route('edu-exchange.wanted') }}">Wanted Items</a>
                @else
                    <a href="{{ route('edu-exchange.index', ['type' => 'donate']) }}#ex-listings">Free Donations</a>
                @endif
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>{{ \Illuminate\Support\Str::limit($donation->title, 60) }}</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        @if(session('status'))
            <div class="ex-pdp-alert" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('status') }}</div>
        @endif
        @unless($donation->isPubliclyVisible())
            {{-- Only the member and admins get here before it is approved --}}
            <div class="ex-pdp-alert ex-pdp-alert--warn" role="status">
                <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
                @if($donation->approval_status === \App\Models\EduDonation::APPROVAL_DECLINED)
                    Not published: declined by the SoilnWater team.{{ $donation->review_note ? ' Reason: '.$donation->review_note : '' }}
                @elseif($donation->approval_status === \App\Models\EduDonation::APPROVAL_PENDING)
                    Waiting for approval: visitors will see this page once the SoilnWater team approves it.
                @else
                    Closed: visitors no longer see this page.
                @endif
            </div>
        @endunless

        <div class="ex-pdp">
            {{-- Photos --}}
            <div class="ex-card ex-pdp__gallery{{ count($photos) > 1 ? ' has-thumbs' : '' }}">
                @if(count($photos) > 1)
                    <div class="ex-pdp__thumbs" role="list" aria-label="Photos">
                        @foreach($photos as $photo)
                            <button type="button" class="ex-pdp__thumb js-ex-gallery-thumb {{ $loop->first ? 'is-active' : '' }}" data-src="{{ $photo }}" aria-label="Show photo {{ $loop->iteration }}" role="listitem">
                                <img src="{{ $photo }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="ex-pdp__stage">
                    <span class="ex-pdp__ribbon {{ $isRequest ? 'is-sale' : 'is-donate' }}">
                        <i class="fa-solid {{ $isRequest ? 'fa-hand-holding-heart' : 'fa-heart' }}" aria-hidden="true"></i>
                        {{ $isRequest ? 'Wanted' : 'Free (Donation)' }}
                    </span>
                    @if($photos !== [])
                        <img src="{{ $photos[0] }}" alt="{{ $donation->title }}" class="js-ex-gallery-image">
                    @else
                        <span class="ex-pdp__placeholder" aria-hidden="true"><i class="fa-solid {{ $donation->categoryIcon() }}"></i></span>
                    @endif
                </div>
            </div>

            {{-- Title, contact, member --}}
            <div class="ex-card ex-pdp__info">
                <div class="ex-pdp__chips">
                    @foreach($chips as [$label, $icon])
                        <span class="ex-pdp__chip"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
                    @endforeach
                </div>
                <h1 class="ex-pdp__title">{{ $donation->title }}</h1>

                <div class="ex-pdp__price">
                    @if($isRequest)
                        <strong>Wanted</strong>
                        <span class="ex-pdp__price-note">Requested by a member: can you help?</span>
                    @else
                        <strong class="is-free">Free</strong>
                        <span class="ex-pdp__price-note">Donated by a member</span>
                    @endif
                </div>

                <div class="ex-pdp__highlights">
                    @if($donation->donationForLabel())
                        <div class="ex-pdp__fact">
                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                            <span><small>{{ $isRequest ? 'Requesting for' : 'Donation for' }}</small>{{ $donation->donationForLabel() }}</span>
                        </div>
                    @endif
                    @if($donation->handoverLabel())
                        <div class="ex-pdp__fact">
                            <i class="fa-solid {{ \App\Models\EduDonation::HANDOVER[$donation->handover][2] ?? 'fa-truck' }}" aria-hidden="true"></i>
                            <span><small>Handover</small>{{ $donation->handoverLabel() }}</span>
                        </div>
                    @endif
                </div>

                <div class="ex-pdp__actions">
                    @unless($isOwner)
                        <a href="#enquire" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-hand-pointer"></i>{{ $isRequest ? 'I can help' : "I'm interested" }}</a>
                    @else
                        <a href="{{ route('user.edu-donations.index') }}" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-list"></i>My donations &amp; requests</a>
                    @endunless
                    @if($phone && ! $isOwner)
                        <div class="ex-pdp__quick">
                            <a href="tel:+{{ $phone }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-phone"></i>Call</a>
                            <a href="https://wa.me/{{ $phone }}?text={{ rawurlencode($whatsAppText) }}" target="_blank" rel="noopener" class="ex-btn ex-btn--whatsapp"><i class="fa-brands fa-whatsapp"></i>WhatsApp</a>
                        </div>
                    @endif
                </div>

                <ul class="ex-pdp__trust">
                    <li><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>Reviewed by SoilnWater</li>
                    <li><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>For educational use only</li>
                    <li><i class="fa-solid fa-handshake" aria-hidden="true"></i>Arrange handover directly</li>
                </ul>

                <div class="ex-pdp__seller">
                    <span class="ex-pdp__logo"><i class="fa-solid fa-user" aria-hidden="true"></i></span>
                    <span class="ex-pdp__seller-text">
                        <small>{{ $isRequest ? 'Requested by' : 'Donated by' }}</small>
                        <strong>{{ \Illuminate\Support\Str::before($memberName, ',') ?: 'A member' }}</strong>
                        @if($donation->locationLabel() !== '')<span><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $donation->locationLabel() }}</span>@endif
                    </span>
                </div>
            </div>
        </div>

        <div class="ex-pdp ex-pdp--lower">
            <div class="ex-pdp__main">
                {{-- Details --}}
                <section class="ex-card ex-pdp__section">
                    <h2 class="ex-pdp__heading"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>{{ $isRequest ? 'Request details' : 'Item details' }}</h2>
                    <dl class="ex-pdp__specs">
                        @foreach($donation->detailRows() as $label => $value)
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endforeach
                        <div>
                            <dt>Listed on</dt>
                            <dd>{{ $donation->created_at?->format('d M Y') }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="ex-card ex-pdp__section">
                    <h2 class="ex-pdp__heading"><i class="fa-solid fa-align-left" aria-hidden="true"></i>Description</h2>
                    <p class="ex-pdp__description">{{ $donation->description }}</p>
                </section>
            </div>

            {{-- I'm interested / I can help --}}
            <aside class="ex-card ex-pdp__enquiry" id="enquire">
                <div class="ex-pdp__enquiry-head">
                    <span class="ex-pdp__enquiry-icon"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i></span>
                    <div>
                        <h2>{{ $isRequest ? 'I can help' : "I'm interested" }}</h2>
                        <p>Send your details and the member will contact you.</p>
                    </div>
                </div>
                @if($isOwner)
                    <p class="ex-pdp__enquiry-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>This is your listing. Messages from others are in <a href="{{ route('user.edu-donations.index') }}">My Donations &amp; Requests</a>.</p>
                @elseif(! $donation->isPubliclyVisible())
                    <p class="ex-pdp__enquiry-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Messages open once this listing is approved.</p>
                @else
                    @auth
                        @if($errors->any())
                            <div class="ex-pdp__errors">
                                @foreach($errors->all() as $error)<div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $error }}</div>@endforeach
                            </div>
                        @endif
                        <form method="POST" action="{{ route('edu-exchange.donations.enquiry', $donation) }}" class="ex-pdp__form">
                            @csrf
                            <div class="ex-pdp__field">
                                <label for="enqName">Your name <span class="ex-req">*</span></label>
                                <input type="text" class="form-control" id="enqName" name="name" value="{{ old('name', auth()->user()->full_name ?? auth()->user()->name) }}" required maxlength="120">
                            </div>
                            <div class="ex-pdp__field">
                                <label for="enqPhone">Phone <span class="ex-req">*</span></label>
                                <input type="tel" class="form-control" id="enqPhone" name="phone" value="{{ old('phone', auth()->user()->phone_number ?? '') }}" required maxlength="15" inputmode="tel" placeholder="10-digit mobile">
                            </div>
                            <div class="ex-pdp__field">
                                <label for="enqEmail">Email <small>(optional)</small></label>
                                <input type="email" class="form-control" id="enqEmail" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255">
                            </div>
                            <div class="ex-pdp__field">
                                <label for="enqMessage">Message <small>(optional)</small></label>
                                <textarea class="form-control" id="enqMessage" name="message" rows="3" maxlength="1000" placeholder="{{ $isRequest ? 'e.g. I have these books and can drop them off this weekend.' : 'e.g. My daughter is in Class 5. When can I collect it?' }}">{{ old('message') }}</textarea>
                            </div>
                            <button type="submit" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-paper-plane"></i>Send message</button>
                            <p class="ex-pdp__privacy"><i class="fa-solid fa-lock" aria-hidden="true"></i>Only this member sees your name and phone number.</p>
                        </form>
                    @else
                        <div class="ex-pdp__guest">
                            <p>Sign in to send your message. It takes less than a minute, and the member will call you back.</p>
                            <a href="{{ route('login') }}" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-right-to-bracket"></i>Sign in to send</a>
                            <a href="{{ route('register') }}" class="ex-btn ex-btn--outline-green ex-btn--block"><i class="fa-solid fa-user-plus"></i>Create a free account</a>
                        </div>
                    @endauth
                @endif
            </aside>
        </div>

        {{-- More donations / requests --}}
        @if($more->isNotEmpty())
            <section class="ex-section ex-pdp__more">
                <div class="ex-panel__head">
                    <h2 class="ex-pdp__heading mb-0"><i class="fa-solid {{ $isRequest ? 'fa-hand-holding-heart' : 'fa-heart' }}" aria-hidden="true"></i>{{ $isRequest ? 'More wanted items' : 'More free donations' }}</h2>
                    <a href="{{ $isRequest ? route('edu-exchange.wanted') : route('edu-exchange.index', ['type' => 'donate']).'#ex-listings' }}" class="ex-panel__more">View all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-listings ex-listings--four">
                    @foreach($more as $item)
                        <article class="ex-card ex-item">
                            <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                                <span class="ex-badge {{ $isRequest ? 'ex-badge--sale' : 'ex-badge--donate' }}">{{ $isRequest ? 'Wanted' : 'Donate' }}</span>
                                @if($item->coverUrl())
                                    <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                @else
                                    <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                @endif
                            </a>
                            <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                            <div class="ex-item__meta">{{ $item->categoryLabel() }}{{ $item->cardExtra() ? ' · '.$item->cardExtra() : '' }}</div>
                            <div class="ex-item__loc"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
  // Photo thumbnails: show the chosen one big
  document.querySelectorAll('.js-ex-gallery-thumb').forEach(function (thumb) {
    thumb.addEventListener('click', function () {
      var main = document.querySelector('.js-ex-gallery-image');
      if (!main) return;
      main.src = thumb.dataset.src;
      document.querySelectorAll('.js-ex-gallery-thumb').forEach(function (other) { other.classList.toggle('is-active', other === thumb); });
    });
  });
</script>
@endpush
