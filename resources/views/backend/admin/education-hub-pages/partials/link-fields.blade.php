{{-- Where a tile or button leads: a page of the site, the contact window (with an email subject),
     the FAQs, or an address. ($base: the item's dotted key, e.g. content.why.2; $item: its values) --}}
@php
    $name = fn (string $key): string => \App\Http\Controllers\Admin\EducationHubPageController::inputName($base.'.'.$key);
    $link = (string) ($item['link'] ?? 'page:join');
    $value = (string) ($item['value'] ?? '');
    $uid = 'ehp-'.str_replace('.', '-', $base).'-link';
@endphp
<div class="row g-2 js-link-wrap">
    <div class="col-md-6">
        <label class="form-label small fw-semibold mb-1" for="{{ $uid }}">Opens</label>
        <select id="{{ $uid }}" name="{{ $name('link') }}" class="form-select form-select-sm js-link @error($base.'.link') is-invalid @enderror">
            <optgroup label="A page of the website">
                @foreach (\App\Support\EducationHubPages::LINKS as $key => $label)
                    @if (str_starts_with($key, 'page:'))
                        <option value="{{ $key }}" @selected($link === $key)>{{ $label }}</option>
                    @endif
                @endforeach
            </optgroup>
            <optgroup label="Other">
                @foreach (\App\Support\EducationHubPages::LINKS as $key => $label)
                    @unless (str_starts_with($key, 'page:'))
                        <option value="{{ $key }}" @selected($link === $key)>{{ $label }}</option>
                    @endunless
                @endforeach
            </optgroup>
        </select>
        @error($base.'.link')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 js-link-value">
        <label class="form-label small fw-semibold mb-1 js-link-value-label" for="{{ $uid }}v">Address</label>
        <input type="text" id="{{ $uid }}v" name="{{ $name('value') }}" maxlength="255" value="{{ $value }}" class="form-control form-control-sm @error($base.'.value') is-invalid @enderror">
        @error($base.'.value')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
