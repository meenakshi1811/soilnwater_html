<?php

namespace Tests\Unit;

use App\Support\ListingPage;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ListingPageTest extends TestCase
{
    private const LIST = 'https://soilnwater.in/vendors/listings';

    #[DataProvider('addresses')]
    public function test_the_canonical_of_each_variation(string $query, string $own, string $expected, string $suffix, bool $missing): void
    {
        parse_str($query, $params);
        $page = max(1, (int) ($params['page'] ?? 1));

        $this->assertSame(
            ['canonical' => self::LIST.$expected, 'suffix' => $suffix, 'missing' => $missing],
            array_replace(['canonical' => '', 'suffix' => '', 'missing' => false], ListingPage::meta(['other' => 1, 'vendors' => $this->pages($page)], self::LIST.$own, Request::create(self::LIST.'?'.$query)))
        );
    }

    public static function addresses(): array
    {
        return [
            'first page' => ['', '', '', '', false],
            'page=1' => ['page=1', '', '', '', false],
            'page 2' => ['page=2', '', '?page=2', ' – Page 2', false],
            'page 2 from an ad' => ['page=2&utm_source=x&gclid=1', '', '?page=2', ' – Page 2', false],
            'page 2 with an empty filter' => ['page=2&search=', '', '?page=2', ' – Page 2', false],
            'page 2 of a filter' => ['page=2&category=5', '', '', '', false],
            'page 2 of a type with its own address' => ['type=career&page=2', '?type=career', '?type=career&page=2', ' – Page 2', false],
            'after the last page' => ['page=99', '', '', '', true],
        ];
    }

    public function test_a_page_without_a_list_keeps_its_canonical(): void
    {
        $this->assertSame(self::LIST, ListingPage::meta(['x' => null], self::LIST, Request::create(self::LIST.'?page=2'))['canonical']);
    }

    public function test_page_links(): void
    {
        $this->assertSame([1, null, 5, 6, 7, 8, 9, null, 14], ListingPage::numbers($this->pages(7)));
        $this->assertSame([1, 2, 3, null, 14], ListingPage::numbers($this->pages(1)));
        $this->assertSame(self::LIST, ListingPage::url($this->pages(2), 1));
        $this->assertSame(self::LIST.'?page=3', ListingPage::url($this->pages(2), 3));
        $this->assertSame(self::LIST.'?type=a', ListingPage::url($this->pages(2)->appends(['type' => 'a']), 1));
    }

    private function pages(int $current): LengthAwarePaginator
    {
        return new LengthAwarePaginator([], 319, 24, $current, ['path' => self::LIST]);
    }
}
