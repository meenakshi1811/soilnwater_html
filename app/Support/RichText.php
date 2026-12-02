<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Allowlist sanitizer for user-authored rich text (community posts, business
 * page About/sections, study material HTML).
 *
 * Keeps what the site's editors produce (CKEditor 5 and the business page
 * contenteditable editors): text formatting, headings, lists, links, tables,
 * images, figures, uploaded video/audio, safe inline CSS and embeds from known
 * video/map providers. Removes scripts, event handlers, javascript: URLs,
 * forms, objects, arbitrary iframes and positioning CSS.
 */
final class RichText
{
    /** Bump whenever the allowlist changes so cached output is rebuilt. */
    private const VERSION = 1;

    private const CACHE_MIN_LENGTH = 512;

    private const MEMO_LIMIT = 500;

    private static ?HTMLPurifier $purifier = null;

    /** @var array<string, string> */
    private static array $memo = [];

    public static function clean(?string $html): string
    {
        $html = (string) $html;

        // Without "<" no element or attribute can be created.
        if (trim($html) === '' || ! str_contains($html, '<')) {
            return $html;
        }

        $key = sha1($html);
        if (isset(self::$memo[$key])) {
            return self::$memo[$key];
        }

        if (strlen($html) < self::CACHE_MIN_LENGTH) {
            $clean = self::purify($html);
        } else {
            try {
                $clean = Cache::remember(
                    'rich-text:v'.self::VERSION.':'.$key,
                    now()->addDays(30),
                    fn (): string => self::purify($html)
                );
            } catch (Throwable) {
                $clean = self::purify($html);
            }
        }

        if (count(self::$memo) >= self::MEMO_LIMIT) {
            self::$memo = [];
        }

        return self::$memo[$key] = $clean;
    }

    private static function purify(string $html): string
    {
        return self::purifier()->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        return self::$purifier ??= new HTMLPurifier(self::config());
    }

    private static function config(): HTMLPurifier_Config
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');

        $cacheDirectory = storage_path('framework/cache/htmlpurifier');
        try {
            File::ensureDirectoryExists($cacheDirectory);
            $config->set('Cache.SerializerPath', $cacheDirectory);
        } catch (Throwable) {
            $config->set('Cache.DefinitionImpl', null);
        }

        $config->set('HTML.DefinitionID', 'soilnwater-rich-text');
        $config->set('HTML.DefinitionRev', self::VERSION);

        // Links
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow', 'ugc']);
        $config->set('HTML.TargetNoopener', true);

        // Embeds: only iframes from known video / map providers
        $config->set('HTML.SafeIframe', true);
        $config->set('URI.SafeIframeRegexp', '%^(?:https?:)?//(?:www\.|m\.)?(?:youtube(?:-nocookie)?\.com/|youtu\.be/|player\.vimeo\.com/|vimeo\.com/|dailymotion\.com/|google\.com/maps|maps\.google\.com/|open\.spotify\.com/embed)%i');

        // CSS: HTMLPurifier's safe property set; "tricky" ones (position, display, visibility...) stay off
        $config->set('CSS.AllowTricky', false);
        $config->set('CSS.MaxImgLength', null);
        $config->set('HTML.MaxImgLength', null);

        // Site utility classes that could pin content over the page
        $config->set('Attr.ForbiddenClasses', [
            'fixed-top', 'fixed-bottom', 'sticky-top', 'sticky-bottom',
            'position-fixed', 'position-absolute', 'position-sticky',
            'modal', 'modal-backdrop', 'offcanvas', 'offcanvas-backdrop',
            'vh-100', 'vw-100', 'min-vh-100', 'min-vw-100',
        ]);

        $definition = $config->maybeGetRawHTMLDefinition();
        if ($definition) {
            // HTML5 elements used by CKEditor 5 and the page editors
            foreach (['section', 'article', 'aside', 'header', 'footer', 'figure', 'figcaption', 'details', 'summary'] as $block) {
                $definition->addElement($block, 'Block', 'Flow', 'Common');
            }
            $definition->addElement('mark', 'Inline', 'Inline', 'Common');

            $media = [
                'src' => 'URI',
                'preload' => 'Enum#auto,metadata,none',
                'controls' => 'Bool#controls',
                'loop' => 'Bool#loop',
                'muted' => 'Bool#muted',
            ];
            $definition->addElement('video', 'Block', 'Flow', 'Common', $media + [
                'poster' => 'URI',
                'width' => 'Length',
                'height' => 'Length',
                'playsinline' => 'Bool#playsinline',
            ]);
            $definition->addElement('audio', 'Block', 'Flow', 'Common', $media);
            $definition->addElement('source', 'Block', 'Empty', 'Common', ['src' => 'URI', 'type' => 'Text']);

            $definition->addAttribute('iframe', 'allowfullscreen', 'Bool#allowfullscreen');
            $definition->addAttribute('iframe', 'allow', 'Text');
            $definition->addAttribute('iframe', 'title', 'Text');
            $definition->addAttribute('iframe', 'loading', 'Enum#lazy,eager');
            $definition->addAttribute('img', 'loading', 'Enum#lazy,eager');
            $definition->addAttribute('div', 'data-oembed-url', 'URI');
        }

        return $config;
    }
}
