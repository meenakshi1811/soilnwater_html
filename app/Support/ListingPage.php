<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/**
 * The search-engine address of a listing's pages: page 2 of /vendors/listings is its own page, so its
 * canonical is /vendors/listings?page=2. Every other variation (page=1, filters, sorting, utm_...)
 * keeps the canonical of the page it belongs to.
 */
final class ListingPage
{
    /** Added to links by ads and newsletters: they don't change what the page shows */
    private const TRACKING = '/^(?:utm_\w+|gclid|gbraid|wbraid|fbclid|msclkid|_ga|_gl|mc_cid|mc_eid)$/i';

    /**
     * What the page's <head> says about this address. $viewData is what the view was given (its
     * paginator, if any, is found in it), $canonical the page's own address.
     *
     * @return array{canonical: string, suffix: string, missing: bool} suffix is added to the title;
     *                                                                 missing: a page after the last one
     */
    public static function meta(array $viewData, string $canonical, Request $request): array
    {
        $first = ['canonical' => $canonical, 'suffix' => '', 'missing' => false];
        $paginator = self::paginator($viewData);
        if ($paginator === null || $paginator->currentPage() < 2) {
            return $first;
        }

        if ($paginator->currentPage() > $paginator->lastPage()) {
            return ['missing' => true] + $first;
        }

        // Filters the canonical doesn't have: this is a view of the listing, not a page of it
        parse_str((string) parse_url($canonical, PHP_URL_QUERY), $own);
        if (self::filters($request->query()) != self::filters($own)) {
            return $first;
        }

        $page = $paginator->currentPage();

        return [
            'canonical' => $canonical.(str_contains($canonical, '?') ? '&' : '?').'page='.$page,
            'suffix' => ' – Page '.$page,
            'missing' => false,
        ];
    }

    /** A page's address for the page links; the first page is the listing itself, without page=1 */
    public static function url(LengthAwarePaginator $paginator, int $page): string
    {
        $url = $paginator->url($page);

        return $page > 1 ? $url : rtrim((string) preg_replace('/([?&])page=1(?:&|(?=#|$))/', '$1', $url), '?&');
    }

    /**
     * The page numbers to link: the first, the last and those around the current one (null = a gap)
     *
     * @return list<int|null>
     */
    public static function numbers(LengthAwarePaginator $paginator): array
    {
        $last = $paginator->lastPage();
        $current = min($paginator->currentPage(), $last);
        $numbers = [];
        foreach (range(1, $last) as $page) {
            if ($page === 1 || $page === $last || abs($page - $current) <= 2) {
                if ($numbers !== [] && end($numbers) !== $page - 1) {
                    $numbers[] = null;
                }
                $numbers[] = $page;
            }
        }

        return $numbers;
    }

    private static function paginator(array $viewData): ?LengthAwarePaginator
    {
        foreach ($viewData as $value) {
            if ($value instanceof LengthAwarePaginator && $value->getPageName() === 'page') {
                return $value;
            }
        }

        return null;
    }

    private static function filters(array $query): array
    {
        $filters = array_filter(
            $query,
            fn ($value, $name): bool => $name !== 'page' && filled($value) && ! preg_match(self::TRACKING, (string) $name),
            ARRAY_FILTER_USE_BOTH
        );
        ksort($filters);

        return $filters;
    }
}
