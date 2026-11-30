{{-- The hero's picture on the right. Uses public/assets/images/edu-exchange/{key}.(webp|jpg|png) when
     present; otherwise a shelf of item tiles. Params: key, box (true = a "Donate for Education" box),
     position (which part of the photo stays in view when it is cropped, CSS object-position) --}}
@php
    $exHeroFile = collect(['webp', 'jpg', 'jpeg', 'png'])
        ->map(fn ($ext) => 'assets/images/edu-exchange/'.$key.'.'.$ext)
        ->first(fn ($path) => is_file(public_path($path)));
@endphp
<div class="ex-hero__art" aria-hidden="true">
    @if ($exHeroFile)
        <img src="{{ asset($exHeroFile) }}" alt="" class="ex-hero__photo" style="object-position: {{ $position ?? '70% center' }}">
    @else
        <div class="ex-shelf">
            <span class="ex-shelf__item ex-tone--orange"><i class="fa-solid fa-book"></i></span>
            @if (!empty($box))
                <span class="ex-shelf__box"><i class="fa-solid fa-hand-holding-heart"></i>DONATE<br>FOR EDUCATION</span>
            @else
                <span class="ex-shelf__item ex-tone--blue"><i class="fa-solid fa-bag-shopping"></i></span>
            @endif
            <span class="ex-shelf__item ex-tone--sky"><i class="fa-solid fa-shirt"></i></span>
            <span class="ex-shelf__item ex-tone--amber"><i class="fa-solid fa-pencil"></i></span>
            <span class="ex-shelf__item ex-tone--teal"><i class="fa-solid fa-earth-asia"></i></span>
        </div>
    @endif
</div>
