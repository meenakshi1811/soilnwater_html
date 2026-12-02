<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Brute-force protection for one-time codes (login OTP, contact / phone verification).
 *
 *  - "otp-send" / "otp-verify" route rate limiters (per contact/session and per IP)
 *  - a wrong-code counter per issued code: after MAX_FAILED_ATTEMPTS the code is
 *    discarded and a new one has to be requested
 */
final class OtpGuard
{
    public const MAX_FAILED_ATTEMPTS = 5;

    public const TOO_MANY_FAILURES_MESSAGE = 'Too many incorrect codes. Please request a new code and try again.';

    /**
     * Error field shown by each OTP route's form when it is rate limited.
     */
    private const ROUTE_FIELDS = [
        'login.otp.send' => 'login_contact',
        'login.otp.verify' => 'otp',
        'login.verification.resend' => 'email',
        'register.contact.verify' => 'email_otp',
        'register.contact.verify.resend' => 'email_otp',
        'register.contact.verify.start' => 'email',
        'register.phone.verify.send' => 'phone_number',
        'register.phone.verify' => 'otp',
    ];

    public static function registerRateLimiters(): void
    {
        // Sending codes costs mail/SMS and floods inboxes: 3 per contact and 10 per IP every 10 minutes.
        RateLimiter::for('otp-send', function (Request $request): array {
            return [
                Limit::perMinutes(10, 3)->by('otp-send:'.self::targetKey($request))->response(self::tooManyResponse(...)),
                Limit::perMinutes(10, 10)->by('otp-send-ip:'.$request->ip())->response(self::tooManyResponse(...)),
            ];
        });

        // Checking codes: a few tries per minute per session, and a cap per IP.
        RateLimiter::for('otp-verify', function (Request $request): array {
            return [
                Limit::perMinute(10)->by('otp-verify:'.self::targetKey($request))->response(self::tooManyResponse(...)),
                Limit::perMinutes(10, 50)->by('otp-verify-ip:'.$request->ip())->response(self::tooManyResponse(...)),
            ];
        });
    }

    /**
     * Record a wrong code for the OTP stored under $otpCacheKey.
     * Returns true when the limit is reached and the code has been discarded.
     */
    public static function registerFailure(string $otpCacheKey): bool
    {
        $counterKey = self::counterKey($otpCacheKey);
        Cache::add($counterKey, 0, now()->addMinutes(30));
        $failures = (int) Cache::increment($counterKey);

        if ($failures >= self::MAX_FAILED_ATTEMPTS) {
            Cache::forget($otpCacheKey);
            Cache::forget($counterKey);

            return true;
        }

        return false;
    }

    /**
     * Call when a new code is issued (or a code was used successfully).
     */
    public static function reset(string $otpCacheKey): void
    {
        Cache::forget(self::counterKey($otpCacheKey));
    }

    private static function counterKey(string $otpCacheKey): string
    {
        return $otpCacheKey.':failures';
    }

    /**
     * The person a request is about: the contact typed in, or the user held in the
     * OTP/verification session, falling back to the session itself.
     */
    private static function targetKey(Request $request): string
    {
        foreach (['login_contact', 'email', 'phone_number'] as $field) {
            $value = $request->input($field);
            if (is_string($value) && trim($value) !== '') {
                return $field.':'.sha1(strtolower(trim($value)));
            }
        }

        if ($request->hasSession()) {
            foreach (['otp_login_user_id', 'contact_verification_user_id', 'phone_verification_user_id', 'otp_login_unknown_email'] as $sessionKey) {
                $value = $request->session()->get($sessionKey);
                if (filled($value)) {
                    return $sessionKey.':'.sha1((string) $value);
                }
            }

            return 'session:'.sha1($request->session()->getId());
        }

        return 'ip:'.$request->ip();
    }

    /**
     * @param  array<string, string|int>  $headers
     */
    private static function tooManyResponse(Request $request, array $headers): mixed
    {
        $seconds = (int) ($headers['Retry-After'] ?? 60);
        $minutes = max(1, (int) ceil($seconds / 60));
        $message = 'Too many attempts. Please try again in '.$minutes.' '.($minutes === 1 ? 'minute' : 'minutes').'.';
        $field = self::ROUTE_FIELDS[$request->route()?->getName() ?? ''] ?? 'email';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'errors' => [$field => [$message]]], 429, $headers);
        }

        return back()
            ->withErrors([$field => $message])
            ->withInput($request->except(['otp', 'email_otp', 'phone_otp', 'password', '_token']));
    }
}
