<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\Sitemap\SitemapGenerator;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * /sitemap.xml and /sitemaps/*.xml are static files (php artisan sitemap:generate), served by the web
 * server itself. These routes are only reached while a file is missing (e.g. before the first run):
 * the sitemap is written then, once, and served.
 */
class SitemapController extends Controller
{
    public function index(): BinaryFileResponse
    {
        return $this->serve(SitemapGenerator::INDEX_FILE);
    }

    public function section(string $file): BinaryFileResponse
    {
        return $this->serve(SitemapGenerator::DIRECTORY.'/'.$file.'.xml');
    }

    private function serve(string $relative): BinaryFileResponse
    {
        $path = public_path($relative);

        if (! is_file($path)) {
            // (one request writes it; others wait for it)
            Cache::lock('sitemap:generate', 600)->block(120, function () use ($path) {
                if (! is_file($path)) {
                    (new SitemapGenerator)->generate();
                }
            });
        }

        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
