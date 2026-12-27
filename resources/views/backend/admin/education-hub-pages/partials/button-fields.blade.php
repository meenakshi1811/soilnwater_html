{{-- A button: its words (and the words signed-in visitors see), icon and where it leads.
     ($base: dotted key, e.g. content.cta.primary; $button: its values) --}}
@php
    $name = fn (string $key): string => \App\Http\Controllers\Admin\EducationHubPageController::inputName($base.'.'.$key);
    $button = (array) ($button ?? []);
@endphp
<div class="row g-2 mb-2">
    <div class="col-md-6">
        <label class="form-label small fw-semibold mb-1">Button text</label>
        <input type="text" name="{{ $name('label') }}" maxlength="60" value="{{ $button['label'] ?? '' }}" class="form-control form-control-sm @error($base.'.label') is-invalid @enderror" placeholder="Leave empty to hide the button">
        @error($base.'.label')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold mb-1">Text for signed-in visitors <span class="text-secondary fw-normal">(optional)</span></label>
        <input type="text" name="{{ $name('signed_in_label') }}" maxlength="60" value="{{ $button['signed_in_label'] ?? '' }}" class="form-control form-control-sm @error($base.'.signed_in_label') is-invalid @enderror" placeholder="e.g. Go to My Dashboard">
        @error($base.'.signed_in_label')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        @include('backend.admin.education-hub-pages.partials.icon-field', ['key' => $base.'.icon', 'label' => 'Icon', 'value' => $button['icon'] ?? '', 'required' => false])
    </div>
    <div class="col-md-6">
        @include('backend.admin.education-hub-pages.partials.icon-field', ['key' => $base.'.signed_in_icon', 'label' => 'Icon for signed-in visitors (optional)', 'value' => $button['signed_in_icon'] ?? '', 'required' => false])
    </div>
</div>
@include('backend.admin.education-hub-pages.partials.link-fields', ['base' => $base, 'item' => $button])
