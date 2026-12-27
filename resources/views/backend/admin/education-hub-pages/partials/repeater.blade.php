{{-- A list the admin can add to, remove from and reorder ($type: why | quick | panels | faqs;
     $items: its items, keyed as submitted; $max; $add: the add button's words). New rows come from
     the <template> (its "__i__" becomes a fresh key). --}}
@php
    $blank = match ($type) {
        'faqs' => ['q' => '', 'a' => ''],
        'panels' => ['title' => '', 'intro' => '', 'items' => [], 'icon' => 'fa-circle-check', 'tone' => 'green',
            'button' => ['label' => '', 'signed_in_label' => '', 'icon' => '', 'signed_in_icon' => '', 'link' => 'contact', 'value' => '']],
        default => ['label' => '', 'text' => '', 'badge' => '', 'icon' => 'fa-circle-check', 'tone' => 'blue', 'link' => 'page:join', 'value' => ''],
    };
@endphp
<div class="js-rep" data-rep="{{ $type }}" data-max="{{ $max }}">
    <div class="js-rep-list">
        @foreach ((array) $items as $i => $item)
            @include('backend.admin.education-hub-pages.partials.row', ['type' => $type, 'i' => $i, 'item' => (array) $item])
        @endforeach
    </div>
    <p class="text-secondary small js-rep-empty" @if (count((array) $items)) hidden @endif>None: this section is hidden on the page.</p>
    @error('content.'.$type)<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-sm btn-outline-success" data-rep-add><i class="fa-solid fa-plus me-1"></i> {{ $add }}</button>
    <template>
        @include('backend.admin.education-hub-pages.partials.row', ['type' => $type, 'i' => '__i__', 'item' => $blank])
    </template>
</div>
