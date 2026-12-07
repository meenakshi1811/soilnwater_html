<?php

namespace App\Support;

/**
 * Whether the pages load Google Analytics and Microsoft Clarity.
 *
 * Only the live site should: the staging site (staging.*) and a local copy (localhost) would
 * otherwise send their visits, testing included, into the live reports. ANALYTICS_ENABLED in
 * .env (true / false) overrides this either way.
 */
class Analytics
{
    public static function enabled(): bool
    {
        $setting = config('services.analytics.enabled');
        if ($setting !== null && $setting !== '') {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        $host = strtolower((string) request()->getHost());

        return ! (
            $host === ''
            || str_starts_with($host, 'staging.')
            || in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
        );
    }
}
