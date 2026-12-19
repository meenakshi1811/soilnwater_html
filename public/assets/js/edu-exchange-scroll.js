// Edu Exchange lists (Marketplace, Wanted Items, Success Stories, Donation Campaigns): more cards
// load as the visitor scrolls to the end, as on the other listing pages (education-listing.js).
// Markup: [data-ex-scroll] holding the cards ([data-ex-scroll-grid], with data-next-page-url),
// "Loading more…" ([data-ex-scroll-loading]) and the mark that starts it ([data-ex-scroll-sentinel]).
// The server answers the AJAX request with the next cards as HTML (App\Support\EduExchangeScroll).
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  document.querySelectorAll('[data-ex-scroll]').forEach(function (box) {
    var grid = box.querySelector('[data-ex-scroll-grid]');
    var loading = box.querySelector('[data-ex-scroll-loading]');
    var sentinel = box.querySelector('[data-ex-scroll-sentinel]');
    if (!grid || !sentinel) return;

    var nextPageUrl = grid.dataset.nextPageUrl || '';
    var busy = false;
    var failures = 0;
    var observer = null;

    function setLoading(on) {
      busy = on;
      box.classList.toggle('is-loading', on);
      if (loading) loading.classList.toggle('d-none', !on);
    }

    // Nothing more to load: the loading line and the mark go
    function finish() {
      if (observer) observer.disconnect();
      if (loading) loading.remove();
      sentinel.remove();
    }

    // The end of the list still on screen after a load (a tall screen): keep going
    function moreIfVisible() {
      if (nextPageUrl && sentinel.isConnected && sentinel.getBoundingClientRect().top < window.innerHeight + 400) loadMore();
    }

    function loadMore() {
      if (!nextPageUrl || busy) return;
      setLoading(true);
      fetch(nextPageUrl, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
      })
        .then(function (response) {
          if (!response.ok) throw new Error('Could not load more cards (' + response.status + ')');
          return response.json();
        })
        .then(function (payload) {
          failures = 0;
          grid.insertAdjacentHTML('beforeend', payload.html || '');
          nextPageUrl = payload.next_page_url || '';
        })
        .catch(function (error) {
          console.error(error);
          // (tried three times: stop, rather than asking again and again)
          if (++failures >= 3) nextPageUrl = '';
        })
        .finally(function () {
          setLoading(false);
          if (!nextPageUrl) finish();
          else moreIfVisible();
        });
    }

    if (!nextPageUrl) {
      finish();
      return;
    }

    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) loadMore();
        });
      }, { rootMargin: '400px 0px' });
      observer.observe(sentinel);
    } else {
      // (old browsers: on scroll)
      window.addEventListener('scroll', moreIfVisible, { passive: true });
      moreIfVisible();
    }
  });
});
