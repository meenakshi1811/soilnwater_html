<?php

namespace App\Support;

use App\Mail\EducationWelcomeMail;
use App\Mail\NewEducationRegistrationMail;
use App\Models\User;
use App\Services\PortalNotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sign-up for the Education Hub's people: students, teachers / tutors, schools, colleges and
 * institutes. No admin approval: once they verify their email and phone (the OTPs after the
 * sign-up form) the account is approved, they get a welcome mail, the admin a notice (portal and
 * mail), and they land on their dashboard, which asks them to complete their public profile.
 */
class EducationOnboarding
{
    /** Session flag: just signed up, show the "complete your profile" popup as a welcome */
    public const WELCOME_SESSION_KEY = 'profile_completion.welcome';

    /** Is this one of the Education Hub's roles (not a book seller, not a child a parent manages)? */
    public static function applies(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isStudent()) {
            return ! $user->isParentManagedChild();
        }

        return $user->isEducator() || $user->isEducationalInstitution();
    }

    /** Has the account's own profile (teacher, school…) been turned down by the admin? */
    public static function isRejected(User $user): bool
    {
        return match (true) {
            $user->isEducator() => (bool) $user->educator?->isRejected(),
            $user->isEducationalInstitution() => (bool) $user->institute?->isRejected(),
            default => false,
        };
    }

    /**
     * Approve the teacher's or institution's profile if it is still pending (never one the admin
     * rejected). Students have no approval. Returns true if it was approved now.
     */
    public static function activate(User $user): bool
    {
        if (! self::applies($user)) {
            return false;
        }

        $profile = match (true) {
            $user->isEducator() => $user->educator,
            $user->isEducationalInstitution() => $user->institute,
            default => null,
        };

        if (! $profile || $profile->status !== 'pending') {
            return false;
        }

        // (approved_by stays empty: no admin approved it; the "Verified" badge stays the admin's)
        $profile->forceFill([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => null,
        ])->save();

        return true;
    }

    /** The welcome mail to them, and the "new user" notice to the admin (portal and mail) */
    public static function welcome(User $user): void
    {
        $role = self::roleLabel($user);
        $name = self::displayName($user);

        self::send($user->email, new EducationWelcomeMail(
            name: $name,
            roleLabel: $role,
            role: self::roleKey($user),
            dashboardUrl: UserDashboard::url($user),
            profileUrl: ProfileCompletion::editUrl($user),
            publicUrl: ProfileCompletion::publicUrl($user),
        ));

        $adminUrl = self::adminUrl($user);
        PortalNotificationService::notifyAdmins(
            'New '.$role.' registered',
            $name.' ('.$user->email.') signed up as a '.$role.' and verified their email and phone. The account is active (approved automatically).',
            $adminUrl,
            'registration'
        );

        $adminEmail = config('services.email.admin_email') ?: User::query()->where('role', 'admin')->value('email');
        self::send($adminEmail, new NewEducationRegistrationMail(
            name: $name,
            roleLabel: $role,
            details: array_filter([
                'Name' => $name,
                'Signed up as' => $role,
                'Email' => $user->email,
                'Phone' => $user->phone_number,
                'City' => $user->city,
                'Registered on' => $user->created_at?->timezone(config('app.timezone'))->format('d M Y, h:i A'),
            ], fn ($value) => filled($value)),
            adminUrl: $adminUrl,
        ));
    }

    public static function roleKey(User $user): string
    {
        return match (true) {
            $user->isStudent() => 'student',
            $user->isEducator() => 'teacher',
            default => 'institution',
        };
    }

    public static function roleLabel(User $user): string
    {
        return match (true) {
            $user->isStudent() => 'Student',
            $user->isEducator() => 'Teacher / Tutor',
            default => SchoolInstituteHelper::label($user->role),
        };
    }

    public static function displayName(User $user): string
    {
        return (string) (match (true) {
            $user->isEducator() => $user->educator?->display_name,
            $user->isEducationalInstitution() => $user->institute?->institution_name,
            default => null,
        } ?: $user->full_name ?: $user->name);
    }

    /** Where the admin sees the new account */
    private static function adminUrl(User $user): ?string
    {
        try {
            return match (true) {
                $user->isEducator() && $user->educator => route('admin.educators.show', $user->educator),
                $user->isEducationalInstitution() && $user->institute => SchoolInstituteHelper::adminShowRoute($user->institute),
                default => route('admin.users.index'),
            };
        } catch (\Throwable) {
            return null;
        }
    }

    private static function send(?string $to, \Illuminate\Mail\Mailable $mail): void
    {
        if (! $to || User::isPlaceholderEmail($to) || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Education sign-up email failed', ['to' => $to, 'mail' => $mail::class, 'error' => $e->getMessage()]);
        }
    }
}
