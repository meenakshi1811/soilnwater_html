<?php

namespace Tests\Feature;

use App\Models\CommunityPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExtractInlineImagesTest extends TestCase
{
    use RefreshDatabase;

    private const PICTURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/extract-images-'.uniqid();
        File::ensureDirectoryExists($this->folder.'/storage/app');
        $this->app->usePublicPath($this->folder.'/public');
        $this->app->useStoragePath($this->folder.'/storage');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_an_article_and_a_books_pages_lose_their_pasted_pictures(): void
    {
        $text = '<p>One</p><img src="'.self::PICTURE.'">';
        $article = $this->savedPost($text, '{"a":{},"b":1.0}');
        $book = $this->savedPost($text, json_encode(['x' => (object) [], 'book_pages' => [['content' => $text, 'language' => 'hi'], ['content' => '<p>Two</p>', 'language' => 'en']]]));
        $before = DB::table('community_posts')->orderBy('id')->get(['body', 'meta', 'updated_at'])->toArray();

        $this->artisan('community:extract-inline-images')->assertSuccessful();
        $this->assertEquals($before, DB::table('community_posts')->orderBy('id')->get(['body', 'meta', 'updated_at'])->toArray());

        $this->artisan('community:extract-inline-images', ['--apply' => true])->assertSuccessful();
        [$one, $two] = DB::table('community_posts')->orderBy('id')->get()->all();
        $this->assertStringNotContainsString('data:image', $one->body.$two->body.$two->meta);
        $this->assertSame($before[0]->meta, $one->meta);
        $this->assertSame($before[1]->updated_at, $two->updated_at);
        $this->assertStringStartsWith('{"x":{},"book_pages":[', $two->meta);
        $pages = CommunityPost::findOrFail($book)->meta['book_pages'];
        $this->assertStringContainsString('/uploads/community-posts/inline/', $pages[0]['content']);
        $this->assertSame(['content' => '<p>Two</p>', 'language' => 'en'], $pages[1]);

        $this->assertCount(1, File::files($this->folder.'/public/uploads/community-posts/inline'));
        $this->assertCount(3, File::files($this->folder.'/storage/app/community-body-backup'));
        $this->assertSame($before[0]->body, File::get(File::glob($this->folder."/storage/app/community-body-backup/{$article}-*.html")[0]));
        $this->assertSame($before[1]->meta, File::get(File::glob($this->folder."/storage/app/community-body-backup/{$book}-*-meta.json")[0]));
    }

    public function test_a_book_is_saved_without_pasted_pictures(): void
    {
        $post = new CommunityPost;
        $post->meta = ['book_pages' => [['content' => '<img src="'.self::PICTURE.'">', 'language' => 'en']], 'other' => 'kept'];

        $this->assertStringNotContainsString('data:image', $post->meta['book_pages'][0]['content']);
        $this->assertSame('kept', $post->meta['other']);
        $post->meta = null;
        $this->assertNull($post->meta);
    }

    /** A post saved before pasted pictures became files */
    private function savedPost(string $body, string $meta): int
    {
        $id = CommunityPost::factory()->create()->id;
        DB::table('community_posts')->where('id', $id)->update(['body' => $body, 'meta' => $meta]);

        return $id;
    }
}
