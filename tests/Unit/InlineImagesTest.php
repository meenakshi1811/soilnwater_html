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

    public function test_a_large_photo_is_saved_as_a_smaller_webp(): void
    {
        $image = imagecreatetruecolor(2400, 1200);
        for ($x = 0; $x < 2400; $x += 8) {
            imagefilledrectangle($image, $x, 0, $x + 7, 1200, imagecolorallocate($image, $x % 256, ($x * 7) % 256, 90));
        }
        ob_start();
        imagejpeg($image, null, 95);
        $photo = ob_get_clean();

        $html = InlineImages::extract('<img src="data:image/jpeg;base64,'.base64_encode($photo).'">');

        $files = File::files($this->public.'/uploads/community-posts/inline');
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.webp">', $html);
        $this->assertSame([1600, 800], array_slice(getimagesize($files[0]->getPathname()), 0, 2));
        $this->assertLessThan(strlen($photo), $files[0]->getSize());

        // Pasted again: the same file
        $this->assertSame($html, InlineImages::extract('<img src="data:image/jpeg;base64,'.base64_encode($photo).'">'));
        $this->assertCount(1, File::files($this->public.'/uploads/community-posts/inline'));
    }

    public function test_a_phone_photo_saved_on_its_side_stays_upright(): void
    {
        ob_start();
        imagejpeg(imagecreatetruecolor(2000, 1000));
        $jpeg = ob_get_clean();
        // EXIF with only "Orientation: 6" (turn it a quarter clockwise)
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01\0\x06\0\0\0\0\0\0";
        $photo = "\xFF\xD8\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

        InlineImages::extract('<img src="data:image/jpeg;base64,'.base64_encode($photo).'">');

        $file = File::files($this->public.'/uploads/community-posts/inline')[0]->getPathname();
        if (function_exists('exif_read_data')) {
            $this->assertSame([1000, 2000], array_slice(getimagesize($file), 0, 2));
        } else {
            $this->assertStringEndsWith('.jpg', $file);
        }
    }

    public function test_pictures_after_the_first_load_lazily(): void
    {
        $post = new CommunityPost;
        $post->body = '<p><img src="https://example.test/a.png" alt="A"><img src="https://example.test/b.png" alt="B"></p>';

        $html = $post->bodyHtml();
        $this->assertSame(1, substr_count($html, 'loading="lazy"'));
        $this->assertGreaterThan(strpos($html, 'a.png'), strpos($html, 'loading="lazy"'));
    }
}
