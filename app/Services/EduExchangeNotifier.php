<?php

namespace App\Services;

use App\Mail\EduExchangeNoticeMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Edu Exchange's notices, each both in the portal (with the phone notification) and by email:
 * to the member (user()) or to the admins (admins(): the portal's admins, and the admin email).
 * A failed email is logged and never stops the action that sent it.
 */
final class EduExchangeNotifier
{
    /**
     * @param  array<string, string>  $details  (label => value, in the email)
     */
    public static function user(?User $user, string $title, string $message, ?string $url = null, string $category = 'reviewed', ?string $actionText = null, array $details = []): void
    {
        if (! $user) {
            return;
        }

        PortalNotificationService::notifyUser($user, $title, $message, $url, $category);
        self::mail($user->email, $title, $message, $url, $actionText, $details, $user->full_name ?: $user->name);
    }

    /**
     * @param  array<string, string>  $details
     */
    public static function admins(string $title, string $message, ?string $url = null, string $category = 'approval', array $details = []): void
    {
        PortalNotificationService::notifyAdmins($title, $message, $url, $category);

        $adminEmail = config('services.email.admin_email') ?: User::query()->where('role', 'admin')->value('email');
        self::mail($adminEmail, $title, $message, $url, 'Open in admin', $details);
    }

    /**
     * @param  array<string, string>  $details
     */
    public static function mail(?string $to, string $title, string $message, ?string $url = null, ?string $actionText = null, array $details = [], ?string $name = null): void
    {
        if (! $to || User::isPlaceholderEmail($to) || str_ends_with(strtolower($to), '.invalid') || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($to)->send(new EduExchangeNoticeMail($title, $message, $url, $actionText, $details, $name));
        } catch (\Throwable $e) {
            Log::warning('Edu Exchange notice email failed', ['to' => $to, 'title' => $title, 'error' => $e->getMessage()]);
        }
    }
}
