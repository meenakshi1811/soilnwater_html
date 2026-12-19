{{-- A Success Stories card (a donation given away, or a request fulfilled). Used by the page and by
     the cards that load as the visitor scrolls (EduExchangeScroll). Params: $item. --}}
<article class="ex-card ex-item">
    <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
        <span class="ex-badge {{ $item->isRequest() ? 'ex-badge--sale' : 'ex-badge--donate' }}">{{ $item->statusLabel() }}</span>
        @if($item->coverUrl())
            <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
        @else
            <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
        @endif
    </a>
    <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
    <div class="ex-item__meta">{{ $item->categoryLabel() }} · Qty {{ number_format((int) $item->quantity) }}</div>
    <div class="ex-item__loc" title="{{ $item->listerLine() }}"><i class="fa-solid fa-user"></i>{{ $item->listerLine() }}</div>
    @php $doneOn = $item->completed_at ?? $item->updated_at; @endphp
    @if($doneOn)
        <div class="ex-item__loc"><i class="fa-regular fa-calendar-check"></i>{{ $doneOn->format('d M Y') }}</div>
    @endif
    <div class="ex-item__actions">
        <a href="{{ $item->publicUrl() }}" class="ex-btn ex-btn--outline-green ex-btn--sm">Read Story <i class="fa-solid fa-arrow-right"></i></a>
    </div>
</article>
