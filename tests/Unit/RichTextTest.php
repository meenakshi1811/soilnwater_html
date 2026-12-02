<?php

namespace Tests\Unit;

use App\Support\RichText;
use Tests\TestCase;

class RichTextTest extends TestCase
{
    public function test_script_capable_markup_is_removed(): void
    {
        $clean = RichText::clean(
            '<p>Hi<img src="x.png" onerror="alert(1)"></p>'
            .'<script>alert(2)</script>'
            .'<a href="javascript:alert(3)">link</a>'
            .'<svg onload="alert(4)"></svg>'
            .'<form action="https://evil.test"><input name="p"></form>'
            .'<iframe src="https://evil.test/page"></iframe>'
        );

        $this->assertStringNotContainsStringIgnoringCase('onerror', $clean);
        $this->assertStringNotContainsStringIgnoringCase('<script', $clean);
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $clean);
        $this->assertStringNotContainsStringIgnoringCase('<svg', $clean);
        $this->assertStringNotContainsStringIgnoringCase('<form', $clean);
        $this->assertStringNotContainsString('evil.test', $clean);
        $this->assertStringContainsString('<img src="x.png"', $clean);
    }

    public function test_editor_markup_is_kept(): void
    {
        $html = '<figure class="image"><img src="https://example.test/a.png" alt="A"><figcaption>Caption</figcaption></figure>'
            .'<p style="text-align:center;"><span style="color:#ff0000;">Red</span> <mark class="marker-yellow">m</mark></p>'
            .'<figure class="media"><div data-oembed-url="https://www.youtube.com/watch?v=abc"><div><iframe src="https://www.youtube.com/embed/abc" allowfullscreen></iframe></div></div></figure>'
            .'<div class="vendor-section-video"><video controls preload="metadata"><source src="https://example.test/v.mp4"></video></div>'
            .'<table><tbody><tr><td colspan="2">cell</td></tr></tbody></table>';

        $clean = RichText::clean($html);

        $this->assertStringContainsString('<figcaption>Caption</figcaption>', $clean);
        $this->assertStringContainsString('text-align:center', $clean);
        $this->assertStringContainsString('<mark class="marker-yellow">', $clean);
        $this->assertStringContainsString('src="https://www.youtube.com/embed/abc"', $clean);
        $this->assertStringContainsString('<source src="https://example.test/v.mp4">', $clean);
        $this->assertStringContainsString('colspan="2"', $clean);
    }

    public function test_plain_text_is_returned_unchanged(): void
    {
        $this->assertSame('Fish & chips > 5', RichText::clean('Fish & chips > 5'));
    }
}
