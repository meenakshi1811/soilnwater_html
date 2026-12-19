{{-- A Wanted Items card (a member's request). Used by the page and by the cards that load as the
     visitor scrolls (EduExchangeScroll). Params: $item. --}}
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
    @if($item->isWantedToBuy())
        <div class="ex-item__price ex-item__price--wanted">{{ $item->budgetLabel() ?? 'Willing to pay' }}</div>
    @else
        <div class="ex-item__price ex-item__price--need">Free donation needed</div>
    @endif
    <div class="ex-item__loc" title="{{ $item->listerLine() }}"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
    <div class="ex-item__actions">
        <a href="{{ $item->publicUrl() }}" class="ex-btn ex-btn--green ex-btn--sm">View Details</a>
        <a href="{{ $item->publicUrl() }}#enquire" class="ex-btn ex-btn--outline-gray ex-btn--sm"><i class="fa-solid fa-hand-holding-heart"></i>I can help</a>
    </div>
</article>
