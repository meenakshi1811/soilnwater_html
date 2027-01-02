<?php

namespace Tests\Feature;

use App\Models\CommunityPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommunityPrivacyGateTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, array<string, string>, string}> */
    public static function restrictedPosts(): array
    {
        return [
            'my area' => ['my-area', ['my_area_visibility' => 'private_link'], 'Private link required'],
            'local voices' => ['local-voices', ['local_voice_visibility' => 'private_link'], 'Private link required'],
            'womens world' => ['womens-world', ['womens_world_visibility' => 'registered_users'], 'Sign in to continue'],
            'senior citizens' => ['senior-citizens-forum', ['senior_citizens_forum_visibility' => 'registered_users'], 'Sign in to continue'],
            'student corner' => ['student-corner', ['student_corner_visibility' => 'registered_users'], 'Sign in to continue'],
            'youth corner' => ['youth-corner', ['youth_corner_visibility' => 'registered_users'], 'Sign in to continue'],
            'childrens corner' => ['childrens-corner', ['childrens_corner_privacy_setting' => 'registered_users'], 'Sign in to continue'],
        ];
    }

    /** @param array<string, string> $meta */
    #[DataProvider('restrictedPosts')]
    public function test_a_visitor_sees_why_the_post_is_closed(string $type, array $meta, string $expected): void
    {
        $post = CommunityPost::factory()->create([
            'user_id' => User::factory()->create()->id,
            'content_type' => $type,
            'meta' => $meta,
            'body' => 'HIDDEN-BODY',
            'status' => CommunityPost::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $this->get(route('community.show', $post))->assertOk()->assertSee($expected)->assertDontSee('HIDDEN-BODY');
    }
}
