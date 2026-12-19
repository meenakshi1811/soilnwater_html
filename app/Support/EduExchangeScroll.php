<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Edu Exchange lists that load more cards as the visitor scrolls (Marketplace, Wanted Items,
 * Success Stories, Donation Campaigns): edu-exchange-scroll.js asks for the next page with
 * an AJAX request, and gets its cards as HTML, in the same shape as the other listing pages
 * (EducationHubController and the like): html, next_page_url, loaded_to, total.
 */
class EduExchangeScroll
{
    /** The request is the script asking for the next cards (not a visitor opening the page) */
    public static function wants(Request $request): bool
    {
        return $request->ajax() || $request->wantsJson();
    }

    /**
     * One page's cards: each item through the card partial, as $as.
     *
     * @param  array<string, mixed>  $with  what else the card needs (e.g. the visitor's saved items)
     */
    public static function response(LengthAwarePaginator $page, string $cardView, string $as, array $with = []): JsonResponse
    {
        $html = collect($page->items())
            ->map(fn ($item) => view($cardView, [$as => $item] + $with)->render())
            ->implode('');

        return response()->json([
            'html' => $html,
            'next_page_url' => $page->nextPageUrl(),
            'loaded_to' => $page->lastItem() ?? 0,
            'total' => $page->total(),
        ]);
    }
}
