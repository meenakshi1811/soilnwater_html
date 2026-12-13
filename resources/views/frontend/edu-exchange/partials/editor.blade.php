{{-- Description box with a formatting toolbar (edu-exchange.js writes marks such as **bold**, shown
     as formatting by App\Support\EduRichText) and a character count. Params: id, placeholder, max,
     placeholders (optional: listing type => placeholder, for Post a Listing) --}}
<div class="ex-editor">
    <div class="ex-editor__bar" role="toolbar" aria-label="Formatting">
        <button type="button" aria-label="Bold" title="Bold" data-ex-format="bold"><i class="fa-solid fa-bold"></i></button>
        <button type="button" aria-label="Italic" title="Italic" data-ex-format="italic"><i class="fa-solid fa-italic"></i></button>
        <button type="button" aria-label="Underline" title="Underline" data-ex-format="underline"><i class="fa-solid fa-underline"></i></button>
        <button type="button" aria-label="Bulleted list" title="Bulleted list" data-ex-format="ul"><i class="fa-solid fa-list-ul"></i></button>
        <button type="button" aria-label="Numbered list" title="Numbered list" data-ex-format="ol"><i class="fa-solid fa-list-ol"></i></button>
        <button type="button" aria-label="Link" title="Link" data-ex-format="link"><i class="fa-solid fa-link"></i></button>
    </div>
    <textarea id="{{ $id }}" @if (! empty($name)) name="{{ $name }}" @endif class="js-ex-count" maxlength="{{ $max }}" placeholder="{{ $placeholder }}"
        @if (! empty($placeholders)) data-ex-ph @foreach ($placeholders as $type => $text) data-ph-{{ $type }}="{{ $text }}" @endforeach @endif></textarea>
    <div class="ex-editor__count"><span class="js-ex-count-value">0</span> / {{ $max }}</div>
</div>
