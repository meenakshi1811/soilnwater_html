<?php

use App\Support\ImageThumbnail;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Run after deploying: makes the small homepage copies of the images up front, so the first
// visitors don't wait for them to be made (see App\Support\ImageThumbnail)
Artisan::command('study-materials:locate', function () {
    \App\Support\StudyMaterialLocation::flush();
    $count = 0;
    \App\Models\StudyMaterial::query()->with(['educator', 'user'])->orderBy('id')->chunkById(200, function ($materials) use (&$count) {
        foreach ($materials as $material) {
            \App\Support\StudyMaterialLocation::fill($material);
            if ($material->isDirty()) {
                $material->saveQuietly();
                $count++;
            }
        }
    });
    $this->info("Updated the school and city of {$count} study materials.");
})->purpose('Work out the school and city of every study material again');

Artisan::command('images:thumbnails {dirs?* : Folders under public/ (default: the homepage images)}', function () {
    $dirs = $this->argument('dirs') ?: ['uploads/homepage', 'assets/images/homepage-seed'];
    $ready = 0;
    $skipped = 0;

    foreach ($dirs as $dir) {
        $dir = trim(str_replace('\\', '/', $dir), '/');
        if (! is_dir(public_path($dir))) {
            $this->warn("No folder public/{$dir}");

            continue;
        }

        foreach (File::allFiles(public_path($dir)) as $file) {
            if (! preg_match('/\.(png|jpe?g|webp|gif)$/i', $file->getFilename())) {
                continue;
            }

            $path = $dir.'/'.str_replace('\\', '/', $file->getRelativePathname());
            ImageThumbnail::prepare($path) ? $ready++ : $skipped++;
        }
    }

    $this->info("{$ready} small copies ready, {$skipped} images left as they are (already small or not resizable).");
})->purpose('Make the small homepage copies of images (run after deploying)');

// Push notifications to the app (Firebase). A test to one device, or an announcement to every
// device, each opening the page given as --url:
//   php artisan push:send "New Teacher Listed" "View the teacher's profile on SoilnWater." --url=/teachers-tutors/archana-aggarwal --token=<device token>
//   php artisan push:send "New Teacher Listed" "View the teacher's profile on SoilnWater." --url=/teachers-tutors/archana-aggarwal --all
Artisan::command('push:send {title} {body} {--url= : Page to open (full address or a path like /offers-market)} {--token= : One device token} {--user= : A user id (all their devices)} {--all : Every registered device}', function () {
    if (! \App\Services\PushNotificationService::isConfigured()) {
        $this->error('Firebase is not set up: put the service account key file on the server and its path in FIREBASE_CREDENTIALS in .env.');

        return 1;
    }

    $title = (string) $this->argument('title');
    $body = (string) $this->argument('body');
    $url = $this->option('url');

    if ($this->option('token')) {
        $result = \App\Services\PushNotificationService::sendToTokens([(string) $this->option('token')], $title, $body, $url);
    } elseif ($this->option('user')) {
        $tokens = \App\Models\DeviceToken::query()->where('user_id', (int) $this->option('user'))->pluck('token')->all();
        $result = \App\Services\PushNotificationService::sendToTokens($tokens, $title, $body, $url);
    } elseif ($this->option('all')) {
        if (! $this->confirm('Send this to every registered device ('.\App\Models\DeviceToken::query()->count().')?', true)) {
            return 0;
        }
        $result = \App\Services\PushNotificationService::toAllDevices($title, $body, $url);
    } else {
        $this->error('Say who to send it to: --token=, --user= or --all.');

        return 1;
    }

    $this->info("Sent: {$result['sent']}, failed: {$result['failed']}, invalid tokens removed: {$result['removed']}.");
    $this->line('Data sent with it: '.json_encode(\App\Services\PushNotificationService::dataPayload($url), JSON_UNESCAPED_SLASHES));

    return 0;
})->purpose('Send a push notification to the app (with the page to open as data.url)');

// Edu Exchange Platform Chat: chats are deleted 30 days after they start (messages and files too).
// Runs daily through the scheduler (the server needs the cron: * * * * * php artisan schedule:run)
Artisan::command('edu-exchange:purge-chats', function () {
    $total = 0;
    do {
        $deleted = app(\App\Services\EduListingChatService::class)->purgeExpired(500);
        $total += $deleted;
    } while ($deleted === 500);
    $this->info("Deleted {$total} expired Edu Exchange chats.");
})->purpose('Delete Edu Exchange Platform Chats older than 30 days');

Schedule::command('edu-exchange:purge-chats')->dailyAt('03:15')->withoutOverlapping();

// Edu Exchange: "your listing expires soon" / "has expired" (with Repost), and "your seller membership
// ends soon" / "has ended": in the portal and by email, each once (App\Support\EduExchangeExpiryNotices)
Artisan::command('edu-exchange:expiry-notices', function () {
    $sent = \App\Support\EduExchangeExpiryNotices::run();
    $this->info("Sent: {$sent['expiring']} expiring soon, {$sent['expired']} expired, {$sent['membership_ending']} memberships ending soon, {$sent['membership_ended']} memberships ended.");
})->purpose('Send the Edu Exchange listing and seller membership expiry notices');

Schedule::command('edu-exchange:expiry-notices')->hourly()->withoutOverlapping();

// The XML sitemap for Google: public/sitemap.xml (an index) and public/sitemaps/*.xml, one per section
// (App\Support\Sitemap\SitemapGenerator). --check then opens every URL and lists any that is not HTTP 200.
Artisan::command('sitemap:generate {--url= : The canonical site address, e.g. https://soilnwater.in (default: SITEMAP_URL, else APP_URL)} {--check : Then request every URL and report any that does not answer HTTP 200}', function () {
    $started = microtime(true);
    $result = (new \App\Support\Sitemap\SitemapGenerator($this->option('url') ?: null))->generate();

    $this->table(['Section', 'URLs'], collect($result['sections'])->map(fn ($count, $section) => [$section, $count])->values()->all());
    $this->info('Sitemap written: '.$result['total'].' URLs in '.round(microtime(true) - $started, 1).'s');
    $this->line('Index: '.$result['index']);

    if (! $this->option('check')) {
        return 0;
    }

    // Every URL, 10 at a time (a site behind a bot check may answer this server with 403: check those in a browser)
    $urls = [];
    foreach (\Illuminate\Support\Facades\File::files(public_path(\App\Support\Sitemap\SitemapGenerator::DIRECTORY)) as $file) {
        $xml = simplexml_load_file($file->getPathname());
        foreach ($xml->url ?? [] as $url) {
            $urls[] = (string) $url->loc;
        }
    }
    $bad = [];
    $bar = $this->output->createProgressBar(count($urls));
    foreach (array_chunk($urls, 10) as $chunk) {
        $responses = \Illuminate\Support\Facades\Http::pool(fn ($pool) => array_map(
            fn ($url) => $pool->as($url)->withoutRedirecting()->timeout(30)->withHeaders(['User-Agent' => 'SoilnWater sitemap check'])->get($url),
            $chunk
        ));
        foreach ($responses as $url => $response) {
            $status = $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 'error';
            if ($status !== 200) {
                $bad[] = [$status, $url];
            }
        }
        $bar->advance(count($chunk));
    }
    $bar->finish();
    $this->newLine(2);

    if ($bad === []) {
        $this->info('All '.count($urls).' URLs answered HTTP 200.');

        return 0;
    }
    $this->warn(count($bad).' of '.count($urls).' URLs did not answer HTTP 200:');
    $this->table(['Status', 'URL'], $bad);

    return 1;
})->purpose('Write the XML sitemap (public/sitemap.xml) from the live, public pages');

Schedule::command('sitemap:generate')->everySixHours()->withoutOverlapping();
