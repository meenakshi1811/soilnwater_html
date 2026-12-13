@extends('backend.layouts.app')
@section('title', $campaign->exists ? 'Edit Donation Campaign' : 'New Donation Campaign')

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Education · Edu Exchange · Donation Campaigns</p>
      <h2 class="admin-title mb-1">{{ $campaign->exists ? 'Edit campaign' : 'New campaign' }}</h2>
      <p class="text-secondary mb-0">For example "Donate 500 School Books" for a government school. Members' approved donations to it count toward the target.</p>
    </div>
    <a href="{{ route('admin.edu-campaigns.index') }}" class="btn btn-light"><i class="fa-solid fa-arrow-left me-1"></i> Back</a>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger">Please check the highlighted fields.</div>
  @endif

  <form method="POST" enctype="multipart/form-data" action="{{ $campaign->exists ? route('admin.edu-campaigns.update', $campaign->id) : route('admin.edu-campaigns.store') }}">
    @csrf
    @if ($campaign->exists) @method('PUT') @endif

    <div class="row g-4">
      <div class="col-lg-8">
        <div class="chart-card p-3 p-lg-4">
          <div class="mb-3">
            <label for="edcTitle" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
            <input type="text" id="edcTitle" name="title" maxlength="150" required class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $campaign->title) }}" placeholder="e.g. Donate 500 School Books">
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="mb-3">
            <label for="edcSummary" class="form-label fw-semibold">Short summary <span class="text-danger">*</span></label>
            <textarea id="edcSummary" name="summary" rows="2" maxlength="300" required class="form-control @error('summary') is-invalid @enderror" placeholder="One or two lines shown on the campaign card">{{ old('summary', $campaign->summary) }}</textarea>
            @error('summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="mb-3">
            <label for="edcDescription" class="form-label fw-semibold">Details</label>
            <textarea id="edcDescription" name="description" rows="7" maxlength="5000" class="form-control @error('description') is-invalid @enderror" placeholder="Who it helps, what is needed, where to hand items over...">{{ old('description', $campaign->description) }}</textarea>
            <div class="form-text">Supports **bold**, *italic*, "- " lists and [links](https://…).</div>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="edcBeneficiary" class="form-label fw-semibold">Beneficiary</label>
              <input type="text" id="edcBeneficiary" name="beneficiary" maxlength="200" class="form-control @error('beneficiary') is-invalid @enderror" value="{{ old('beneficiary', $campaign->beneficiary) }}" placeholder="e.g. Govt. Primary School, Rampur">
              @error('beneficiary')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label for="edcLocation" class="form-label fw-semibold">Location</label>
              <input type="text" id="edcLocation" name="location" maxlength="160" class="form-control @error('location') is-invalid @enderror" value="{{ old('location', $campaign->location) }}" placeholder="City, State">
              @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="chart-card p-3 p-lg-4 mb-4">
          <div class="mb-3">
            <label for="edcType" class="form-label fw-semibold">Items needed</label>
            <select id="edcType" name="item_type" class="form-select @error('item_type') is-invalid @enderror">
              <option value="">Any educational items</option>
              @foreach (\App\Models\EduDonation::TYPES as $key => [$label])
                <option value="{{ $key }}" @selected(old('item_type', $campaign->item_type) === $key)>{{ $label }}</option>
              @endforeach
            </select>
            @error('item_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="mb-3">
            <label for="edcTarget" class="form-label fw-semibold">Target (number of items) <span class="text-danger">*</span></label>
            <input type="number" id="edcTarget" name="target_quantity" min="1" max="1000000" required class="form-control @error('target_quantity') is-invalid @enderror" value="{{ old('target_quantity', $campaign->target_quantity) }}">
            @error('target_quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label for="edcStarts" class="form-label fw-semibold">Starts on</label>
              <input type="date" id="edcStarts" name="starts_on" class="form-control @error('starts_on') is-invalid @enderror" value="{{ old('starts_on', $campaign->starts_on?->format('Y-m-d')) }}">
              @error('starts_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6">
              <label for="edcEnds" class="form-label fw-semibold">Ends on</label>
              <input type="date" id="edcEnds" name="ends_on" class="form-control @error('ends_on') is-invalid @enderror" value="{{ old('ends_on', $campaign->ends_on?->format('Y-m-d')) }}">
              @error('ends_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 form-text mt-1">Leave empty to start now / run with no end date.</div>
          </div>
          <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="edcActive" name="is_active" value="1" @checked(old('is_active', $campaign->is_active))>
            <label class="form-check-label" for="edcActive">Show on the website</label>
          </div>
        </div>

        <div class="chart-card p-3 p-lg-4 mb-4">
          <label for="edcImage" class="form-label fw-semibold d-block">Cover image</label>
          @if ($campaign->imageUrl())
            <img src="{{ $campaign->imageUrl() }}" alt="" class="img-fluid rounded mb-2 d-block">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" id="edcRemoveImage" name="remove_image" value="1">
              <label class="form-check-label" for="edcRemoveImage">Remove the image</label>
            </div>
          @endif
          <input type="file" id="edcImage" name="image" accept="image/jpeg,image/png,image/webp" class="form-control @error('image') is-invalid @enderror">
          <div class="form-text">JPG, PNG or WEBP, up to 5 MB.</div>
          @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <button type="submit" class="btn btn-success w-100"><i class="fa-solid fa-floppy-disk me-1"></i> {{ $campaign->exists ? 'Save changes' : 'Create campaign' }}</button>
      </div>
    </div>
  </form>
</div>
@endsection
