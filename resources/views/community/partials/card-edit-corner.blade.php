{{-- A round Edit button in the top-right corner of a card that is a link as a whole (it sits beside
     that link, not inside it). For the post's author and admins (employees with Community access act
     as the admin account on community pages). The card's wrapper must be position: relative. --}}
@auth
    @if (auth()->id() === $post->user_id || auth()->user()->isAdmin())
        <a href="{{ route('community.posts.edit', $post) }}"
            class="community-card-edit-corner"
            title="Edit post"
            aria-label="Edit post: {{ $post->title }}">
            <i class="fa-solid fa-pen" aria-hidden="true"></i>
        </a>
    @endif
@endauth
