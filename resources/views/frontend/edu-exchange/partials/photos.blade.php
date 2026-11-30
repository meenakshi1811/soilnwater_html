{{-- Photo picker: drop zone, sample thumbnails and "Add More". Static: chosen files are only previewed.
     Params: hint (the small line under the drop zone) --}}
@php
    $exSamplePhotos = [
        ['key' => 'listing-ncert-books', 'icon' => 'fa-book', 'tone' => 'orange'],
        ['key' => 'listing-school-uniform', 'icon' => 'fa-shirt', 'tone' => 'sky'],
        ['key' => 'listing-school-bag', 'icon' => 'fa-bag-shopping', 'tone' => 'blue'],
    ];
@endphp
<div class="ex-photos js-ex-photos">
    <label class="ex-drop js-ex-drop">
        <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
        <strong>Upload Photos</strong>
        <span>Drag &amp; drop or click to upload</span>
        <small>{{ $hint }}</small>
        <input type="file" class="d-none js-ex-file" accept="image/jpeg,image/png" multiple>
    </label>
    @foreach ($exSamplePhotos as $photo)
        <div class="ex-thumb js-ex-thumb">
            @include('frontend.edu-exchange.partials.art', ['key' => $photo['key'], 'icon' => $photo['icon'], 'tone' => $photo['tone'], 'alt' => 'Photo '.$loop->iteration])
            <button type="button" class="ex-thumb__remove js-ex-remove" aria-label="Remove photo {{ $loop->iteration }}"><i class="fa-solid fa-xmark"></i></button>
        </div>
    @endforeach
    <button type="button" class="ex-add-more js-ex-add"><i class="fa-solid fa-plus"></i>Add More</button>
</div>
