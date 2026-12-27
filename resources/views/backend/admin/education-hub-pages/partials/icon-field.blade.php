{{-- A Font Awesome icon's name (fa-…), with a preview. ($key: the dotted key, $label, $value, $required) --}}
@php
    $value = (string) ($value ?? '');
    $required = $required ?? true;
    $uid = 'ehp-'.str_replace('.', '-', $key);
@endphp
<label class="form-label small fw-semibold mb-1" for="{{ $uid }}">{{ $label ?? 'Icon' }} @if($required)<span class="text-danger">*</span>@endif</label>
<div class="input-group input-group-sm has-validation">
    <span class="input-group-text ehp-icon-preview" aria-hidden="true"><i class="fa-solid {{ $value }}"></i></span>
    <input type="text" id="{{ $uid }}" name="{{ \App\Http\Controllers\Admin\EducationHubPageController::inputName($key) }}" maxlength="60" value="{{ $value }}"
           class="form-control js-icon @error($key) is-invalid @enderror" placeholder="fa-book" @if($required) required @endif
           pattern="fa-[a-z0-9\-]+" autocomplete="off" spellcheck="false">
    @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
