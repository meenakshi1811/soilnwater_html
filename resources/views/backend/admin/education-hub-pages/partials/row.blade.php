{{-- One item of a list (a why-join tile, a quick link, a panel or a question), with remove and
     move buttons. ($type: why | quick | panels | faqs; $i: its index, "__i__" in the template;
     $item: its values) --}}
@php
    $base = 'content.'.$type.'.'.$i;
    $name = fn (string $key): string => \App\Http\Controllers\Admin\EducationHubPageController::inputName($base.'.'.$key);
    $item = (array) ($item ?? []);
    $lines = fn ($value): string => is_array($value) ? implode("\n", $value) : (string) $value;
    $noun = ['why' => 'Tile', 'quick' => 'Link', 'panels' => 'Panel', 'faqs' => 'Question'][$type];
    $tones = $type === 'panels' ? \App\Support\EducationHubPages::PANEL_TONES : \App\Support\EducationHubPages::TONES;
@endphp
<div class="ehp-row js-rep-row">
    <div class="ehp-row__head">
        <strong class="small">{{ $noun }} <span class="js-rep-num"></span></strong>
        <div class="btn-group btn-group-sm" role="group" aria-label="Move or remove">
            <button type="button" class="btn btn-light" data-rep-move="up" title="Move up" aria-label="Move up"><i class="fa-solid fa-arrow-up"></i></button>
            <button type="button" class="btn btn-light" data-rep-move="down" title="Move down" aria-label="Move down"><i class="fa-solid fa-arrow-down"></i></button>
            <button type="button" class="btn btn-light text-danger" data-rep-remove title="Remove" aria-label="Remove"><i class="fa-solid fa-trash-can"></i></button>
        </div>
    </div>

    @if ($type === 'faqs')
        <div class="mb-2">
            <label class="form-label small fw-semibold mb-1">Question <span class="text-danger">*</span></label>
            <input type="text" name="{{ $name('q') }}" maxlength="250" required value="{{ $item['q'] ?? '' }}" class="form-control form-control-sm @error($base.'.q') is-invalid @enderror">
            @error($base.'.q')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="form-label small fw-semibold mb-1">Answer <span class="text-danger">*</span></label>
            <textarea name="{{ $name('a') }}" rows="2" maxlength="2000" required class="form-control form-control-sm @error($base.'.a') is-invalid @enderror">{{ $item['a'] ?? '' }}</textarea>
            @error($base.'.a')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @else
        <div class="row g-2 mb-2">
            <div class="{{ $type === 'quick' ? 'col-md-6' : ($type === 'why' ? 'col-md-4' : 'col-md-12') }}">
                <label class="form-label small fw-semibold mb-1">{{ $type === 'panels' ? 'Title' : 'Text' }} <span class="text-danger">*</span></label>
                <input type="text" name="{{ $name($type === 'panels' ? 'title' : 'label') }}" maxlength="{{ $type === 'quick' ? 60 : ($type === 'panels' ? 120 : 80) }}" required
                       value="{{ $item[$type === 'panels' ? 'title' : 'label'] ?? '' }}" class="form-control form-control-sm @error($base.'.'.($type === 'panels' ? 'title' : 'label')) is-invalid @enderror">
                @error($base.'.'.($type === 'panels' ? 'title' : 'label'))<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @if ($type === 'why')
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Small text</label>
                    <input type="text" name="{{ $name('text') }}" maxlength="200" value="{{ $item['text'] ?? '' }}" class="form-control form-control-sm @error($base.'.text') is-invalid @enderror">
                    @error($base.'.text')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Badge <span class="text-secondary fw-normal">(e.g. ?)</span></label>
                    <input type="text" name="{{ $name('badge') }}" maxlength="3" value="{{ $item['badge'] ?? '' }}" class="form-control form-control-sm @error($base.'.badge') is-invalid @enderror">
                    @error($base.'.badge')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
            @if ($type === 'panels')
                <div class="col-md-12">
                    <label class="form-label small fw-semibold mb-1">Short intro</label>
                    <input type="text" name="{{ $name('intro') }}" maxlength="300" value="{{ $item['intro'] ?? '' }}" class="form-control form-control-sm @error($base.'.intro') is-invalid @enderror">
                    @error($base.'.intro')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-semibold mb-1">Points <span class="text-secondary fw-normal">(one per line, each with a tick)</span></label>
                    <textarea name="{{ $name('items') }}" rows="4" maxlength="2000" class="form-control form-control-sm @error($base.'.items') is-invalid @enderror">{{ $lines($item['items'] ?? []) }}</textarea>
                    @error($base.'.items')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endif
            <div class="col-md-{{ $type === 'quick' ? 3 : 6 }}">
                @include('backend.admin.education-hub-pages.partials.icon-field', ['key' => $base.'.icon', 'label' => 'Icon', 'value' => $item['icon'] ?? '', 'required' => true])
            </div>
            <div class="col-md-{{ $type === 'quick' ? 3 : 6 }}">
                <label class="form-label small fw-semibold mb-1">Colour</label>
                <select name="{{ $name('tone') }}" class="form-select form-select-sm @error($base.'.tone') is-invalid @enderror">
                    @foreach ($tones as $tone => $toneLabel)
                        <option value="{{ $tone }}" @selected(($item['tone'] ?? '') === $tone)>{{ $toneLabel }}</option>
                    @endforeach
                </select>
                @error($base.'.tone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>

        @if ($type === 'panels')
            <p class="small fw-semibold text-secondary mb-1 mt-3">The panel's button</p>
            @include('backend.admin.education-hub-pages.partials.button-fields', ['base' => $base.'.button', 'button' => $item['button'] ?? []])
        @else
            @include('backend.admin.education-hub-pages.partials.link-fields', ['base' => $base, 'item' => $item])
        @endif
    @endif
</div>
