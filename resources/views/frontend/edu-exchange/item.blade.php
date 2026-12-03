@extends('frontend.layouts.app')
@section('meta_title', $material->title.' – '.$institute->displayName().' | Edu Exchange')
@section('meta_description', \Illuminate\Support\Str::limit(($material->isDonation() ? 'Free: ' : ($material->priceLabel() ? $material->priceLabel().': ' : '')).$material->title.($material->summaryLine() !== '' ? ' ('.$material->summaryLine().')' : '').' from '.$institute->displayName().'.', 160))
@if($material->coverUrl())
    @section('meta_image', $material->coverUrl())
@endif

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/edu-exchange.css') }}?v={{ @filemtime(public_path('assets/css/edu-exchange.css')) }}">
@endpush

@section('content')
@php
    $photos = $material->photoUrls();
    $setBooks = $material->setBooks();
    $sellerCity = collect([$institute->city, $institute->state])->filter()->implode(', ');
    $whatsAppText = 'Hello, I saw "'.$material->title.'" on SoilnWater Edu Exchange and I am interested. '.$material->publicUrl();
@endphp

<div class="ex-page">
    <div class="ex-container">
        <nav class="ex-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('edu-exchange.index') }}">Edu Exchange</a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <a href="{{ route('edu-exchange.index', ['category' => $material->category === 'book_set' ? 'book_set' : $material->category]) }}#ex-listings">{{ $material->categoryLabel() }}</a>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
            <span>{{ \Illuminate\Support\Str::limit($material->title, 60) }}</span>
        </nav>

        @if(session('status'))
            <div class="alert alert-success ex-detail-alert" role="status"><i class="fa-solid fa-circle-check me-1"></i>{{ session('status') }}</div>
        @endif

        <div class="ex-detail">
            {{-- Photos --}}
            <div class="ex-detail__gallery ex-card">
                <div class="ex-detail__main js-ex-gallery-main">
                    <span class="ex-badge {{ $material->isDonation() ? 'ex-badge--donate' : 'ex-badge--sale' }}">{{ $material->isDonation() ? 'Free (Donation)' : 'For Sale' }}</span>
                    @if($photos !== [])
                        <img src="{{ $photos[0] }}" alt="{{ $material->title }}" class="js-ex-gallery-image">
                    @else
                        <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $material->categoryIcon() }}"></i></span>
                    @endif
                </div>
                @if(count($photos) > 1)
                    <div class="ex-detail__thumbs" role="list">
                        @foreach($photos as $photo)
                            <button type="button" class="ex-detail__thumb js-ex-gallery-thumb {{ $loop->first ? 'is-active' : '' }}" data-src="{{ $photo }}" aria-label="Photo {{ $loop->iteration }}" role="listitem">
                                <img src="{{ $photo }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Title, price, contact --}}
            <div class="ex-detail__side">
                <div class="ex-card ex-detail__buy">
                    <span class="ex-detail__category"><i class="fa-solid {{ $material->categoryIcon() }}" aria-hidden="true"></i> {{ $material->categoryLabel() }} · {{ $material->conditionLabel() }}</span>
                    <h1 class="ex-detail__title">{{ $material->title }}</h1>
                    @if($material->summaryLine() !== '')
                        <p class="ex-detail__summary">{{ $material->summaryLine() }}</p>
                    @endif

                    <div class="ex-detail__price">
                        @if($material->isDonation())
                            <strong class="is-free">Free (Donation)</strong>
                        @else
                            <strong>{{ $material->priceLabel() ?? 'Ask for price' }}</strong>
                        @endif
                        @if($material->mrpLabel())
                            <s>MRP {{ $material->mrpLabel() }}</s>
                        @endif
                        @if($material->discountPercent())
                            <span class="ex-detail__off">{{ $material->discountPercent() }}% off</span>
                        @endif
                    </div>

                    <p class="ex-detail__stock {{ $material->isAvailable() ? 'is-in' : 'is-out' }}">
                        <i class="fa-solid {{ $material->isAvailable() ? 'fa-circle-check' : 'fa-circle-xmark' }}" aria-hidden="true"></i>
                        {{ $material->isAvailable() ? ($material->quantity !== null ? number_format($material->quantity).' in stock' : 'Available') : 'Out of stock' }}
                    </p>

                    <div class="ex-detail__contact">
                        @if($phone)
                            <a href="tel:+{{ $phone }}" class="ex-btn ex-btn--outline-green"><i class="fa-solid fa-phone"></i>Call</a>
                        @endif
                        @if($whatsapp)
                            <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode($whatsAppText) }}" target="_blank" rel="noopener" class="ex-btn ex-btn--outline-green"><i class="fa-brands fa-whatsapp"></i>WhatsApp</a>
                        @endif
                        <a href="#enquire" class="ex-btn ex-btn--green"><i class="fa-solid fa-envelope"></i>I'm interested</a>
                    </div>
                    <p class="ex-detail__note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Listed by a verified {{ strtolower($institute->roleLabel()) }} and reviewed by SoilnWater. Pay and collect directly with the {{ strtolower($institute->roleLabel()) }}.</p>
                </div>

                {{-- The seller --}}
                <a href="{{ $institute->publicUrl() }}" class="ex-card ex-detail__seller">
                    <span class="ex-detail__logo">
                        @if($institute->logoUrl())
                            <img src="{{ $institute->logoUrl() }}" alt="">
                        @else
                            <i class="fa-solid fa-school" aria-hidden="true"></i>
                        @endif
                    </span>
                    <span>
                        <small>Sold by</small>
                        <strong>{{ $institute->displayName() }}</strong>
                        @if($sellerCity !== '')<span class="ex-detail__city"><i class="fa-solid fa-location-dot"></i>{{ $sellerCity }}</span>@endif
                    </span>
                    <i class="fa-solid fa-chevron-right ex-detail__go" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <div class="ex-detail ex-detail--lower">
            {{-- Details --}}
            <div>
                <section class="ex-card ex-panel">
                    <h2 class="ex-panel__title"><i class="fa-solid fa-list-ul"></i>Details</h2>
                    <dl class="ex-detail__table">
                        @foreach($material->detailRows() as $label => $value)
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        @endforeach
                    </dl>
                </section>

                @if($setBooks !== [])
                    <section class="ex-card ex-panel mt-3">
                        <h2 class="ex-panel__title"><i class="fa-solid fa-book-open"></i>Books in this set ({{ count($setBooks) }})</h2>
                        <div class="table-responsive">
                            <table class="table ex-detail__books mb-0">
                                <thead><tr><th>#</th><th>Book</th><th>Author</th><th>Publisher</th><th>Edition</th></tr></thead>
                                <tbody>
                                    @foreach($setBooks as $book)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $book['name'] }}</td>
                                            <td>{{ $book['author'] ?? '—' }}</td>
                                            <td>{{ $book['publisher'] ?? '—' }}</td>
                                            <td>{{ $book['edition'] ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif

                @if($material->description)
                    <section class="ex-card ex-panel mt-3">
                        <h2 class="ex-panel__title"><i class="fa-solid fa-align-left"></i>Description</h2>
                        <p class="ex-detail__description">{{ $material->description }}</p>
                    </section>
                @endif
            </div>

            {{-- I'm interested --}}
            <section class="ex-card ex-panel ex-detail__enquiry" id="enquire">
                <h2 class="ex-panel__title"><i class="fa-solid fa-envelope"></i>I'm interested</h2>
                @if(! $material->isAvailable())
                    <p class="mb-0">This item is out of stock right now. You can still ask the {{ strtolower($institute->roleLabel()) }} when it will be available.</p>
                @endif
                @auth
                    @if($errors->any())
                        <div class="alert alert-danger py-2 small">
                            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                        </div>
                    @endif
                    <form method="POST" action="{{ route('edu-exchange.items.enquiry', $material) }}" class="ex-detail__form">
                        @csrf
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label class="form-label" for="enqName">Your name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="enqName" name="name" value="{{ old('name', auth()->user()->full_name ?? auth()->user()->name) }}" required maxlength="255">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="enqPhone">Phone <span class="text-danger">*</span></label>
                                <input type="tel" class="form-control" id="enqPhone" name="phone" value="{{ old('phone', auth()->user()->phone_number ?? '') }}" required maxlength="20" inputmode="tel">
                            </div>
                            <div class="col-sm-8">
                                <label class="form-label" for="enqEmail">Email</label>
                                <input type="email" class="form-control" id="enqEmail" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="enqQty">Quantity</label>
                                <input type="number" class="form-control" id="enqQty" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="10000">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="enqMessage">Message</label>
                                <textarea class="form-control" id="enqMessage" name="message" rows="3" maxlength="2000" placeholder="e.g. Is the Class 5 set available? When can I collect it?">{{ old('message') }}</textarea>
                            </div>
                        </div>
                        <button type="submit" class="ex-btn ex-btn--green ex-btn--block mt-3"><i class="fa-solid fa-paper-plane"></i>Send enquiry</button>
                        <p class="ex-detail__note mt-2 mb-0">The {{ strtolower($institute->roleLabel()) }} gets your name and phone number and will contact you.</p>
                    </form>
                @else
                    <p>Sign in to send your enquiry to the {{ strtolower($institute->roleLabel()) }}. They will contact you about this item.</p>
                    <a href="{{ route('login') }}" class="ex-btn ex-btn--green ex-btn--block"><i class="fa-solid fa-right-to-bracket"></i>Sign in to send an enquiry</a>
                @endauth
            </section>
        </div>

        {{-- More from this school --}}
        @if($more->isNotEmpty())
            <section class="ex-section">
                <div class="ex-panel__head">
                    <h2 class="ex-panel__title"><i class="fa-solid fa-school"></i>More from {{ $institute->displayName() }}</h2>
                    <a href="{{ $institute->publicSectionUrl('books-uniforms') }}" class="ex-panel__more">View all <i class="fa-solid fa-arrow-right"></i></a>
                </div>
                <div class="ex-listings ex-listings--four">
                    @foreach($more as $item)
                        <article class="ex-card ex-item">
                            <a href="{{ $item->publicUrl() }}" class="ex-item__media" aria-label="{{ $item->title }}">
                                <span class="ex-badge {{ $item->isDonation() ? 'ex-badge--donate' : 'ex-badge--sale' }}">{{ $item->isDonation() ? 'Donate' : 'For Sale' }}</span>
                                @if($item->coverUrl())
                                    <img src="{{ $item->coverUrl() }}" alt="" class="ex-art__img" loading="lazy">
                                @else
                                    <span class="ex-art ex-tone--green" aria-hidden="true"><i class="fa-solid {{ $item->categoryIcon() }}"></i></span>
                                @endif
                            </a>
                            <h3 class="ex-item__title" title="{{ $item->title }}"><a href="{{ $item->publicUrl() }}">{{ $item->title }}</a></h3>
                            <div class="ex-item__meta">{{ $item->categoryLabel() }}{{ $item->class_label ? ' · '.$item->class_label : '' }}</div>
                            <div class="ex-item__price {{ $item->isDonation() ? 'ex-item__price--donate' : '' }}">{{ $item->isDonation() ? 'Free (Donation)' : ($item->priceLabel() ?? 'Ask for price') }}</div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
  // Photo thumbnails: show the chosen one big
  document.querySelectorAll('.js-ex-gallery-thumb').forEach(function (thumb) {
    thumb.addEventListener('click', function () {
      var main = document.querySelector('.js-ex-gallery-image');
      if (!main) return;
      main.src = thumb.dataset.src;
      document.querySelectorAll('.js-ex-gallery-thumb').forEach(function (other) { other.classList.toggle('is-active', other === thumb); });
    });
  });
</script>
@endpush
