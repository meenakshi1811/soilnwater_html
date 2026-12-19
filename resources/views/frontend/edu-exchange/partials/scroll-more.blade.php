{{-- Under a list that loads more cards as the visitor scrolls (edu-exchange-scroll.js): "Loading
     more…" while the next cards load, and the mark that starts it. The page links stay for visitors
     without JavaScript. Params: $page (the paginator), $noun ("items"), $fragment (optional, for the links). --}}
@if ($page->hasMorePages())
    <p class="ex-scroll-loading d-none" role="status" data-ex-scroll-loading>
        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Loading more {{ $noun ?? 'items' }}…
    </p>
    <div class="ex-scroll-sentinel" aria-hidden="true" data-ex-scroll-sentinel></div>
@endif
@if ($page->hasPages())
    <noscript>
        <div class="ex-pagination">{{ isset($fragment) ? $page->fragment($fragment)->links() : $page->links() }}</div>
    </noscript>
@endif
