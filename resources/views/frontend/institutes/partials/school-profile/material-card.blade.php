{{-- A book / uniform / other item the institution sells or donates: photo, sale or free badge, name,
     class and details, price (MRP struck through), and a link to its page (details and contact) --}}
<article class="sch-material-card{{ $material->isAvailable() ? '' : ' is-unavailable' }}">
  <a href="{{ $material->publicUrl() }}" class="sch-material-card__media" aria-label="{{ $material->title }}">
    @if($material->coverUrl())
      <img src="{{ $material->coverUrl() }}" alt="" loading="lazy" decoding="async">
    @else
      <span class="sch-material-card__icon"><i class="fa-solid {{ $material->categoryIcon() }}" aria-hidden="true"></i></span>
    @endif
    <span class="sch-material-card__badge {{ $material->isDonation() ? 'is-donate' : 'is-sale' }}">
      {{ $material->isDonation() ? 'Free' : 'For sale' }}
    </span>
    @unless($material->isAvailable())
      <span class="sch-material-card__stock">Out of stock</span>
    @endunless
  </a>
  <div class="sch-material-card__body">
    <span class="sch-material-card__category"><i class="fa-solid {{ $material->categoryIcon() }}" aria-hidden="true"></i> {{ $material->categoryLabel() }} · {{ $material->conditionLabel() }}</span>
    <h3 class="sch-material-card__title"><a href="{{ $material->publicUrl() }}">{{ $material->title }}</a></h3>
    @if($material->summaryLine() !== '')
      <p class="sch-material-card__meta">{{ $material->summaryLine() }}</p>
    @endif
    <div class="sch-material-card__price">
      <strong class="{{ $material->isDonation() ? 'is-free' : '' }}">{{ $material->priceLabel() ?? 'Ask for price' }}</strong>
      @if($material->mrpLabel())<s>{{ $material->mrpLabel() }}</s>@endif
      @if($material->discountPercent())<span class="sch-material-card__off">{{ $material->discountPercent() }}% off</span>@endif
    </div>
    <a href="{{ $material->publicUrl() }}" class="sch-btn sch-btn-primary sch-material-card__cta">
      {{ $material->isAvailable() ? "I'm interested" : 'View details' }}
    </a>
  </div>
</article>
