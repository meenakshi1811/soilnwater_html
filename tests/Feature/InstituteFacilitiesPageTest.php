<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstituteFacilitiesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_names_the_school_and_what_it_listed(): void
    {
        $this->school('Test & Co School', ['Library', 'Physics Lab', 'Library', ' Computer Lab ']);

        $this->get('/schools/test-school/facilities')
            ->assertOk()
            ->assertSee('<title>Facilities at Test &amp; Co School, Dehradun | SoilnWater</title>', false)
            ->assertSee('<h1>Facilities at Test &amp; Co School, Dehradun</h1>', false)
            ->assertSee('content="3 facilities listed: Library, Physics Lab and Computer Lab."', false);
    }

    public function test_the_city_is_not_repeated(): void
    {
        $this->school('Dehradun Public School', ['Library']);

        $this->get('/schools/test-school/facilities')
            ->assertOk()
            ->assertSee('<title>Facilities at Dehradun Public School | SoilnWater</title>', false)
            ->assertSee('1 facility listed: Library.');
    }

    public function test_other_sections_and_an_empty_list_keep_their_title(): void
    {
        $this->school('Test School', []);

        $this->get('/schools/test-school/facilities')->assertOk()->assertSee('<title>Test School · Facilities | SoilnWater</title>', false);
        $this->get('/schools/test-school/faculty')->assertOk()->assertSee('<title>Test School · Faculty | SoilnWater</title>', false);
    }

    private function school(string $name, array $facilities): void
    {
        $owner = User::factory()->create(['role' => 'school']);
        (new Institute)->forceFill([
            'user_id' => $owner->id,
            'institution_name' => $name,
            'slug' => 'test-school',
            'city' => 'Dehradun',
            'status' => 'approved',
            'facilities' => $facilities,
        ])->save();
    }
}
