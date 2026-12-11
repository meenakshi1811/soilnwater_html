{{-- An item's page: when it was posted, and Save / Share / Report (edu-exchange.js). Params: listing
     (InstituteMaterial or EduDonation), savedKeys, part: 'row' (the buttons) or 'modals' (the report
     and sign-in popups, placed at the end of the page) --}}
@php
    $toolKind = \App\Models\EduFavourite::kindOf($listing);
    $toolKey = $toolKind.':'.$listing->getKey();
    $toolSaved = isset($savedKeys[$toolKey]);
    $toolSignedIn = auth()->check() ? '1' : '0';
    $toolPosted = $listing->created_at;
@endphp
@if(($part ?? 'row') === 'row')
<div class="ex-share-row">
    <button type="button" class="ex-btn ex-btn--outline-gray ex-btn--sm{{ $toolSaved ? ' is-on' : '' }}" data-ex-save="{{ $toolKey }}" data-ex-url="{{ route('edu-exchange.saved.toggle') }}" data-ex-signed-in="{{ $toolSignedIn }}" aria-pressed="{{ $toolSaved ? 'true' : 'false' }}">
        <i class="{{ $toolSaved ? 'fa-solid' : 'fa-regular' }} fa-bookmark" aria-hidden="true"></i><span class="js-ex-save-label">{{ $toolSaved ? 'Saved' : 'Save' }}</span>
    </button>
    <button type="button" class="ex-btn ex-btn--outline-gray ex-btn--sm" data-ex-share="{{ $listing->publicUrl() }}" data-ex-share-title="{{ $listing->title }}">
        <i class="fa-solid fa-share-nodes" aria-hidden="true"></i>Share
    </button>
    <button type="button" class="ex-btn ex-btn--outline-gray ex-btn--sm" data-ex-report-open data-ex-signed-in="{{ $toolSignedIn }}">
        <i class="fa-regular fa-flag" aria-hidden="true"></i>Report
    </button>
</div>
@if($toolPosted)
    <p class="ex-pdp__posted"><i class="fa-regular fa-clock" aria-hidden="true"></i> Posted {{ $toolPosted->diffForHumans() }} · {{ $toolPosted->format('d M Y') }}</p>
@endif
@else
@auth
    <div class="modal fade" id="exReportModal" tabindex="-1" aria-labelledby="exReportTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content ex-signin ex-report">
                <button type="button" class="btn-close ex-signin__close" data-bs-dismiss="modal" aria-label="Close"></button>
                <span class="ex-signin__icon"><i class="fa-regular fa-flag" aria-hidden="true"></i></span>
                <h2 class="ex-signin__title" id="exReportTitle">Report this listing</h2>
                <p class="ex-signin__text">Tell us what is wrong. Our team checks every report; the lister is not told who reported it.</p>
                <form method="POST" action="{{ route('edu-exchange.report') }}" class="js-ex-report-form text-start">
                    @csrf
                    <input type="hidden" name="kind" value="{{ $toolKind }}">
                    <input type="hidden" name="id" value="{{ $listing->getKey() }}">
                    <div class="ex-report__reasons">
                        @foreach(\App\Models\EduListingReport::REASONS as $value => $label)
                            <label><input type="radio" name="reason" value="{{ $value }}"> {{ $label }}</label>
                        @endforeach
                    </div>
                    <textarea class="form-control mb-3" name="details" rows="3" maxlength="1000" placeholder="More details (optional)"></textarea>
                    <button type="submit" class="ex-btn ex-btn--green ex-btn--lg ex-btn--block"><i class="fa-solid fa-paper-plane"></i>Send report</button>
                </form>
            </div>
        </div>
    </div>
@endauth
@include('frontend.edu-exchange.partials.signin-modal', ['text' => 'Please sign in first to save or report a listing.'])
@endif
