@extends('backend.layouts.app')

@section('title', 'Shop Profile')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/institute-portal.css') }}">
@endpush

@section('content')
@php
    $stateGroups = \App\Models\State::grouped();
    $currentState = old('state', $institute->state);
    $stateKnown = $stateGroups->flatten()->contains($currentState);
@endphp
<div class="admin-panel ems-page institute-portal">
    @includeWhen($managedInstitute, 'backend.institute.partials.admin-manage-bar')

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Please check the form.</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="ems-hero mb-4 d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <p class="ems-kicker mb-1">Book Seller</p>
            <h2 class="admin-title mb-1">{{ $managedInstitute ? 'Edit shop profile' : 'Your shop profile' }}</h2>
            <p class="mb-0 text-secondary">
                Your shop name, logo, city and contact details show on each of your listings in Edu Exchange.
            </p>
        </div>
        @if($institute->isApproved())
            <a href="{{ $institute->sellerListingsUrl() }}" target="_blank" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> {{ $managedInstitute ? 'View items in Edu Exchange' : 'View my items in Edu Exchange' }}
            </a>
        @endif
    </div>

    <form method="POST" action="{{ $portalRoute('profile.update') }}" enctype="multipart/form-data" class="chart-card" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-4">
            <div class="col-lg-8">
                <h5 class="mb-3">Shop details</h5>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="institution_name">Shop / seller name *</label>
                        <input type="text" class="form-control @error('institution_name') is-invalid @enderror" id="institution_name" name="institution_name" value="{{ old('institution_name', $institute->institution_name) }}" maxlength="255" required>
                        @error('institution_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="institution_type">What do you sell? *</label>
                        <select class="form-select @error('institution_type') is-invalid @enderror" id="institution_type" name="institution_type" required>
                            @foreach($sellerTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('institution_type', $institute->institution_type ?: 'book_seller') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('institution_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact_person">Contact person *</label>
                        <input type="text" class="form-control @error('contact_person') is-invalid @enderror" id="contact_person" name="contact_person" value="{{ old('contact_person', $institute->contact_person) }}" maxlength="255" required>
                        @error('contact_person')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tagline">Tagline <span class="text-muted small">(optional)</span></label>
                        <input type="text" class="form-control" id="tagline" name="tagline" value="{{ old('tagline', $institute->tagline) }}" maxlength="255" placeholder="e.g. School books and uniforms for all CBSE schools in Dehradun">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="about">About your shop <span class="text-muted small">(optional)</span></label>
                        <textarea class="form-control" id="about" name="about" rows="4" maxlength="5000" placeholder="Which schools and classes you stock books and uniforms for, delivery, timings...">{{ old('about', $institute->about) }}</textarea>
                    </div>
                </div>

                <h5 class="mb-3 mt-4">Contact</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Phone *</label>
                        <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $institute->primaryPhoneNumber() ?? $institute->phone) }}" inputmode="numeric" maxlength="15" required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="whatsapp_number">WhatsApp <span class="text-muted small">(optional)</span></label>
                        <input type="tel" class="form-control @error('whatsapp_number') is-invalid @enderror" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number', $institute->whatsapp) }}" inputmode="numeric" maxlength="15">
                        @error('whatsapp_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email <span class="text-muted small">(optional)</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $institute->email) }}" maxlength="255">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="website_url">Website <span class="text-muted small">(optional)</span></label>
                        <input type="url" class="form-control @error('website_url') is-invalid @enderror" id="website_url" name="website_url" value="{{ old('website_url', $institute->website_url) }}" placeholder="https://">
                        @error('website_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <h5 class="mb-3 mt-4">Shop address</h5>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="address">Address *</label>
                        <input type="text" class="form-control @error('address') is-invalid @enderror" id="address" name="address" value="{{ old('address', $institute->address) }}" maxlength="500" required>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="city">City *</label>
                        <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city', $institute->city) }}" maxlength="120" required>
                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="state">State *</label>
                        <select class="form-select @error('state') is-invalid @enderror" id="state" name="state" required>
                            <option value="">Select state</option>
                            @if(filled($currentState) && ! $stateKnown)
                                <option value="{{ $currentState }}" selected>{{ $currentState }}</option>
                            @endif
                            @foreach($stateGroups as $groupLabel => $names)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($names as $name)
                                        <option value="{{ $name }}" @selected($currentState === $name)>{{ $name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('state')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="pincode">Pincode *</label>
                        <input type="text" class="form-control @error('pincode') is-invalid @enderror" id="pincode" name="pincode" value="{{ old('pincode', $institute->pincode) }}" inputmode="numeric" maxlength="10" required>
                        @error('pincode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="gst_number">GST number <span class="text-muted small">(optional)</span></label>
                        <input type="text" class="form-control @error('gst_number') is-invalid @enderror" id="gst_number" name="gst_number" value="{{ old('gst_number', $institute->gst_number) }}" maxlength="20">
                        @error('gst_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <h5 class="mb-3">Logo</h5>
                <div class="text-center border rounded p-3 mb-3 bg-light">
                    @if($institute->logoUrl())
                        <img src="{{ $institute->logoUrl() }}" alt="{{ $institute->displayName() }}" class="img-fluid rounded" style="max-height:140px;object-fit:contain">
                    @else
                        <i class="fa-solid fa-store fa-3x text-secondary my-3"></i>
                        <div class="small text-muted">No logo yet</div>
                    @endif
                </div>
                <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" accept="image/jpeg,image/png,image/webp">
                <small class="text-muted">JPG, PNG or WebP, up to 2 MB.</small>
                @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                @if($institute->is_associate)
                <div class="alert alert-info small mt-4 mb-0">
                    <i class="fa-solid fa-handshake me-1"></i>
                    An associate seller: managed by the admin, without a login. Buyers see the phone and WhatsApp
                    number here, and their enquiries come to the admins.
                </div>
                @else
                <h5 class="mb-3 mt-4">Change password</h5>
                <div class="mb-2">
                    <label class="form-label" for="password">New password <span class="text-muted small">(optional)</span></label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" autocomplete="new-password" minlength="8">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="password_confirmation">Confirm new password</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                </div>
                @endif
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="{{ $managedInstitute ? route('admin.book-sellers.index') : $portalRoute('dashboard') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary ems-btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i> Save profile</button>
        </div>
    </form>
</div>
@endsection
