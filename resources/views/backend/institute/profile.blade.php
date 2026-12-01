@extends('backend.layouts.app')

@section('title', $institute->roleLabel().' Profile')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/institute-portal.css') }}?v={{ now()->timestamp }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
@endpush

@section('content')
@php
  use App\Support\InstituteGallery;
  use App\Support\InstituteGrades;
  $galleryItems = InstituteGallery::entries($institute->gallery);
  $gradesList = InstituteGrades::forForm($institute->grades_offered, old('grades_offered'));
  $facilitiesList = old('facilities', $institute->facilities ?? []);
  $facilitiesList = is_array($facilitiesList) ? array_values(array_filter($facilitiesList, fn ($f) => is_string($f) && trim($f) !== '')) : [];
  if ($facilitiesList === []) {
      $facilitiesList = [''];
  }
  $storedGradesCount = count($institute->gradesOfferedEntries());
  $storedFacilitiesCount = count(array_filter($institute->facilities ?? [], fn ($f) => is_string($f) && trim($f) !== ''));
  $gradesSectionEnabled = old('grades_section_enabled') !== null
      ? (bool) old('grades_section_enabled')
      : $storedGradesCount > 0;
  $facilitiesSectionEnabled = old('facilities_section_enabled') !== null
      ? (bool) old('facilities_section_enabled')
      : $storedFacilitiesCount > 0;
  $gallerySectionEnabled = old('gallery_section_enabled') !== null
      ? (bool) old('gallery_section_enabled')
      : $galleryItems->isNotEmpty();
  // (what the public page shows now: the saved courses and streams, or the standard ones)
  $courseWingsList = \App\Support\InstituteCourseWings::wings(old('course_wings', data_get($institute->profile_meta, 'course_wings')), $institute->user?->isSchool() ?? true);
  $streamsList = \App\Support\InstituteCourseWings::streams(old('streams', data_get($institute->profile_meta, 'streams')), $institute->user?->isSchool() ?? true);
@endphp
<div class="admin-panel ems-page institute-portal">
    @includeWhen($managedInstitute, 'backend.institute.partials.admin-manage-bar')

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div id="schoolInstituteProfileAlert" class="alert d-none" role="alert"></div>

    <div class="ems-hero mb-4 d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <p class="ems-kicker mb-1">{{ $institute->roleLabel() }} Profile</p>
            <h2 class="admin-title mb-1">{{ $managedInstitute ? 'Edit public profile' : 'Edit your public profile' }}</h2>
            <p class="mb-0 text-secondary">
                Update your {{ strtolower($institute->roleLabel()) }} details visible on the public listing and profile page.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ $portalRoute('public-page.edit') }}" class="btn btn-outline-primary">
                <i class="fa-solid fa-globe me-1"></i> Manage public page
            </a>
            @if($institute->isApproved())
                <a href="{{ $institute->publicUrl() }}" target="_blank" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View live page
                </a>
            @endif
        </div>
    </div>

    <form id="schoolInstituteProfileForm" method="POST" action="{{ $portalRoute('profile.update') }}" enctype="multipart/form-data" class="chart-card" data-has-logo="{{ $institute->logoUrl() ? '1' : '0' }}">
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-md-8">
                <div class="mb-3">
                    <label class="form-label" for="institution_name">Institution name *</label>
                    <input type="text" class="form-control" id="institution_name" name="institution_name" value="{{ old('institution_name', $institute->institution_name) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="contact_person">Contact person *</label>
                    <input type="text" class="form-control" id="contact_person" name="contact_person" value="{{ old('contact_person', $institute->contact_person) }}" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="institution_type">Institution type *</label>
                        <select class="form-select" id="institution_type" name="institution_type" required>
                            <option value="">Select type</option>
                            @php
                                $institutionTypes = \App\Support\SchoolInstituteHelper::institutionTypeOptions($institute->user?->role);
                                // (a type saved before keeps its option)
                                if (filled($institute->institution_type) && ! isset($institutionTypes[$institute->institution_type])) {
                                    $institutionTypes[$institute->institution_type] = $institute->institutionTypeLabel();
                                }
                            @endphp
                            @foreach ($institutionTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('institution_type', $institute->institution_type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    {{-- Colleges and institutes: the university they are affiliated to; schools: their board --}}
                    @if($institute->usesUniversityAffiliation())
                        <div class="col-md-6">
                            <label class="form-label" for="university_affiliation">Affiliated university *</label>
                            <input type="text" class="form-control" id="university_affiliation" name="university_affiliation" value="{{ old('university_affiliation', $institute->university_affiliation) }}" placeholder="e.g. HNB Garhwal University, Uttarakhand Technical University" maxlength="255" required>
                        </div>
                    @else
                        <div class="col-md-6">
                            <label class="form-label" for="board_affiliation">Board <span class="text-muted small">(optional)</span></label>
                            <input type="text" class="form-control" id="board_affiliation" name="board_affiliation" value="{{ old('board_affiliation', $institute->board_affiliation) }}" placeholder="CBSE, ICSE, State Board... (leave empty for play / junior schools)" maxlength="255">
                        </div>
                    @endif
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="tagline">Tagline *</label>
                    <input type="text" class="form-control" id="tagline" name="tagline" value="{{ old('tagline', $institute->tagline) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="about">About *</label>
                    <textarea class="form-control" id="about" name="about" rows="5" required minlength="10">{{ old('about', $institute->about) }}</textarea>
                </div>
                {{-- (a college has no classes/grades offered or Class XI & XII streams) --}}
                @unless($institute->isCollegeProfile())
                <div class="mb-3 inst-profile-section">
                    <div class="inst-profile-section__head">
                        <label class="form-label mb-0" for="grades_section_enabled">Grades / classes offered</label>
                        <div class="form-check form-switch inst-profile-section__switch mb-0">
                            <input class="form-check-input js-profile-section-toggle" type="checkbox" role="switch" id="grades_section_enabled" name="grades_section_enabled" value="1" data-section="grades" @checked($gradesSectionEnabled)>
                            <label class="form-check-label" for="grades_section_enabled">Show section</label>
                        </div>
                    </div>
                    <div id="gradesSectionBody" class="inst-profile-section__body @unless($gradesSectionEnabled) d-none @endunless" data-section-body="grades">
                        <div class="inst-grade-rows__head row g-2 d-none d-md-flex small text-muted mb-1">
                            <div class="col-md-5">Class</div>
                            <div class="col-md-3">Number of sections</div>
                            <div class="col-md-3">Students per section</div>
                            <div class="col-md-1"></div>
                        </div>
                        <div id="gradesWrap">
                            @foreach ($gradesList as $index => $gradeRow)
                                @include('backend.institute.partials.grade-offered-row', ['index' => $index, 'gradeRow' => $gradeRow])
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary js-section-control" id="addGradeRow" data-section="grades">+ Add grade</button>
                    </div>
                </div>
                @endunless
                {{-- The "Courses & Programs Offered" cards and the Class XI & XII streams on the public page --}}
                <div class="mb-3 inst-profile-section">
                    <div class="inst-profile-section__head">
                        <span class="form-label mb-0">Courses &amp; programs offered</span>
                    </div>
                    <p class="form-text mt-0 mb-2">The cards in the “Courses &amp; Programs Offered” section of your public profile, e.g. {{ match ($institute->user?->role) { 'school' => 'Primary Wing — Nursery to Class V', 'college' => 'B.Com — 3-year undergraduate programme', default => 'JEE Foundation — Class 9 to 10' } }}.</p>
                    <input type="hidden" name="courses_in_form" value="1">
                    <div id="courseWingsWrap" class="inst-wing-rows">
                        @foreach ($courseWingsList as $wingIndex => $wing)
                            @include('backend.institute.partials.course-wing-row', ['index' => $wingIndex, 'wing' => $wing])
                        @endforeach
                    </div>
                    <template id="courseWingsWrapTemplate">
                        @include('backend.institute.partials.course-wing-row', ['index' => '__INDEX__', 'wing' => []])
                    </template>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="addCourseWingRow">+ Add course / program</button>

                    {{-- (a school's only: a college or an institute has no Class XI & XII streams) --}}
                    @if($institute->hasSchoolBoardDetails())
                    <label class="form-label d-block mt-3 mb-1">Streams in Class XI &amp; XII</label>
                    <div id="streamsWrap" class="inst-stream-rows">
                        @foreach ($streamsList ?: [''] as $stream)
                            <div class="input-group input-group-sm js-repeat-row">
                                <input type="text" class="form-control" name="streams[]" value="{{ $stream }}" maxlength="60" placeholder="e.g. Science (PCM)" aria-label="Stream">
                                <button type="button" class="btn btn-outline-danger js-remove-row" aria-label="Remove stream">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <template id="streamsWrapTemplate">
                        <div class="input-group input-group-sm js-repeat-row">
                            <input type="text" class="form-control" name="streams[]" value="" maxlength="60" placeholder="e.g. Science (PCM)" aria-label="Stream">
                            <button type="button" class="btn btn-outline-danger js-remove-row" aria-label="Remove stream">&times;</button>
                        </div>
                    </template>
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="addStreamRow">+ Add stream</button>
                    @endunless
                </div>
                <div class="mb-3 inst-profile-section">
                    <div class="inst-profile-section__head">
                        <label class="form-label mb-0" for="facilities_section_enabled">Facilities</label>
                        <div class="form-check form-switch inst-profile-section__switch mb-0">
                            <input class="form-check-input js-profile-section-toggle" type="checkbox" role="switch" id="facilities_section_enabled" name="facilities_section_enabled" value="1" data-section="facilities" @checked($facilitiesSectionEnabled)>
                            <label class="form-check-label" for="facilities_section_enabled">Show section</label>
                        </div>
                    </div>
                    <div id="facilitiesSectionBody" class="inst-profile-section__body @unless($facilitiesSectionEnabled) d-none @endunless" data-section-body="facilities">
                        <p class="form-text mt-0 mb-2">Add a photo for each facility (JPG, PNG or WebP, up to 2 MB); it shows on the facility's card on your public profile.</p>
                        <div id="facilitiesWrap">
                            @foreach ($facilitiesList as $facility)
                                @include('backend.institute.partials.facility-row', [
                                    'facility' => $facility,
                                    'facilityImage' => $institute->facilityImagePath($facility),
                                ])
                            @endforeach
                        </div>
                        {{-- (the row "+ Add facility" adds) --}}
                        <template id="facilitiesWrapTemplate">
                            @include('backend.institute.partials.facility-row', ['facility' => '', 'facilityImage' => null])
                        </template>
                        <button type="button" class="btn btn-sm btn-outline-secondary js-section-control" id="addFacilityRow" data-section="facilities">+ Add facility</button>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                {{-- The logo: on the public page, listings, cards and searches (a picked one previews here) --}}
                <div class="mb-3 inst-logo-field">
                    <label class="form-label d-block" for="institute_logo">Logo @unless($institute->logoUrl()) * @endunless</label>
                    <div class="inst-logo-field__box">
                        <span class="inst-logo-field__preview js-logo-preview">
                            <img src="{{ $institute->logoUrl() }}" alt="" class="{{ $institute->logoUrl() ? '' : 'd-none' }}">
                            <i class="fa-regular fa-image {{ $institute->logoUrl() ? 'd-none' : '' }}" aria-hidden="true"></i>
                        </span>
                        <div class="inst-logo-field__fields">
                            <input type="file" class="form-control form-control-sm js-logo-input" id="institute_logo" name="logo" accept="image/jpeg,image/png,image/webp" @unless($institute->logoUrl()) required @endunless>
                            <div class="form-text">{{ $institute->logoUrl() ? 'Choose a file to replace it. ' : '' }}JPG, PNG or WebP, up to 2 MB; a square image looks best. Shown on your page, in listings and on cards.</div>
                        </div>
                    </div>
                </div>
                @include('backend.partials.profile-phone-numbers-fields', [
                    'user' => $user,
                    'entity' => $institute,
                    'wrapperClass' => 'mb-3 js-profile-phone-field',
                    'inputIdPrefix' => 'institute_profile_phone',
                ])
                @include('backend.partials.profile-emails-fields', [
                    'user' => $user,
                    'entity' => $institute,
                    'wrapperClass' => 'mb-3',
                    'inputIdPrefix' => 'institute_profile_email',
                ])
                <div class="mb-3">
                    <label class="form-label" for="whatsapp_number">WhatsApp *</label>
                    <input type="text" class="form-control" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', $user->whatsapp_number) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="address">Address *</label>
                    <textarea class="form-control" id="address" name="address" rows="2" required autocomplete="off" placeholder="Start typing to search on Google Maps…">{{ old('address', $user->address ?: $institute->address) }}</textarea>
                    <div class="form-text">Select a place from suggestions to fill city, state, pincode, and map coordinates automatically.</div>
                    <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude', $institute->latitude) }}">
                    <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude', $institute->longitude) }}">
                    <input type="hidden" name="place_id" id="place_id" value="{{ old('place_id', $institute->place_id) }}">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="city">City *</label>
                        <input type="text" class="form-control" id="city" name="city" value="{{ old('city', $user->city ?: $institute->city) }}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="state">State *</label>
                        <input type="text" class="form-control" id="state" name="state" value="{{ old('state', $institute->state) }}" required>
                    </div>
                </div>
                <div class="mb-3 mt-2">
                    <label class="form-label" for="pincode">Pincode *</label>
                    <input type="text" class="form-control" id="pincode" name="pincode" value="{{ old('pincode', $user->pincode) }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="brochure">Profile brochure (PDF)</label>
                    @if($institute->brochureUrl())
                        <div class="small mb-2">
                            <a href="{{ $institute->brochureUrl() }}" target="_blank" rel="noopener">View current brochure</a>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" id="remove_brochure" name="remove_brochure">
                            <label class="form-check-label" for="remove_brochure">Remove brochure</label>
                        </div>
                    @endif
                    <input type="file" class="form-control" id="brochure" name="brochure" accept="application/pdf">
                    <div class="form-text">Used by the “Download Brochure” button on your public profile.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="date_of_establishment">Founded date *</label>
                    <input type="date" class="form-control" id="date_of_establishment" name="date_of_establishment" value="{{ old('date_of_establishment', optional($institute->date_of_establishment)->format('Y-m-d')) }}" max="{{ now()->toDateString() }}" required>
                    <div class="form-text">When the {{ strtolower(\App\Support\SchoolInstituteHelper::label($institute->user?->role)) }} was established (shown on your public profile).</div>
                </div>
            </div>
        </div>

        <div class="border-top pt-4 mt-2 inst-profile-section">
            <div class="inst-profile-section__head mb-2">
                <h3 class="h5 mb-0">Gallery</h3>
                <div class="form-check form-switch inst-profile-section__switch mb-0">
                    <input class="form-check-input js-profile-section-toggle" type="checkbox" role="switch" id="gallery_section_enabled" name="gallery_section_enabled" value="1" data-section="gallery" @checked($gallerySectionEnabled)>
                    <label class="form-check-label" for="gallery_section_enabled">Show section</label>
                </div>
            </div>
            <div id="gallerySectionBody" class="inst-profile-section__body @unless($gallerySectionEnabled) d-none @endunless" data-section-body="gallery">
            <p class="text-secondary mb-3">
                Add campus photos and videos for your public profile gallery.
                Photos up to {{ InstituteGallery::imageLimitLabel() }} (JPG, PNG, WebP).
                Videos up to {{ InstituteGallery::videoLimitLabel() }} (MP4, WebM, MOV).
                Maximum {{ InstituteGallery::MAX_ITEMS }} items total.
            </p>

            @if($galleryItems->isNotEmpty())
                <div class="row g-3 mb-3" id="galleryExistingWrap">
                    @foreach($galleryItems as $item)
                        <div class="col-6 col-md-4 col-lg-3">
                            <label class="inst-gallery-manage-card">
                                <input type="checkbox" class="form-check-input js-section-field" name="removed_gallery[]" value="{{ $item['path'] }}" data-section="gallery">
                                <span class="inst-gallery-manage-card__frame">
                                    @if($item['type'] === 'video')
                                        <span class="inst-gallery-manage-card__video"><i class="fa-solid fa-circle-play" aria-hidden="true"></i> Video</span>
                                    @else
                                        <img src="{{ $item['url'] }}" alt="" loading="lazy" decoding="async">
                                    @endif
                                </span>
                                <span class="inst-gallery-manage-card__label">Remove</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="mb-2">
                <label class="form-label" for="gallery_uploads">Upload gallery files</label>
                <input
                    type="file"
                    class="form-control js-inst-gallery-upload js-section-field"
                    id="gallery_uploads"
                    name="gallery_uploads[]"
                    data-section="gallery"
                    accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov"
                    multiple
                    data-image-max="{{ InstituteGallery::imageMaxBytes() }}"
                    data-video-max="{{ InstituteGallery::videoMaxBytes() }}"
                    data-image-label="{{ InstituteGallery::imageLimitLabel() }}"
                    data-video-label="{{ InstituteGallery::videoLimitLabel() }}"
                >
            </div>
            <div class="form-text mb-0" id="instGalleryUploadHelp">
                You can select multiple files. Large videos are checked before upload.
            </div>
            <div class="alert alert-warning d-none mt-2 mb-0 py-2" id="instGalleryUploadError" role="alert"></div>
            <input type="hidden" id="gallerySectionValidator" name="gallery_section_validator" value="">
            </div>
        </div>

        @include('backend.institute.partials.page-details', ['institute' => $institute])

        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="submit" class="btn btn-primary" id="schoolInstituteProfileSubmitBtn">Save profile</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="{{ asset('assets/js/profile-phone-numbers.js') }}?v={{ now()->timestamp }}"></script>
<script src="{{ asset('assets/js/form.js') }}?v={{ now()->timestamp }}"></script>
<script src="{{ asset('assets/js/institute-profile.js') }}?v={{ now()->timestamp }}"></script>
@if(config('services.google.maps_api_key'))
<script>
window.initSchoolInstituteProfilePlacesAutocomplete = function () {
    if (window.FormHelper && typeof window.FormHelper.initSchoolInstituteProfilePlaceAutocomplete === 'function') {
        window.FormHelper.initSchoolInstituteProfilePlaceAutocomplete();
    }
};
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_api_key') }}&libraries=places&callback=initSchoolInstituteProfilePlacesAutocomplete"></script>
@endif
@endpush
