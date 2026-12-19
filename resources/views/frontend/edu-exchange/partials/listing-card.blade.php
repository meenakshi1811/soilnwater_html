{{-- A Marketplace card (a school's or seller's item, or a member's listing). Used by the page and by
     the cards that load as the visitor scrolls (EduExchangeScroll). Params: $item, $savedKeys. --}}
@php
    [$badgeText, $badgeClass] = $item->badge();
    [$priceText, $priceClass] = $item->cardPrice();
    $saveKey = \App\Models\EduFavourite::kindOf($item).':'.$item->getKey();
    $isSaved = isset($savedKeys[$saveKey]);
    // Platform Chat with the lister (not on one's own items)
    $chatUrl = $item->chatUrl();
    if ($chatUrl && auth()->check() && $item->chatLister()?->id === auth()->id()) {
        $chatUrl = null;
    }
@endphp
<article class="ex-card ex-item">
    <button type="button" class="ex-item__fav{{ $isSaved ? ' is-on' : '' }}" data-ex-save="{{ $saveKey }}" data-ex-url="{{ route('edu-exchange.saved.toggle') }}" data-ex-signed-in="{{ auth()->check() ? '1' : '0' }}" aria-pressed="{{ $isSaved ? 'true' : 'false' }}" aria-label="Save {{ $item->title }}" title="Save">
        <i class="{{ $isSaved ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i>
    </button>
    @if ($chatUrl)
        {{-- Chat with the lister: a private chat in SoilnWater Chat (edu-exchange.js), under the Save icon --}}
        <button type="button" class="ex-item__fav ex-item__chat js-ex-platform-chat-start" data-url="{{ $chatUrl }}" data-signed-in="{{ auth()->check() ? '1' : '0' }}" data-signin-text="Please sign in first to chat with the {{ $item instanceof \App\Models\EduDonation ? 'member' : 'seller' }} on SoilnWater." title="Chat with the {{ $item instanceof \App\Models\EduDonation ? 'member' : 'seller' }}" aria-label="Chat about {{ $item->title }}">
            <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
        </button>
    @endif
    <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
        <span class="ex-badge {{ $badgeClass }}">{{ $badgeText }}</span>
        @if ($item->coverUrl())
            <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
        @else
            <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
        @endif
        @unless ($item->isAvailable())
            <span class="ex-item__stock">Out of stock</span>
        @endunless
    </a>
    <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
    <div class="ex-item__meta">{{ $item->categoryLabel() }} &nbsp;|&nbsp; {{ $item->conditionLabel() }}{{ $item->cardExtra() ? ' · '.$item->cardExtra() : '' }}</div>
    <div class="ex-item__price {{ $priceClass }}">{{ $priceText }} @if ($priceClass === '' && $item->mrpLabel())<s class="ex-item__mrp">{{ $item->mrpLabel() }}</s>@endif</div>
    {{-- (a school's or seller's listing, or a member's own) --}}
    <div class="ex-item__loc" title="{{ $item->listerLine() }}"><i class="fa-solid {{ $item->listerIcon() }}"></i>{{ $item->listerLine() }}</div>
    <div class="ex-item__actions">
        <a href="{{ $item->publicUrl() }}" class="ex-btn ex-btn--green ex-btn--sm">View Details</a>
        <a href="{{ $item->publicUrl() }}#enquire" class="ex-btn ex-btn--outline-gray ex-btn--sm"><i class="fa-solid fa-envelope"></i>Enquire</a>
    </div>
</article>
