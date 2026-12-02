<?php

namespace Tests\Unit;

use App\Rules\SafeUploadedImage;
use App\Support\SafeUploadName;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SafeUploadNameTest extends TestCase
{
    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    public function test_a_safe_client_extension_is_kept(): void
    {
        $this->assertSame('png', SafeUploadName::extension($this->upload($this->pngBytes(), 'photo.png')));
        $this->assertSame('pdf', SafeUploadName::extension($this->upload('%PDF-1.4 test', 'notes.pdf')));
    }

    public function test_an_image_named_like_a_script_gets_the_detected_image_extension(): void
    {
        $file = $this->upload($this->pngBytes(), 'shell.php');

        $this->assertSame('png', SafeUploadName::extension($file));
        $this->assertStringEndsWith('.png', SafeUploadName::random($file));
    }

    public function test_markup_or_scripts_are_never_stored_with_their_own_extension(): void
    {
        $html = '<html><body><script>alert(1)</script></body></html>';

        foreach (['page.html', 'logo.svg', 'shell.phtml', 'tool.phar', 'run.php5', 'noext'] as $name) {
            $extension = SafeUploadName::extension($this->upload($html, $name));

            $this->assertSame('bin', $extension, $name);
        }
    }

    public function test_image_rule_rejects_a_valid_image_with_a_script_name(): void
    {
        $rule = ['file' => [new SafeUploadedImage]];

        $this->assertTrue(Validator::make(['file' => $this->upload($this->pngBytes(), 'shell.php')], $rule)->fails());
        $this->assertTrue(Validator::make(['file' => $this->upload('<?php echo 1;', 'fake.jpg')], $rule)->fails());
        $this->assertFalse(Validator::make(['file' => $this->upload($this->pngBytes(), 'photo.png')], $rule)->fails());
    }

    private function upload(string $contents, string $clientName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, $contents);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $clientName, null, null, true);
    }

    private function pngBytes(): string
    {
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
