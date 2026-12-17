@extends('frontend.layouts.app')
@section('meta_title', $donation->title.' – '.$donation->modeLabel().' | Edu Exchange')
@section('meta_description', \Illuminate\Support\Str::limit($donation->cardPrice()[0].': '.$donation->title.' ('.$donation->categoryLabel().') in '.$donation->locationLabel().'.', 160))
@if($donation->coverUrl())
    @section('meta_image', $donation->coverUrl())
@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    // A member's listing: for sale, donation, exchange (shown in Edu Exchange) or a request (under
    // Wanted Items): EduDonationController::show
    $mode = $donation->mode;
    $isRequest = $donation->isRequest();
    $ribbon = match ($mode) {
        'sale' => ['is-sale', 'fa-tag', 'For Sale – '.$donation->usageLabel()],
        'exchange' => ['is-exchange', 'fa-right-left', 'Exchange'],
        // (a request: asking for a donation, or a Wanted listing looking to buy)
        'request' => $donation->isWantedToBuy() ? ['is-wanted', 'fa-magnifying-glass', \App\Models\EduDonation::REQUEST_KINDS['buy']] : ['is-donate', 'fa-hand-holding-heart', \App\Models\EduDonation::REQUEST_KINDS['donation']],
        default => ['is-donate', 'fa-heart', 'Free (Donation)'],
    };
    $crumb = match ($mode) {
        'sale' => ['For Sale', route('edu-exchange.index', ['type' => 'sell']).'#ex-listings'],
        'exchange' => ['Exchange', route('edu-exchange.index', ['type' => 'exchange']).'#ex-listings'],
        'request' => ['Wanted Items', route('edu-exchange.wanted')],
        default => ['Free Donations', route('edu-exchange.index', ['type' => 'donate']).'#ex-listings'],
    };
    $listedBy = match ($mode) {
        'sale' => 'Sold by',
        'exchange' => 'Listed by',
        'request' => 'Requested by',
        default => 'Donated by',
    };
    $moreTitle = match ($mode) {
        'sale' => 'More items for sale',
        'exchange' => 'More items to exchange',
        'request' => 'More wanted items',
        default => 'More free donations',
    };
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
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => $crumb[1]])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <a href="{{ $crumb[1] }}">{{ $crumb[0] }}</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>{{ \Illuminate\Support\Str::limit($donation->title, 60) }}</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        @if(session('status'))
            <div class="ex-pdp-alert" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('status') }}</div>
        @endif
        @if($donation->isCompletedStory() && ! $donation->isPubliclyVisible())
            {{-- A finished donation / request: kept as a success story --}}
            <div class="ex-pdp-alert" role="status">
                <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                Success story: this {{ $donation->kindNoun() }} is complete ({{ strtolower($donation->statusLabel()) }}{{ $donation->completed_at ? ' on '.$donation->completed_at->format('d M Y') : '' }}). Thank you for supporting education!
            </div>
        @elseif(! $donation->isPubliclyVisible())
            {{-- Only the member and admins get here before it is approved --}}
            <div class="ex-pdp-alert ex-pdp-alert--warn" role="status">
                <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
                @if($donation->approval_status === \App\Models\EduDonation::APPROVAL_DECLINED)
                    Not published: declined by the SoilnWater team.{{ $donation->review_note ? ' Reason: '.$donation->review_note : '' }}
                @elseif($donation->approval_status === \App\Models\EduDonation::APPROVAL_PENDING)
                    Waiting for approval: visitors will see this page once the SoilnWater team approves it.
                @elseif($donation->isExpired())
                    Expired: shown for {{ \App\Models\EduDonation::SHOWN_FOR_DAYS }} days. Renew it from My Listings to show it again.
                @else
                    {{ $donation->statusLabel() }}: visitors no longer see this page.
                @endif
            </div>
        @endif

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
                    <span class="ex-pdp__ribbon {{ $ribbon[0] }}">
                        <i class="fa-solid {{ $ribbon[1] }}" aria-hidden="true"></i>
                        {{ $ribbon[2] }}
                    </span>
                    @if($donation->status === 'reserved')
                        <span class="ex-pdp__soldout">Reserved</span>
                    @endif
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
                @if($donation->campaign && $donation->campaign->is_active)
                    <a href="{{ $donation->campaign->publicUrl() }}" class="ex-campaign-chip mb-2"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i>Part of the campaign: {{ $donation->campaign->title }}</a>
                @endif

                <div class="ex-pdp__price">
                    @if($isRequest && $donation->isWantedToBuy())
                        <strong class="is-wanted">Looking to buy</strong>
                        <span class="ex-pdp__price-note">{{ $donation->budgetLabel() ?? 'Willing to pay' }}{{ $donation->accept_donation ? ' · Donated items also welcome' : '' }} · Have one? Send your offer.</span>
                    @elseif($isRequest)
                        <strong class="is-free">Needs a donation</strong>
                        <span class="ex-pdp__price-note">Asking for a free donation for education: can you help?</span>
                    @elseif($donation->isSale())
                        <strong>{{ $donation->priceLabel() ?? 'Ask for price' }}</strong>
                        @if($donation->mrpLabel())
                            <span class="ex-pdp__mrp">Original <s>{{ $donation->mrpLabel() }}</s></span>
                        @endif
                        @if($donation->negotiable)
                            <span class="ex-pdp__off">Negotiable</span>
                        @endif
                        @if($donation->deliveryChargeLabel())
                            {{-- (Shipping / Both: the buyer's delivery charge is added for delivery; pickup stays free) --}}
                            <span class="ex-pdp__delivery">
                                <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                                @if($donation->totalWithDeliveryLabel())
                                    + {{ \App\Models\InstituteMaterial::formatRupees($donation->delivery_charge) }} delivery · <span class="ex-pdp__delivery-total">{{ $donation->totalWithDeliveryLabel() }} with delivery</span>{{ $donation->handover === 'both' ? ' (pickup: no delivery charge)' : '' }}
                                @else
                                    <span class="ex-pdp__delivery-total">Free delivery</span>
                                @endif
                            </span>
                        @endif
                    @elseif($donation->isExchange())
                        <strong>Exchange</strong>
                        <span class="ex-pdp__price-note">{{ $donation->exchange_for ? 'Wants: '.$donation->exchange_for : 'Open to offers' }}</span>
                    @else
                        <strong class="is-free">Free</strong>
                        @if($donation->deliveryChargeLabel())
                            {{-- (Courier / Shipping: who pays the courier) --}}
                            <span class="ex-pdp__delivery"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> {{ $donation->deliveryChargeLabel() }}</span>
                        @endif
                        <span class="ex-pdp__price-note">Donated by a member</span>
                    @endif
                </div>

                <div class="ex-pdp__highlights">
                    @if($donation->donationForLabel() && in_array($mode, ['donate', 'request'], true))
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
                        <a href="{{ route('user.edu-donations.index') }}" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-list"></i>My listings</a>
                    @endunless
                    {{-- Platform Chat (the lister turned it on): a private chat in SoilnWater Chat, deleted after 30 days --}}
                    @if($donation->canChat() && ! $isOwner)
                        <button type="button" class="ex-btn ex-btn--outline-green ex-btn--block js-ex-platform-chat-start" data-url="{{ route('edu-exchange.listings.chat', $donation) }}" data-signed-in="{{ auth()->check() ? '1' : '0' }}" data-signin-text="Please sign in first to chat with this member on SoilnWater.">
                            <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>Chat on SoilnWater
                        </button>
                        <p class="ex-chat-disclaimer ex-chat-disclaimer--compact"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>{{ \App\Models\EduDonation::PLATFORM_CHAT_DISCLAIMER }}</p>
                    @endif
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
                    {{-- (a sale: the buyer pays the seller directly; SoilnWater takes no part in the payment) --}}
                    <li><i class="fa-solid fa-handshake" aria-hidden="true"></i>{{ $donation->isSale() ? 'Pay & collect directly' : 'Arrange handover directly' }}</li>
                </ul>

                @include('frontend.edu-exchange.partials.listing-tools', ['listing' => $donation, 'part' => 'row'])

                <div class="ex-pdp__seller">
                    <span class="ex-pdp__logo"><i class="fa-solid fa-user" aria-hidden="true"></i></span>
                    <span class="ex-pdp__seller-text">
                        <small>{{ $listedBy }}</small>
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
                    </dl>
                </section>

                <section class="ex-card ex-pdp__section">
                    <h2 class="ex-pdp__heading"><i class="fa-solid fa-align-left" aria-hidden="true"></i>Description</h2>
                    <div class="ex-pdp__description ex-richtext">{{ \App\Support\EduRichText::render($donation->description) }}</div>
                </section>

                {{-- A request: why it is needed (from the Request form) --}}
                @if($isRequest && filled($donation->request_reason))
                    <section class="ex-card ex-pdp__section">
                        <h2 class="ex-pdp__heading"><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>Why it is needed</h2>
                        <p class="ex-pdp__description mb-0">{{ $donation->request_reason }}</p>
                    </section>
                @endif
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
                    <p class="ex-pdp__enquiry-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>This is your listing. Messages from others are in <a href="{{ route('user.edu-donations.index') }}">My Listings</a>.</p>
                @elseif(! $donation->isPubliclyVisible())
                    <p class="ex-pdp__enquiry-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>{{ $donation->isCompletedStory() || $donation->status !== 'open' || $donation->isExpired() ? 'This listing is no longer taking messages.' : 'Messages open once this listing is approved.' }}</p>
                @else
                    @auth
                        @if($errors->any())
                            <div class="ex-pdp__errors">
                                @foreach($errors->all() as $error)<div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $error }}</div>@endforeach
                            </div>
                        @endif
                        <form method="POST" action="{{ route('edu-exchange.listings.enquiry', $donation) }}" class="ex-pdp__form">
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
                                <textarea class="form-control" id="enqMessage" name="message" rows="3" maxlength="1000" placeholder="{{ match ($mode) { 'request' => 'e.g. I have these books and can drop them off this weekend.', 'exchange' => 'e.g. I have a Class 9 maths book to swap. Interested?', 'sale' => 'e.g. Is the price negotiable? When can I collect it?', default => 'e.g. My daughter is in Class 5. When can I collect it?' } }}">{{ old('message') }}</textarea>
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
                    <h2 class="ex-pdp__heading mb-0"><i class="fa-solid {{ $ribbon[1] }}" aria-hidden="true"></i>{{ $moreTitle }}</h2>
                    <a href="{{ $crumb[1] }}" class="ex-panel__more">View all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-listings ex-listings--four">
                    @foreach($more as $item)
                        <article class="ex-card ex-item">
                            <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                                <span class="ex-badge {{ $item->badge()[1] }}">{{ $item->badge()[0] }}</span>
                                @if($item->coverUrl())
                                    <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                @else
                                    <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                @endif
                            </a>
                            <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                            <div class="ex-item__meta">{{ $item->categoryLabel() }}{{ $item->cardExtra() ? ' · '.$item->cardExtra() : '' }}</div>
                            <div class="ex-item__price {{ $item->cardPrice()[1] }}">{{ $item->cardPrice()[0] }}</div>
                            <div class="ex-item__loc"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

@include('frontend.edu-exchange.partials.listing-tools', ['listing' => $donation, 'part' => 'modals'])
@endsection

@push('scripts')
<script src="{{ asset('assets/js/edu-exchange.js') }}?v={{ @filemtime(public_path('assets/js/edu-exchange.js')) }}" defer></script>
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
