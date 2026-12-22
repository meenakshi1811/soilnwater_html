@extends('backend.layouts.app')

@section('title', 'Books & Uniforms')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/institute-portal.css') }}">
@if ($listingFee ?? null)
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/premium-page.css') }}">
@endif
@endpush

@section('content')
@php
    $maxPhotos = \App\Models\InstituteMaterial::MAX_PHOTOS;
    $typeCards = [
        'sell' => ['For sale', 'Set a price parents pay you', 'fa-tag'],
        'donate' => ['Free (donation)', 'Give it away to students in need', 'fa-hand-holding-heart'],
    ];
@endphp
<div class="admin-panel ems-page institute-portal inst-mat-page">
    @includeWhen($managedInstitute, 'backend.institute.partials.admin-manage-bar')

    <div class="ems-hero mb-4 d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <p class="ems-kicker mb-1">{{ $institute->roleLabel() }}</p>
            <h2 class="admin-title mb-1">Books &amp; Uniforms</h2>
            <p class="mb-0 text-secondary">
                @if($institute->isBookSellerProfile())
                    Sell or donate books, book sets, uniforms, stationery and other education items. Students and parents see each
                    listing in Edu Exchange{{ $byAdmin ? '' : ' once an admin approves it' }}, and contact you directly.
                @else
                    Sell or donate the books, book sets, uniforms and other items your students need. Parents see each listing
                    on your profile and in Edu Exchange{{ $byAdmin ? '' : ' once an admin approves it' }}, and contact you directly.
                @endif
            </p>
        </div>
        @if($institute->isApproved())
            <a href="{{ $institute->publicSectionUrl('books-uniforms') }}" target="_blank" class="btn btn-outline-success">
                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> View public listings
            </a>
        @endif
    </div>

    <div id="instMaterialsAlert" class="alert d-none" role="alert"></div>

    <div class="row g-4">
        <div class="col-xl-7">
            <div class="inst-mat-card">
                <div class="inst-mat-card__head">
                    <div>
                        <h3 class="js-material-form-title">Add an item</h3>
                        <p>Fill in the steps below. Fields marked <span class="text-danger">*</span> are required.</p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-none js-material-cancel">
                        <i class="fa-solid fa-xmark me-1" aria-hidden="true"></i> Cancel editing
                    </button>
                </div>

                <form id="instMaterialForm" class="inst-mat-form" enctype="multipart/form-data" novalidate @if ($listingFee ?? null) data-ex-fee-rules="{{ json_encode(($listingFee['post'] ?? []) + ['member' => false]) }}" @endif>
                    @csrf

                    {{-- 1. Category, sell or donate --}}
                    <section class="inst-mat-step">
                        <div class="inst-mat-step__head">
                            <span class="inst-mat-step__num">1</span>
                            <div>
                                <h4>What are you listing? <span class="text-danger">*</span></h4>
                                <p>Choose a category. The form shows the fields for it.</p>
                            </div>
                        </div>
                        <div class="inst-mat-tiles" role="radiogroup" aria-label="Category">
                            @foreach($categories as $key => [$label, $icon])
                                <label class="inst-mat-tile">
                                    <input type="radio" name="category" value="{{ $key }}" @checked($key === 'book')>
                                    <span>
                                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <div class="inst-mat-types" role="radiogroup" aria-label="Sell or donate">
                            @foreach($typeCards as $value => [$label, $hint, $icon])
                                <label class="inst-mat-type inst-mat-type--{{ $value }}">
                                    <input type="radio" name="listing_type" value="{{ $value }}" @checked($value === 'sell')>
                                    <span>
                                        <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                        <span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    {{-- 2. Details --}}
                    <section class="inst-mat-step">
                        <div class="inst-mat-step__head">
                            <span class="inst-mat-step__num">2</span>
                            <div>
                                <h4>Item details</h4>
                                <p>A clear name and class help parents find it.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="mat_title">
                                    <span class="js-mat-title-label">Book name</span> <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="mat_title" name="title" required maxlength="255" placeholder="e.g. Mathematics Textbook for Class 5">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="mat_class">Class <span class="text-danger js-mat-class-required">*</span></label>
                                <input type="text" class="form-control" id="mat_class" name="class_label" maxlength="120" placeholder="e.g. Class 5 or Class 1–5">
                            </div>
                            @if($institute->isBookSellerProfile())
                                {{-- A book seller sells several schools' lists: which school this one is for (parents filter by it) --}}
                                <div class="col-12">
                                    <label class="form-label" for="mat_school">For school <span class="text-muted small">(whose book list this is)</span></label>
                                    <input type="text" class="form-control" id="mat_school" name="school_name" maxlength="160" list="matSchools" placeholder="e.g. St. Joseph's Academy, Dehradun">
                                    <datalist id="matSchools">
                                        @foreach($schoolSuggestions as $school)
                                            <option value="{{ $school }}">
                                        @endforeach
                                    </datalist>
                                    <div class="form-text">Parents can filter Edu Exchange by this school and class. Leave empty if it suits any school.</div>
                                </div>
                            @endif

                            {{-- Book --}}
                            <div class="col-md-6" data-mat-for="book">
                                <label class="form-label" for="mat_subject">Subject</label>
                                <input type="text" class="form-control" id="mat_subject" name="subject" maxlength="120" placeholder="e.g. Mathematics">
                            </div>
                            <div class="col-md-6" data-mat-for="book">
                                <label class="form-label" for="mat_author">Author</label>
                                <input type="text" class="form-control" id="mat_author" name="author" maxlength="255" placeholder="e.g. R.D. Sharma">
                            </div>
                            <div class="col-md-6" data-mat-for="book">
                                <label class="form-label" for="mat_publisher">Publisher</label>
                                <input type="text" class="form-control" id="mat_publisher" name="publisher" maxlength="255" placeholder="e.g. NCERT, Dhanpat Rai">
                            </div>
                            <div class="col-md-6" data-mat-for="book">
                                <label class="form-label" for="mat_edition">Edition / year</label>
                                <input type="text" class="form-control" id="mat_edition" name="edition" maxlength="60" placeholder="e.g. 2025 edition">
                            </div>
                            <div class="col-md-6" data-mat-for="book book_set">
                                <label class="form-label" for="mat_board">Board</label>
                                <input type="text" class="form-control" id="mat_board" name="board" maxlength="80" list="matBoards" placeholder="e.g. CBSE, ICSE, State Board">
                                <datalist id="matBoards"><option value="CBSE"><option value="ICSE"><option value="State Board"><option value="IB"><option value="Cambridge (IGCSE)"></datalist>
                            </div>
                            <div class="col-md-6" data-mat-for="book">
                                <label class="form-label" for="mat_isbn">ISBN <span class="text-muted small">(optional)</span></label>
                                <input type="text" class="form-control" id="mat_isbn" name="isbn" maxlength="20" placeholder="e.g. 978-81-7450-...">
                            </div>

                            {{-- Uniform --}}
                            <div class="col-md-6" data-mat-for="uniform">
                                <label class="form-label" for="mat_item_type">Item</label>
                                <input type="text" class="form-control" id="mat_item_type" name="item_type" maxlength="60" list="matUniformItems" placeholder="e.g. Shirt, Skirt, Blazer">
                                <datalist id="matUniformItems">
                                    @foreach($uniformItems as $item)
                                        <option value="{{ $item }}">
                                    @endforeach
                                </datalist>
                            </div>
                            <div class="col-md-6" data-mat-for="uniform bag_shoes">
                                <label class="form-label" for="mat_gender">For</label>
                                <select class="form-select" id="mat_gender" name="gender">
                                    <option value="">Select</option>
                                    @foreach($genders as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6" data-mat-for="uniform stationery bag_shoes notebook">
                                <label class="form-label" for="mat_sizes"><span data-mat-for="uniform stationery bag_shoes">Sizes available</span><span data-mat-for="notebook">Pages / size / ruling</span></label>
                                <input type="text" class="form-control" id="mat_sizes" name="sizes" maxlength="160" placeholder="e.g. 22, 24, 26, 28 or S, M, L">
                            </div>
                            <div class="col-md-6" data-mat-for="uniform">
                                <label class="form-label" for="mat_season">Season</label>
                                <select class="form-select" id="mat_season" name="season">
                                    <option value="">Select</option>
                                    @foreach($seasons as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Stationery, bags & shoes, other --}}
                            <div class="col-md-6" data-mat-for="stationery bag_shoes other notebook">
                                <label class="form-label" for="mat_brand">Brand</label>
                                <input type="text" class="form-control" id="mat_brand" name="brand" maxlength="120" placeholder="e.g. Classmate, Bata">
                            </div>
                        </div>

                        {{-- Book set: everything in it (books, notebooks, stationery...), each with how many --}}
                        <div class="inst-mat-set-wrap" data-mat-for="book_set">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="form-label mb-0">What's included in the set <span class="text-danger">*</span></span>
                                <span class="inst-mat-set-count js-mat-set-count">0 items</span>
                            </div>
                            <p class="form-text mt-0 mb-2">List every item parents get with the full set: each book, the notebooks (with how many), and any stationery or covers.</p>
                            <div id="matSetBooks" class="inst-material-set"></div>
                            <button type="button" class="btn btn-sm inst-mat-add-book js-mat-add-book">
                                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add another item
                            </button>
                            <template id="matSetBookTemplate">
                                <div class="inst-material-set__row js-mat-set-row">
                                    <span class="inst-material-set__no js-mat-set-no">1</span>
                                    <select class="form-select form-select-sm" data-name="kind" aria-label="Item type">
                                        @foreach($setItemKinds as $key => [$label])
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" class="form-control form-control-sm" data-name="name" maxlength="255" placeholder="Item name *, e.g. NCERT Maths or Long notebook (200 pages)" aria-label="Item name">
                                    <input type="number" class="form-control form-control-sm" data-name="quantity" min="1" max="999" placeholder="Qty" aria-label="Quantity" title="Quantity">
                                    <button type="button" class="btn btn-sm inst-material-set__remove js-mat-remove-book" aria-label="Remove item"><i class="fa-solid fa-xmark"></i></button>
                                    <div class="inst-material-set__meta">
                                        <input type="text" class="form-control form-control-sm" data-name="author" maxlength="255" placeholder="Author / brand" aria-label="Author or brand">
                                        <input type="text" class="form-control form-control-sm" data-name="publisher" maxlength="255" placeholder="Publisher" aria-label="Publisher">
                                        <input type="text" class="form-control form-control-sm" data-name="edition" maxlength="120" placeholder="Edition / details, e.g. 2026 or ruled" aria-label="Edition or details">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </section>

                    {{-- 3. Price & stock --}}
                    <section class="inst-mat-step">
                        <div class="inst-mat-step__head">
                            <span class="inst-mat-step__num">3</span>
                            <div>
                                <h4>Price &amp; stock</h4>
                                <p>Parents see the selling price, with the MRP struck through.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="mat_condition">Condition <span class="text-danger">*</span></label>
                                {{-- (data-ex-fee-condition: the high price charge is for New items only, edu-seller-membership.js) --}}
                                <select class="form-select" id="mat_condition" name="item_condition" data-ex-fee-condition>
                                    @foreach($conditions as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="mat_mrp">Original price (MRP)</label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" class="form-control" id="mat_mrp" name="mrp" min="0" step="0.01" placeholder="e.g. 750" data-ex-fee-original>
                                </div>
                            </div>
                            <div class="col-md-4 js-mat-price-wrap">
                                <label class="form-label" for="mat_price">Selling price <span class="text-danger">*</span></label>
                                <div class="input-group inst-mat-price">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" class="form-control" id="mat_price" name="price" min="0" step="0.01" placeholder="e.g. 450" data-ex-fee-price>
                                </div>
                                <div class="inst-mat-off js-mat-off d-none"></div>
                                {{-- (the selling price can never be more than the MRP: institute-materials.js, and the server) --}}
                                <div class="small mt-1 text-danger js-mat-price-error d-none">The selling price cannot be more than the original price (MRP).</div>
                                {{-- (without the membership: the high price charge, when the price is more than the set % of the MRP; edu-seller-membership.js) --}}
                                <div class="small mt-1 text-warning-emphasis js-ex-fee-note" hidden></div>
                            </div>
                            <div class="col-md-4 d-none js-mat-free-note">
                                <span class="form-label d-block">Price</span>
                                <div class="inst-mat-free"><i class="fa-solid fa-heart me-1" aria-hidden="true"></i>Free for parents</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="mat_quantity">Quantity in stock</label>
                                <input type="number" class="form-control" id="mat_quantity" name="quantity" min="0" max="1000000" placeholder="e.g. 25">
                            </div>
                            {{-- A donation: who it is for and how it is handed over (as on the Edu Exchange donate form) --}}
                            <div class="col-md-4 d-none js-mat-donate-field">
                                <label class="form-label" for="mat_donation_for">Donation for <span class="text-danger">*</span></label>
                                <select class="form-select" id="mat_donation_for" name="donation_for">
                                    @foreach(\App\Models\InstituteMaterial::DONATION_FOR as $key => $label)
                                        <option value="{{ $key }}" @selected($key === 'open')>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-none js-mat-donate-field">
                                <label class="form-label" for="mat_handover">Delivery / handover <span class="text-danger">*</span></label>
                                <select class="form-select" id="mat_handover" name="handover">
                                    @foreach(\App\Models\InstituteMaterial::HANDOVER as $key => [$label, $hint])
                                        <option value="{{ $key }}">{{ $label }} ({{ strtolower($hint) }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 d-none js-mat-status-wrap">
                                <label class="form-label" for="mat_status">Status</label>
                                <select class="form-select" id="mat_status" name="status">
                                    @foreach($statuses as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </section>

                    {{-- 4. Photos --}}
                    <section class="inst-mat-step">
                        <div class="inst-mat-step__head">
                            <span class="inst-mat-step__num">4</span>
                            <div>
                                <h4>Photos</h4>
                                <p>Up to {{ $maxPhotos }} photos (JPG, PNG or WebP, 4 MB each). Real photos get more enquiries.</p>
                            </div>
                        </div>
                        <label class="inst-mat-drop js-mat-drop" for="mat_photos">
                            <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                            <strong>Click to add photos</strong>
                            <span>or drag and drop them here</span>
                            <input type="file" class="visually-hidden" id="mat_photos" accept="image/jpeg,image/png,image/webp" multiple>
                        </label>
                        <div id="matPhotos" class="inst-mat-photos" aria-live="polite"></div>
                        <p class="inst-mat-photos-hint js-mat-photos-hint d-none"><i class="fa-solid fa-star me-1" aria-hidden="true"></i>The first photo is the cover parents see first.</p>
                    </section>

                    {{-- 5. Description --}}
                    <section class="inst-mat-step">
                        <div class="inst-mat-step__head">
                            <span class="inst-mat-step__num">5</span>
                            <div>
                                <h4>Description <span class="text-muted small fw-normal">(optional)</span></h4>
                                <p>Anything parents should know, e.g. where and when to collect it.</p>
                            </div>
                        </div>
                        <textarea class="form-control" id="mat_description" name="description" rows="4" maxlength="5000" placeholder="{{ $institute->isBookSellerProfile() ? 'e.g. Collect from our shop, Monday to Saturday, 10 am to 7 pm. Home delivery in the city on request.' : 'e.g. Collect from the school office, Monday to Saturday, 9 am to 1 pm.' }}"></textarea>
                    </section>

                    <div class="inst-mat-submit">
                        <button type="submit" class="btn inst-mat-submit__btn js-material-submit">
                            <span class="btn-text">{{ $byAdmin ? 'Publish listing' : 'Submit for approval' }}</span>
                            <span class="btn-loader d-none"><i class="fa-solid fa-spinner fa-spin"></i> Saving…</span>
                        </button>
                        @unless($byAdmin)
                            <p class="mb-0"><i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>New and edited listings show to parents once an admin approves them.</p>
                        @endunless
                    </div>
                </form>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="inst-mat-card inst-mat-list">
                <div class="inst-mat-card__head">
                    <div>
                        <h3>Your listings</h3>
                        <p>Edit, mark out of stock or hide any listing.</p>
                    </div>
                </div>
                <div class="inst-mat-stats">
                    <span><strong>{{ $counts['total'] }}</strong>Total</span>
                    <span class="is-pending"><strong>{{ $counts['pending'] }}</strong>Waiting</span>
                    <span class="is-approved"><strong>{{ $counts['approved'] }}</strong>Approved</span>
                    <span class="is-declined"><strong>{{ $counts['declined'] }}</strong>Declined</span>
                </div>
                <div id="instMaterialsList" class="sch-manage-list">
                    @forelse($materials as $material)
                        @include('backend.institute.partials.material-item', ['material' => $material])
                    @empty
                        <div class="inst-mat-empty" id="instMaterialsEmpty">
                            <i class="fa-solid fa-book-open-reader" aria-hidden="true"></i>
                            <strong>No listings yet</strong>
                            <span>Add your first book, book set or uniform with the form.</span>
                        </div>
                    @endforelse
                </div>
                {{ $materials->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/2.1.4/toastr.min.js"></script>
<script>
window.instMaterialRoutes = {
    store: @json($portalRoute('materials.store')),
    maxPhotos: {{ $maxPhotos }},
    byAdmin: @json($byAdmin),
};
</script>
<script src="{{ \App\Support\AssetVersion::url('assets/js/institute-materials.js') }}"></script>
{{-- A book seller without the seller membership: For Sale items are paid for one by one (the payment popup) --}}
@if ($listingFee ?? null)
    @include('frontend.edu-exchange.partials.selling-fee-modal', ['fee' => $listingFee, 'context' => 'listing'])
    <script src="{{ \App\Support\AssetVersion::url('assets/js/edu-seller-membership.js') }}"></script>
@endif
@endpush
