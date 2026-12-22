@extends('backend.layouts.app')
@section('title', 'My Edu Exchange Listings')

@push('styles')
<style>
  .edd-item { display: grid; grid-template-columns: 96px minmax(0, 1fr); gap: 1rem; }
  .edd-item + .edd-item { margin-top: 1rem; }
  .edd-thumb { width: 96px; height: 96px; border-radius: 10px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #64748b; font-size: 1.6rem; }
  .edd-thumb img { width: 100%; height: 100%; object-fit: cover; }
  .edd-title { font-weight: 700; font-size: 1.05rem; margin-bottom: 0.25rem; }
  .edd-meta { color: #64748b; font-size: 0.85rem; }
  .edd-enquiry { border-top: 1px dashed #e2e8f0; padding-top: 0.6rem; margin-top: 0.6rem; font-size: 0.88rem; }
  .edd-enquiry + .edd-enquiry { margin-top: 0.4rem; }
  .edd-tabs .nav-link { color: #334155; }
  .edd-tabs .nav-link.active { font-weight: 700; }
  @media (max-width: 575.98px) { .edd-item { grid-template-columns: 1fr; } .edd-thumb { width: 100%; height: 160px; } }
</style>
@endpush

@section('content')
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <p class="ems-kicker mb-1">Edu Exchange</p>
      <h2 class="admin-title mb-1">My Listings</h2>
      <p class="text-secondary mb-0">What you are selling, donating, exchanging or looking for. Each listing is reviewed by the SoilnWater team, then shown {{ ($sellerMember ?? false) ? (($sellerShownUntil ?? null) ? 'until '.$sellerShownUntil->format('j M Y').', while your seller membership lasts (you can renew it after that)' : 'until you mark it Sold / Given away (your seller membership has no end date)') : 'for '.\App\Models\EduDonation::SHOWN_FOR_DAYS.' days (you can renew it)' }}.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="{{ route('edu-exchange.post') }}" class="btn btn-success"><i class="fa-solid fa-plus me-1"></i> Post a listing</a>
      <a href="{{ route('edu-exchange.donate') }}" class="btn btn-outline-success"><i class="fa-solid fa-gift me-1"></i> Donate items</a>
    </div>
  </div>

  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
  @endif

  {{-- The Edu Exchange seller membership, for every kind of member --}}
  @include('frontend.edu-exchange.partials.membership-card', ['membership' => $membership ?? null])

  <ul class="nav nav-tabs edd-tabs mb-3">
    <li class="nav-item">
      <a class="nav-link {{ $tab === 'listings' ? 'active' : '' }}" href="{{ route('user.edu-donations.index') }}">My listings <span class="badge bg-light text-dark">{{ $donations->total() }}</span></a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $tab === 'saved' ? 'active' : '' }}" href="{{ route('user.edu-donations.index', ['tab' => 'saved']) }}">Saved items <span class="badge bg-light text-dark">{{ $saved->count() }}</span></a>
    </li>
  </ul>

  @if ($tab === 'saved')
    {{-- Items saved with the Save button (schools' / sellers' and members' listings) --}}
    @forelse ($saved as $favourite)
      @php
        $listing = $favourite->listing;
        [$priceText] = $listing->cardPrice();
        $stillShown = $listing->isPubliclyVisible();
      @endphp
      <div class="chart-card p-3 mb-3">
        <div class="edd-item">
          <a href="{{ $listing->publicUrl() }}" class="edd-thumb" aria-label="{{ $listing->title }}">
            @if ($listing->coverUrl())
              <img src="{{ $listing->coverUrl() }}" alt="">
            @else
              <i class="fa-solid {{ $listing->categoryIcon() }}" aria-hidden="true"></i>
            @endif
          </a>
          <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
              <div class="mb-1">
                <span class="badge bg-success">{{ $listing->badge()[0] }}</span>
                @unless ($stillShown)
                  <span class="badge bg-secondary">No longer available</span>
                @endunless
              </div>
              <div class="edd-title"><a href="{{ $listing->publicUrl() }}" class="text-reset">{{ $listing->title }}</a></div>
              <div class="edd-meta">{{ $listing->categoryLabel() }} · {{ $priceText }} · {{ $listing->listerLine() }} · Saved {{ $favourite->created_at?->diffForHumans() }}</div>
            </div>
            <div class="d-flex gap-2 align-items-start flex-wrap">
              <a href="{{ $listing->publicUrl() }}" class="btn btn-sm btn-outline-secondary">View</a>
              <form method="POST" action="{{ route('user.edu-donations.unsave', $favourite) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    @empty
      <div class="chart-card p-4 text-center">
        <i class="fa-regular fa-bookmark fs-2 text-secondary mb-2"></i>
        <h5>No saved items yet</h5>
        <p class="text-secondary">Press Save on any item in Edu Exchange to keep it here.</p>
        <a href="{{ route('edu-exchange.index') }}" class="btn btn-success">Browse Edu Exchange</a>
      </div>
    @endforelse
  @else
    @forelse ($donations as $donation)
      @php
        $approval = $donation->approval_status;
        $badge = $approval === 'approved' ? 'success' : ($approval === 'declined' ? 'danger' : 'warning');
        $doneLabel = match ($donation->mode) {
          'sale' => 'Mark as sold',
          'exchange' => 'Mark as exchanged',
          'request' => 'Mark as received',
          default => 'Mark as given away',
        };
      @endphp
      <div class="chart-card p-3 mb-3">
        <div class="edd-item">
          <a href="{{ $donation->publicUrl() }}" class="edd-thumb" aria-label="{{ $donation->title }}">
            @if ($donation->coverUrl())
              <img src="{{ $donation->coverUrl() }}" alt="">
            @else
              <i class="fa-solid {{ $donation->categoryIcon() }}" aria-hidden="true"></i>
            @endif
          </a>
          <div>
            <div class="d-flex justify-content-between flex-wrap gap-2">
              <div>
                <div class="mb-1">
                  <span class="badge {{ $donation->isRequest() ? 'bg-info text-dark' : 'bg-success' }}">{{ $donation->modeLabel() }}</span>
                  <span class="badge bg-{{ $badge }}{{ $badge === 'warning' ? ' text-dark' : '' }}">{{ $donation->approvalLabel() }}</span>
                  @if ($donation->status !== 'open')
                    <span class="badge bg-secondary">{{ $donation->statusLabel() }}</span>
                  @elseif ($approval === 'approved' && $donation->isExpired())
                    <span class="badge bg-secondary">Expired</span>
                  @endif
                </div>
                <div class="edd-title"><a href="{{ $donation->publicUrl() }}" class="text-reset">{{ $donation->title }}</a></div>
                <div class="edd-meta">
                  {{ $donation->categoryLine() }} · {{ $donation->cardPrice()[0] }} · Qty {{ $donation->quantity }} · {{ $donation->locationLabel() }}
                  · Posted {{ $donation->created_at?->format('d M Y') }}
                  @if ($approval === 'approved' && $donation->expires_at && $donation->status === 'open')
                    · {{ $donation->isExpired() ? 'Expired' : 'Shown until' }} {{ $donation->expires_at->format('d M Y') }}
                  @endif
                </div>
                @if ($approval === 'declined' && $donation->review_note)
                  <div class="text-danger small mt-1"><i class="fa-solid fa-circle-info me-1"></i>Reason: {{ $donation->review_note }}</div>
                @endif
              </div>
              <div class="d-flex gap-2 align-items-start flex-wrap">
                <a href="{{ $donation->publicUrl() }}" class="btn btn-sm btn-outline-secondary">View</a>
                @if ($approval === 'approved')
                  {{-- Expired: repost it (a For Sale listing without the membership pays the same as posting it;
                       edu-seller-membership.js asks the server, then opens the payment popup) --}}
                  @if ($donation->canRepost())
                    <button type="button" class="btn btn-sm btn-success js-ex-repost" data-url="{{ route('user.edu-donations.repost', $donation) }}">
                      <i class="fa-solid fa-rotate-right me-1"></i>Repost{{ $donation->show_days ? ' ('.$donation->show_days.' '.($donation->show_days === 1 ? 'day' : 'days').')' : '' }}
                    </button>
                  @endif
                  @if ($donation->status !== 'open')
                    <form method="POST" action="{{ route('user.edu-donations.status', $donation) }}">
                      @csrf
                      <input type="hidden" name="status" value="open">
                      <button type="submit" class="btn btn-sm btn-outline-success">Mark available</button>
                    </form>
                  @endif
                  @if ($donation->status === 'open' && ! $donation->isRequest())
                    <form method="POST" action="{{ route('user.edu-donations.status', $donation) }}">
                      @csrf
                      <input type="hidden" name="status" value="reserved">
                      <button type="submit" class="btn btn-sm btn-outline-warning">Mark reserved</button>
                    </form>
                  @endif
                  @if ($donation->status !== 'closed')
                    <form method="POST" action="{{ route('user.edu-donations.status', $donation) }}">
                      @csrf
                      <input type="hidden" name="status" value="closed">
                      <button type="submit" class="btn btn-sm btn-outline-primary">{{ $doneLabel }}</button>
                    </form>
                  @endif
                @endif
                <form method="POST" action="{{ route('user.edu-donations.destroy', $donation) }}" onsubmit="return confirm('Delete this listing? This cannot be undone.');">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </div>
            </div>

            @if ($donation->enquiries->isNotEmpty())
              <div class="mt-2">
                <strong class="small">{{ $donation->isRequest() ? 'People who can help' : 'People interested' }} ({{ $donation->enquiries->count() }})</strong>
                @foreach ($donation->enquiries as $enquiry)
                  <div class="edd-enquiry">
                    <strong>{{ $enquiry->name }}</strong>
                    · <a href="tel:{{ preg_replace('/[^0-9+]/', '', $enquiry->phone) }}">{{ $enquiry->phone }}</a>
                    @if ($enquiry->email) · <a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a>@endif
                    <span class="text-secondary"> · {{ $enquiry->created_at?->diffForHumans() }}</span>
                    @if ($enquiry->message)<div class="text-secondary">{{ $enquiry->message }}</div>@endif
                  </div>
                @endforeach
              </div>
            @endif
          </div>
        </div>
      </div>
    @empty
      <div class="chart-card p-4 text-center">
        <i class="fa-solid fa-hand-holding-heart fs-2 text-secondary mb-2"></i>
        <h5>No listings yet</h5>
        <p class="text-secondary">Sell, donate or exchange books, uniforms or stationery you no longer need, or post what you are looking for.</p>
        <a href="{{ route('edu-exchange.post') }}" class="btn btn-success">Post a listing</a>
      </div>
    @endforelse

    @if ($donations->hasPages())
      <div class="mt-3">{{ $donations->links() }}</div>
    @endif
  @endif
</div>
@endsection

{{-- The payment popup: a seller membership plan, and paying for a repost (the same as posting it) --}}
@if (($sellerFee ?? null) && in_array($sellerFee['mode'] ?? '', ['can_submit', 'pending'], true) && (($membership ?? null) || ! empty($sellerFee['post']['available'])))
    @push('styles')
        <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/premium-page.css') }}">
    @endpush
    @push('scripts')
        @include('frontend.edu-exchange.partials.selling-fee-modal', ['fee' => $sellerFee, 'context' => ! empty($sellerFee['post']['available']) ? 'repost' : 'membership'])
    @endpush
@endif
{{-- (Repost, and "Take membership") --}}
@push('scripts')
    <script src="{{ \App\Support\AssetVersion::url('assets/js/edu-seller-membership.js') }}" defer></script>
@endpush
