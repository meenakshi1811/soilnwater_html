{{-- A picture slot: shows public/assets/images/edu-exchange/{key}.(webp|jpg|jpeg|png) when that file
     exists, otherwise a coloured tile with an icon. Drop a photo in that folder to replace the icon.
     Params: key, icon (Font Awesome class), tone (blue|green|orange|red|purple|amber|teal|pink|sky|slate), alt --}}
@php
    $exArtFile = collect(['webp', 'jpg', 'jpeg', 'png'])
        ->map(fn ($ext) => 'assets/images/edu-exchange/'.$key.'.'.$ext)
        ->first(fn ($path) => is_file(public_path($path)));
@endphp
@if ($exArtFile)
    <img src="{{ asset($exArtFile) }}" alt="{{ $alt ?? '' }}" class="ex-art__img" loading="lazy">
@else
    <span class="ex-art ex-tone--{{ $tone ?? 'green' }}" @if(!empty($alt)) role="img" aria-label="{{ $alt }}" @else aria-hidden="true" @endif><i class="fa-solid {{ $icon ?? 'fa-book' }}"></i></span>
@endif
