// The page links under a listing (partials/page-links) are for the list the page opened with: when a
// filter replaces its cards, they are hidden. Cards added while scrolling leave them as they are.
(function () {
    'use strict';

    document.querySelectorAll('[data-page-links]').forEach(function (nav) {
        var grid = document.querySelector(nav.getAttribute('data-page-links'));
        if (!grid || !('MutationObserver' in window)) {
            return;
        }

        new MutationObserver(function (changes, observer) {
            if (changes.some(function (change) { return change.removedNodes.length > 0; })) {
                nav.hidden = true;
                observer.disconnect();
            }
        }).observe(grid, { childList: true });
    });
})();
