<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\EduDonation;
use App\Models\Educator;
use App\Models\EducatorNotice;
use App\Models\Institute;
use App\Models\InstituteJob;
use App\Models\InstituteMaterial;
use App\Models\InstituteNotice;
use App\Models\InstituteScholarship;
use App\Models\StudyMaterial;
use App\Support\ImageThumbnail;
use App\Support\InstituteCourseWings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Education & Knowledge Hub (/education-hub): a starting point to study materials, teachers,
 * schools, colleges, institutes, jobs and notices, with live counts and listings.
 */
class EducationHubController extends Controller
{
    /** Kinds of notice (who posted it): kind => [tab label, icon, tone, one of them] */
    public const NOTICE_KINDS = [
        'school' => ['Schools', 'fa-school', 'blue', 'School'],
        'college' => ['Colleges', 'fa-graduation-cap', 'purple', 'College'],
        'institute' => ['Institutes', 'fa-building-columns', 'green', 'Institute'],
        'teacher' => ['Teachers & Tutors', 'fa-chalkboard-user', 'orange', 'Teacher'],
    ];

    /** Who offers a course (the courses page's tabs): kind => [tab label, icon, tone, one of them] */
    public const COURSE_KINDS = [
        'college' => ['Colleges', 'fa-graduation-cap', 'purple', 'College'],
        'university' => ['Universities', 'fa-building-columns', 'blue', 'University'],
        'institute' => ['Institutes & Coaching', 'fa-chalkboard-user', 'orange', 'Institute'],
    ];

    /**
     * What a notice is about, from words in its title (first match wins): [pattern, label, icon, tone].
     * Its icon in Announcements & Updates; a notice matching none keeps the icon of who posted it.
     */
    public const NOTICE_TOPICS = [
        ['/olympiad|competition|contest|quiz|hackathon|championship/i', 'Competition', 'fa-trophy', 'amber'],
        ['/\bexam|date ?sheet|\bresults?\b|\btests?\b|\bboards?\b|time ?table/i', 'Examinations', 'fa-calendar-days', 'orange'],
        ['/admission|enrol|apply|application/i', 'Admissions', 'fa-graduation-cap', 'purple'],
        ['/webinar|workshop|seminar|event|\bfest|celebrat|annual day|sports day|\bmeet|ceremony|function/i', 'Event', 'fa-users', 'purple'],
        ['/holiday|vacation|closed|leave/i', 'Holiday', 'fa-umbrella-beach', 'teal'],
        ['/batch|class(es)? (start|begin)|registration|course/i', 'Batches & Courses', 'fa-book-open', 'blue'],
    ];

    /** Trending Study Materials' tabs: key => [label, the material types it shows, icon, the cards' picture tint] */
    public const TRENDING_TABS = [
        'question_papers' => ['Question Papers', ['question_papers'], 'fa-file-lines', 'blue'],
        'notes' => ['Study Notes', ['notes'], 'fa-file-pen', 'green'],
        'worksheets' => ['Worksheets', ['worksheets'], 'fa-table-list', 'purple'],
        'assignments' => ['Assignments', ['assignments'], 'fa-clipboard-list', 'orange'],
        'sample_papers' => ['Solved Papers', ['sample_papers'], 'fa-file-circle-check', 'pink'],
        'reference_books' => ['Reference Books', ['reference_books', 'study_guides'], 'fa-book', 'teal'],
        'videos' => ['Videos & Audio', ['videos', 'audio'], 'fa-photo-film', 'sky'],
    ];

    public function index(): View
    {
        $publicMaterials = StudyMaterial::query()->approved()->publiclyListed();

        return view('frontend.education-hub.index', [
            'stats' => [
                ['label' => 'Study Materials', 'count' => (clone $publicMaterials)->count(), 'icon' => 'fa-book-open', 'tone' => 'blue', 'url' => route('study-materials.notes')],
                ['label' => 'Teachers & Tutors', 'count' => Educator::query()->approved()->count(), 'icon' => 'fa-users', 'tone' => 'green', 'url' => route('educator.index')],
                ['label' => 'Institutions', 'count' => Institute::query()->approved()->educational()->count(), 'icon' => 'fa-building-columns', 'tone' => 'purple', 'url' => route('institutions.index')],
                ['label' => 'Jobs & Opportunities', 'count' => $this->openJobsQuery()->count(), 'icon' => 'fa-briefcase', 'tone' => 'orange', 'url' => route('education.jobs')],
            ],
            'trendingTabs' => $this->trendingTabs($publicMaterials, 10),
            'topTeachers' => $this->topTeachers(5),
            'institutionRows' => $this->institutionRows(),
            // (all active ones, newest first, moving upward in the box)
            'announcements' => $this->announcements()->take(50)->values(),
            'openJobsCount' => $this->openJobsQuery()->count(),
            'eduExchangeStats' => $this->eduExchangeStats(),
        ]);
    }

    /**
     * The Edu Exchange box's numbers, counted like the Edu Exchange page: the items listed (schools',
     * shops' and members' listings for sale, donation or exchange), the free ones among them, and
     * the requests (Wanted Items). Counted at most every 10 minutes.
     *
     * @return array{listings: int, donations: int, wanted: int}
     */
    private function eduExchangeStats(): array
    {
        return Cache::remember('education_hub.edu_exchange_stats', now()->addMinutes(10), function (): array {
            $shopItems = fn () => InstituteMaterial::query()
                ->publiclyVisible()
                ->whereHas('institute', fn (Builder $institute) => $institute->where('status', 'approved'));

            return [
                'listings' => $shopItems()->count() + EduDonation::query()->offers()->publiclyVisible()->count(),
                'donations' => $shopItems()->where('listing_type', 'donate')->count() + EduDonation::query()->donations()->publiclyVisible()->count(),
                'wanted' => EduDonation::query()->requests()->publiclyVisible()->count(),
            ];
        });
    }

    /**
     * The hub's "Who are you?" pages (the hero's cards): for students and parents, teachers and
     * tutors, and schools, colleges and institutes. Each has a hero, why join (a row of what the
     * hub offers them), how to sign up, a video, contact, quick links and, for teachers and
     * institutions, a few questions answered.
     * ($audience: students | teachers | institutions, from the route)
     *
     * A link is ['url' => ...], or ['contact' => subject] for the contact window (there is no
     * contact page: phone and email), or ['url' => '#ehApFaqs'] for the questions further down.
     */
    public function audience(string $audience): View
    {
        $viewer = auth()->user();
        $dashboard = $viewer ? \App\Support\UserDashboard::url($viewer) : null;
        // signed in: their dashboard; otherwise the sign-up form for that role
        $join = fn (string $role): string => $dashboard ?? route('register', ['role' => $role]);
        $video = fn (string $key): ?string => config('services.education_hub.videos.'.$key) ?: null;

        $pages = [
            'students' => [
                'crumb' => 'For Students',
                'meta_title' => 'For Students & Parents',
                'meta_description' => 'Study materials, previous year papers, courses, schools, colleges, teachers and tutors, Edu Exchange and scholarships for students and parents on SoilnWater.',
                'tone' => 'students',
                'photo' => 'assets/images/education-hub/audience-students.webp',
                'title' => 'Are You a Student?',
                'brand_line' => 'Discover, Learn, Grow and Succeed with',
                'why_title' => 'Why Join as a Student?',
                'why' => [
                    ['label' => 'Access Study Materials', 'text' => 'Notes, worksheets and reference resources', 'icon' => 'fa-book', 'tone' => 'red', 'url' => route('study-materials.notes')],
                    ['label' => 'Previous Year Papers', 'text' => 'Question papers and solved papers', 'icon' => 'fa-file-lines', 'tone' => 'blue', 'url' => route('study-materials.notes', ['material_type' => 'question_papers'])],
                    ['label' => 'Explore Courses', 'text' => 'Discover learning and skill courses', 'icon' => 'fa-laptop', 'tone' => 'blue', 'url' => route('education.courses')],
                    ['label' => 'Find Institutions', 'text' => 'Search schools, colleges and institutes', 'icon' => 'fa-school', 'tone' => 'green', 'url' => route('institutions.index')],
                    ['label' => 'Find Teachers & Tutors', 'text' => 'Connect for academic support and guidance', 'icon' => 'fa-chalkboard-user', 'tone' => 'purple', 'url' => route('educator.index')],
                    ['label' => 'Edu Exchange', 'text' => 'Buy, sell, donate or exchange books, uniforms and more', 'icon' => 'fa-arrows-rotate', 'tone' => 'orange', 'url' => route('edu-exchange.index')],
                    ['label' => 'Ask a Question', 'text' => 'Get help from teachers and the community', 'icon' => 'fa-users', 'tone' => 'blue', 'badge' => '?', 'url' => route('community.index')],
                    ['label' => 'Events & Opportunities', 'text' => 'Competitions, workshops, scholarships and more', 'icon' => 'fa-calendar-check', 'tone' => 'orange', 'url' => route('education.scholarships')],
                ],
                'cta' => [
                    'primary' => ['label' => $viewer ? 'Go to My Dashboard' : 'Register as a Student / Parent', 'icon' => $viewer ? 'fa-gauge' : 'fa-user-plus', 'url' => $join('student')],
                    'secondary' => $viewer ? null : ['label' => 'Login', 'icon' => 'fa-right-to-bracket', 'url' => route('login')],
                ],
                'video' => ['title' => 'How SoilnWater Helps Students', 'url' => $video('students')],
                'help' => ['title' => 'Need Help?', 'text' => 'Have a question or need assistance? Get in touch with us.', 'subject' => 'Education Hub: a question from a student / parent'],
                'quick_title' => 'Quick Links',
                'quick' => [
                    ['label' => 'Study Materials', 'icon' => 'fa-book-open', 'tone' => 'blue', 'url' => route('study-materials.notes')],
                    ['label' => 'Find Institutions', 'icon' => 'fa-building-columns', 'tone' => 'purple', 'url' => route('institutions.index')],
                    ['label' => 'Find Teachers', 'icon' => 'fa-users', 'tone' => 'green', 'url' => route('educator.index')],
                    ['label' => 'Edu Exchange', 'icon' => 'fa-arrows-rotate', 'tone' => 'orange', 'url' => route('edu-exchange.index')],
                    ['label' => 'Events & Opportunities', 'icon' => 'fa-calendar-days', 'tone' => 'green', 'url' => route('education.scholarships')],
                ],
            ],

            'teachers' => [
                'crumb' => 'For Teachers / Tutors',
                'meta_title' => 'For Teachers & Tutors',
                'meta_description' => 'Join SoilnWater to teach, share resources, reach more learners and collaborate with schools and colleges.',
                'tone' => 'teachers',
                'photo' => 'assets/images/education-hub/audience-teachers.webp',
                'title' => 'Are You a Teacher / Tutor?',
                'lead' => 'Share Your Knowledge. Expand Your Reach.',
                'text' => 'Join SoilnWater to teach, share resources, reach more learners and collaborate with schools and colleges.',
                'why_title' => 'Benefits for Teachers & Tutors',
                'why' => [
                    ['label' => 'Create Your Professional Profile', 'text' => 'Showcase your qualifications, subjects and experience.', 'icon' => 'fa-id-card', 'tone' => 'blue', 'url' => $join('teacher')],
                    ['label' => 'Promote Your Classes', 'text' => 'Increase visibility and reach more students (online or offline).', 'icon' => 'fa-bullhorn', 'tone' => 'purple', 'url' => $join('teacher')],
                    ['label' => 'Share Study Resources', 'text' => 'Upload notes, assignments, question papers, solved papers and more.', 'icon' => 'fa-book-open', 'tone' => 'purple', 'url' => $join('teacher')],
                    ['label' => 'Connect with Learners', 'text' => 'Be discovered by students, parents and educational institutes.', 'icon' => 'fa-users', 'tone' => 'blue', 'url' => route('educator.index')],
                    ['label' => 'Grow Your Opportunities', 'text' => 'Explore teaching, content creation and collaboration opportunities.', 'icon' => 'fa-calendar-check', 'tone' => 'orange', 'url' => route('education.jobs')],
                ],
                'collab' => [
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
                    'primary' => ['label' => $viewer ? 'Go to My Dashboard' : 'Register as a Teacher / Tutor', 'icon' => $viewer ? 'fa-gauge' : 'fa-user-plus', 'url' => $join('teacher')],
                    'secondary' => ['label' => 'Become a Collaboration Partner', 'icon' => 'fa-handshake', 'contact' => 'Education Hub: becoming a collaboration partner (teacher / tutor)'],
                ],
                'video' => ['title' => 'SoilnWater Education Hub for Teachers', 'url' => $video('teachers')],
                'help' => ['title' => 'Need Help or Have a Proposal?', 'text' => 'Discuss your classes, content contributions or collaboration ideas with our team.', 'subject' => 'Education Hub: a question or proposal from a teacher / tutor'],
                'quick_title' => 'Quick Links',
                'quick' => [
                    ['label' => 'Teacher Registration', 'icon' => 'fa-user', 'tone' => 'blue', 'url' => $join('teacher')],
                    ['label' => 'Upload Study Material', 'icon' => 'fa-book-open', 'tone' => 'purple', 'url' => $join('teacher')],
                    ['label' => 'Promote Your Classes', 'icon' => 'fa-bullhorn', 'tone' => 'red', 'url' => $join('teacher')],
                    ['label' => 'Events & Webinars', 'icon' => 'fa-calendar-check', 'tone' => 'orange', 'url' => route('community.index')],
                    ['label' => 'Collaboration Enquiry', 'icon' => 'fa-handshake', 'tone' => 'blue', 'contact' => 'Education Hub: collaboration enquiry (teacher / tutor)'],
                    ['label' => 'FAQs', 'icon' => 'fa-circle-question', 'tone' => 'purple', 'url' => '#ehApFaqs'],
                ],
                'faqs' => [
                    ['q' => 'How do I register as a teacher or tutor?', 'a' => 'Tap "Register as a Teacher / Tutor", fill in your details and verify your email and mobile number. Your profile appears on SoilnWater once our team has approved it.'],
                    ['q' => 'What can I show on my profile?', 'a' => 'Your subjects and classes, qualifications and experience, and your tuition: home, online or at your centre, with fees and timings.'],
                    ['q' => 'How do I share notes and question papers?', 'a' => 'From your dashboard, open Study Materials and upload notes, worksheets, assignments, question papers or solved papers. They are checked before they appear in the library.'],
                    ['q' => 'How will students contact me?', 'a' => 'Students and parents can send an enquiry from your profile. You see and answer them in your dashboard.'],
                    ['q' => 'How can I collaborate with SoilnWater?', 'a' => 'Tap "Become a Collaboration Partner" or "Contact Us" and tell us about your classes, content or idea. Our team will get back to you.'],
                ],
            ],

            'institutions' => [
                'crumb' => 'For Institutions',
                'meta_title' => 'For Schools, Colleges & Institutes',
                'meta_description' => 'A dedicated platform for schools, colleges, coaching centres and educational institutes: showcase, promote, engage and grow with SoilnWater.',
                'tone' => 'institutions',
                'photo' => 'assets/images/education-hub/audience-institutions.webp',
                'title' => 'Are You an Educational Institution?',
                'words' => ['Showcase', 'Promote', 'Engage', 'Grow'],
                'text' => 'A dedicated platform for Schools, Colleges, Coaching Centres and Educational Institutes.',
                'why_title' => 'Why List Your Institution on SoilnWater?',
                'why' => [
                    ['label' => 'Create Your Profile', 'text' => 'A dedicated page for your institution.', 'icon' => 'fa-id-card', 'tone' => 'blue', 'url' => $join('school')],
                    ['label' => 'Showcase Programmes', 'text' => 'Highlight courses, facilities and unique offerings.', 'icon' => 'fa-book', 'tone' => 'red', 'url' => route('education.courses')],
                    ['label' => 'Promote Admissions', 'text' => 'Share admission updates, notices and opportunities.', 'icon' => 'fa-bullhorn', 'tone' => 'red', 'url' => route('education.notices')],
                    ['label' => 'Connect with Students & Parents', 'text' => 'Increase visibility and build a stronger community.', 'icon' => 'fa-users', 'tone' => 'blue', 'url' => route('institutions.index')],
                    ['label' => 'Share Events & Activities', 'text' => 'Publish events, workshops, achievements and more.', 'icon' => 'fa-calendar-check', 'tone' => 'orange', 'url' => route('education.notices')],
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
                        'button' => ['label' => $viewer ? 'Go to My Dashboard' : 'Register Your Institution', 'icon' => 'fa-pen-to-square', 'url' => $join('school')],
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
                        'button' => ['label' => 'Explore Partnership Opportunities', 'icon' => 'fa-handshake', 'contact' => 'Education Hub: Education Partnership Programme'],
                    ],
                ],
                'video' => ['title' => 'How SoilnWater Supports Educational Institutions', 'url' => $video('institutions')],
                'help' => ['title' => 'Discuss & Collaborate with Us', 'text' => 'Have a question, partnership proposal or need assistance? Our team is here to help.', 'subject' => 'Education Hub: a question from an institution'],
                'quick_title' => 'Explore More',
                'quick' => [
                    ['label' => 'Institution Registration', 'icon' => 'fa-building-columns', 'tone' => 'blue', 'url' => $join('school')],
                    ['label' => 'Upload Study Resources', 'icon' => 'fa-book-open', 'tone' => 'purple', 'url' => $join('school')],
                    ['label' => 'Events & Announcements', 'icon' => 'fa-calendar-check', 'tone' => 'orange', 'url' => route('education.notices')],
                    ['label' => 'Promotional Opportunities', 'icon' => 'fa-bullhorn', 'tone' => 'red', 'contact' => 'Education Hub: promotional opportunities for an institution'],
                    ['label' => 'Partnership Enquiry', 'icon' => 'fa-users', 'tone' => 'blue', 'contact' => 'Education Hub: partnership enquiry (institution)'],
                    ['label' => 'FAQs', 'icon' => 'fa-circle-question', 'tone' => 'purple', 'url' => '#ehApFaqs'],
                ],
                'faqs' => [
                    ['q' => 'Who can list on SoilnWater?', 'a' => 'Schools, colleges, coaching centres and educational institutes. Choose your type (school, college or institute) on the sign-up form.'],
                    ['q' => 'What can we show on our page?', 'a' => 'Notices, courses, facilities, faculty, a photo gallery, achievements, results, events, jobs and scholarships, with your contact details and location.'],
                    ['q' => 'When does our page go live?', 'a' => 'After you sign up and fill in your details, our team reviews your institution. Your page appears once it is approved.'],
                    ['q' => 'How do we share admission updates and notices?', 'a' => 'Post them from your dashboard. They appear on your page and in the Education Hub\'s notices.'],
                    ['q' => 'How does the Education Partnership Programme work?', 'a' => 'Tap "Explore Partnership Opportunities" or "Contact Us" and tell us what you have in mind. Our team will get back to you.'],
                ],
            ],
        ];

        abort_unless(isset($pages[$audience]), 404);

        return view('frontend.education-hub.audience', [
            'audience' => $audience,
            'page' => $pages[$audience],
        ]);
    }

    /**
     * The hero's search: the listing with the most matches for the words (study materials,
     * teachers, schools, colleges, institutes or jobs), searched there.
     */
    public function search(Request $request): RedirectResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return redirect()->route('study-materials.notes');
        }
        $like = '%'.$q.'%';

        $matches = [
            'materials' => StudyMaterial::query()->approved()->publiclyListed()->where(fn ($query) => $query
                ->where('title', 'like', $like)->orWhere('subject', 'like', $like)->orWhere('topic_chapter', 'like', $like))->count(),
            'teachers' => Educator::query()->approved()->where(fn ($query) => $query
                ->where('display_name', 'like', $like)->orWhere('professional_headline', 'like', $like)->orWhere('city', 'like', $like))->count(),
            'school' => Institute::query()->schools()->approved()->where(fn ($query) => $this->instituteMatch($query, $like))->count(),
            'college' => Institute::query()->colleges()->approved()->where(fn ($query) => $this->instituteMatch($query, $like))->count(),
            'institute' => Institute::query()->institutes()->approved()->where(fn ($query) => $this->instituteMatch($query, $like))->count(),
            'jobs' => $this->openJobsQuery()->where(fn ($query) => $query->where('title', 'like', $like)->orWhere('department', 'like', $like))->count(),
        ];
        // (study materials first on a tie or no match)
        $best = collect($matches)->filter()->sortDesc()->keys()->first() ?? 'materials';

        return match ($best) {
            'teachers' => redirect()->route('educator.index', ['search' => $q]),
            'school' => redirect()->route('schools.index', ['search' => $q]),
            'college' => redirect()->route('colleges.index', ['search' => $q]),
            'institute' => redirect()->route('institutes.index', ['search' => $q]),
            'jobs' => redirect()->route('education.jobs'),
            default => redirect()->route('study-materials.notes', ['q' => $q]),
        };
    }

    /**
     * Jobs & Careers (/education-hub/jobs): every open job of the approved schools, colleges and
     * institutes, in the listing layout (filters, sort, more while scrolling).
     */
    public function jobs(Request $request): View|JsonResponse
    {
        $everything = $this->openJobsQuery()->get()->map(fn (InstituteJob $job): array => $this->jobCard($job));

        return $this->listingPage($request, $everything, [
            'search' => ['title', 'department', 'institute', 'location', 'type'],
            'filters' => [
                'kind' => ['label' => 'Posted by', 'all' => 'All institutions', 'field' => 'kind', 'options' => array_map(fn ($kind) => $kind[0], array_diff_key(self::NOTICE_KINDS, ['teacher' => true]))],
                'type' => ['label' => 'Job type', 'all' => 'All job types', 'field' => 'type_key', 'options' => collect(InstituteJob::EMPLOYMENT_TYPES)->mapWithKeys(fn ($type) => [$type => ucfirst(str_replace('-', ' ', $type))])->all()],
            ],
            'sorts' => [
                'newest' => ['Newest first', fn (Collection $cards) => $cards],
                'closing' => ['Closing soon', fn (Collection $cards) => $this->byDeadline($cards)],
                'title' => ['Job title A–Z', fn (Collection $cards) => $cards->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)],
            ],
            'cards' => 'frontend.education-hub.partials.job-cards',
            'page' => [
                'key' => 'jobs',
                'url' => route('education.jobs'),
                'meta_title' => 'Jobs & Careers | Education Hub | SoilnWater',
                'meta_description' => 'Teaching and staff jobs at schools, colleges and institutes on SoilnWater.',
                'title' => 'Jobs & Careers',
                'text' => 'Teaching and staff jobs, internships and apprenticeships at schools, colleges and institutes.',
                'art' => 'jobs',
                'tone' => 'purple',
                'lead' => 'Find the right job.',
                'placeholder' => 'Job, subject or institution...',
                'section' => 'All Jobs',
                'noun' => ['job', 'jobs'],
                'stats' => [
                    ['fa-briefcase', $everything->count(), $everything->count() === 1 ? 'open job' : 'open jobs'],
                    ['fa-building-columns', $everything->pluck('institute_id')->unique()->count(), $everything->pluck('institute_id')->unique()->count() === 1 ? 'employer' : 'employers'],
                ],
                'empty' => ['fa-briefcase', 'No jobs found', 'Try another search or clear the filters. Schools, colleges and institutes post their openings from their dashboard.'],
            ],
        ]);
    }

    /**
     * Scholarships (/education-hub/scholarships): every open scholarship of the approved schools,
     * colleges and institutes, the nearest last date first, in the listing layout.
     */
    public function scholarships(Request $request): View|JsonResponse
    {
        $everything = InstituteScholarship::query()
            ->open()
            ->whereHas('institute', fn ($query) => $query->approved())
            ->with('institute.user:id,role')
            ->orderByRaw('application_deadline is null')
            ->orderBy('application_deadline')
            ->latest('published_at')
            ->latest('id')
            ->get()
            ->map(fn (InstituteScholarship $scholarship): array => $this->scholarshipCard($scholarship));

        return $this->listingPage($request, $everything, [
            'search' => ['title', 'type', 'amount', 'for', 'criteria', 'institute', 'location'],
            'filters' => [
                'kind' => ['label' => 'Offered by', 'all' => 'All institutions', 'field' => 'kind', 'options' => array_map(fn ($kind) => $kind[0], array_diff_key(self::NOTICE_KINDS, ['teacher' => true]))],
                'type' => ['label' => 'Scholarship type', 'all' => 'All types', 'field' => 'type_key', 'options' => array_map(fn ($type) => $type[0], InstituteScholarship::TYPES)],
            ],
            'sorts' => [
                'closing' => ['Closing soon', fn (Collection $cards) => $cards],
                'newest' => ['Newest first', fn (Collection $cards) => $cards->sortByDesc(fn (array $card) => $card['posted']?->timestamp ?? 0)],
                'title' => ['Name A–Z', fn (Collection $cards) => $cards->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)],
            ],
            'cards' => 'frontend.education-hub.partials.scholarship-cards',
            'page' => [
                'key' => 'scholarships',
                'url' => route('education.scholarships'),
                'meta_title' => 'Scholarships | Education Hub | SoilnWater',
                'meta_description' => 'Scholarships, fellowships and financial support offered by schools, colleges and institutes on SoilnWater.',
                'title' => 'Scholarships',
                'text' => 'Scholarships, fellowships and financial support from schools, colleges and institutes.',
                'art' => 'scholarships',
                'tone' => 'green',
                'lead' => 'Find a scholarship for you.',
                'placeholder' => 'Scholarship, class or institution...',
                'section' => 'All Scholarships',
                'noun' => ['scholarship', 'scholarships'],
                'stats' => [
                    ['fa-award', $everything->count(), $everything->count() === 1 ? 'open scholarship' : 'open scholarships'],
                    ['fa-building-columns', $everything->pluck('institute_id')->unique()->count(), $everything->pluck('institute_id')->unique()->count() === 1 ? 'institution' : 'institutions'],
                ],
                'empty' => ['fa-award', 'No scholarships found', 'Try another search or clear the filters. Schools, colleges and institutes add their scholarships from their dashboard.'],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function scholarshipCard(InstituteScholarship $scholarship): array
    {
        $institute = $scholarship->institute;

        return [
            'kind' => in_array($institute->user?->role, ['school', 'college'], true) ? $institute->user->role : 'institute',
            'title' => (string) $scholarship->title,
            'type' => $scholarship->typeLabel(),
            'type_key' => array_key_exists((string) $scholarship->scholarship_type, InstituteScholarship::TYPES) ? $scholarship->scholarship_type : 'other',
            'icon' => $scholarship->typeIcon(),
            'amount' => $scholarship->amount_label,
            'for' => $scholarship->eligible_for,
            'awards' => $scholarship->awards_count,
            'criteria' => implode(' · ', $scholarship->lines('eligibility')),
            'start' => $scholarship->opensLater() ? $scholarship->application_start : null,
            'deadline' => $scholarship->application_deadline,
            'posted' => $scholarship->published_at ?? $scholarship->created_at,
            'institute_id' => $institute->id,
            'institute' => $institute->publicDisplayName(),
            'logo' => $institute->logoUrl(),
            'verified' => (bool) $institute->is_verified,
            'location' => $institute->locationLabel(),
            'city' => trim((string) $institute->city),
            'url' => $institute->publicSectionUrl('scholarships').'#sch-scholarship-'.$scholarship->id,
        ];
    }

    /**
     * Courses & Online Learning (/education-hub/courses): every course or program that a college,
     * university or institute has added to its profile, in the listing layout.
     */
    public function courses(Request $request): View|JsonResponse
    {
        $everything = $this->allCourses();

        return $this->listingPage($request, $everything, [
            'search' => ['title', 'grades', 'description', 'institute', 'location'],
            'filters' => [
                'kind' => ['label' => 'Offered by', 'all' => 'All institutions', 'field' => 'kind', 'options' => array_map(fn ($kind) => $kind[0], self::COURSE_KINDS)],
            ],
            'sorts' => [
                'recommended' => ['Recommended', fn (Collection $cards) => $cards],
                'course' => ['Course name A–Z', fn (Collection $cards) => $cards->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)],
                'institution' => ['Institution A–Z', fn (Collection $cards) => $cards->sortBy([['institute', 'asc'], ['title', 'asc']])],
            ],
            'cards' => 'frontend.education-hub.partials.course-cards',
            'page' => [
                'key' => 'courses',
                'url' => route('education.courses'),
                'meta_title' => 'Courses & Online Learning | Education Hub | SoilnWater',
                'meta_description' => 'Courses and programs offered by colleges, universities and institutes on SoilnWater.',
                'title' => 'Courses & Online Learning',
                'text' => 'Academic, skill and professional courses from colleges, universities and institutes.',
                'art' => 'courses',
                'tone' => 'blue',
                'lead' => 'Find the right course.',
                'placeholder' => 'Course, subject or institution...',
                'section' => 'All Courses',
                'noun' => ['course', 'courses'],
                'stats' => [
                    ['fa-book-open', $everything->count(), $everything->count() === 1 ? 'course' : 'courses'],
                    ['fa-building-columns', $everything->pluck('institute_id')->unique()->count(), $everything->pluck('institute_id')->unique()->count() === 1 ? 'institution' : 'institutions'],
                ],
                'empty' => ['fa-book-open', 'No courses found', 'Try another search or clear the filters. Colleges, universities and institutes add their courses on their profiles.'],
            ],
        ]);
    }

    /**
     * A hub listing page (courses, jobs, scholarships): the search, the page's own filters (each a
     * field of the cards), a city, a sort; 24 cards at a time. An AJAX request (filtering, sorting,
     * the next page while scrolling) gets just the cards as JSON.
     *
     * @param  Collection<int, array<string, mixed>>  $everything  the page's cards, in its first sort's order
     * @param  array{search: list<string>, filters: array<string, array{label: string, all: string, field: string, options: array<string, string>}>, sorts: array<string, array{0: string, 1: \Closure}>, cards: string, page: array<string, mixed>}  $options
     */
    private function listingPage(Request $request, Collection $everything, array $options): View|JsonResponse
    {
        $search = $this->searchTerm($request);
        $chosen = [];
        foreach ($options['filters'] as $name => $filter) {
            $value = (string) $request->query($name, '');
            $chosen[$name] = array_key_exists($value, $filter['options']) ? $value : null;
        }
        $cities = $everything->pluck('city')->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
        $city = $cities->first(fn (string $name) => strcasecmp($name, trim((string) $request->query('city'))) === 0);
        $sorts = $options['sorts'];
        $defaultSort = array_key_first($sorts);
        $sort = array_key_exists((string) $request->query('sort'), $sorts) ? (string) $request->query('sort') : $defaultSort;

        $shown = $this->matching($everything, $search, $options['search']);
        foreach ($chosen as $name => $value) {
            if ($value !== null) {
                $shown = $shown->where($options['filters'][$name]['field'], $value);
            }
        }
        if ($city !== null) {
            $shown = $shown->filter(fn (array $card) => strcasecmp((string) ($card['city'] ?? ''), $city) === 0);
        }
        $shown = ($sorts[$sort][1])($shown)->values();

        $page = max(1, (int) $request->query('page', 1));
        $perPage = 24;
        $items = new LengthAwarePaginator(
            $shown->forPage($page, $perPage)->values(),
            $shown->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => array_filter(['q' => $search] + $chosen + ['city' => $city, 'sort' => $sort === $defaultSort ? null : $sort])]
        );

        // (filtering, sorting and the next cards while scrolling)
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view($options['cards'], ['items' => $items, 'page' => $options['page']])->render(),
                'next_page_url' => $items->nextPageUrl(),
                'loaded_to' => $items->lastItem() ?? 0,
                'total' => $items->total(),
            ]);
        }

        return view('frontend.education-hub.listing', [
            'page' => $options['page'],
            'items' => $items,
            'cardsView' => $options['cards'],
            'search' => $search,
            'filters' => $options['filters'],
            'chosen' => $chosen,
            'cities' => $cities,
            'city' => $city,
            'sorts' => array_map(fn (array $sortOption) => $sortOption[0], $sorts),
            'sort' => $sort,
        ]);
    }

    /**
     * The nearest last date first (those without one last), else in the order given
     *
     * @param  Collection<int, array<string, mixed>>  $cards
     */
    private function byDeadline(Collection $cards): Collection
    {
        return $cards->sortBy(fn (array $card) => $card['deadline']?->timestamp ?? PHP_INT_MAX);
    }

    /** Every active notice of approved schools, colleges, institutes and teachers, newest first, by kind */
    public function notices(Request $request): View
    {
        $all = $this->announcements();
        $kind = array_key_exists((string) $request->query('kind'), self::NOTICE_KINDS) ? (string) $request->query('kind') : null;
        $shown = $kind ? $all->where('kind', $kind)->values() : $all;

        return view('frontend.education-hub.notices', [
            'notices' => $this->paginate($shown, $request, $kind),
            'kind' => $kind,
            'kinds' => self::NOTICE_KINDS,
            'counts' => $all->countBy('kind')->all() + ['all' => $all->count()],
        ]);
    }

    private function paginate(Collection $items, Request $request, ?string $kind, int $perPage = 12, string $search = ''): LengthAwarePaginator
    {
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => array_filter(['kind' => $kind, 'q' => $search])]
        );
    }

    /** The search box's words (?q=), trimmed and capped */
    private function searchTerm(Request $request): string
    {
        return Str::limit(trim((string) $request->query('q', '')), 80, '');
    }

    /**
     * The cards whose fields contain every word searched for (any case); all of them for no search.
     *
     * @param  Collection<int, array<string, mixed>>  $cards
     * @param  list<string>  $fields
     * @return Collection<int, array<string, mixed>>
     */
    private function matching(Collection $cards, string $search, array $fields): Collection
    {
        $words = array_filter(preg_split('/\s+/', mb_strtolower($search)) ?: []);
        if ($words === []) {
            return $cards->values();
        }

        return $cards->filter(function (array $card) use ($words, $fields): bool {
            $text = mb_strtolower(implode(' ', array_map(fn ($field) => (string) ($card[$field] ?? ''), $fields)));
            foreach ($words as $word) {
                if (! str_contains($text, $word)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Every course card: the courses & programs saved on the profiles of approved colleges,
     * universities and institutes (verified ones first, then the newest), in each one's own order.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function allCourses(): Collection
    {
        return Institute::query()
            ->approved()
            ->whereHas('user', fn (Builder $query) => $query->whereIn('role', ['college', 'institute']))
            ->whereNotNull('profile_meta')
            ->with('user:id,role')
            ->orderByDesc('is_verified')
            ->latest('approved_at')
            ->latest('id')
            ->get()
            ->flatMap(function (Institute $institute): array {
                $kind = $institute->user?->role === 'college'
                    ? ($institute->institution_type === 'university' ? 'university' : 'college')
                    : 'institute';

                return array_map(fn (array $wing): array => [
                    'kind' => $kind,
                    'title' => $wing['title'],
                    'grades' => $wing['grades'],
                    'description' => Str::limit($wing['description'], 150),
                    'icon' => $wing['icon'],
                    'image' => $wing['image'] !== '' ? ImageThumbnail::url(asset($wing['image'])) : null,
                    'institute_id' => $institute->id,
                    'institute' => $institute->publicDisplayName(),
                    'logo' => $institute->logoUrl(),
                    'verified' => (bool) $institute->is_verified,
                    'location' => $institute->locationLabel(),
                    'city' => trim((string) $institute->city),
                    'url' => $institute->publicSectionUrl('courses'),
                ], InstituteCourseWings::cleanWings(data_get($institute->profile_meta, 'course_wings')));
            })
            ->values();
    }

    private function instituteMatch($query, string $like): void
    {
        $query->where('institution_name', 'like', $like)
            ->orWhere('display_name', 'like', $like)
            ->orWhere('city', 'like', $like)
            ->orWhere('board_affiliation', 'like', $like)
            ->orWhere('university_affiliation', 'like', $like);
    }

    /**
     * Trending Study Materials by tab (question papers, notes, worksheets…): each tab's most viewed
     * (then downloaded) as cards for a sliding row, a different set on each visit, and a link to all.
     *
     * @return list<array{key: string, label: string, icon: string, tint: string, url: string, cards: list<array<string, mixed>>}>
     */
    private function trendingTabs($publicMaterials, int $limit): array
    {
        $tabs = [];
        foreach (self::TRENDING_TABS as $key => [$label, $types, $icon, $tint]) {
            $tabs[] = [
                'key' => $key,
                'label' => $label,
                'icon' => $icon,
                'tint' => $tint,
                'url' => route('study-materials.notes', ['material_type' => $types[0], 'sort' => 'downloads']),
                'cards' => $this->freshPick(
                    (clone $publicMaterials)->whereIn('material_type', $types)
                        ->orderByDesc('views_count')->orderByDesc('downloads_count')->latest('id'),
                    'trending.'.$key,
                    $limit,
                )
                    ->map(fn (StudyMaterial $material): array => $this->materialCard($material))
                    ->all(),
            ];
        }

        return $tabs;
    }

    /**
     * The top rated teachers and tutors (verified first among equals): name, subject, their
     * qualification and experience, rating and profile.
     *
     * @return list<array<string, mixed>>
     */
    private function topTeachers(int $limit): array
    {
        return Educator::query()
            ->approved()
            ->with('user:id,name,profile_image')
            ->orderByDesc('average_rating')
            ->orderByDesc('is_verified')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(function (Educator $teacher): array {
                $qualification = collect($teacher->qualifications ?? [])->pluck('degree')->filter()->take(2)->implode(', ');
                $years = $teacher->effectiveYearsExperience();
                $experience = $years > 0 ? $years.'+ yrs exp.' : null;
                $classes = collect($teacher->classes ?? [])->filter()->values();
                $subject = $teacher->primarySubject();
                // "Class 9" … "Class 12" → "Classes 9–12"
                $classRange = $classes->count() > 1
                    ? (preg_match('/^Class\s+(.+)$/i', $classes->first(), $from) && preg_match('/^Class\s+(.+)$/i', $classes->last(), $to)
                        ? 'Classes '.$from[1].'–'.$to[1]
                        : $classes->first().'–'.$classes->last())
                    : $classes->first();

                return [
                    'name' => $teacher->display_name ?: $teacher->roleLabel(),
                    'photo' => $teacher->photoUrl() ?: asset('assets/images/logo_soilnwater.webp'),
                    'verified' => $teacher->isVerified(),
                    'subject' => $subject
                        ? $subject.($classRange ? ' ('.$classRange.')' : '')
                        : ($teacher->professional_headline ?: $teacher->roleLabel()),
                    'detail' => collect([$qualification ?: null, $experience])->filter()->implode(' | '),
                    'rating' => (float) $teacher->average_rating,
                    'url' => $teacher->publicUrl(),
                ];
            })
            ->all();
    }

    /**
     * Educational Institutions: schools, colleges, training institutes, universities and coaching centres, each with a building
     * photo (public/assets/images/education-hub/place-*.webp), what they cover and the listing.
     *
     * @return list<array<string, mixed>>
     */
    private function institutionRows(): array
    {
        $rows = [
            ['title' => 'Top Schools', 'hint' => 'CBSE, ICSE, State Boards', 'photo' => 'school', 'icon' => 'fa-school', 'tone' => 'blue', 'url' => route('schools.index')],
            ['title' => 'Top Colleges', 'hint' => 'UG, PG & Professional Courses', 'photo' => 'college', 'icon' => 'fa-graduation-cap', 'tone' => 'purple', 'url' => route('colleges.index')],
            ['title' => 'Training Institutes', 'hint' => 'Coaching, Skills & Vocational', 'photo' => 'institute', 'icon' => 'fa-building-columns', 'tone' => 'orange', 'url' => route('institutes.index')],
            ['title' => 'Universities', 'hint' => 'Central, State & Deemed Universities', 'photo' => 'university', 'icon' => 'fa-building-columns', 'tone' => 'purple', 'url' => route('colleges.index', ['type' => 'university'])],
            ['title' => 'Coaching Centres', 'hint' => 'JEE, NEET, UPSC & More', 'photo' => 'coaching', 'icon' => 'fa-chalkboard-user', 'tone' => 'orange', 'url' => route('institutes.index', ['type' => 'coaching'])],
        ];

        return array_map(fn (array $row): array => $row + ['image' => asset('assets/images/education-hub/place-'.$row['photo'].'.webp')], $rows);
    }

    /**
     * A box's records for this visit: $limit picked at random from the first $pool of the ordered
     * query, leaving out the ones this visitor was shown before (kept in the session) until none
     * are left, then starting over. A box with no more than $limit shows them all, shuffled.
     *
     * @param  \Closure(Builder): mixed|null  $load  eager loads for the picked records
     * @return Collection<int, \Illuminate\Database\Eloquent\Model>
     */
    private function freshPick(Builder $ordered, string $box, int $limit, ?\Closure $load = null, int $pool = 60): Collection
    {
        $model = $ordered->getModel();
        $ids = (clone $ordered)->limit($pool)->pluck($model->getQualifiedKeyName())->map(fn ($id) => (int) $id);
        if ($ids->isEmpty()) {
            return collect();
        }

        $sessionKey = 'education_hub_seen.'.$box;
        $seen = collect(session($sessionKey, []))->map(fn ($id) => (int) $id);
        $unseen = $ids->diff($seen)->shuffle();

        if ($unseen->count() >= $limit) {
            $picked = $unseen->take($limit)->values();
            $seen = $seen->merge($picked)->intersect($ids)->values();
        } else {
            // (too few left unseen: those first, then the others; the round starts over)
            $picked = $unseen->merge($ids->diff($unseen)->shuffle())->take($limit)->values();
            $seen = $picked;
        }
        session([$sessionKey => $seen->all()]);

        $query = $model->newQuery()->whereKey($picked->all());
        if ($load) {
            $load($query);
        }
        $records = $query->get()->keyBy(fn ($record) => (int) $record->getKey());

        return $picked->map(fn (int $id) => $records->get($id))->filter()->values();
    }

    /**
     * A trending study material: its cover (small copy), file type, title, board or school and
     * class, views and downloads.
     *
     * @return array<string, mixed>
     */
    private function materialCard(StudyMaterial $material): array
    {
        $image = $material->cardImageUrl();
        $source = $material->board_university ?: $material->school_name;

        return [
            'url' => $material->publicUrl(),
            'image' => $image ? ImageThumbnail::url($image) : null,
            'file' => $material->fileTypeMeta(),
            'title' => (string) $material->title,
            'meta' => collect([$source, $material->class_course])->filter()->values()->all() ?: [$material->materialTypeLabel()],
            'views' => StudyMaterial::formatCompactCount((int) $material->views_count),
            'downloads' => StudyMaterial::formatCompactCount((int) $material->downloads_count),
        ];
    }

    /** Open jobs (status open, last date not passed) of approved schools, colleges and institutes, newest first */
    private function openJobsQuery(): Builder
    {
        return InstituteJob::query()
            ->open()
            ->whereHas('institute', fn ($query) => $query->approved())
            ->with('institute.user:id,role')
            ->orderByDesc('published_at')
            ->latest('id');
    }

    /**
     * A job as a card: who posted it (and their jobs page, where people apply), the job's type,
     * title, department, place, experience, salary and last date.
     *
     * @return array<string, mixed>
     */
    private function jobCard(InstituteJob $job): array
    {
        $institute = $job->institute;

        return [
            'kind' => in_array($institute->user?->role, ['school', 'college'], true) ? $institute->user->role : 'institute',
            'title' => (string) $job->title,
            'type' => $job->employmentTypeLabel(),
            'type_key' => in_array($job->employment_type, InstituteJob::EMPLOYMENT_TYPES, true) ? $job->employment_type : 'full-time',
            'department' => $job->department,
            'institute_id' => $institute->id,
            'institute' => $institute->publicDisplayName(),
            'logo' => $institute->logoUrl(),
            'verified' => (bool) $institute->is_verified,
            'city' => trim((string) $institute->city),
            'location' => $job->location ?: $institute->locationLabel(),
            'experience' => $job->experience_label,
            'salary' => $job->salary_label,
            'deadline' => $job->application_deadline,
            'posted' => $job->published_at ?? $job->created_at,
            'url' => $institute->publicSectionUrl('jobs'),
        ];
    }

    /**
     * The active notices of approved schools, colleges, institutes and teachers, newest first: each
     * with its kind, title, short text, picture, who posted it, the dates and their notices page.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function announcements(): Collection
    {
        $instituteNotices = InstituteNotice::query()
            ->active()
            ->whereHas('institute', fn ($query) => $query->approved())
            ->with('institute.user:id,role')
            ->get()
            ->map(fn (InstituteNotice $notice): array => [
                'kind' => in_array($notice->institute->user?->role, ['school', 'college'], true) ? $notice->institute->user->role : 'institute',
                'title' => $notice->displayTitle(),
                'excerpt' => $notice->excerpt(160),
                'image' => $notice->imageUrl(),
                'source' => $notice->institute->publicDisplayName(),
                'date' => $notice->created_at,
                'expires' => $notice->expires_at,
                'url' => $notice->institute->publicSectionUrl('notices'),
            ]);

        $educatorNotices = EducatorNotice::query()
            ->active()
            ->whereHas('educator', fn ($query) => $query->approved())
            ->with('educator:id,display_name,slug')
            ->get()
            ->map(fn (EducatorNotice $notice): array => [
                'kind' => 'teacher',
                'title' => $notice->displayTitle(),
                'excerpt' => $notice->excerpt(160),
                'image' => $notice->imageUrl(),
                'source' => (string) $notice->educator->display_name,
                'date' => $notice->created_at,
                'expires' => $notice->expires_at,
                'url' => $notice->educator->publicNoticesUrl(),
            ]);

        return $instituteNotices->concat($educatorNotices)
            ->map(fn (array $notice): array => $notice + ['topic' => self::noticeTopic($notice['title'])])
            ->sortByDesc(fn (array $notice) => $notice['date']?->timestamp ?? 0)
            ->values();
    }

    /**
     * A notice's topic from its title: [label, icon, tone], or null when no topic matches.
     *
     * @return array{0: string, 1: string, 2: string}|null
     */
    public static function noticeTopic(string $title): ?array
    {
        foreach (self::NOTICE_TOPICS as [$pattern, $label, $icon, $tone]) {
            if (preg_match($pattern, $title) === 1) {
                return [$label, $icon, $tone];
            }
        }

        return null;
    }
}
