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

// Articles saved with pasted pictures inside their text (see App\Support\InlineImages): lists them, and with
// --apply saves the pictures as files. The text before the change is kept in storage/app/community-body-backup.
Artisan::command('community:extract-inline-images {--apply : Change the articles (otherwise only list them)}', function () {
    \Illuminate\Support\Facades\URL::forceRootUrl(\App\Support\Sitemap\SitemapGenerator::canonicalBase());
    $apply = (bool) $this->option('apply');
    $posts = \Illuminate\Support\Facades\DB::table('community_posts');
    // (a book layout's pages, in meta, hold the text a second time)
    $ids = (clone $posts)->where(fn ($query) => $query->where('body', 'like', '%data:image%')->orWhere('meta', 'like', '%data:image%'))->orderBy('id')->pluck('id');
    $rows = [];

    foreach ($ids as $id) {
        $post = (clone $posts)->where('id', $id)->first(['id', 'slug', 'body', 'meta']);
        $before = ['body' => (string) $post->body, 'meta' => (string) $post->meta];
        $after = null;

        if ($apply) {
            $after = $before;
            $after['body'] = \App\Support\InlineImages::extract($before['body']);
            // (decoded as objects, so that an empty {} stays {})
            $meta = json_decode($before['meta']);
            $changed = false;
            foreach (is_object($meta) && is_iterable($meta->book_pages ?? null) ? $meta->book_pages : [] as $page) {
                if (is_object($page) && is_string($page->content ?? null) && ($content = \App\Support\InlineImages::extract($page->content)) !== $page->content) {
                    $page->content = $content;
                    $changed = true;
                }
            }
            if ($changed) {
                $after['meta'] = json_encode($meta, JSON_THROW_ON_ERROR);
            }

            $changes = array_diff_assoc($after, $before);
            $stamp = now()->format('Ymd-His');
            foreach (array_keys($changes) as $column) {
                $backup = storage_path('app/community-body-backup/'.$id.'-'.$stamp.($column === 'body' ? '.html' : '-meta.json'));
                \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($backup));
                if (\Illuminate\Support\Facades\File::put($backup, $before[$column]) !== strlen($before[$column])) {
                    $this->error("Post {$id}: the backup could not be written, so it was not changed.");

                    continue 2;
                }
            }
            if ($changes !== []) {
                // (only if nobody edited it meanwhile; updated_at stays)
                $update = (clone $posts)->where('id', $id);
                foreach (array_keys($changes) as $column) {
                    $update->whereRaw("LENGTH({$column}) = ?", [strlen($before[$column])]);
                }
                if ($update->update($changes) === 0) {
                    $this->error("Post {$id}: it was edited just now, so it was not changed. Run the command again.");

                    continue;
                }
            }
        }

        $size = fn (array $texts): string => number_format(strlen(implode('', $texts)) / 1048576, 2).' MB';
        $pictures = substr_count($before['body'], 'data:image/') ?: substr_count($before['meta'], 'data:image');
        $rows[] = [$id, \Illuminate\Support\Str::limit($post->slug, 60), $pictures, $size($before), $after === null ? '-' : $size($after)];
    }

    $this->table(['Post', 'Address', 'Pasted pictures', 'Size', 'New size'], $rows);
    $this->info(count($rows).' articles'.($apply ? ' done.' : ' found. Nothing was changed: add --apply to save their pictures as files.'));
})->purpose('Save the pictures pasted into community articles as files');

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

/*
 * The database connection on the live host: is it reused, what are the limits, and which connections
 * were refused (the site's log and the host's own log). Changes nothing.
 */
Artisan::command('db:connection-check', function () {
    $config = config('database.connections.'.config('database.default'));
    $check = new \App\Database\ConnectionCheck($config);
    $this->info('Connections are '.(($config['options'][\PDO::ATTR_PERSISTENT] ?? false) ? 'REUSED between pages (persistent).' : 'NOT reused: every page opens a new one.'));

    $rows = [];
    foreach ($check->routes() as $name => $dsn) {
        $rows[] = [$name, $check->try($dsn)];
    }
    $this->table(['Connection', 'Result'], $rows);

    foreach ($check->routes() as $dsn) {
        try {
            $this->table(['Server limit or counter', 'Value'], collect($check->limits($dsn))->map(fn (string $value, string $name): array => [$name, $value])->values()->all());
            break;
        } catch (\PDOException) {
            // (refused this time: the other address may answer)
        }
    }

    $files = collect(\Illuminate\Support\Facades\File::glob(storage_path('logs/laravel*.log')))->sortBy(fn (string $file): int => filemtime($file));
    $log = \App\Database\ConnectionCheck::log((string) $files->last());
    $this->info('Errors in '.basename((string) $files->last()).', last 7 days with errors:');
    $this->table(['Day', 'Error', 'Times'], collect($log['days'])->flatMap(fn (array $kinds, string $day) => collect($kinds)->map(fn (int $times, string $kind): array => [$day, $kind, $times])->values())->all());
    $this->info('Latest refused connections in it:');
    $this->line($log['last'] === [] ? '  none' : '  '.implode("\n  ", $log['last']));

    $hostLog = \App\Database\ConnectionCheck::hostLog(array_filter([(string) getenv('HOME'), base_path()]));
    $this->info("The host's own log of refused connections (.logs/mysql_connection_limit.log):");
    if ($hostLog === null) {
        $this->line('  not found from here: open it in the File Manager of the hosting panel');
    } else {
        $lines = file($hostLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $this->line('  '.count($lines).' lines, last changed '.date('Y-m-d H:i:s', filemtime($hostLog)).'. The last 15:');
        foreach (array_slice($lines, -15) as $line) {
            $this->line('  '.mb_strimwidth($line, 0, 180, '…'));
        }
    }
})->purpose('Check the database connection and the connections the host refused (changes nothing)');

// Puts the SoilnWater watermark on the study material files uploaded before it came in (new
// uploads get it straight away). Each original is kept under storage/app/private/
// study-material-originals. Run once after deploying; running it again skips the files done.
//   php artisan study-materials:watermark --dry-run   (only counts)
//   php artisan study-materials:watermark --again     (also redo files already watermarked, from their originals,
//                                                      after the look of the watermark changed)
Artisan::command('study-materials:watermark {--dry-run : Only count the files} {--again : Redo files already watermarked, with the current look}', function () {
    $dryRun = (bool) $this->option('dry-run');
    $again = (bool) $this->option('again');
    $done = $already = $unsupported = $failed = $missing = 0;

    \App\Models\StudyMaterial::query()->select(['id', 'title', 'file_path', 'meta'])->orderBy('id')
        ->chunkById(100, function ($materials) use ($dryRun, $again, &$done, &$already, &$unsupported, &$failed, &$missing) {
            foreach ($materials as $material) {
                $paths = [
                    $material->file_path,
                    data_get($material->meta, 'solution_file_path'),
                    data_get($material->meta, 'solved_worksheet_file_path'),
                ];

                foreach (array_filter($paths) as $path) {
                    if (! is_file(public_path($path))) {
                        $missing++;
                    } elseif (! $again && \App\Support\StudyMaterialWatermark::isProtected($path)) {
                        $already++;
                    } elseif (! \App\Support\StudyMaterialWatermark::supports($path)) {
                        $unsupported++;
                    } elseif ($dryRun) {
                        $done++;
                    } elseif ($again ? \App\Support\StudyMaterialWatermark::refresh($path) : \App\Support\StudyMaterialWatermark::protect($path)) {
                        $done++;
                    } else {
                        $failed++;
                        $this->warn("Could not watermark #{$material->id} {$material->title}: {$path}");
                        $this->line('  Why: '.(\App\Support\StudyMaterialWatermark::lastError() ?? 'the file could not be saved'));
                    }
                }
            }
        });

    $this->info(($dryRun ? 'Would watermark ' : 'Watermarked ')."{$done} files.");
    $this->line("Already watermarked: {$already}. Kinds that can't take one (old .doc/.ppt, Excel, text, zip, video): {$unsupported}. Failed: {$failed}. File missing: {$missing}.");
})->purpose('Put the SoilnWater watermark on study material files uploaded before it came in');

// Reminds the admins, on the 1st of each month, of the teachers still to be paid for their study
// material sales (Admin > Teacher Payouts)
Artisan::command('teacher-payouts:remind', function () {
    $teachers = \App\Services\TeacherPayoutService::remindAdmins();
    $this->info($teachers > 0 ? "Payouts due for {$teachers} teacher(s): admins notified." : 'No payouts due.');
})->purpose('Remind the admins of teacher payouts due for earlier months');

Schedule::command('teacher-payouts:remind')->monthlyOn(1, '09:00')->withoutOverlapping();

// Paid study material uploaded before this came in: moves its files out of reach of their direct
// address and makes its preview. Run once after deploying; running it again is harmless.
Artisan::command('study-materials:protect-paid', function () {
    $count = 0;
    \App\Models\StudyMaterial::query()->where('is_free', false)->where('price', '>', 0)->orderBy('id')->chunkById(100, function ($materials) use (&$count) {
        foreach ($materials as $material) {
            \App\Support\StudyMaterialPaidFiles::sync($material);
            \App\Support\StudyMaterialPreview::sync($material);
            $count++;
        }
    });
    $this->info("Protected {$count} paid study material(s).");
})->purpose('Protect the files of paid study material and make its previews');
