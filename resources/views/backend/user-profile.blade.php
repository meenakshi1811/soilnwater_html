@extends('backend.layouts.app')

@section('title', 'Profile')

@section('content')
<div class="admin-panel admin-profile-wrap">
    <h1 class="admin-title mb-3">Update Profile</h1>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if($user->canShowAccountGrowthOptions())
        @include('backend.partials.parent-profile-create', ['user' => $user])
    @endif

    @if($user->canShowAccountGrowthOptions())
    <div class="card admin-table-card mb-4">
        <div class="card-body">
            <div class="mb-3">
                <h5 class="mb-1">Grow your presence on SoilNWater</h5>
                <p class="mb-0 text-secondary">Become a vendor, consultant, or service provider. Your request will be sent to the admin team for approval before the portal is unlocked.</p>
            </div>
            <div class="user-profile-become-actions">
                <form method="POST" action="{{ route('user.convert-to-vendor') }}" class="js-become-account-form"
                    data-title="Become a vendor?"
                    data-text="Become a vendor with your user profile and send it to admin for approval?"
                    data-success="Your vendor request has been sent for approval.">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Become a Vendor</button>
                </form>
                <form method="POST" action="{{ route('user.convert-to-consultant') }}" class="js-become-account-form"
                    data-title="Become a consultant?"
                    data-text="Become a consultant with your user profile and send it to admin for approval?"
                    data-success="Your consultant request has been sent for approval.">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Become a Consultant</button>
                </form>
                <form method="POST" action="{{ route('user.convert-to-service-provider') }}" class="js-become-account-form"
                    data-title="Become a service provider?"
                    data-text="Become a service provider with your user profile and send it to admin for approval?"
                    data-success="Your service provider request has been sent for approval.">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Become a Service Provider</button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <div class="card admin-table-card">
        <div class="card-body">
            <div id="userProfileAlert" class="alert d-none" role="alert"></div>

            <form id="userProfileForm" method="POST" action="{{ route('user.profile.update') }}" class="row g-3" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="col-12">
                    <label for="profile_image" class="form-label">Profile Image</label>
                    <input id="profile_image" type="file" name="profile_image" class="form-control @error('profile_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                    <small class="text-muted">Upload a JPG, PNG, or WebP image up to 2 MB.</small>
                    @if($user->profile_image)
                        <div class="mt-2">
                            <img src="{{ asset($user->profile_image) }}" alt="{{ $user->name }}" width="80" height="80" class="rounded-circle object-fit-cover">
                        </div>
                    @endif
                    @error('profile_image')
                        <span class="invalid-feedback d-block"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                @include('backend.partials.registration-profile-fields', [
                    'showMarketplaceFields' => false,
                    'enableAddressAutocomplete' => true,
                    'isStudentProfile' => $user->isStudent(),
                ])

                {{-- A student's study details: their dashboard and study suggestions use them --}}
                @if($user->isSelfRegisteredStudent())
                    @php($study = $user->studentDetails())
                    <div class="col-12 pt-2" id="study-details">
                        <h5 class="mb-1">Study details</h5>
                        <p class="text-muted small mb-0">Your class, board, school and subjects, so we can show you the right notes, papers, courses and teachers.</p>
                    </div>

                    <div class="col-md-4">
                        <label for="student_class_grade" class="form-label">Class / grade</label>
                        <input id="student_class_grade" name="student_class_grade" type="text" list="studentClassOptions" class="form-control @error('student_class_grade') is-invalid @enderror" value="{{ old('student_class_grade', $study['class_grade']) }}" maxlength="100" placeholder="e.g. Class 10">
                        <datalist id="studentClassOptions">
                            @foreach(['Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10', 'Class 11', 'Class 12', 'Undergraduate', 'Postgraduate', 'Competitive exams'] as $option)
                                <option value="{{ $option }}"></option>
                            @endforeach
                        </datalist>
                        @error('student_class_grade')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="student_board" class="form-label">Board / university</label>
                        <input id="student_board" name="student_board" type="text" list="studentBoardOptions" class="form-control @error('student_board') is-invalid @enderror" value="{{ old('student_board', $study['board']) }}" maxlength="100" placeholder="e.g. CBSE">
                        <datalist id="studentBoardOptions">
                            @foreach(['CBSE', 'ICSE', 'State Board', 'IB', 'IGCSE', 'NIOS'] as $option)
                                <option value="{{ $option }}"></option>
                            @endforeach
                        </datalist>
                        @error('student_board')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="student_school_name" class="form-label">School / college</label>
                        <input id="student_school_name" name="student_school_name" type="text" class="form-control @error('student_school_name') is-invalid @enderror" value="{{ old('student_school_name', $study['school_name']) }}" maxlength="255" placeholder="Your school or college">
                        @error('student_school_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="student_subjects" class="form-label">Subjects you study</label>
                        <input id="student_subjects" name="student_subjects" type="text" class="form-control @error('student_subjects') is-invalid @enderror" value="{{ old('student_subjects', implode(', ', $study['subjects'])) }}" maxlength="500" placeholder="e.g. Mathematics, Science, English">
                        <small class="text-muted">Separate subjects with commas.</small>
                        @error('student_subjects')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                @endif

                <div class="col-12 d-flex justify-content-end gap-2">
                    <a href="{{ $user->isStudent() ? route('child.dashboard') : route('user.dashboard') }}" class="btn btn-outline-secondary">Back</a>
                    <button id="userProfileSubmitBtn" type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<style>
    .pac-container { z-index: 2000 !important; }

    .user-profile-become-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .user-profile-become-actions form {
        margin: 0;
        display: flex;
        flex: 0 0 auto;
    }

    .user-profile-become-actions .btn {
        width: auto;
        white-space: nowrap;
        font-size: 0.84rem;
        padding: 0.5rem 0.85rem;
    }

    @media (max-width: 575.98px) {
        .user-profile-become-actions {
            flex-direction: column;
        }

        .user-profile-become-actions form,
        .user-profile-become-actions .btn {
            width: 100%;
        }
    }
</style>
@endpush

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.5/dist/jquery.validate.min.js"></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/profile-phone-numbers.js') }}"></script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/form.js') }}"></script>
<script>
    window.initUserProfilePlacesAutocomplete = function () {
        if (window.FormHelper && typeof window.FormHelper.initUserProfilePlaceAutocomplete === 'function') {
            window.FormHelper.initUserProfilePlaceAutocomplete();
        }
    };
</script>
<script async defer src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_api_key') }}&libraries=places&callback=initUserProfilePlacesAutocomplete"></script>
<script>
    $(function () {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3500
        };

        $('.js-become-account-form').on('submit', function (event) {
            event.preventDefault();

            var form = this;
            var $form = $(form);
            var $submitButton = $form.find('button[type="submit"]');

            Swal.fire({
                title: $form.data('title'),
                text: $form.data('text'),
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, become',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d'
            }).then(function (result) {
                if (!result.isConfirmed) {
                    return;
                }

                $submitButton.prop('disabled', true);

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: $form.serialize(),
                    headers: {
                        Accept: 'application/json'
                    }
                }).done(function (response) {
                    toastr.success(response.message || $form.data('success'));

                    if (response.redirect) {
                        setTimeout(function () {
                            window.location.href = response.redirect;
                        }, 1000);
                    }
                }).fail(function (xhr) {
                    var message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Unable to submit your request right now. Please try again.';

                    toastr.error(message);
                    $submitButton.prop('disabled', false);
                });
            });
        });
    });
</script>
@endpush
