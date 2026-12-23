{{-- One cell of the Enquiries DataTable (InstituteEnquiryController::data): $column, $enquiry --}}
@switch($column)
    @case('status')
        @if($enquiry->status === 'new')
            <span class="badge bg-warning text-dark">New</span>
        @else
            <span class="badge bg-light text-secondary border">Seen</span>
        @endif
        @break

    @case('from')
        {{ $enquiry->name }}
        @if($enquiry->user)
            <div class="small text-muted">Account: {{ $enquiry->user->name }}</div>
        @endif
        @break

    @case('subject')
        {{ $enquiry->subject ?: '—' }}
        {{-- (an "I'm interested" about a book, uniform or other item: a link to it) --}}
        @if($enquiry->material)
            <div class="small mt-1">
                <a href="{{ $portalRoute('materials.index') }}" class="text-decoration-none"><i class="fa-solid fa-book-open-reader me-1" aria-hidden="true"></i>Books &amp; Uniforms listing</a>
            </div>
        @endif
        @break

    @case('message')
        <div style="white-space:pre-wrap">{{ $enquiry->message }}</div>
        @break

    @case('contact')
        @if($enquiry->email)<div>{{ $enquiry->email }}</div>@endif
        @if($enquiry->phone)<div>{{ $enquiry->phone }}</div>@endif
        @break
@endswitch
