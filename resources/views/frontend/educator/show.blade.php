@extends('frontend.layouts.app')

@section('meta_title', $educator->display_name.' · '.$educator->roleLabel().' | SoilnWater')
@section('meta_description', $educator->publicProfileMetaDescription())

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/educator-module.css') }}">
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/educator-profile.css') }}">
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/educator-study-materials.css') }}">
@if($canEditInline ?? false)
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/educator-inline-edit.css') }}">
@endif
@endpush

@section('content')
@php
  $photo = $educator->avatarUrl();
  $modes = collect($educator->teaching_modes ?? []);
  $languages = collect($educator->languages ?? []);
  $subjects = collect(\App\Support\EducatorSubjects::forPublicDisplay($educator));
  $experiences = collect($educator->experiences ?? []);
  $qualifications = collect($educator->qualifications ?? []);
  $achievements = collect($educator->achievements ?? []);
  $certifications = collect($educator->certifications ?? []);
  $availability = collect($educator->availability ?? []);
  $primarySubject = $educator->primarySubject() ?: 'General';
  $shareUrl = $educator->publicUrl();
  $testimonials = collect($testimonials ?? []);
  $notices = collect($notices ?? []);
  $aboutText = trim((string) $educator->about);
  $aboutNeedsToggle = strlen($aboutText) > 280;
  $studyMaterialsPreview = collect($studyMaterials ?? []);
  $studyMaterialCarouselCols = min(max($studyMaterialsPreview->count(), 1), 3);
  $coursesPreview = collect($courses ?? []);
  $courseCarouselCols = min(max($coursesPreview->count(), 1), 3);
  $isTutorProfile = $educator->isTutor();
  $showTuitionDetails = $educator->hasPublishedTuitionDetails();
  $tuitionPointLabel = $educator->tuitionPointAddressLabel();
  $affiliatedInstitutes = $educator->affiliatedInstitutes ?? collect();

  // Associated schools/institutes are shown in Experience: an entry whose organisation is one of them
  // links to its profile; the others are listed as entries of their own
  $orgKey = fn ($name): string => \Illuminate\Support\Str::of((string) $name)->lower()->replaceMatches('/[^\pL\pN]+/u', ' ')->squish()->toString();
  $institutesByName = $affiliatedInstitutes->keyBy(fn ($institute) => $orgKey($institute->displayName()));
  $experienceEntries = $experiences->map(function ($exp) use ($institutesByName, $orgKey) {
      $key = $orgKey($exp['organization'] ?? '');

      return ['exp' => $exp, 'institute' => $key !== '' ? $institutesByName->get($key) : null];
  });
  $linkedInstituteIds = $experienceEntries->pluck('institute')->filter()->pluck('id')->all();
  $experienceEntries = $experienceEntries->concat(
      $affiliatedInstitutes
          ->reject(fn ($institute) => in_array($institute->id, $linkedInstituteIds, true))
          ->map(fn ($institute) => [
              'exp' => [
                  'title' => $institute->pivot->role_title ?: 'Teacher',
                  'organization' => $institute->displayName(),
                  'subject' => $institute->pivot->subject,
                  'city' => $institute->city,
              ],
              'institute' => $institute,
              'associated' => true,
          ])
  )->values();
  $isOwnerView = (bool) ($canEditInline ?? false);
  // One experience figure for the whole page (never below the subject rows or work history)
  $yearsExperience = $educator->effectiveYearsExperience();
  $studentsTaught = (int) $educator->students_taught;
  // Sections with nothing in them are left out for visitors (the owner still sees them, to fill in)
  $showCourses = $coursesPreview->isNotEmpty() || $isOwnerView;
  $showStudyMaterials = $studyMaterialsPreview->isNotEmpty() || $isOwnerView;
  $showAchievements = $achievements->isNotEmpty() || $isOwnerView;
  $reviewsCount = (int) $educator->reviews_count;
  $hasReviews = $reviewsCount > 0;
  $articlesPreview = collect($articles ?? []);
  $galleryPhotos = $educator->galleryImages();
  $showArticles = $articlesPreview->isNotEmpty() || $isOwnerView;
  $showGallery = $galleryPhotos !== [] || $isOwnerView;
  $profileEditUrl = route('educator.profile.edit');
  $showCertifications = $certifications->isNotEmpty() || $isOwnerView;
  // Contact details the teacher chose to show (the enquiry form is always there)
  $publicPhones = ($educator->show_phone ?? true) ? $educator->phoneNumbersList() : [];
  $publicEmail = ($educator->show_email ?? true) ? $educator->email : null;
  $publicWhatsapp = ($educator->show_whatsapp ?? true) ? $educator->whatsapp : null;
  $showLocationSidebar = $educator->locationLabel()
    || filled($educator->associated_institute)
    || $affiliatedInstitutes->isNotEmpty()
    || filled($tuitionPointLabel)
    || filled($educator->tuition_timings);

  $navItems = collect([
    ['id' => 'edu-overview', 'label' => 'Profile Overview', 'icon' => 'fa-user'],
  ])
    ->when($notices->isNotEmpty(), fn ($items) => $items->push(['id' => 'edu-notices', 'label' => 'Notice Board', 'icon' => 'fa-bullhorn']))
    ->push(
    ['id' => 'edu-about', 'label' => 'About Me', 'icon' => 'fa-circle-info'],
    ['id' => 'edu-subjects', 'label' => 'Subjects & Classes', 'icon' => 'fa-book'],
    ['id' => 'edu-experience', 'label' => 'Experience & Education', 'icon' => 'fa-briefcase'],
    ['id' => 'edu-courses', 'label' => 'Courses', 'icon' => 'fa-graduation-cap', 'show_when' => $showCourses],
    ['id' => 'edu-study-materials', 'label' => 'Study Material', 'icon' => 'fa-folder-open', 'show_when' => $showStudyMaterials],
    ['id' => 'edu-articles', 'label' => 'Articles', 'icon' => 'fa-newspaper', 'show_when' => $showArticles],
    ['id' => 'edu-gallery', 'label' => 'Gallery', 'icon' => 'fa-images', 'show_when' => $showGallery],
    ['id' => 'edu-fees', 'label' => 'Fees & Packages', 'icon' => 'fa-indian-rupee-sign', 'show_when' => $showTuitionDetails],
    ['id' => 'edu-question', 'label' => 'Ask a Question', 'icon' => 'fa-circle-question'],
    ['id' => 'edu-reviews', 'label' => 'Students & Reviews', 'icon' => 'fa-star'],
    )->filter(fn ($item) => ! array_key_exists('show_when', $item) || $item['show_when'])->values()->all();

  // The owner, on their own page: a pencil on each section (in edit mode), opening its popup form
  $canEditInline = $canEditInline ?? false;
  $eduPencil = fn (string $section, string $label): string => $canEditInline
    ? '<button type="button" class="edu-inline-pencil js-edu-inline-edit" data-inline-edit="'.$section.'" data-label="'.e($label).'" title="Edit '.e(strtolower($label)).'"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>'
    : '';
@endphp

<div
  class="edu-page {{ $isTutorProfile ? 'edu-page--tutor' : 'edu-page--teacher' }}"
  id="educatorProfilePage"
  data-share-url="{{ $shareUrl }}"
  data-share-title="{{ $educator->display_name }} · {{ $educator->roleLabel() }}"
  data-share-text="Check out {{ $educator->display_name }} on SoilnWater"
  data-login-url="{{ route('login') }}"
  data-is-auth="{{ auth()->check() ? '1' : '0' }}"
  data-enquiry-url="{{ route('educator.enquiry', $educator->slug) }}"
>
  <div class="container-fluid edu-container">
    @if(session('status'))
      <div class="alert alert-success mb-3">{{ session('status') }}</div>
    @endif

    <nav class="edu-breadcrumb" aria-label="Breadcrumb">
      @include('frontend.partials.back-button', ['fallback' => route('educator.index')])
      <a href="{{ route('frontend.index') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
      <span class="edu-breadcrumb__sep" aria-hidden="true">›</span>
      <a href="{{ route('educator.index') }}">Teachers &amp; Tutors</a>
      <span class="edu-breadcrumb__sep" aria-hidden="true">›</span>
      <a href="{{ route('educator.index', array_filter(['subject' => $primarySubject, 'takes_tuitions' => $isTutorProfile ? '1' : '0'])) }}">{{ $primarySubject }} {{ $educator->publicListingLabel() }}</a>
      <span class="edu-breadcrumb__sep" aria-hidden="true">›</span>
      <span class="edu-breadcrumb__current" aria-current="page">{{ $educator->display_name }}</span>
    </nav>

    {{-- Mobile horizontal nav --}}
    <div class="edu-nav-mobile">
      <div class="edu-nav-mobile__inner">
        @foreach($navItems as $item)
          <a href="#{{ $item['id'] }}" class="edu-nav-mobile__link js-edu-nav-link">
            <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
            {{ $item['label'] }}
          </a>
        @endforeach
      </div>
    </div>

    <div class="edu-profile-top">
      <div class="edu-profile-banner" style="--edu-banner-image: {{ $educator->photoUrl() ? "url('".$educator->photoUrl()."')" : 'none' }};">
        <div class="edu-profile-banner__overlay"></div>
      </div>

    </div>

    <div class="edu-grid">
      {{-- Left sticky nav --}}
      <aside class="edu-nav" aria-label="Profile sections">
        <div class="edu-nav__inner">
          <ul class="edu-nav__list">
            @foreach($navItems as $loopIndex => $item)
              <li>
                <a
                  href="#{{ $item['id'] }}"
                  class="edu-nav__link js-edu-nav-link {{ $loopIndex === 0 ? 'is-active' : '' }}"
                >
                  <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
                  {{ $item['label'] }}
                </a>
              </li>
            @endforeach
          </ul>
          <div class="edu-nav__share">
            <button type="button" class="edu-btn edu-btn-outline js-edu-share-profile">
              <i class="fa-solid fa-share-nodes" aria-hidden="true"></i> Share Profile
            </button>
          </div>
        </div>
      </aside>

      {{-- Center main content --}}
      <main class="edu-main">
        {{-- 1. Profile Overview --}}
        <section class="edu-section edu-overview" id="edu-overview">
          <div class="edu-overview__grid">
            <img src="{{ $photo }}" alt="{{ $educator->display_name }}" class="edu-overview__photo">

            <div>
              @if($educator->isVerified())
                <span class="edu-overview__badge {{ $isTutorProfile ? 'edu-overview__badge--tutor' : 'edu-overview__badge--teacher' }}"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ $educator->verifiedBadgeLabel() }}</span>
              @else
                <span class="edu-overview__badge edu-overview__badge--muted {{ $isTutorProfile ? 'edu-overview__badge--tutor' : 'edu-overview__badge--teacher' }}">{{ $educator->roleLabel() }}</span>
              @endif

              <h1 class="edu-overview__name">
                {{ $educator->display_name }}
                @if($educator->isVerified())
                  <i class="fa-solid fa-star" aria-hidden="true" title="Profile reviewed by SoilnWater"></i>
                @endif
                {!! $eduPencil('overview', 'Photo & headline') !!}
              </h1>

              <p class="edu-overview__headline">{{ $educator->professional_headline ?: $educator->publicHeadlineFallback() }}</p>
              @if($isTutorProfile)
                <p class="edu-overview__profile-type"><i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> Tuition profile · private and batch classes</p>
              @else
                <p class="edu-overview__profile-type"><i class="fa-solid fa-school" aria-hidden="true"></i> Experienced teacher profile · school and institute teaching</p>
              @endif
              @if($educator->publicTagline())
                <p class="edu-overview__tagline">{{ $educator->publicTagline() }}</p>
              @endif

              {{-- Stars and count only once there are reviews (shown by the page script after the first one) --}}
              <div class="edu-overview__rating js-edu-rating-block{{ $hasReviews ? '' : ' d-none' }}">
                <span class="js-edu-stars">
                  @for($s = 1; $s <= 5; $s++)
                    <i class="fa-{{ $s <= (int) round((float) $educator->average_rating) ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                  @endfor
                </span>
                <strong class="js-edu-avg-rating">{{ number_format((float) $educator->average_rating, 1) }}</strong>
                <span>(<span class="js-edu-reviews-count">{{ number_format($reviewsCount) }}</span> <span class="js-edu-reviews-word">{{ \Illuminate\Support\Str::plural('review', $reviewsCount) }}</span>)</span>
              </div>

              <div class="edu-overview__stats">
                <div class="edu-overview__stat">
                  <strong>{{ $yearsExperience }}+</strong>
                  <span>Years</span>
                </div>
                <div class="edu-overview__stat">
                  <strong>{{ number_format($studentsTaught) }}</strong>
                  <span>Students</span>
                </div>
              </div>
            </div>

            <div class="edu-overview__actions-col">
              @if($educator->locationLabel())
                <div class="edu-overview__meta-item">
                  <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                  <span>{{ $educator->locationLabel() }}</span>
                </div>
              @endif

              @if($modes->isNotEmpty())
                <div class="edu-pill-row">
                  @foreach($modes as $mode)
                    <span class="edu-pill edu-pill--mode">{{ $mode }}</span>
                  @endforeach
                </div>
              @endif

              @if($languages->isNotEmpty())
                <div class="edu-pill-row">
                  @foreach($languages as $language)
                    <span class="edu-pill">{{ $language }}</span>
                  @endforeach
                </div>
              @endif

              <button type="button" class="edu-btn edu-btn-primary js-edu-open-enquiry" data-enquiry-kind="general">
                <i class="fa-solid fa-envelope" aria-hidden="true"></i> Send Enquiry
              </button>
              @if($isTutorProfile)
                <button type="button" class="edu-btn edu-btn-outline js-edu-open-enquiry" data-enquiry-kind="session">
                  <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Book a Session
                </button>
              @endif
              @auth
                <button
                  type="button"
                  class="edu-btn edu-btn-outline js-edu-follow {{ $isFollowing ? 'is-following' : '' }}"
                  data-url="{{ route('educator.follow', $educator->slug) }}"
                  data-label-follow="Follow"
                  data-label-following="Following"
                >
                  <i class="fa-solid fa-heart" aria-hidden="true"></i>
                  <span class="js-edu-follow-label">{{ $isFollowing ? 'Following' : 'Follow' }}</span>
                </button>
              @else
                <button type="button" class="edu-btn edu-btn-outline js-edu-guest-action" data-action="follow">
                  <i class="fa-solid fa-heart" aria-hidden="true"></i> Follow
                </button>
              @endauth
            </div>
          </div>
        </section>

        @if($notices->isNotEmpty())
        @php
          $noticesPreviewLimit = 8;
          $noticesTotal = $notices->count();
        @endphp
        {{-- Notice Board --}}
        <section class="edu-section edu-notice-section" id="edu-notices" aria-label="Notice Board">
          <div class="edu-notice-section__frame">
            @include('frontend.educator.partials.notice-board', [
              'notices' => $notices->take($noticesPreviewLimit),
              'featured' => true,
              'layout' => 'grid',
              'viewAllUrl' => $educator->publicNoticesUrl(),
              'viewAllLabel' => 'View all notices',
              'showViewAll' => $noticesTotal > 0,
            ])
          </div>
        </section>
        @endif

        {{-- (Associated schools & institutes: shown in Experience) --}}

        {{-- 2. About Me --}}
        <section class="edu-section" id="edu-about">
          <h2 class="edu-section__title"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> About Me{!! $eduPencil('about', 'About me') !!}</h2>
          @if($aboutText !== '')
            <p class="edu-about__text js-edu-about-text {{ $aboutNeedsToggle ? 'is-collapsed' : '' }}">{{ $aboutText }}</p>
            @if($aboutNeedsToggle)
              <button type="button" class="edu-read-more js-edu-read-more">
                Read More <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
              </button>
            @endif
            @if($educator->teaching_method)
              <p class="mt-3 mb-0"><strong>Teaching method:</strong> {{ $educator->teaching_method }}</p>
            @endif
          @else
            <p class="edu-empty">No about information yet.</p>
          @endif
        </section>

        {{-- 3. Subjects & Classes --}}
        <section class="edu-section" id="edu-subjects">
          <h2 class="edu-section__title"><i class="fa-solid fa-book" aria-hidden="true"></i> Subjects &amp; Classes{!! $eduPencil('subjects', 'Subjects & classes') !!}</h2>
          @if($subjects->isNotEmpty())
            <div class="edu-subjects-grid edu-subjects-grid--detailed">
              @foreach($subjects as $index => $subject)
                @php
                  $name = $subject['name'] ?? '';
                  $subjectClasses = collect($subject['classes'] ?? []);
                  $subjectBoards = collect($subject['boards'] ?? []);
                  $subjectYears = trim((string) ($subject['years_experience'] ?? ''));
                  $icon = \App\Support\SubjectPresentation::iconFor($name, $index);
                @endphp
                @if($name !== '')
                  <article class="edu-subject-card edu-subject-card--detailed{{ ($subject['image'] ?? '') !== '' ? ' has-image' : '' }}">
                    @if(($subject['image'] ?? '') !== '')
                      <img src="{{ asset($subject['image']) }}" alt="{{ $name }}" class="edu-subject-card__image" loading="lazy">
                    @else
                      <span class="edu-subject-card__icon edu-subject-card__icon--secondary">
                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                      </span>
                    @endif
                    <strong class="edu-subject-card__title">{{ $name }}</strong>
                    @if($subjectYears !== '')
                      <p class="edu-subject-card__exp">{{ $subjectYears }} yrs experience</p>
                    @endif
                    @if($subjectClasses->isNotEmpty())
                      <p class="edu-subject-card__label">Classes</p>
                      <div class="edu-chip-row edu-subject-card__chips">
                        @foreach($subjectClasses as $class)
                          <span class="edu-chip">{{ $class }}</span>
                        @endforeach
                      </div>
                    @endif
                    @if($subjectBoards->isNotEmpty())
                      <p class="edu-subject-card__label">Boards</p>
                      <div class="edu-chip-row edu-subject-card__chips">
                        @foreach($subjectBoards as $board)
                          <span class="edu-chip">{{ $board }}</span>
                        @endforeach
                      </div>
                    @endif
                  </article>
                @endif
              @endforeach
            </div>
          @else
            <p class="edu-empty">Subjects and classes will appear here once added.</p>
          @endif
        </section>

        {{-- 4. Experience & Education --}}
        <section class="edu-section" id="edu-experience">
          <h2 class="edu-section__title"><i class="fa-solid fa-briefcase" aria-hidden="true"></i> Experience &amp; Education{!! $eduPencil('experience', 'Experience & education') !!}</h2>

          <div class="edu-exp-stats">
            <div class="edu-exp-stat">
              <i class="fa-solid fa-clock" aria-hidden="true"></i>
              <strong>{{ $yearsExperience }}+</strong>
              <span>Years Experience</span>
            </div>
            <div class="edu-exp-stat">
              <i class="fa-solid fa-users" aria-hidden="true"></i>
              <strong>{{ number_format($studentsTaught) }}</strong>
              <span>Students Taught</span>
            </div>
            <div class="edu-exp-stat">
              <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
              <strong>{{ number_format((int) $educator->approved_materials_count) }}</strong>
              <span>Materials</span>
            </div>
          </div>

          <div class="edu-exp-grid">
            <div>
              <h4>Experience{!! $eduPencil('affiliations', 'Schools & institutes') !!}</h4>
              @forelse($experienceEntries as $entry)
                @php
                  $exp = $entry['exp'];
                  $linkedInstitute = $entry['institute'];
                  $isAssociated = (bool) ($entry['associated'] ?? false);
                  $duration = $isAssociated ? null : (\App\Models\Educator::experienceDurationLabel($exp) ?: null);
                @endphp
                <div class="edu-timeline-item {{ $linkedInstitute ? 'edu-timeline-item--institute' : '' }}">
                  <strong>{{ $exp['title'] ?? 'Experience' }}</strong>
                  @if(! $isAssociated && \App\Models\Educator::experienceIsCurrent($exp))
                    <span class="edu-role-tag edu-role-tag--current">Current</span>
                  @elseif(! $isAssociated && (filled($exp['end_year'] ?? null) || filled($exp['start_year'] ?? null)))
                    <span class="edu-role-tag">Former</span>
                  @endif
                  <span class="text-muted">
                    @if($linkedInstitute)
                      <a href="{{ $linkedInstitute->publicUrl() }}" class="edu-exp-org-link">{{ $exp['organization'] }}</a>
                    @else
                      {{ $exp['organization'] ?? '' }}
                    @endif
                    @foreach(collect([$exp['subject'] ?? null, $duration, $exp['city'] ?? null])->filter() as $part)
                      @if(filled($exp['organization'] ?? null) || ! $loop->first) · @endif{{ $part }}
                    @endforeach
                  </span>
                  @if(!empty($exp['description']))
                    <p class="mb-0 mt-1">{{ $exp['description'] }}</p>
                  @endif
                  @if($linkedInstitute)
                    {{-- The school/institute is on SoilnWater: a link to its profile --}}
                    <a href="{{ $linkedInstitute->publicUrl() }}" class="edu-exp-institute">
                      @if($linkedInstitute->logoUrl())
                        <img src="{{ $linkedInstitute->logoUrl() }}" alt="" class="edu-exp-institute__logo" loading="lazy">
                      @else
                        <span class="edu-exp-institute__logo edu-exp-institute__logo--placeholder"><i class="fa-solid fa-school" aria-hidden="true"></i></span>
                      @endif
                      <span>View {{ strtolower(\App\Support\SchoolInstituteHelper::label($linkedInstitute->user?->role)) }} profile</span>
                      <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                  @endif
                </div>
              @empty
                <p class="edu-empty">No experience listed yet.</p>
              @endforelse
            </div>
            <div>
              <h4>Education</h4>
              @forelse($qualifications as $qual)
                <div class="edu-edu-item">
                  <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                  <div>
                    <strong>{{ $qual['degree'] ?? 'Qualification' }}</strong>
                    <div class="text-muted small">{{ collect([$qual['institution'] ?? null, $qual['year'] ?? null])->filter()->implode(' · ') }}</div>
                  </div>
                </div>
              @empty
                <p class="edu-empty">No education listed yet.</p>
              @endforelse
            </div>
          </div>
        </section>

        {{-- 5. Courses --}}
        @if($showCourses)
        <section class="edu-section" id="edu-courses">
          <div class="edu-section__head">
            <h2 class="edu-section__title"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> Courses{!! $eduPencil('materials', 'Courses & material') !!}</h2>
            @if(($coursesTotal ?? $courses->count()) > 0)
              <a href="{{ route('educator.courses', $educator->slug) }}" class="edu-section__link">
                View all <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
              </a>
            @endif
          </div>
          @if($courses->isNotEmpty())
            <div
              class="edu-profile-carousel edu-courses-carousel card-carousel auto-ad-slider"
              data-slide-by="card"
              data-carousel-cols="{{ $courseCarouselCols }}"
              data-show-arrows="true"
              data-show-dots="false"
              data-pause-on-hover="true"
              aria-label="Courses slider"
            >
              <div class="card-carousel-track">
                @foreach($courses as $course)
                  <div class="card-carousel-item">
                    @include('frontend.educator.partials.course-card', ['course' => $course])
                  </div>
                @endforeach
              </div>
            </div>
          @else
            <p class="edu-empty">No courses yet. Only you can see this section until you add one: <a href="{{ route('educator.materials.create') }}">upload study guides, videos, reference books, papers or assignments</a> and they appear here once approved.</p>
          @endif
        </section>
        @endif

        {{-- Study Material --}}
        @if($showStudyMaterials)
        <section class="edu-section" id="edu-study-materials">
          <div class="edu-section__head">
            <h2 class="edu-section__title"><i class="fa-solid fa-folder-open" aria-hidden="true"></i> Study Material{!! $eduPencil('materials', 'Courses & material') !!}</h2>
            @if(($studyMaterialsTotal ?? $studyMaterials->count()) > 0)
              <a href="{{ route('educator.study-materials', $educator->slug) }}" class="edu-section__link edu-section__link--cta">
                Browse all materials <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
              </a>
            @endif
          </div>
          @if(($studyMaterials ?? collect())->isNotEmpty())
            <div
              class="edu-profile-carousel edu-study-materials-carousel card-carousel auto-ad-slider"
              data-slide-by="card"
              data-carousel-cols="{{ $studyMaterialCarouselCols }}"
              data-show-arrows="true"
              data-show-dots="false"
              data-pause-on-hover="true"
              aria-label="Study material slider"
            >
              <div class="card-carousel-track">
                @foreach($studyMaterials as $material)
                  <div class="card-carousel-item">
                    @include('frontend.educator.partials.study-material-card', ['material' => $material, 'showActions' => false, 'carousel' => true])
                  </div>
                @endforeach
              </div>
            </div>
          @else
            <p class="edu-empty">No study materials yet. Only you can see this section until you add some: <a href="{{ route('educator.materials.create') }}">upload study material</a> and it appears here once approved.</p>
          @endif
        </section>
        @endif

        {{-- Articles: the teacher's published Community articles --}}
        @if($showArticles)
        <section class="edu-section" id="edu-articles">
          <div class="edu-section__head">
            <h2 class="edu-section__title"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Articles</h2>
            @if(($articlesTotal ?? 0) > $articlesPreview->count())
              <a href="{{ route('community.authors.show', ['uniqueName' => $educator->user->authorUniqueName(), 'type' => 'articles']) }}" class="edu-section__link">
                View all <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
              </a>
            @endif
          </div>
          @if($articlesPreview->isNotEmpty())
            <div class="edu-articles-list">
              @foreach($articlesPreview as $article)
                @php $articleImage = $article->featuredImageUrl(); @endphp
                <a href="{{ route('community.show', $article) }}" class="edu-article-card">
                  @if($articleImage)
                    <img src="{{ $articleImage }}" alt="" class="edu-article-card__image" loading="lazy">
                  @else
                    <span class="edu-article-card__image edu-article-card__image--placeholder"><i class="fa-solid fa-newspaper" aria-hidden="true"></i></span>
                  @endif
                  <span class="edu-article-card__body">
                    <strong class="edu-article-card__title">{{ $article->title }}</strong>
                    @if(filled($article->excerpt))
                      <span class="edu-article-card__excerpt">{{ \Illuminate\Support\Str::limit(strip_tags($article->excerpt), 120) }}</span>
                    @endif
                    @if($article->published_at)
                      <span class="edu-article-card__date">{{ $article->published_at->format('d M Y') }}</span>
                    @endif
                  </span>
                </a>
              @endforeach
            </div>
          @else
            <p class="edu-empty">No articles yet. Only you can see this section until you publish one: <a href="{{ route('community.posts.create', ['type' => 'articles']) }}">write an article in Community</a> (type "Articles") and it appears here.</p>
          @endif
        </section>
        @endif

        {{-- Gallery: photos the teacher added in their profile --}}
        @if($showGallery)
        <section class="edu-section" id="edu-gallery">
          <h2 class="edu-section__title"><i class="fa-solid fa-images" aria-hidden="true"></i> Gallery</h2>
          @if($galleryPhotos !== [])
            <div class="edu-gallery-grid">
              @foreach($galleryPhotos as $photo)
                <a href="{{ asset($photo) }}" class="edu-gallery-grid__item" target="_blank" rel="noopener">
                  <img src="{{ asset($photo) }}" alt="Photo from {{ $educator->display_name }}" loading="lazy">
                </a>
              @endforeach
            </div>
          @else
            <p class="edu-empty">No photos yet. Only you can see this section until you add some: <a href="{{ $profileEditUrl }}#edu-section-gallery">add photos in your profile</a>.</p>
          @endif
        </section>
        @endif

        @if($showTuitionDetails)
        {{-- 14. Fees & Packages --}}
        <section class="edu-section" id="edu-fees">
          <h2 class="edu-section__title"><i class="fa-solid fa-indian-rupee-sign" aria-hidden="true"></i> Fees &amp; Packages{!! $eduPencil('fees', 'Fees & packages') !!}</h2>
          @php
            $tuitionBatches = $educator->normalizedTuitionBatches();
            $tuitionDeliveryOptions = $educator->activeTuitionDeliveryOptions();
          @endphp
          @if($tuitionDeliveryOptions !== [])
            @php
              $deliveryIcons = [
                'home' => 'fa-house',
                'personal' => 'fa-user',
                'online' => 'fa-laptop',
                'tuition_point' => 'fa-location-dot',
              ];
            @endphp
            <div class="edu-delivery-grid {{ $tuitionBatches !== [] ? 'mb-3' : '' }}">
              @foreach($tuitionDeliveryOptions as $deliveryOption)
                <article class="edu-delivery-card edu-delivery-card--{{ $deliveryOption['key'] }}">
                  <div class="edu-delivery-card__head">
                    <span class="edu-delivery-card__icon" aria-hidden="true">
                      <i class="fa-solid {{ $deliveryIcons[$deliveryOption['key']] ?? 'fa-circle' }}"></i>
                    </span>
                    <h3 class="edu-delivery-card__title">{{ $deliveryOption['label'] }}</h3>
                  </div>
                  @foreach($deliveryOption['offerings'] ?? [] as $offering)
                    <div class="edu-delivery-offering-public">
                      @php
                        $offeringMeta = array_filter([
                          filled($offering['class'] ?? '') ? 'Class '.$offering['class'] : '',
                          $offering['subject'] ?? '',
                          $offering['board'] ?? '',
                        ]);
                      @endphp
                      @if($offeringMeta !== [])
                        <p class="edu-delivery-card__row mb-1">
                          <span>Class / subject</span>
                          <strong>{{ implode(' · ', $offeringMeta) }}</strong>
                        </p>
                      @endif
                      @if(filled($offering['batch_strength'] ?? ''))
                        <p class="edu-delivery-card__row mb-1">
                          <span>Batch size</span>
                          <strong>{{ $offering['batch_strength'] }}</strong>
                        </p>
                      @endif
                      @if(filled($offering['fee'] ?? ''))
                        <p class="edu-delivery-card__row mb-1">
                          <span>Fee</span>
                          <strong>{{ $offering['fee'] }}</strong>
                        </p>
                      @endif
                      @if(filled($offering['timings'] ?? ''))
                        <p class="edu-delivery-card__row mb-1">
                          <span>Timings</span>
                          <strong>{{ $offering['timings'] }}</strong>
                        </p>
                      @endif
                      <p class="edu-delivery-card__row mb-1">
                        <span>Enrolment</span>
                        <strong>{{ filter_var($offering['enrolment_open'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 'Open' : 'Closed' }}</strong>
                      </p>
                      @if(filled($offering['note'] ?? ''))
                        <p class="small text-muted mb-2">{{ $offering['note'] }}</p>
                      @endif
                    </div>
                  @endforeach
                </article>
              @endforeach
            </div>
          @endif
          @if($tuitionBatches !== [])
            <div class="edu-fees-table-wrap">
              <table class="edu-fees-table">
                <thead>
                  <tr>
                    <th>Class</th>
                    <th>Subject</th>
                    <th>Batch</th>
                    <th>Batch time</th>
                    <th>Days</th>
                    <th>Students</th>
                    <th>Cost</th>
                    <th>Seats</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($tuitionBatches as $batch)
                    <tr>
                      <td>{{ $batch['class'] ?: '—' }}</td>
                      <td>{{ $batch['subject'] ?: '—' }}</td>
                      <td>{{ $batch['batch_type'] ?: '—' }}</td>
                      <td>{{ $batch['batch_time'] ?: '—' }}</td>
                      <td>{{ $batch['days_label'] ?: '—' }}</td>
                      <td>{{ $batch['student_count'] ?: '—' }}</td>
                      <td><strong>{{ $batch['cost'] ?: '—' }}</strong></td>
                      <td>
                        @if(($batch['seats_status'] ?? 'available') === 'full')
                          <span class="text-danger fw-semibold">Batch full</span>
                        @else
                          <button
                            type="button"
                            class="edu-fees-table__enroll-btn js-edu-enroll-seat text-success fw-semibold"
                            data-class="{{ e($batch['class'] ?? '') }}"
                            data-subject="{{ e($batch['subject'] ?? '') }}"
                            data-batch="{{ e($batch['batch_type'] ?? '') }}"
                            data-cost="{{ e($batch['cost'] ?? '') }}"
                            data-students="{{ e($batch['student_count'] ?? '') }}"
                            aria-label="Enroll in {{ e(trim(($batch['class'] ?? '').' '.($batch['subject'] ?? '').' '.($batch['batch_type'] ?? ''))) }}"
                          >
                            Seats available
                          </button>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
          @if($educator->tuition_charges)
            <div class="edu-fees-box {{ $tuitionBatches !== [] ? 'mt-3' : '' }}">
              <p class="mb-1 text-muted small">Additional fee notes</p>
              <strong>{{ $educator->tuition_charges }}</strong>
            </div>
          @elseif($tuitionBatches === [] && $tuitionDeliveryOptions === [])
            <p class="edu-empty">Fee details not published. Send an enquiry to discuss packages.</p>
          @endif
        </section>
        @endif

        {{-- 15. Ask a Question --}}
        <section class="edu-section" id="edu-question">
          <h2 class="edu-section__title"><i class="fa-solid fa-circle-question" aria-hidden="true"></i> Ask a Question</h2>

          @auth
            @php
              $questionTopics = $isTutorProfile
                ? ['Tuition fees & batches', 'Availability & timings', 'Home / personal tuition', 'Demo class enquiry']
                : ['Subjects & syllabus', 'Teaching experience', 'Class schedule', 'Demo class enquiry'];
            @endphp
            <form
              id="eduQuickQuestionForm"
              class="edu-question-form"
              method="POST"
              action="{{ route('educator.enquiry', $educator->slug) }}"
              novalidate
            >
              @csrf
              <input type="hidden" name="name" value="{{ auth()->user()->name }}">
              <input type="hidden" name="email" value="{{ auth()->user()->email }}">
              <input type="hidden" name="phone" value="{{ auth()->user()->phone_number }}">

              <div class="edu-question-form__header">
                <div class="edu-question-form__icon" aria-hidden="true">
                  <i class="fa-solid fa-comments"></i>
                </div>
                <div>
                  <h3 class="edu-question-form__title">Ask {{ $educator->display_name }} directly</h3>
                  <p class="edu-question-form__hint">
                    {{ $isTutorProfile
                      ? 'Ask about tuition batches, fees, availability, or how classes are conducted.'
                      : 'Ask about subjects, teaching approach, experience, or how classes are run.' }}
                  </p>
                </div>
              </div>

              <div class="edu-question-form__topics">
                <span class="edu-question-form__label">Popular topics</span>
                <div class="edu-question-form__topic-list">
                  @foreach($questionTopics as $topic)
                    <button type="button" class="edu-question-form__topic js-edu-question-topic" data-topic="{{ $topic }}">
                      {{ $topic }}
                    </button>
                  @endforeach
                </div>
              </div>

              <div class="edu-question-form__fields">
                <div class="edu-question-form__field">
                  <label class="edu-question-form__label" for="eduQuickSubject">
                    Topic <span class="edu-question-form__optional">(optional)</span>
                  </label>
                  <div class="edu-question-form__input-wrap">
                    <i class="fa-solid fa-tag" aria-hidden="true"></i>
                    <input
                      type="text"
                      id="eduQuickSubject"
                      name="subject"
                      class="edu-question-form__input"
                      placeholder="{{ $isTutorProfile ? 'e.g. Class 10 Maths tuition batch' : 'e.g. Class 10 Science teaching experience' }}"
                    >
                  </div>
                </div>

                <div class="edu-question-form__field edu-question-form__field--wide">
                  <label class="edu-question-form__label" for="eduQuickMessage">Your question</label>
                  <textarea
                    id="eduQuickMessage"
                    name="message"
                    class="edu-question-form__textarea"
                    rows="4"
                    maxlength="5000"
                    required
                    placeholder="Write your question clearly — include class, subject, or any details that will help {{ $educator->display_name }} reply faster."
                  ></textarea>
                  <div class="edu-question-form__field-footer">
                    <span class="edu-question-form__char-count"><span class="js-edu-question-char-count">0</span> / 5000</span>
                  </div>
                </div>
              </div>

              <div class="edu-question-form__actions">
                <p class="edu-question-form__note">
                  <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                  Your message is sent privately to the educator. You will be notified when they respond.
                </p>
                <button type="submit" class="edu-btn edu-btn-primary edu-question-form__submit" id="eduQuickQuestionSubmit">
                  <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                  <span class="btn-text">Send question</span>
                </button>
              </div>
            </form>
          @else
            <div class="edu-question-login">
              <div class="edu-question-login__icon" aria-hidden="true">
                <i class="fa-solid fa-circle-question"></i>
              </div>
              <div class="edu-question-login__body">
                <h3 class="edu-question-login__title">Have a question?</h3>
                <p class="edu-question-login__text">
                  {{ $isTutorProfile
                    ? 'Sign in to ask about tuition batches, fees, availability, or teaching style.'
                    : 'Sign in to ask about subjects, classes, experience, or teaching approach.' }}
                </p>
                <button type="button" class="edu-btn edu-btn-primary edu-question-login__btn js-edu-guest-action" data-action="question">
                  <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                  Login to ask a question
                </button>
              </div>
            </div>
          @endauth
        </section>

        {{-- Students & Reviews --}}
        <section class="edu-section" id="edu-reviews" data-review-url="{{ route('educator.review', $educator->slug) }}">
          <h2 class="edu-section__title"><i class="fa-solid fa-star" aria-hidden="true"></i> Students &amp; Reviews</h2>

          <div class="edu-testimonials js-edu-testimonial-carousel {{ $testimonials->isEmpty() ? 'is-empty' : '' }}" id="eduTestimonialCarousel">
            <div class="edu-testimonials__head">
              <h3 class="h6 mb-0">What Students Say</h3>
              <div class="edu-testimonials__nav">
                <button type="button" class="edu-testimonials__btn js-edu-testimonial-prev" aria-label="Previous testimonial">
                  <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="edu-testimonials__btn js-edu-testimonial-next" aria-label="Next testimonial">
                  <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </button>
              </div>
            </div>
            <div class="edu-testimonials__viewport">
              <div class="edu-testimonials__track js-edu-testimonial-track" id="eduTestimonialTrack">
                @foreach($testimonials as $item)
                  @include('frontend.educator.partials.testimonial-item', ['item' => $item])
                @endforeach
              </div>
            </div>
          </div>

          <div
            id="educatorReviewsSection"
            data-review-url="{{ route('educator.review', $educator->slug) }}"
            data-reviews-url="{{ route('educator.reviews', $educator->slug) }}"
            data-reviews-total="{{ (int) ($profileReviewsTotal ?? 0) }}"
            data-reviews-preview-limit="5"
          >
            <div class="edu-reviews-summary js-edu-rating-block{{ $hasReviews ? '' : ' d-none' }}">
              <div class="edu-reviews-summary__score">
                <strong class="edu-reviews-summary__value js-edu-avg-rating">{{ number_format((float) $educator->average_rating, 1) }}</strong>
                <span class="edu-reviews-summary__out-of">out of 5</span>
              </div>
              <div class="edu-reviews-summary__stars js-edu-stars" aria-label="{{ number_format((float) $educator->average_rating, 1) }} out of 5 stars">
                @for($s = 1; $s <= 5; $s++)
                  <i class="fa-{{ $s <= (int) round((float) $educator->average_rating) ? 'solid' : 'regular' }} fa-star" aria-hidden="true"></i>
                @endfor
              </div>
              <p class="edu-reviews-summary__meta mb-0">
                Based on <span class="js-edu-reviews-count">{{ number_format($reviewsCount) }}</span> <span class="js-edu-reviews-word">{{ \Illuminate\Support\Str::plural('review', $reviewsCount) }}</span>
                <span class="edu-reviews-summary__note">(profile + study materials)</span>
              </p>
            </div>

            <h3 class="edu-reviews-list__title">All Reviews</h3>

            <div id="educatorReviewsList">
              @forelse(($profileReviews ?? collect()) as $item)
                @include('frontend.educator.partials.review-item', ['item' => $item])
              @empty
                <p class="edu-empty mb-0" id="educatorReviewsEmpty">No reviews yet. Be the first to share your experience.</p>
              @endforelse
            </div>

            <div class="edu-reviews-see-all {{ ($profileReviewsTotal ?? 0) > 5 ? '' : 'd-none' }}" id="educatorReviewsSeeAll">
              <button
                type="button"
                class="edu-btn edu-btn-outline edu-reviews-see-all__btn js-edu-reviews-see-all"
                aria-controls="educatorReviewsModal"
              >
                <span class="btn-text">See all reviews</span>
                <span class="btn-meta">(<span class="js-edu-see-all-count">{{ number_format($profileReviewsTotal ?? 0) }}</span> total)</span>
              </button>
            </div>

            @if(! auth()->check() || ($canWriteReview ?? false))
            <div class="edu-review-compose" id="educatorReviewCompose">
            @auth
              @php
                $selectedRating = (int) old('rating', $userReview?->rating ?: 5);
                $ratingLabels = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'];
                $reviewText = old('review', $userReview?->review ?? '');
              @endphp
              <form id="educatorReviewForm" class="edu-review-form" novalidate>
                @csrf
                <div class="edu-review-form__header">
                  <div class="edu-review-form__icon" aria-hidden="true">
                    <i class="fa-solid fa-pen-to-square"></i>
                  </div>
                  <div>
                    <h4 class="edu-review-form__title">{{ ($userReview ?? null) ? 'Update your review' : 'Write a review' }}</h4>
                    <p class="edu-review-form__hint">Share your experience as a parent or student and help others choose the right {{ strtolower($educator->roleLabel()) }}.</p>
                  </div>
                </div>

                <div class="edu-review-form__rating-block">
                  <span class="edu-review-form__label">How would you rate them?</span>
                  <div class="edu-review-form__rating-row">
                    <div class="edu-star-picker" role="radiogroup" aria-label="Your rating">
                      <input type="hidden" name="rating" id="educatorReviewRating" value="{{ $selectedRating }}">
                      @foreach (range(1, 5) as $stars)
                        <button
                          type="button"
                          class="edu-star-picker__btn {{ $stars <= $selectedRating ? 'is-active' : '' }}"
                          data-rating="{{ $stars }}"
                          aria-label="{{ $stars }} {{ $stars === 1 ? 'star' : 'stars' }}"
                        >
                          <i class="fa-solid fa-star" aria-hidden="true"></i>
                        </button>
                      @endforeach
                    </div>
                    <span class="edu-review-form__rating-label js-edu-rating-label">{{ $ratingLabels[$selectedRating] ?? 'Excellent' }}</span>
                  </div>
                </div>

                <div class="edu-review-form__fields">
                  <div class="edu-review-form__field">
                    <label class="edu-review-form__label" for="educatorStudentClass">Class / Course <span class="edu-review-form__optional">(optional)</span></label>
                    <div class="edu-review-form__input-wrap">
                      <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                      <input
                        type="text"
                        id="educatorStudentClass"
                        name="student_class"
                        class="edu-review-form__input"
                        value="{{ old('student_class', $userReview?->student_class) }}"
                        placeholder="e.g. Class 12, B.Sc Physics"
                      >
                    </div>
                  </div>

                  <div class="edu-review-form__field edu-review-form__field--wide">
                    <label class="edu-review-form__label" for="educatorReviewText">Your feedback</label>
                    <textarea
                      id="educatorReviewText"
                      name="review"
                      class="edu-review-form__textarea"
                      rows="4"
                      maxlength="2000"
                      placeholder="What did you learn? How was their teaching style, clarity, and support?"
                    >{{ $reviewText }}</textarea>
                    <div class="edu-review-form__field-footer">
                      <span class="edu-review-form__char-count"><span class="js-edu-review-char-count">{{ strlen($reviewText) }}</span> / 2000</span>
                    </div>
                  </div>
                </div>

                <div class="edu-review-form__actions">
                  <p class="edu-review-form__note">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    Reviews are visible on this profile and may appear in testimonials.
                  </p>
                  <button type="submit" class="edu-btn edu-btn-primary edu-review-form__submit" id="educatorReviewSubmitBtn">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span class="btn-text">{{ ($userReview ?? null) ? 'Update review' : 'Submit review' }}</span>
                  </button>
                </div>
              </form>
            @else
              <div class="edu-review-login">
                <div class="edu-review-login__icon" aria-hidden="true">
                  <i class="fa-solid fa-star"></i>
                </div>
                <div class="edu-review-login__body">
                  <h4 class="edu-review-login__title">Share your experience</h4>
                  <p class="edu-review-login__text">Parents and students can sign in to rate this {{ strtolower($educator->roleLabel()) }} and help others make informed choices.</p>
                  <button type="button" class="edu-btn edu-btn-primary edu-review-login__btn js-edu-guest-action" data-action="review">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    Login to review
                  </button>
                </div>
              </div>
            @endauth
            </div>
            @endif
          </div>
        </section>
      </main>

      {{-- Right sticky sidebar --}}
      <aside class="edu-sidebar" aria-label="Profile summary">
        <div class="edu-sidebar-card">
          <h3><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Availability</h3>
          @if($educator->is_available_now)
            <span class="edu-available-now"><i class="fa-solid fa-circle" aria-hidden="true"></i> Accepting private tuitions</span>
          @endif
          @forelse($availability as $slot)
            <div class="d-flex justify-content-between small py-1 border-bottom">
              <span>{{ $slot['day'] ?? '—' }}</span>
              <span class="text-muted">{{ $slot['slots'] ?? '—' }}</span>
            </div>
          @empty
            <p class="edu-empty mb-2">Availability not set.</p>
          @endforelse
          @if($modes->isNotEmpty())
            <div class="mt-2">
              @foreach($modes as $mode)
                <span class="edu-mode-label"><i class="fa-solid fa-check" aria-hidden="true"></i> {{ $mode }}</span>
              @endforeach
            </div>
          @endif
        </div>

        @if($showLocationSidebar)
        <div class="edu-sidebar-card edu-sidebar-card--location">
          @if($educator->locationLabel())
            <div class="edu-sidebar-detail">
              <h4 class="edu-sidebar-detail__label">Location</h4>
              @if($educator->locationLabel())
                <p class="edu-sidebar-detail__value">
                  <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                  {{ $educator->locationLabel() }}
                </p>
              @endif
            </div>
          @endif

          @if($affiliatedInstitutes->isNotEmpty())
            <div class="edu-sidebar-detail">
              <h4 class="edu-sidebar-detail__label">Associated on SoilnWater</h4>
              <ul class="edu-sidebar-affiliations list-unstyled mb-0">
                @foreach($affiliatedInstitutes as $institute)
                  <li>
                    <a href="{{ $institute->publicUrl() }}" class="edu-sidebar-affiliations__link">
                      <i class="fa-solid fa-school" aria-hidden="true"></i>
                      {{ $institute->displayName() }}
                    </a>
                    @if($institute->pivot->role_title)
                      <span class="edu-sidebar-affiliations__meta">{{ $institute->pivot->role_title }}</span>
                    @endif
                  </li>
                @endforeach
              </ul>
            </div>
          @elseif(filled($educator->associated_institute))
            <div class="edu-sidebar-detail">
              <h4 class="edu-sidebar-detail__label">Institute</h4>
              <p class="edu-sidebar-detail__value">
                <i class="fa-solid fa-school" aria-hidden="true"></i>
                {{ $educator->associated_institute }}
              </p>
            </div>
          @endif

          @if(filled($tuitionPointLabel))
            <div class="edu-sidebar-detail">
              <h4 class="edu-sidebar-detail__label">Tuition point</h4>
              <p class="edu-sidebar-detail__value">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                {{ $tuitionPointLabel }}
              </p>
              @if($educator->hasTuitionPointMap())
                <a
                  href="https://www.google.com/maps/search/?api=1&query={{ $educator->tuition_latitude }},{{ $educator->tuition_longitude }}"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="edu-sidebar-detail__link"
                >
                  <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Open in Google Maps
                </a>
              @endif
            </div>
          @endif

          @if(filled($educator->tuition_timings))
            <div class="edu-sidebar-detail">
              <h4 class="edu-sidebar-detail__label">Tuition timings</h4>
              <p class="edu-sidebar-detail__value">
                <i class="fa-solid fa-clock" aria-hidden="true"></i>
                {{ $educator->tuition_timings }}
              </p>
            </div>
          @endif
        </div>
        @endif

        <div class="edu-sidebar-card edu-sidebar-card--contact">
          <h3><i class="fa-solid fa-envelope" aria-hidden="true"></i> Contact &amp; Enquiry</h3>
          <ul class="edu-sidebar-list">
            @if($publicPhones !== [])<li><span>Phone</span><span>@include('frontend.partials.profile-phone-links', ['phones' => $publicPhones, 'asList' => true])</span></li>@endif
            @if($publicEmail)<li><span>Email</span><span>{{ $publicEmail }}</span></li>@endif
            @if($publicWhatsapp)<li><span>WhatsApp</span><span>{{ $publicWhatsapp }}</span></li>@endif
          </ul>
          @if($publicPhones === [] && ! $publicEmail && ! $publicWhatsapp && ! $educator->hasSocialLinks())
            <p class="edu-empty mb-0">Contact details not published.</p>
          @endif
          @include('frontend.educator.partials.social-links', ['educator' => $educator])
          <button type="button" class="edu-btn edu-btn-primary js-edu-open-enquiry" data-enquiry-kind="general">
            <i class="fa-solid fa-envelope" aria-hidden="true"></i> Send Enquiry
          </button>
        </div>

        <div class="edu-sidebar-card">
          <h3><i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Teaching Stats</h3>
          <div class="edu-stat-row">
            <i class="fa-solid fa-clock" aria-hidden="true"></i>
            <span>Experience</span>
            <strong>{{ $yearsExperience }}+ yrs</strong>
          </div>
          <div class="edu-stat-row">
            <i class="fa-solid fa-users" aria-hidden="true"></i>
            <span>Students taught</span>
            <strong>{{ number_format($studentsTaught) }}</strong>
          </div>
          @if($hasReviews)
          <div class="edu-stat-row">
            <i class="fa-solid fa-star" aria-hidden="true"></i>
            <span>Rating</span>
            <strong>{{ number_format((float) $educator->average_rating, 1) }}/5</strong>
          </div>
          @endif
          <div class="edu-stat-row">
            <i class="fa-solid fa-heart" aria-hidden="true"></i>
            <span>Followers</span>
            <strong class="js-edu-followers-count">{{ number_format($educator->followers_count) }}</strong>
          </div>
        </div>

        @if($showAchievements)
        <div class="edu-sidebar-card">
          <h3><i class="fa-solid fa-trophy" aria-hidden="true"></i> Achievements{!! $eduPencil('achievements', 'Achievements') !!}</h3>
          @forelse($achievements as $item)
            <div class="edu-cert-item"><i class="fa-solid fa-trophy" aria-hidden="true"></i> {{ $item }}</div>
          @empty
            <p class="edu-empty mb-0">No achievements listed. Only you can see this until you add one.</p>
          @endforelse
        </div>
        @endif

        @if($showCertifications)
        <div class="edu-sidebar-card">
          <h3><i class="fa-solid fa-award" aria-hidden="true"></i> Certifications{!! $eduPencil('achievements', 'Achievements') !!}</h3>
          @forelse($certifications as $item)
            <div class="edu-cert-item"><i class="fa-solid fa-certificate" aria-hidden="true"></i> {{ $item }}</div>
          @empty
            <p class="edu-empty mb-0">No certifications listed. Only you can see this until you add one.</p>
          @endforelse
        </div>
        @endif
      </aside>
    </div>
  </div>
</div>

<div class="modal fade" id="educatorReviewsModal" tabindex="-1" aria-labelledby="educatorReviewsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable edu-reviews-modal__dialog">
    <div class="modal-content edu-reviews-modal">
      <div class="modal-header edu-reviews-modal__header">
        <div class="edu-reviews-modal__header-copy">
          <h5 class="modal-title" id="educatorReviewsModalLabel">
            <i class="fa-solid fa-star" aria-hidden="true"></i> All Reviews
          </h5>
          <p class="edu-reviews-modal__subtitle mb-0">
            <span class="js-edu-modal-reviews-count">{{ number_format($profileReviewsTotal ?? 0) }}</span> reviews for {{ $educator->display_name }}
          </p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body edu-reviews-modal__body">
        <div class="edu-reviews-modal__summary">
          <div class="edu-reviews-modal__score">
            <strong class="js-edu-avg-rating">{{ number_format((float) $educator->average_rating, 1) }}</strong>
            <span>out of 5</span>
          </div>
          <div class="edu-reviews-modal__stars" aria-hidden="true">
            @for($s = 1; $s <= 5; $s++)
              <i class="fa-{{ $s <= (int) round((float) $educator->average_rating) ? 'solid' : 'regular' }} fa-star"></i>
            @endfor
          </div>
          <p class="edu-reviews-modal__summary-note mb-0">Profile and study material reviews</p>
        </div>
        <div id="educatorReviewsModalList" class="edu-reviews-modal__list"></div>
        <div id="educatorReviewsModalSentinel" class="edu-reviews-modal__sentinel" aria-hidden="true"></div>
        <div id="educatorReviewsModalLoading" class="edu-reviews-modal__loading d-none" aria-live="polite">
          <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
          <span>Loading more reviews...</span>
        </div>
        <div id="educatorReviewsModalEmpty" class="edu-reviews-modal__empty d-none">
          <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
          <p class="mb-0">No reviews yet.</p>
        </div>
      </div>
      <div class="modal-footer edu-reviews-modal__footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@include('frontend.educator.partials.notice-modal')

<div class="modal fade" id="enquiryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="educatorEnquiryForm" method="POST" action="{{ route('educator.enquiry', $educator->slug) }}" novalidate>
        @csrf
        <input type="hidden" name="enquiry_kind" id="educatorEnquiryKind" value="general">
        <div class="modal-header">
          <div>
            <h5 class="modal-title mb-1" id="educatorEnquiryModalTitle">Send enquiry</h5>
            <p class="text-muted small mb-0" id="educatorEnquiryModalLead">Ask about fees, subjects, availability, or anything else.</p>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          @guest
            <p class="text-muted mb-0" id="educatorEnquiryGuestText">Please <a href="{{ route('login') }}">log in</a> to send an enquiry.</p>
          @else
            <div id="educatorEnquiryAlert" class="alert d-none" role="alert"></div>
            <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="{{ auth()->user()->name }}" required></div>
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ auth()->user()->email }}"></div>
            <div class="mb-3"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="{{ auth()->user()->phone_number }}"></div>
            <div id="educatorEnquirySessionFields" class="js-enquiry-session-fields d-none">
              <div class="mb-3">
                <label class="form-label" for="educatorEnquiryPreferredDate">Preferred date</label>
                <input type="date" name="preferred_date" id="educatorEnquiryPreferredDate" class="form-control">
              </div>
              <div class="mb-3">
                <label class="form-label" for="educatorEnquiryPreferredTime">Preferred time</label>
                <input type="text" name="preferred_time" id="educatorEnquiryPreferredTime" class="form-control" placeholder="e.g. Weekday evenings, Saturday 10 AM">
              </div>
              <div class="mb-3">
                <label class="form-label" for="educatorEnquiryClassInterest">Class / subject</label>
                <input type="text" name="class_interest" id="educatorEnquiryClassInterest" class="form-control" placeholder="e.g. Class 10 Physics">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="educatorEnquirySubjectLine">Topic</label>
              <input type="text" name="subject" id="educatorEnquirySubjectLine" class="form-control">
            </div>
            <div class="mb-0">
              <label class="form-label" for="educatorEnquiryMessage">Message</label>
              <textarea name="message" id="educatorEnquiryMessage" class="form-control" rows="4" required></textarea>
            </div>
          @endguest
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
          @auth
            <button type="submit" class="btn btn-primary" id="educatorEnquirySubmitBtn">
              <span class="btn-text">Send enquiry</span>
            </button>
          @endauth
        </div>
      </form>
    </div>
  </div>
</div>
@if($canEditInline)
  @include('frontend.educator.partials.inline.editor-ui', ['educator' => $educator])
@endif
@endsection

@push('scripts')
@include('community.partials.toastr-assets')
<script src="{{ \App\Support\AssetVersion::url('assets/js/profile-section-nav.js') }}"></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/educator-profile.js') }}"></script>
@if($canEditInline ?? false)
<script src="{{ \App\Support\AssetVersion::url('assets/js/educator-inline-edit.js') }}"></script>
@endif
@endpush
