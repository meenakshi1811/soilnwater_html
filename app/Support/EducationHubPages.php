<?php

namespace App\Support;

use App\Models\EducationHubPage;
use App\Models\User;

/**
 * The Education Hub's "Who are you?" pages (/education-hub/students, /teachers, /institutions),
 * the hub hero's cards that lead to them, and their contact window: what the admin edits under
 * Admin → Education Hub Pages (table education_hub_pages), over the built-in content below.
 *
 * A link is stored as ['link' => one of LINKS' keys, 'value' => ...]: a page of the site
 * ('page:…'), the contact window ('contact', value: the email's subject), the questions further
 * down ('faqs') or any address ('url', value: the address).
 */
class EducationHubPages
{
    public const COMMON = 'common';

    /** The pages: key => [admin label, the role their sign-up is for, their route] */
    public const PAGES = [
        'students' => ['label' => 'Students & Parents', 'role' => 'student', 'route' => 'education.for-students'],
        'teachers' => ['label' => 'Teachers & Tutors', 'role' => 'teacher', 'route' => 'education.for-teachers'],
        'institutions' => ['label' => 'Institutions', 'role' => 'school', 'route' => 'education.for-institutions'],
    ];

    /** The tiles' colours (why join, quick links) */
    public const TONES = ['blue' => 'Blue', 'purple' => 'Purple', 'green' => 'Green', 'orange' => 'Orange', 'red' => 'Red'];

    /** The hub hero's cards' colours */
    public const CARD_TONES = ['blue' => 'Blue', 'purple' => 'Purple', 'green' => 'Green'];

    /** The institutions' panels' colours */
    public const PANEL_TONES = ['green' => 'Green', 'purple' => 'Purple', 'blue' => 'Blue', 'orange' => 'Orange'];

    /** Where a tile or button can lead: key => label (for the admin's lists) */
    public const LINKS = [
        'page:join' => 'Sign up for this page\'s role (signed-in visitors: their dashboard)',
        'page:login' => 'Log in (hidden for signed-in visitors)',
        'page:education_hub' => 'Education Hub',
        'page:study_materials' => 'Study Materials',
        'page:question_papers' => 'Study Materials: question papers',
        'page:courses' => 'Courses',
        'page:institutions' => 'Institutions (schools, colleges, institutes)',
        'page:schools' => 'Schools',
        'page:colleges' => 'Colleges',
        'page:institutes' => 'Institutes & coaching',
        'page:teachers' => 'Teachers & Tutors',
        'page:edu_exchange' => 'Edu Exchange',
        'page:community' => 'Community (questions & discussions)',
        'page:scholarships' => 'Scholarships',
        'page:jobs' => 'Jobs & Careers',
        'page:notices' => 'Notices & announcements',
        'page:for_students' => '"For Students" page',
        'page:for_teachers' => '"For Teachers" page',
        'page:for_institutions' => '"For Institutions" page',
        'contact' => 'Contact window (phone & email), with an email subject',
        'faqs' => 'The questions (FAQs) further down this page',
        'url' => 'Another address (type it in)',
    ];

    /** @var array<string, EducationHubPage>|null */
    private static ?array $rows = null;

    /** The admin's saved rows, read once per request (none yet, or no table yet: the built-in content) */
    private static function rows(): array
    {
        if (self::$rows === null) {
            try {
                self::$rows = EducationHubPage::query()->get()->keyBy('key')->all();
            } catch (\Throwable) {
                self::$rows = [];
            }
        }

        return self::$rows;
    }

    public static function forget(): void
    {
        self::$rows = null;
    }

    public static function row(string $key): ?EducationHubPage
    {
        return self::rows()[$key] ?? null;
    }

    /** A page's (or the shared settings') content: the admin's, over the built-in */
    public static function content(string $key): array
    {
        $saved = self::row($key)?->content;

        return array_replace(self::defaults($key), is_array($saved) ? $saved : []);
    }

    public static function common(): array
    {
        return self::content(self::COMMON);
    }

    public static function defaultPhoto(string $key): string
    {
        return 'assets/images/education-hub/audience-'.$key.'.webp';
    }

    public static function photoUrl(string $key): string
    {
        $path = self::row($key)?->photo_path;

        return asset($path && is_file(public_path($path)) ? $path : self::defaultPhoto($key));
    }

    /**
     * The hub hero's three cards.
     *
     * @return list<array{title: string, button: string, icon: string, tone: string, url: string}>
     */
    public static function cards(): array
    {
        $cards = [];
        foreach (self::PAGES as $key => $meta) {
            $card = self::content($key)['card'] ?? [];
            $cards[] = [
                'title' => (string) ($card['title'] ?? ''),
                'button' => (string) ($card['button'] ?? ''),
                'icon' => (string) ($card['icon'] ?? 'fa-circle'),
                'tone' => array_key_exists($card['tone'] ?? '', self::CARD_TONES) ? $card['tone'] : 'blue',
                'url' => route($meta['route']),
            ];
        }

        return $cards;
    }

    /**
     * A page ready for the view (frontend/education-hub/audience): its links turned into addresses
     * or contact subjects, the signed-in visitor's labels, and the sections left empty dropped.
     */
    public static function page(string $key, ?User $viewer): array
    {
        $content = self::content($key);
        $role = self::PAGES[$key]['role'];
        $link = fn (array $item): ?array => self::resolveLink($item, $viewer, $role);
        $filled = fn ($value): bool => trim((string) $value) !== '';

        $tiles = function (array $items, array $fields) use ($link): array {
            $out = [];
            foreach ($items as $item) {
                $target = $link($item);
                if ($target === null || trim((string) ($item['label'] ?? '')) === '') {
                    continue;
                }
                $tile = ['label' => (string) $item['label'], 'tone' => array_key_exists($item['tone'] ?? '', self::TONES) ? $item['tone'] : 'blue', 'icon' => self::icon($item['icon'] ?? '')];
                foreach ($fields as $field) {
                    $tile[$field] = trim((string) ($item[$field] ?? ''));
                }
                $out[] = $tile + $target;
            }

            return $out;
        };

        $collab = $content['collab'] ?? [];
        $collabItems = self::lines($collab['items'] ?? []);

        $panels = [];
        foreach ((array) ($content['panels'] ?? []) as $panel) {
            if (! $filled($panel['title'] ?? '')) {
                continue;
            }
            $panels[] = [
                'tone' => array_key_exists($panel['tone'] ?? '', self::PANEL_TONES) ? $panel['tone'] : 'green',
                'icon' => self::icon($panel['icon'] ?? ''),
                'title' => (string) $panel['title'],
                'intro' => trim((string) ($panel['intro'] ?? '')),
                'items' => self::lines($panel['items'] ?? []),
                'button' => self::button($panel['button'] ?? [], $viewer, $role),
            ];
        }

        $cta = $content['cta'] ?? [];
        $primary = self::button($cta['primary'] ?? [], $viewer, $role);
        $secondary = self::button($cta['secondary'] ?? [], $viewer, $role);

        $video = $content['video'] ?? [];
        $help = $content['help'] ?? [];

        $faqs = [];
        foreach ((array) ($content['faqs'] ?? []) as $faq) {
            if ($filled($faq['q'] ?? '') && $filled($faq['a'] ?? '')) {
                $faqs[] = ['q' => (string) $faq['q'], 'a' => (string) $faq['a']];
            }
        }

        return [
            'key' => $key,
            'tone' => $key,
            'photo' => self::photoUrl($key),
            'crumb' => (string) ($content['crumb'] ?? ''),
            'meta_title' => (string) ($content['meta_title'] ?? ''),
            'meta_description' => (string) ($content['meta_description'] ?? ''),
            'title' => (string) ($content['title'] ?? ''),
            'brand_line' => trim((string) ($content['brand_line'] ?? '')),
            'brand_word' => trim((string) ($content['brand_word'] ?? '')),
            'lead' => trim((string) ($content['lead'] ?? '')),
            'words' => self::lines($content['words'] ?? []),
            'text' => trim((string) ($content['text'] ?? '')),
            'why_title' => trim((string) ($content['why_title'] ?? '')),
            'why' => $tiles((array) ($content['why'] ?? []), ['text', 'badge']),
            'collab' => ($filled($collab['title'] ?? '') || $collabItems) ? [
                'label' => trim((string) ($collab['label'] ?? '')),
                'label_accent' => trim((string) ($collab['label_accent'] ?? '')),
                'title' => trim((string) ($collab['title'] ?? '')),
                'intro' => trim((string) ($collab['intro'] ?? '')),
                'items' => $collabItems,
            ] : null,
            'panels' => $panels,
            'cta' => ($primary || $secondary) ? ['primary' => $primary, 'secondary' => $secondary] : null,
            'video' => $filled($video['title'] ?? '') ? [
                'title' => (string) $video['title'],
                // (the admin's link, else the one in .env, EDU_HUB_VIDEO_*)
                'url' => self::safeUrl((string) ($video['url'] ?? '')) ?? (config('services.education_hub.videos.'.$key) ?: null),
            ] : null,
            'help' => $filled($help['title'] ?? '') ? [
                'title' => (string) $help['title'],
                'text' => trim((string) ($help['text'] ?? '')),
                'button' => trim((string) ($help['button'] ?? '')) ?: 'Contact Us',
                'subject' => trim((string) ($help['subject'] ?? '')) ?: 'Education Hub: '.($content['crumb'] ?? $key),
            ] : null,
            'quick_title' => trim((string) ($content['quick_title'] ?? '')),
            'quick' => $tiles((array) ($content['quick'] ?? []), []),
            'faqs_title' => trim((string) ($content['faqs_title'] ?? '')) ?: 'Frequently Asked Questions',
            'faqs' => $faqs,
        ];
    }

    /** The contact window's details, ready for the view */
    public static function contact(): array
    {
        $common = self::common();
        $phone = trim((string) ($common['phone'] ?? ''));

        return [
            'title' => trim((string) ($common['contact_title'] ?? '')) ?: 'Contact Us',
            'phone' => $phone,
            'tel' => preg_replace('/[^0-9+]/', '', $phone),
            'email' => trim((string) ($common['email'] ?? '')),
            'hours' => trim((string) ($common['hours'] ?? '')),
        ];
    }

    /** A button (label, signed-in label and icon, link), or null when it has no label or is hidden */
    private static function button(array $button, ?User $viewer, string $role): ?array
    {
        $label = trim((string) ($button['label'] ?? ''));
        $target = $label !== '' ? self::resolveLink($button, $viewer, $role) : null;
        if ($target === null) {
            return null;
        }
        $signedInLabel = trim((string) ($button['signed_in_label'] ?? ''));
        $signedInIcon = trim((string) ($button['signed_in_icon'] ?? ''));
        $icon = $viewer && $signedInIcon !== '' ? $signedInIcon : trim((string) ($button['icon'] ?? ''));

        return [
            'label' => $viewer && $signedInLabel !== '' ? $signedInLabel : $label,
            // (a button may have no icon)
            'icon' => $icon !== '' ? self::icon($icon) : '',
        ] + $target;
    }

    /**
     * A stored link as ['url' => address] or ['contact' => email subject]; null when it leads nowhere
     * for this visitor (log in, when signed in) or is not set.
     */
    public static function resolveLink(array $item, ?User $viewer, string $role): ?array
    {
        $link = (string) ($item['link'] ?? '');
        $value = trim((string) ($item['value'] ?? ''));

        if ($link === 'contact') {
            return ['contact' => $value !== '' ? $value : 'Education Hub: a question'];
        }
        if ($link === 'faqs') {
            return ['url' => '#ehApFaqs'];
        }
        if ($link === 'url') {
            $url = self::safeUrl($value);

            return $url ? ['url' => $url] : null;
        }

        $url = match ($link) {
            'page:join' => $viewer ? UserDashboard::url($viewer) : route('register', ['role' => $role]),
            'page:login' => $viewer ? null : route('login'),
            'page:education_hub' => route('education.hub'),
            'page:study_materials' => route('study-materials.notes'),
            'page:question_papers' => route('study-materials.notes', ['material_type' => 'question_papers']),
            'page:courses' => route('education.courses'),
            'page:institutions' => route('institutions.index'),
            'page:schools' => route('schools.index'),
            'page:colleges' => route('colleges.index'),
            'page:institutes' => route('institutes.index'),
            'page:teachers' => route('educator.index'),
            'page:edu_exchange' => route('edu-exchange.index'),
            'page:community' => route('community.index'),
            'page:scholarships' => route('education.scholarships'),
            'page:jobs' => route('education.jobs'),
            'page:notices' => route('education.notices'),
            'page:for_students' => route('education.for-students'),
            'page:for_teachers' => route('education.for-teachers'),
            'page:for_institutions' => route('education.for-institutions'),
            default => null,
        };

        return $url ? ['url' => $url] : null;
    }

    /** An address a link may lead to: http(s)://…, /a/path or #a-section; null otherwise */
    public static function safeUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~^https?://[^\s<>"]+$~i', $url) || preg_match('~^/(?!/)[^\s<>"]*$~', $url) || preg_match('~^#[A-Za-z][\w-]*$~', $url)) {
            return $url;
        }

        return null;
    }

    /** A Font Awesome icon's name (fa-…), or a plain circle */
    public static function icon(mixed $icon): string
    {
        $icon = trim((string) $icon);

        return preg_match('/^fa-[a-z0-9-]+$/', $icon) ? $icon : 'fa-circle';
    }

    /** A list of short lines: a stored list, or text with one per line */
    public static function lines(mixed $value): array
    {
        $lines = is_array($value) ? $value : preg_split('/\R/', (string) $value);

        return array_values(array_filter(array_map(fn ($line) => trim((string) $line), $lines), fn (string $line) => $line !== ''));
    }

    /** Every key a page's content has (each section empty) */
    public static function blank(): array
    {
        $button = ['label' => '', 'signed_in_label' => '', 'icon' => '', 'signed_in_icon' => '', 'link' => 'page:join', 'value' => ''];

        return [
            'card' => ['title' => '', 'button' => '', 'icon' => 'fa-circle', 'tone' => 'blue'],
            'crumb' => '',
            'meta_title' => '',
            'meta_description' => '',
            'title' => '',
            'brand_line' => '',
            'brand_word' => '',
            'lead' => '',
            'words' => [],
            'text' => '',
            'why_title' => '',
            'why' => [],
            'collab' => ['label' => 'Collaborate', 'label_accent' => 'with Us', 'title' => '', 'intro' => '', 'items' => []],
            'panels' => [],
            'cta' => ['primary' => $button, 'secondary' => $button],
            'video' => ['title' => '', 'url' => ''],
            'help' => ['title' => '', 'text' => '', 'button' => 'Contact Us', 'subject' => ''],
            'quick_title' => '',
            'quick' => [],
            'faqs_title' => 'Frequently Asked Questions',
            'faqs' => [],
        ];
    }

    /** The built-in content of a page (or of the shared settings) */
    public static function defaults(string $key): array
    {
        if ($key === self::COMMON) {
            return [
                'who_title' => 'Who Are You?',
                'contact_title' => 'Contact SoilnWater',
                'phone' => '+91 7055533011',
                'email' => 'soilnwaterworld@gmail.com',
                'hours' => 'Mon–Sat, 9 AM – 6 PM IST',
            ];
        }

        $tile = fn (string $label, string $text, string $icon, string $tone, string $link, string $value = '', string $badge = ''): array
            => compact('label', 'text', 'icon', 'tone', 'badge', 'link', 'value');
        $quick = fn (string $label, string $icon, string $tone, string $link, string $value = ''): array
            => compact('label', 'icon', 'tone', 'link', 'value');
        $button = fn (string $label, string $icon, string $link, string $value = '', string $signedInLabel = '', string $signedInIcon = ''): array
            => ['label' => $label, 'signed_in_label' => $signedInLabel, 'icon' => $icon, 'signed_in_icon' => $signedInIcon, 'link' => $link, 'value' => $value];
        $none = $button('', '', 'page:join');

        $pages = [
            'students' => [
                'card' => ['title' => 'Are You a Student?', 'button' => 'Learn & Explore', 'icon' => 'fa-graduation-cap', 'tone' => 'blue'],
                'crumb' => 'For Students',
                'meta_title' => 'For Students & Parents',
                'meta_description' => 'Study materials, previous year papers, courses, schools, colleges, teachers and tutors, Edu Exchange and scholarships for students and parents on SoilnWater.',
                'title' => 'Are You a Student?',
                'brand_line' => 'Discover, Learn, Grow and Succeed with',
                'brand_word' => 'SoilnWater',
                'why_title' => 'Why Join as a Student?',
                'why' => [
                    $tile('Access Study Materials', 'Notes, worksheets and reference resources', 'fa-book', 'red', 'page:study_materials'),
                    $tile('Previous Year Papers', 'Question papers and solved papers', 'fa-file-lines', 'blue', 'page:question_papers'),
                    $tile('Explore Courses', 'Discover learning and skill courses', 'fa-laptop', 'blue', 'page:courses'),
                    $tile('Find Institutions', 'Search schools, colleges and institutes', 'fa-school', 'green', 'page:institutions'),
                    $tile('Find Teachers & Tutors', 'Connect for academic support and guidance', 'fa-chalkboard-user', 'purple', 'page:teachers'),
                    $tile('Edu Exchange', 'Buy, sell, donate or exchange books, uniforms and more', 'fa-arrows-rotate', 'orange', 'page:edu_exchange'),
                    $tile('Ask a Question', 'Get help from teachers and the community', 'fa-users', 'blue', 'page:community', '', '?'),
                    $tile('Events & Opportunities', 'Competitions, workshops, scholarships and more', 'fa-calendar-check', 'orange', 'page:scholarships'),
                ],
                'cta' => [
                    'primary' => $button('Register as a Student / Parent', 'fa-user-plus', 'page:join', '', 'Go to My Dashboard', 'fa-gauge'),
                    'secondary' => $button('Login', 'fa-right-to-bracket', 'page:login'),
                ],
                'video' => ['title' => 'How SoilnWater Helps Students', 'url' => ''],
                'help' => ['title' => 'Need Help?', 'text' => 'Have a question or need assistance? Get in touch with us.', 'button' => 'Contact Us', 'subject' => 'Education Hub: a question from a student / parent'],
                'quick_title' => 'Quick Links',
                'quick' => [
                    $quick('Study Materials', 'fa-book-open', 'blue', 'page:study_materials'),
                    $quick('Find Institutions', 'fa-building-columns', 'purple', 'page:institutions'),
                    $quick('Find Teachers', 'fa-users', 'green', 'page:teachers'),
                    $quick('Edu Exchange', 'fa-arrows-rotate', 'orange', 'page:edu_exchange'),
                    $quick('Events & Opportunities', 'fa-calendar-days', 'green', 'page:scholarships'),
                ],
            ],

            'teachers' => [
                'card' => ['title' => 'Are You a Teacher / Tutor?', 'button' => 'Teach & Connect', 'icon' => 'fa-chalkboard-user', 'tone' => 'purple'],
                'crumb' => 'For Teachers / Tutors',
                'meta_title' => 'For Teachers & Tutors',
                'meta_description' => 'Join SoilnWater to teach, share resources, reach more learners and collaborate with schools and colleges.',
                'title' => 'Are You a Teacher / Tutor?',
                'lead' => 'Share Your Knowledge. Expand Your Reach.',
                'text' => 'Join SoilnWater to teach, share resources, reach more learners and collaborate with schools and colleges.',
                'why_title' => 'Benefits for Teachers & Tutors',
                'why' => [
                    $tile('Create Your Professional Profile', 'Showcase your qualifications, subjects and experience.', 'fa-id-card', 'blue', 'page:join'),
                    $tile('Promote Your Classes', 'Increase visibility and reach more students (online or offline).', 'fa-bullhorn', 'purple', 'page:join'),
                    $tile('Share Study Resources', 'Upload notes, assignments, question papers, solved papers and more.', 'fa-book-open', 'purple', 'page:join'),
                    $tile('Connect with Learners', 'Be discovered by students, parents and educational institutes.', 'fa-users', 'blue', 'page:teachers'),
                    $tile('Grow Your Opportunities', 'Explore teaching, content creation and collaboration opportunities.', 'fa-calendar-check', 'orange', 'page:jobs'),
                ],
                'collab' => [
                    'label' => 'Collaborate',
                    'label_accent' => 'with Us',
                    'title' => 'Let\'s Work Together to Support Better Learning!',
                    'intro' => 'Partner with SoilnWater as an educator to:',
                    'items' => [
                        'Promote your classes, courses and teaching services.',
                        'Contribute and upload school / college question papers, assignments, notes, solved papers and study material.',
                        'Create subject resources and topic-wise learning content.',
                        'Participate in webinars, workshops and educational initiatives.',
                    ],
                ],
                'cta' => [
                    'primary' => $button('Register as a Teacher / Tutor', 'fa-user-plus', 'page:join', '', 'Go to My Dashboard', 'fa-gauge'),
                    'secondary' => $button('Become a Collaboration Partner', 'fa-handshake', 'contact', 'Education Hub: becoming a collaboration partner (teacher / tutor)'),
                ],
                'video' => ['title' => 'SoilnWater Education Hub for Teachers', 'url' => ''],
                'help' => ['title' => 'Need Help or Have a Proposal?', 'text' => 'Discuss your classes, content contributions or collaboration ideas with our team.', 'button' => 'Contact Us', 'subject' => 'Education Hub: a question or proposal from a teacher / tutor'],
                'quick_title' => 'Quick Links',
                'quick' => [
                    $quick('Teacher Registration', 'fa-user', 'blue', 'page:join'),
                    $quick('Upload Study Material', 'fa-book-open', 'purple', 'page:join'),
                    $quick('Promote Your Classes', 'fa-bullhorn', 'red', 'page:join'),
                    $quick('Events & Webinars', 'fa-calendar-check', 'orange', 'page:community'),
                    $quick('Collaboration Enquiry', 'fa-handshake', 'blue', 'contact', 'Education Hub: collaboration enquiry (teacher / tutor)'),
                    $quick('FAQs', 'fa-circle-question', 'purple', 'faqs'),
                ],
                'faqs' => [
                    ['q' => 'How do I register as a teacher or tutor?', 'a' => 'Tap "Register as a Teacher / Tutor", fill in your details and verify your email and mobile number. Your account opens right away on your dashboard, where you complete your public profile (photo, subjects, classes, qualifications) so students and parents can find you.'],
                    ['q' => 'What can I show on my profile?', 'a' => 'Your subjects and classes, qualifications and experience, and your tuition: home, online or at your centre, with fees and timings.'],
                    ['q' => 'How do I share notes and question papers?', 'a' => 'From your dashboard, open Study Materials and upload notes, worksheets, assignments, question papers or solved papers. They are checked before they appear in the library.'],
                    ['q' => 'How will students contact me?', 'a' => 'Students and parents can send an enquiry from your profile. You see and answer them in your dashboard.'],
                    ['q' => 'How can I collaborate with SoilnWater?', 'a' => 'Tap "Become a Collaboration Partner" or "Contact Us" and tell us about your classes, content or idea. Our team will get back to you.'],
                ],
            ],

            'institutions' => [
                'card' => ['title' => 'Are You an Institution?', 'button' => 'Promote & Grow', 'icon' => 'fa-school', 'tone' => 'green'],
                'crumb' => 'For Institutions',
                'meta_title' => 'For Schools, Colleges & Institutes',
                'meta_description' => 'A dedicated platform for schools, colleges, coaching centres and educational institutes: showcase, promote, engage and grow with SoilnWater.',
                'title' => 'Are You an Educational Institution?',
                'words' => ['Showcase', 'Promote', 'Engage', 'Grow'],
                'text' => 'A dedicated platform for Schools, Colleges, Coaching Centres and Educational Institutes.',
                'why_title' => 'Why List Your Institution on SoilnWater?',
                'why' => [
                    $tile('Create Your Profile', 'A dedicated page for your institution.', 'fa-id-card', 'blue', 'page:join'),
                    $tile('Showcase Programmes', 'Highlight courses, facilities and unique offerings.', 'fa-book', 'red', 'page:courses'),
                    $tile('Promote Admissions', 'Share admission updates, notices and opportunities.', 'fa-bullhorn', 'red', 'page:notices'),
                    $tile('Connect with Students & Parents', 'Increase visibility and build a stronger community.', 'fa-users', 'blue', 'page:institutions'),
                    $tile('Share Events & Activities', 'Publish events, workshops, achievements and more.', 'fa-calendar-check', 'orange', 'page:notices'),
                ],
                'panels' => [
                    [
                        'tone' => 'green',
                        'icon' => 'fa-school',
                        'title' => 'Institutional Listing',
                        'intro' => 'Create your institution\'s profile and showcase what makes it special.',
                        'items' => [
                            'Institution details, infrastructure & facilities',
                            'Courses, programmes and specialisations',
                            'Photos, videos and brochures',
                            'Contact information and location',
                            'Announcements, circulars and updates',
                        ],
                        'button' => $button('Register Your Institution', 'fa-pen-to-square', 'page:join', '', 'Go to My Dashboard'),
                    ],
                    [
                        'tone' => 'purple',
                        'icon' => 'fa-handshake',
                        'title' => 'Education Partnership Programme',
                        'intro' => 'Let\'s collaborate to create greater learning opportunities and wider impact.',
                        'items' => [
                            'Promote courses, programmes and admissions',
                            'Share question papers, assignments, notes & resources',
                            'Co-create learning content and educational projects',
                            'Organise webinars, workshops and events',
                            'Featured articles, success stories and initiatives',
                        ],
                        'button' => $button('Explore Partnership Opportunities', 'fa-handshake', 'contact', 'Education Hub: Education Partnership Programme'),
                    ],
                ],
                'cta' => ['primary' => $none, 'secondary' => $none],
                'video' => ['title' => 'How SoilnWater Supports Educational Institutions', 'url' => ''],
                'help' => ['title' => 'Discuss & Collaborate with Us', 'text' => 'Have a question, partnership proposal or need assistance? Our team is here to help.', 'button' => 'Contact Us', 'subject' => 'Education Hub: a question from an institution'],
                'quick_title' => 'Explore More',
                'quick' => [
                    $quick('Institution Registration', 'fa-building-columns', 'blue', 'page:join'),
                    $quick('Upload Study Resources', 'fa-book-open', 'purple', 'page:join'),
                    $quick('Events & Announcements', 'fa-calendar-check', 'orange', 'page:notices'),
                    $quick('Promotional Opportunities', 'fa-bullhorn', 'red', 'contact', 'Education Hub: promotional opportunities for an institution'),
                    $quick('Partnership Enquiry', 'fa-users', 'blue', 'contact', 'Education Hub: partnership enquiry (institution)'),
                    $quick('FAQs', 'fa-circle-question', 'purple', 'faqs'),
                ],
                'faqs' => [
                    ['q' => 'Who can list on SoilnWater?', 'a' => 'Schools, colleges, coaching centres and educational institutes. Choose your type (school, college or institute) on the sign-up form.'],
                    ['q' => 'What can we show on our page?', 'a' => 'Notices, courses, facilities, faculty, a photo gallery, achievements, results, events, jobs and scholarships, with your contact details and location.'],
                    ['q' => 'When does our page go live?', 'a' => 'As soon as you sign up and verify your email and mobile number. You land on your dashboard, where you complete your page: logo, about, board or university, classes and facilities.'],
                    ['q' => 'How do we share admission updates and notices?', 'a' => 'Post them from your dashboard. They appear on your page and in the Education Hub\'s notices.'],
                    ['q' => 'How does the Education Partnership Programme work?', 'a' => 'Tap "Explore Partnership Opportunities" or "Contact Us" and tell us what you have in mind. Our team will get back to you.'],
                ],
            ],
        ];

        return array_replace(self::blank(), $pages[$key] ?? []);
    }

    /**
     * The why-join grid's columns (phones under 360px, phones and tablets, wide screens from 1200px)
     * and, for each tile, whether it has a line on its left and on its top at each width.
     *
     * @return array{cols: array{s: int, m: int, w: int}, cells: list<string>}
     */
    public static function whyGrid(int $count): array
    {
        $count = max(1, $count);
        $m = $count <= 5 ? $count : (int) ceil($count / 2);
        if ($m > 5) {
            $m = (int) ceil($count / 3);
        }
        $w = $count <= 8 ? $count : (int) ceil($count / 2);
        $s = $m === 5 ? 3 : $m;

        $cells = [];
        for ($i = 0; $i < $count; $i++) {
            $vars = [];
            foreach (['s' => $s, 'm' => $m, 'w' => $w] as $size => $cols) {
                $vars[] = '--bl-'.$size.': '.($i % $cols === 0 ? '0' : '1px');
                $vars[] = '--bt-'.$size.': '.($i >= $cols ? '1px' : '0');
            }
            $cells[] = implode('; ', $vars);
        }

        return ['cols' => compact('s', 'm', 'w'), 'cells' => $cells];
    }
}
