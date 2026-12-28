{{-- Plain links to a listing's pages, under a list that loads more cards as the visitor scrolls: search
     engines follow links, they don't scroll. Hidden when a filter replaces the cards (page-links.js).
     Params: $page (the paginator), $grid (selector of the element holding the cards). --}}
@if ($page->lastPage() > 1)
    <nav class="listing-page-links" aria-label="Pages" data-page-links="{{ $grid }}">
        <ul class="pagination pagination-sm flex-wrap justify-content-center mb-0">
            @foreach (\App\Support\ListingPage::numbers($page) as $number)
                @if ($number === null)
                    <li class="page-item disabled" aria-hidden="true"><span class="page-link">…</span></li>
                @elseif ($number === $page->currentPage())
                    <li class="page-item active" aria-current="page"><span class="page-link">{{ $number }}</span></li>
                @else
                    <li class="page-item"><a class="page-link" href="{{ \App\Support\ListingPage::url($page, $number) }}" aria-label="Page {{ $number }}">{{ $number }}</a></li>
                @endif
            @endforeach
        </ul>
    </nav>
    @once
        @push('scripts')
            <script src="{{ \App\Support\AssetVersion::url('assets/js/page-links.js') }}"></script>
        @endpush
    @endonce
@endif
