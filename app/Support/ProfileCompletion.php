<?php

namespace App\Support;

use App\Models\Educator;
use App\Models\Employee;
use App\Models\Institute;
use App\Models\User;

/**
 * How complete the profile of a student, teacher / tutor or institution is: the percentage the
 * dashboards show, and the main things still missing, which the "complete your profile" popup lists.
 */
class ProfileCompletion
{
    /**
     * @return array{percent: int, missing: list<string>, edit_url: string, public_url: ?string, role: string}|null
     */
    public static function forUser(?User $user): ?array
    {
        if (! EducationOnboarding::applies($user)) {
            return null;
        }

        [$percent, $missing] = match (true) {
            $user->isEducator() && $user->educator => [self::educatorPercent($user->educator), self::educatorMissing($user->educator)],
            $user->isEducationalInstitution() && $user->institute => [self::institutePercent($user->institute), self::instituteMissing($user->institute)],
            $user->isStudent() => self::student($user),
            default => [100, []],
        };

        return [
            'percent' => $percent,
            'missing' => $missing,
            'edit_url' => self::editUrl($user),
            'public_url' => self::publicUrl($user),
            'role' => EducationOnboarding::roleKey($user),
        ];
    }

    /** Session flag: the popup was shown in this session (it asks once per session) */
    public const SHOWN_SESSION_KEY = 'profile_completion.shown';

    /**
     * The "complete your profile" popup for the page being shown: on the first page they see after
     * signing in (where the login takes them: the page they came from, the homepage, their
     * dashboard), once a session while the main things are still missing; right after signing up,
     * on their dashboard as a welcome. Never on the page where they complete it.
     *
     * @return array{percent: int, missing: list<string>, edit_url: string, public_url: ?string, role: string, welcome: bool, name: string}|null
     */
    public static function popup(User|Employee|null $user): ?array
    {
        // Employees of the admin team have no public profile to complete
        if ($user instanceof Employee) {
            return null;
        }

        if (! EducationOnboarding::applies($user) || ! request()->isMethod('GET') || request()->ajax()) {
            return null;
        }

        $welcome = (bool) session()->get(EducationOnboarding::WELCOME_SESSION_KEY, false);
        if (! $welcome && session()->has(self::SHOWN_SESSION_KEY)) {
            return null;
        }

        $completion = self::forUser($user);
        if (! $completion || self::isEditPage($completion['edit_url'])) {
            return null;
        }

        session()->forget(EducationOnboarding::WELCOME_SESSION_KEY);
        session()->put(self::SHOWN_SESSION_KEY, true);

        if (! $welcome && $completion['missing'] === []) {
            return null;
        }

        $name = trim(EducationOnboarding::displayName($user));

        return $completion + [
            'welcome' => $welcome,
            'name' => $user->isStudent() || $user->isEducator() ? (explode(' ', $name)[0] ?: $name) : $name,
        ];
    }

    private static function isEditPage(string $editUrl): bool
    {
        return rtrim(strtok($editUrl, '?') ?: $editUrl, '/') === rtrim(request()->url(), '/');
    }

    /** Where they complete it */
    public static function editUrl(User $user): string
    {
        return match (true) {
            $user->isEducator() => route('educator.profile.edit'),
            $user->isEducationalInstitution() => SchoolInstituteHelper::routeForPrefix($user->portalRoutePrefix(), 'profile.edit'),
            default => route('user.profile.edit'),
        };
    }

    /** Their public page, if they have one (students do not) */
    public static function publicUrl(User $user): ?string
    {
        try {
            return match (true) {
                $user->isEducator() && $user->educator?->slug => $user->educator->publicUrl(),
                $user->isEducationalInstitution() && $user->institute?->slug => $user->institute->publicUrl(),
                default => null,
            };
        } catch (\Throwable) {
            return null;
        }
    }

    /** The teacher's dashboard figure (all the fields of the public profile) */
    public static function educatorPercent(Educator $educator): int
    {
        return self::percentOf([
            $educator->display_name,
            $educator->profile_photo,
            $educator->professional_headline,
            $educator->associated_institute,
            $educator->city,
            $educator->pincode,
            $educator->residential_address,
            $educator->about,
            $educator->subjects,
            $educator->classes,
            $educator->qualifications,
            $educator->experiences,
            $educator->teaching_modes,
            $educator->languages,
            $educator->availability,
            $educator->take_tuitions ? $educator->normalizedTuitionBatches() : null,
            $educator->years_experience > 0,
            $educator->phone,
            $educator->email,
        ]);
    }

    /** @return list<string> */
    public static function educatorMissing(Educator $educator): array
    {
        $headline = trim((string) $educator->professional_headline);

        return self::missing([
            'Profile photo' => $educator->profile_photo,
            'Headline (e.g. "Maths teacher")' => $headline !== '' && $headline !== 'Teacher / Tutor',
            'About you' => $educator->about,
            'Subjects you teach' => $educator->subjects,
            'Classes you teach' => $educator->classes,
            'Qualifications' => $educator->qualifications,
            'Teaching experience' => $educator->years_experience > 0 || filled($educator->experiences),
        ]);
    }

    /** The institution's dashboard figure */
    public static function institutePercent(Institute $institute): int
    {
        return self::percentOf([
            $institute->institution_name,
            $institute->logo,
            $institute->institution_type,
            // (the university counts for colleges and institutes; a school's board is optional)
            ...($institute->usesUniversityAffiliation() ? [$institute->university_affiliation] : []),
            $institute->city,
            $institute->pincode,
            $institute->address,
            $institute->about,
            $institute->grades_offered,
            $institute->facilities,
            $institute->phone,
            $institute->email,
        ]);
    }

    /** @return list<string> */
    public static function instituteMissing(Institute $institute): array
    {
        $usesUniversity = $institute->usesUniversityAffiliation();

        return self::missing([
            'Logo' => $institute->logo,
            'About your '.strtolower(SchoolInstituteHelper::label($institute->user?->role)) => $institute->about,
            ($usesUniversity ? 'University affiliation' : 'Board (CBSE, ICSE, State…)') => $usesUniversity ? $institute->university_affiliation : $institute->board_affiliation,
            ($usesUniversity ? 'Courses / classes offered' : 'Classes offered') => $institute->grades_offered,
            'Facilities' => $institute->facilities,
            'State' => $institute->state,
        ]);
    }

    /**
     * A student's account: the sign-up details and their study details (class, board, school,
     * subjects), which their dashboard shows.
     *
     * @return array{0: int, 1: list<string>}
     */
    private static function student(User $user): array
    {
        $study = $user->studentDetails();
        $items = [
            'Profile photo' => $user->profile_image,
            'Class / grade' => $study['class_grade'],
            'Board (CBSE, ICSE, State…)' => $study['board'],
            'School / college' => $study['school_name'],
            'Subjects you study' => $study['subjects'],
            'State' => $user->state,
        ];

        $basics = [$user->full_name ?: $user->name, $user->email, $user->phone_number, $user->city, $user->address, $user->pincode];

        return [self::percentOf([...$basics, ...array_values($items)]), self::missing($items)];
    }

    private static function percentOf(array $fields): int
    {
        $filled = collect($fields)->filter(fn ($value) => self::isFilled($value))->count();

        return (int) round(($filled / max(count($fields), 1)) * 100);
    }

    /**
     * @param  array<string, mixed>  $items  label => value
     * @return list<string>
     */
    private static function missing(array $items): array
    {
        return array_values(array_keys(array_filter($items, fn ($value) => ! self::isFilled($value))));
    }

    private static function isFilled(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_array($value)) {
            return count(array_filter($value, fn ($item) => filled($item))) > 0;
        }

        return filled($value);
    }
}
