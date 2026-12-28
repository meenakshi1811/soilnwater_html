<?php

namespace Tests\Feature;

use App\Models\Educator;
use App\Models\StudyMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyMaterialTitleTest extends TestCase
{
    use RefreshDatabase;

    public function test_papers_with_the_same_title_are_numbered_for_search_engines(): void
    {
        $educator = Educator::query()->create(['user_id' => User::factory()->create()->id, 'type' => 'teacher', 'display_name' => 'T', 'slug' => 't']);
        $add = function (string $title, string $slug, string $status = 'approved') use ($educator): void {
            (new StudyMaterial)->forceFill([
                'educator_id' => $educator->id, 'user_id' => $educator->user_id, 'title' => $title, 'slug' => $slug, 'status' => $status, 'material_type' => 'question_papers',
            ])->save();
        };
        $add('JAVA | 2022', 'java');
        $add('JAVA | 2022', 'java-waiting', 'pending');
        $add('JAVA | 2022', 'java-1');
        $add('Maths | 2022', 'maths');

        foreach (['java' => 'JAVA | 2022 | Paper 1', 'java-1' => 'JAVA | 2022 | Paper 2', 'maths' => 'Maths | 2022'] as $slug => $title) {
            $this->get('/study-materials/'.$slug)->assertOk()->assertSee('<title>'.$title.' | Study Materials</title>', false);
        }
    }
}
