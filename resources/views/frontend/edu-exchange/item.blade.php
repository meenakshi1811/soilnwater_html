@extends('frontend.layouts.app')
@section('meta_title', $material->title.' – '.$institute->displayName().' | Edu Exchange')
@section('meta_description', \Illuminate\Support\Str::limit(($material->isDonation() ? 'Free: ' : ($material->priceLabel() ? $material->priceLabel().': ' : '')).$material->title.($material->summaryLine() !== '' ? ' ('.$material->summaryLine().')' : '').' from '.$institute->displayName().'.', 160))
@if($material->coverUrl())
    @section('meta_image', $material->coverUrl())
@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    $photos = $material->photoUrls();
    $setBooks = $material->setBooks();
    $highlights = $material->highlights();
    $sellerCity = collect([$institute->city, $institute->state])->filter()->implode(', ');
    $sellerKind = strtolower($institute->roleLabel());
    $whatsAppText = 'Hello, I saw "'.$material->title.'" on SoilnWater Edu Exchange and I am interested. '.$material->publicUrl();
    $isSet = $material->isSet();
    $chips = array_values(array_filter([
        [$material->categoryLabel(), $material->categoryIcon()],
        [$material->conditionLabel(), 'fa-certificate'],
        $material->school_name ? [$material->school_name, 'fa-school'] : null,
        $material->class_label ? [$material->class_label, 'fa-graduation-cap'] : null,
        $material->board ? [$material->board, 'fa-building-columns'] : null,
    ]));
@endphp

<div class="ex-page ex-pdp-page">
    {{-- Breadcrumb band --}}
    <div class="ex-pdp-band">
        <div class="ex-container ex-backrow">
            @include('frontend.edu-exchange.partials.back-link', ['fallback' => route('edu-exchange.index')])
            <nav class="ex-breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('edu-exchange.index') }}"><i class="fa-solid fa-store" aria-hidden="true"></i> Edu Exchange</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <a href="{{ route('edu-exchange.index', ['category' => $material->category === 'book_set' ? 'book_set' : $material->mainCategory()]) }}#ex-listings">{{ $material->categoryLabel() }}</a>
                <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                <span>{{ \Illuminate\Support\Str::limit($material->title, 60) }}</span>
            </nav>
        </div>
    </div>

    <div class="ex-container">
        @if(session('status'))
            <div class="ex-pdp-alert" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>{{ session('status') }}</div>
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
                    <span class="ex-pdp__ribbon {{ $material->isDonation() ? 'is-donate' : 'is-sale' }}">
                        <i class="fa-solid {{ $material->isDonation() ? 'fa-heart' : 'fa-tag' }}" aria-hidden="true"></i>
                        {{ $material->isDonation() ? 'Free (Donation)' : 'For Sale' }}
                    </span>
                    @unless($material->isAvailable())
                        <span class="ex-pdp__soldout">Out of stock</span>
                    @endunless
                    @if($photos !== [])
                        <img src="{{ $photos[0] }}" alt="{{ $material->title }}" class="js-ex-gallery-image">
                    @else
                        <span class="ex-pdp__placeholder" aria-hidden="true"><i class="fa-solid {{ $material->categoryIcon() }}"></i></span>
                    @endif
                </div>
            </div>

            {{-- Title, price, contact, seller --}}
            <div class="ex-card ex-pdp__info">
                <div class="ex-pdp__chips">
                    @foreach($chips as [$label, $icon])
                        <span class="ex-pdp__chip"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i>{{ $label }}</span>
                    @endforeach
                </div>
                <h1 class="ex-pdp__title">{{ $material->title }}</h1>

                <div class="ex-pdp__price">
                    @if($material->isDonation())
                        <strong class="is-free">Free</strong>
                        <span class="ex-pdp__price-note">Donated by the {{ $sellerKind }}</span>
                    @else
                        <strong>{{ $material->priceLabel() ?? 'Ask for price' }}</strong>
                        @if($material->mrpLabel())
                            <span class="ex-pdp__mrp">MRP <s>{{ $material->mrpLabel() }}</s></span>
                        @endif
                        @if($material->discountPercent())
                            <span class="ex-pdp__off">{{ $material->discountPercent() }}% off</span>
                        @endif
                    @endif
                </div>

                <span class="ex-pdp__stock {{ $material->isAvailable() ? 'is-in' : 'is-out' }}">
                    <i class="fa-solid {{ $material->isAvailable() ? 'fa-circle-check' : 'fa-circle-xmark' }}" aria-hidden="true"></i>
                    {{ $material->isAvailable() ? ($material->quantity !== null ? 'In stock · '.number_format($material->quantity).' available' : 'In stock') : 'Out of stock' }}
                </span>

                @if($highlights !== [])
                    <div class="ex-pdp__highlights">
                        @foreach($highlights as $label => [$value, $icon])
                            <div class="ex-pdp__fact">
                                <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                <span><small>{{ $label }}</small>{{ $value }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="ex-pdp__actions">
                    @if($isSet && ! $material->isDonation())
                        {{-- A set: parents buy it whole (the enquiry says so, with how many sets) --}}
                        <a href="#enquire" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-cart-shopping"></i>Buy full set{{ $material->priceLabel() ? ' · '.$material->priceLabel() : '' }}</a>
                    @else
                        <a href="#enquire" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-hand-pointer"></i>I'm interested</a>
                    @endif
                    {{-- Platform Chat with the school or book seller: a private chat in SoilnWater Chat, deleted after 30 days --}}
                    @if($material->chatUrl() && ! (auth()->check() && $material->chatLister()?->id === auth()->id()))
                        <button type="button" class="ex-btn ex-btn--outline-green ex-btn--block js-ex-platform-chat-start" data-url="{{ $material->chatUrl() }}" data-signed-in="{{ auth()->check() ? '1' : '0' }}" data-signin-text="Please sign in first to chat with this {{ strtolower($sellerKind) }} on SoilnWater.">
                            <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>Chat on SoilnWater
                        </button>
                        <p class="ex-chat-disclaimer ex-chat-disclaimer--compact"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>{{ \App\Models\EduDonation::PLATFORM_CHAT_DISCLAIMER }}</p>
                    @endif
                    @if($phone || $whatsapp)
                        <div class="ex-pdp__quick">
                            @if($phone)
                                <a href="tel:+{{ $phone }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-phone"></i>Call</a>
                            @endif
                            @if($whatsapp)
                                <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode($whatsAppText) }}" target="_blank" rel="noopener" class="ex-btn ex-btn--whatsapp"><i class="fa-brands fa-whatsapp"></i>WhatsApp</a>
                            @endif
                        </div>
                    @endif
                </div>

                <ul class="ex-pdp__trust">
                    <li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i>Verified {{ $sellerKind }}</li>
                    <li><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>Reviewed by SoilnWater</li>
                    <li><i class="fa-solid fa-handshake" aria-hidden="true"></i>Pay &amp; collect directly</li>
                </ul>

                @include('frontend.edu-exchange.partials.listing-tools', ['listing' => $material, 'part' => 'row'])

                <a href="{{ $institute->publicUrl() }}" class="ex-pdp__seller">
                    <span class="ex-pdp__logo">
                        @if($institute->logoUrl())
                            <img src="{{ $institute->logoUrl() }}" alt="">
                        @else
                            <i class="fa-solid {{ $institute->isBookSellerProfile() ? 'fa-store' : 'fa-school' }}" aria-hidden="true"></i>
                        @endif
                    </span>
                    <span class="ex-pdp__seller-text">
                        <small>Listed by</small>
                        <strong>{{ $institute->displayName() }}</strong>
                        @if($sellerCity !== '')<span><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $sellerCity }}</span>@endif
                    </span>
                    <span class="ex-pdp__seller-go">{{ $institute->isBookSellerProfile() ? 'All items' : 'View profile' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                </a>
            </div>
        </div>

        <div class="ex-pdp ex-pdp--lower">
            <div class="ex-pdp__main">
                {{-- Details --}}
                <section class="ex-card ex-pdp__section">
                    <h2 class="ex-pdp__heading"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Item details</h2>
                    <dl class="ex-pdp__specs">
                        @foreach($material->detailRows() as $label => $value)
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                @if($setBooks !== [])
                    <section class="ex-card ex-pdp__section">
                        <h2 class="ex-pdp__heading"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>What's included in this set <span class="ex-pdp__count">{{ count($setBooks) }}</span></h2>
                        @if($material->setSummary() || $material->school_name || $material->class_label)
                            <p class="ex-set-intro">
                                {{ collect([$material->school_name, $material->class_label])->filter()->implode(' · ') }}{{ ($material->school_name || $material->class_label) && $material->setSummary() ? ': ' : '' }}{{ $material->setSummary() }}{{ ! $material->isDonation() && $material->priceLabel() ? ', all for '.$material->priceLabel() : '' }}
                            </p>
                        @endif
                        <div class="ex-pdp__books">
                            @foreach($setBooks as $book)
                                <div class="ex-pdp__book">
                                    <span class="ex-pdp__book-no">{{ $loop->iteration }}</span>
                                    <span class="ex-pdp__book-text">
                                        <strong>{{ $book['name'] }}</strong>
                                        @php
                                            $kind = \App\Models\InstituteMaterial::SET_ITEM_KINDS[$book['kind']] ?? \App\Models\InstituteMaterial::SET_ITEM_KINDS['book'];
                                            $bookMeta = collect([$kind[0], $book['author'] ?? null, $book['publisher'] ?? null, $book['edition'] ?? null])->filter()->implode(' · ');
                                        @endphp
                                        <small><i class="fa-solid {{ $kind[1] }}" aria-hidden="true"></i> {{ $bookMeta }}</small>
                                    </span>
                                    <span class="ex-set-qty" title="Quantity">× {{ $book['quantity'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($material->description)
                    <section class="ex-card ex-pdp__section">
                        <h2 class="ex-pdp__heading"><i class="fa-solid fa-align-left" aria-hidden="true"></i>Description</h2>
                        <p class="ex-pdp__description">{{ $material->description }}</p>
                    </section>
                @endif
            </div>

            {{-- I'm interested --}}
            <aside class="ex-card ex-pdp__enquiry" id="enquire">
                <div class="ex-pdp__enquiry-head">
                    <span class="ex-pdp__enquiry-icon"><i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i></span>
                    <div>
                        <h2>{{ $isSet && ! $material->isDonation() ? 'Buy full set' : "I'm interested" }}</h2>
                        <p>Send your details and the {{ $sellerKind }} will contact you{{ $isSet && ! $material->isDonation() ? ' to confirm your order, payment and pickup / delivery' : '' }}.</p>
                    </div>
                </div>
                @if(! $material->isAvailable())
                    <p class="ex-pdp__enquiry-note"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Out of stock right now: you can still ask when it will be available.</p>
                @endif
                @auth
                    @if($errors->any())
                        <div class="ex-pdp__errors">
                            @foreach($errors->all() as $error)<div><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $error }}</div>@endforeach
                        </div>
                    @endif
                    <form method="POST" action="{{ route('edu-exchange.items.enquiry', $material) }}" class="ex-pdp__form">
                        @csrf
                        <div class="ex-pdp__field">
                            <label for="enqName">Your name <span class="ex-req">*</span></label>
                            <input type="text" class="form-control" id="enqName" name="name" value="{{ old('name', auth()->user()->full_name ?? auth()->user()->name) }}" required maxlength="255">
                        </div>
                        <div class="ex-pdp__field-row">
                            <div class="ex-pdp__field">
                                <label for="enqPhone">Phone <span class="ex-req">*</span></label>
                                <input type="tel" class="form-control" id="enqPhone" name="phone" value="{{ old('phone', auth()->user()->phone_number ?? '') }}" required maxlength="20" inputmode="tel" placeholder="10-digit mobile">
                            </div>
                            <div class="ex-pdp__field ex-pdp__field--qty">
                                <label for="enqQty">{{ $isSet ? 'Number of sets' : 'Quantity' }}</label>
                                <input type="number" class="form-control" id="enqQty" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="10000">
                            </div>
                        </div>
                        <div class="ex-pdp__field">
                            <label for="enqEmail">Email <small>(optional)</small></label>
                            <input type="email" class="form-control" id="enqEmail" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255">
                        </div>
                        <div class="ex-pdp__field">
                            <label for="enqMessage">Message <small>(optional)</small></label>
                            <textarea class="form-control" id="enqMessage" name="message" rows="3" maxlength="2000" placeholder="e.g. Is it available for Class 5? When can I collect it?">{{ old('message') }}</textarea>
                        </div>
                        @if($isSet && ! $material->isDonation())
                            <input type="hidden" name="intent" value="buy_set">
                            <button type="submit" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-cart-shopping"></i>Send order request</button>
                        @else
                            <button type="submit" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-paper-plane"></i>Send enquiry</button>
                        @endif
                        <p class="ex-pdp__privacy"><i class="fa-solid fa-lock" aria-hidden="true"></i>Only {{ $institute->displayName() }} sees your name and phone number.</p>
                    </form>
                @else
                    <div class="ex-pdp__guest">
                        <p>Sign in to send your enquiry. It takes less than a minute, and the {{ $sellerKind }} will call you back.</p>
                        <a href="{{ route('login') }}" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-right-to-bracket"></i>Sign in to enquire</a>
                        <a href="{{ route('register') }}" class="ex-btn ex-btn--outline-green ex-btn--block"><i class="fa-solid fa-user-plus"></i>Create a free account</a>
                    </div>
                @endauth
            </aside>
        </div>

        {{-- More from this school --}}
        @if($more->isNotEmpty())
            <section class="ex-section ex-pdp__more">
                <div class="ex-panel__head">
                    <h2 class="ex-pdp__heading mb-0"><i class="fa-solid {{ $institute->isBookSellerProfile() ? 'fa-store' : 'fa-school' }}" aria-hidden="true"></i>More from {{ $institute->displayName() }}</h2>
                    <a href="{{ $institute->publicSectionUrl('books-uniforms') }}" class="ex-panel__more">View all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-listings ex-listings--four">
                    @foreach($more as $item)
                        <article class="ex-card ex-item">
                            <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                                <span class="ex-badge {{ $item->isDonation() ? 'ex-badge--donate' : 'ex-badge--sale' }}">{{ $item->isDonation() ? 'Donate' : 'For Sale' }}</span>
                                @if($item->coverUrl())
                                    <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                @else
                                    <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                @endif
                            </a>
                            <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                            <div class="ex-item__meta">{{ $item->categoryLabel() }}{{ $item->class_label ? ' · '.$item->class_label : '' }}</div>
                            <div class="ex-item__price {{ $item->isDonation() ? 'ex-item__price--donate' : '' }}">{{ $item->isDonation() ? 'Free (Donation)' : ($item->priceLabel() ?? 'Ask for price') }}</div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

@include('frontend.edu-exchange.partials.listing-tools', ['listing' => $material, 'part' => 'modals'])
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
