@php
    $fileMeta = $item->fileTypeMeta();
    $imageUrl = $item->cardImageUrl();
    $tags = collect($item->tags ?? [])->filter()->take(4);
    if ($tags->isEmpty()) {
        $tags = collect(array_filter([$item->class_course, $item->board_university, $item->subject]));
    }
    $rating = (float) $item->average_rating;
    $filledStars = (int) round($rating);
@endphp

<article class="sm-note-card">
    <a href="{{ $item->publicUrl() }}" class="sm-note-card__file sm-note-card__file--{{ $imageUrl ? 'image' : $fileMeta['tone'] }}" aria-label="{{ $fileMeta['label'] }} file">
        @if($imageUrl)
            <img src="{{ $imageUrl }}" alt="" loading="lazy" decoding="async">
        @else
            <i class="fa-solid {{ $fileMeta['icon'] }}"></i>
            <span>{{ $fileMeta['label'] }}</span>
        @endif
    </a>

    <div class="sm-note-card__content">
        <h3 class="sm-note-card__title">
            <a href="{{ $item->publicUrl() }}">{{ $item->title }}</a>
            @if($item->isPaidMaterial())<span class="sm-paid-badge sm-paid-badge--inline">Paid · {{ $item->formattedPrice() }}</span>@endif
        </h3>
        <div class="sm-note-card__crumbs">
            @if($item->class_course)
                <a href="{{ route('study-materials.notes', array_merge(request()->except('page'), ['class_course' => $item->class_course])) }}" class="js-sm-notes-filter-link" data-filter-class="{{ $item->class_course }}">{{ $item->class_course }}</a>
            @endif
            @if($item->subject)
                <span aria-hidden="true">·</span>
                <a href="{{ route('study-materials.notes', array_merge(request()->except('page'), ['subject' => $item->subject])) }}" class="js-sm-notes-filter-link" data-filter-subject="{{ $item->subject }}">{{ $item->subject }}</a>
            @endif
            @if($item->topic_chapter)
                <span aria-hidden="true">·</span>
                <a href="{{ route('study-materials.notes', array_merge(request()->except('page'), ['topic_chapter' => $item->topic_chapter])) }}" class="js-sm-notes-filter-link" data-filter-topic="{{ $item->topic_chapter }}">{{ $item->topic_chapter }}</a>
            @endif
        </div>

        @if($item->description)
            <p class="sm-note-card__desc">{{ \Illuminate\Support\Str::limit(strip_tags($item->description), 180) }}</p>
        @endif

        @if($tags->isNotEmpty())
            <div class="sm-note-card__tags">
                @foreach($tags as $tag)
                    <span class="sm-note-card__tag">{{ $tag }}</span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="sm-note-card__author-col">
        <div class="sm-note-card__author">
            <a href="{{ $item->educator?->publicUrl() ?: '#' }}">
                <img src="{{ $item->educator?->avatarUrl() ?: asset('assets/images/logo_soilnwater.webp') }}" alt="{{ $item->educator?->display_name ?: 'Contributor' }}" class="sm-note-card__avatar">
            </a>
            <div>
                <div class="sm-note-card__author-name">
                    By <a href="{{ $item->educator?->publicUrl() ?: '#' }}">{{ $item->educator?->display_name ?: 'Community Member' }}</a>
                </div>
                @if($item->educator?->isVerified())
                    <span class="sm-note-card__verified" title="Profile reviewed by SoilnWater"><i class="fa-solid fa-circle-check"></i> Reviewed teacher</span>
                @endif
                <div class="sm-note-card__stars" aria-label="Rating {{ number_format($rating, 1) }} out of 5">
                    @for($star = 1; $star <= 5; $star++)
                        <i class="fa-solid fa-star{{ $star <= $filledStars ? '' : ' is-empty' }}"></i>
                    @endfor
                    <span>{{ number_format($rating, 1) }} ({{ number_format($item->reviews_count) }})</span>
                </div>
                <div class="sm-note-card__stats">
                    <span><i class="fa-solid fa-download"></i> {{ \App\Models\StudyMaterial::formatCompactCount($item->downloads_count) }}</span>
                    <span><i class="fa-solid fa-eye"></i> {{ \App\Models\StudyMaterial::formatCompactCount($item->views_count) }}</span>
                </div>
            </div>
        </div>
    </div>

    <div class="sm-note-card__actions-col">
        <time class="sm-note-card__date" datetime="{{ $item->created_at?->toDateString() }}">{{ $item->created_at?->format('j M Y') }}</time>
        <div class="sm-note-card__actions">
            @auth
                <button
                    type="button"
                    class="sm-note-card__action sm-note-card__save js-sm-bookmark {{ !empty($item->is_bookmarked) ? 'is-saved' : '' }}"
                    data-url="{{ route('study-materials.bookmark', $item->slug) }}"
                    title="{{ !empty($item->is_bookmarked) ? 'Saved' : 'Save' }}"
                    aria-label="{{ !empty($item->is_bookmarked) ? 'Saved' : 'Save note' }}"
                >
                    <i class="fa-{{ !empty($item->is_bookmarked) ? 'solid' : 'regular' }} fa-bookmark" aria-hidden="true"></i>
                </button>
            @else
                <a href="{{ route('login') }}" class="sm-note-card__action sm-note-card__save" title="Save" aria-label="Save note">
                    <i class="fa-regular fa-bookmark" aria-hidden="true"></i>
                </a>
            @endauth
            {{-- (a paid one opens its page: to buy it, or download it once bought) --}}
            <a
                href="{{ $item->isPaidMaterial() ? $item->publicUrl() : (auth()->check() ? route('study-materials.download', $item->slug) : route('login')) }}"
                class="sm-note-card__action sm-note-card__download"
                title="{{ $item->isPaidMaterial() ? 'View' : 'Download' }}"
                aria-label="{{ $item->isPaidMaterial() ? 'View note' : 'Download note' }}"
            >
                <i class="fa-solid {{ $item->isPaidMaterial() ? 'fa-eye' : 'fa-download' }}" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</article>
