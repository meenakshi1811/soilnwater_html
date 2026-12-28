<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        for ($i = 1; $i <= 26; $i++) {
            (new Institute)->forceFill([
                'user_id' => User::factory()->create(['role' => 'school'])->id,
                'institution_name' => 'School '.$i,
                'slug' => 'school-'.$i,
                'city' => 'Dehradun',
                'status' => 'approved',
            ])->save();
        }
    }

    public function test_each_page_has_its_own_canonical_title_and_plain_links(): void
    {
        $list = route('schools.index');

        $first = $this->get($list)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$list.'">', false)
            ->assertSee('href="'.$list.'?page=2"', false)
            ->assertDontSee('noindex');
        $second = $this->get($list.'?page=2&utm_source=x')->assertOk()
            ->assertSee('<link rel="canonical" href="'.$list.'?page=2">', false)
            ->assertSee('<meta property="og:url" content="'.$list.'?page=2">', false)
            ->assertSee('– Page 2</title>', false)
            ->assertDontSee('page=1"', false);
        $this->assertNotSame($this->schools($first->getContent()), $this->schools($second->getContent()));

        $this->get($list.'?page=1')->assertSee('<link rel="canonical" href="'.$list.'">', false);
        $this->get($list.'?page=9')->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    private function schools(string $html): array
    {
        preg_match_all('#/schools/(school-\d+)"#', $html, $found);

        return array_values(array_unique($found[1]));
    }
}
