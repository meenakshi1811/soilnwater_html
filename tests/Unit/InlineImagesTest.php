<?php

namespace Tests\Unit;

use App\Models\CommunityPost;
use App\Support\InlineImages;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InlineImagesTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private string $public;

    protected function setUp(): void
    {
        parent::setUp();
        $this->public = sys_get_temp_dir().'/inline-images-'.uniqid();
        File::ensureDirectoryExists($this->public);
        $this->app->usePublicPath($this->public);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->public);
        parent::tearDown();
    }

    public function test_a_pasted_picture_becomes_a_file(): void
    {
        $src = 'data:image/png;base64,'.self::PNG;
        $html = InlineImages::extract('<p>Before</p><img alt="A" src="'.$src.'"><p>Mid</p><img src=\''.$src.'\'><p>After</p>');

        $files = File::files($this->public.'/uploads/community-posts/inline');
        $this->assertCount(1, $files); // (the same picture twice)
        $this->assertSame(base64_decode(self::PNG), $files[0]->getContents());
        $this->assertStringNotContainsString('data:image', $html);
        $this->assertSame(2, substr_count($html, '/uploads/community-posts/inline/'.$files[0]->getFilename()));
        $this->assertStringStartsWith('<p>Before</p><img alt="A" src="http', $html);
        $this->assertStringEndsWith('\'><p>After</p>', $html);
    }

    public function test_anything_else_stays_as_it_is(): void
    {
        foreach ([
            '<p>No pictures</p><img src="https://example.test/a.png">',
            '<p>The text data:image/png;base64,abc is not a picture</p>',
            '<img src="data:image/png;base64,'.base64_encode('<?php echo 1;').'">',
            '<img src="data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg"/>').'">',
            '<img src="data:image/png;base64,'.self::PNG,
        ] as $html) {
            $this->assertSame($html, InlineImages::extract($html));
        }

        $this->assertDirectoryDoesNotExist($this->public.'/uploads');
    }

    public function test_a_post_is_saved_without_pasted_pictures(): void
    {
        $post = new CommunityPost;
        $post->body = '<p>Hi</p><img src="data:image/png;base64,'.self::PNG.'" alt="A">';

        $this->assertStringNotContainsString('data:image', $post->body);
        $this->assertStringContainsString('/uploads/community-posts/inline/', $post->body);
    }
}
