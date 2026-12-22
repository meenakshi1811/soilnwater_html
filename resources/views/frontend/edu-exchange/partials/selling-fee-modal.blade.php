{{-- Edu Exchange's For Sale payment popup: the same popup, QR and steps as Get Premium
     (frontend/premium/show). Two ways to sell without the seller membership, both verified by an admin:
     - "post": pay for this one listing; the screenshot is sent with the listing (edu-exchange.js on
       Post a Listing, institute-materials.js for a book seller's shop item), and the admin confirms
       the payment while approving the listing
     - "membership": a seller membership plan the admin set up (EduSellerFeeController, under Premium
       Payments): no charges on For Sale listings while the plan lasts and has listings left
     The behaviour: edu-seller-membership.js (window.exSellingFee).
     Params: fee (EduSellerFee::state()), context ('member' on Post a Listing, 'repost' for reposting an
     expired listing from My Edu Listings, 'membership' for the membership alone, 'listing' on a book
     seller's Books & Uniforms page, 'book_seller' in the book seller dashboard's membership popup) --}}
@php
  $context = $context ?? 'member';
  $forBookSeller = $context === 'book_seller';
  // (only the membership: a book seller's dashboard, or any member's My Edu Listings)
  $membershipOnly = $forBookSeller || $context === 'membership';
  $postFee = $fee['post'] ?? ['required' => false, 'available' => false, 'amount' => 0, 'formatted' => ''];
  $plans = [];
  // (paying for one listing: the fee per listing and/or the high price charge; the amounts depend on
  // the listing, edu-seller-membership.js fills them in when the popup opens)
  if (! $membershipOnly && ! empty($postFee['available'])) {
      $plans[] = 'post';
  }
  if ($membershipOnly || ($fee['membership'] ?? true)) {
      $plans[] = 'membership';
  }
  $plans = $plans ?: ['membership'];
  $firstPlan = $plans[0];
  $membershipPending = ($fee['mode'] ?? '') === 'pending';
  // (the membership's plans: the first is picked to start with, edu-seller-membership.js shows the picked one's amounts)
  $msPlans = $fee['plans'] ?? [];
  $msPlan = $msPlans[0] ?? ['name' => 'Seller Membership', 'formatted' => $fee['formatted'] ?? '', 'amount' => $fee['amount'] ?? 0];
  $msFrom = $fee['from'] ?? ($fee['formatted'] ?? '');
  $planAmounts = [];
  foreach ($plans as $plan) {
      $total = (float) ($plan === 'post' ? $postFee['amount'] : $msPlan['amount']);
      $base = round($total / 1.18, 2);
      $planAmounts[$plan] = ['total' => $plan === 'post' ? $postFee['formatted'] : $msPlan['formatted'], 'base' => $base, 'gst' => round($total - $base, 2)];
  }
  // (a plan's own text: the other plan's is hidden, edu-seller-membership.js swaps them)
  $planAttrs = fn (string $plan) => 'data-ex-plan="'.$plan.'"'.($plan !== $firstPlan ? ' hidden' : '');
@endphp
<div class="modal fade premium-qr-modal" id="exSellingFeeModal" tabindex="-1" aria-labelledby="exSellingFeeModalLabel" aria-hidden="true" data-ex-plan-first="{{ $firstPlan }}" data-ex-membership-pending="{{ $membershipPending ? '1' : '0' }}"@if(! empty($fee['popup'])) data-ex-auto-open @endif>
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable premium-qr-modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="exSellingFeeModalLabel">
            <i class="fa-solid fa-{{ $membershipOnly ? 'crown' : 'tag' }} me-2 text-warning"></i>
            {{ $membershipOnly ? 'Edu Exchange Seller Membership' : 'Sell on Edu Exchange' }}
          </h5>
          @foreach ($plans as $plan)
            <p class="premium-modal-subtitle mb-0" {!! $planAttrs($plan) !!}>{{ match (true) {
                $membershipOnly => 'Pick a seller membership plan ('.$msFrom.'): post items For Sale on Edu Exchange with no charges while it lasts. Pay, then upload the proof for admin verification',
                $plan === 'post' => new \Illuminate\Support\HtmlString('Pay <span class="js-ex-post-amount">'.e($postFee['formatted']).'</span> for this listing, then upload the proof: the admin verifies it while approving your listing'),
                in_array('post', $plans, true) => 'Or pick a seller membership plan ('.$msFrom.'): no charges on your For Sale listings while it lasts. Pay, then upload proof for admin verification',
                default => 'To post items For Sale, pick a seller membership plan ('.$msFrom.'), pay it, then upload proof for admin verification',
            } }}</p>
          @endforeach
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0">
        <div class="premium-modal-layout">
          <aside class="premium-modal-pay-panel">
            <div class="premium-qr-card">
              <div class="premium-qr-card-head">
                <i class="fa-solid fa-qrcode"></i>
                <span>Scan &amp; Pay via UPI</span>
              </div>
              @foreach ($plans as $plan)
                <div class="premium-amount-banner" {!! $planAttrs($plan) !!}>
                  <span class="premium-amount-banner-label">Payment summary</span>
                  <span class="premium-amount-banner-note">{{ match (true) {
                      $plan === 'post' => 'Edu Exchange sale listing (this listing only)',
                      default => new \Illuminate\Support\HtmlString('Edu Exchange seller membership: <span class="js-ex-ms-name">'.e($msPlan['name']).'</span>'),
                  } }}</span>
                  <div class="premium-amount-breakdown">
                    @if ($plan === 'post')
                      {{-- What this listing's payment is made of (EduListingFee::quote()) --}}
                      <div class="js-ex-post-lines">
                        @if (! empty($postFee['required']))
                          <div class="premium-amount-row"><span>Fee for this listing</span><span>{{ $postFee['formatted'] }}</span></div>
                        @endif
                      </div>
                      <div class="premium-amount-row premium-amount-row-total">
                        <span>Total to pay <small class="fw-normal">(incl. 18% GST)</small></span>
                        <strong class="premium-amount-banner-value js-ex-post-amount">{{ $planAmounts[$plan]['total'] }}</strong>
                      </div>
                      <div class="small text-muted text-end">Includes GST <span class="js-ex-post-gst">{{ \App\Models\PremiumPrice::formatAmount($planAmounts[$plan]['gst']) }}</span></div>
                    @else
                      <div class="premium-amount-row">
                        <span>Base amount</span>
                        <span class="js-ex-ms-base">{{ \App\Models\PremiumPrice::formatAmount($planAmounts[$plan]['base']) }}</span>
                      </div>
                      <div class="premium-amount-row">
                        <span>GST (18%)</span>
                        <span class="js-ex-ms-gst">{{ \App\Models\PremiumPrice::formatAmount($planAmounts[$plan]['gst']) }}</span>
                      </div>
                      <div class="premium-amount-row premium-amount-row-total">
                        <span>Total to pay</span>
                        <strong class="premium-amount-banner-value js-ex-ms-total">{{ $planAmounts[$plan]['total'] }}</strong>
                      </div>
                    @endif
                  </div>
                </div>
              @endforeach
              <div class="premium-qr-image-wrap">
                <img
                  src="{{ asset('assets/images/premium-payment-qr.png') }}"
                  alt="Yes Bank UPI payment QR code for ANNUVEDANT ELECTRONICS OPC PRIVATE LIMITED"
                  class="premium-qr-image"
                >
              </div>
              <div class="premium-qr-details">
                <p class="premium-qr-payee">ANNUVEDANT ELECTRONICS OPC PRIVATE LIMITED</p>
                <p class="premium-qr-upi">
                  <span>UPI ID</span>
                  <strong>yespay.bizsbiz240983@yesbankltd</strong>
                </p>
                @foreach ($plans as $plan)
                  <p class="premium-qr-hint" {!! $planAttrs($plan) !!}>Pay exactly <span @class(['js-ex-post-amount' => $plan === 'post', 'js-ex-ms-total' => $plan !== 'post'])>{{ $planAmounts[$plan]['total'] }}</span> using PhonePe, Google Pay, Paytm, or any UPI app</p>
                @endforeach
              </div>
            </div>
          </aside>

          <div class="premium-modal-form-panel">
            <div class="premium-payment-steps">
              <div class="premium-payment-step">
                <span class="premium-payment-step-no">1</span>
                <span>Scan QR &amp; pay</span>
              </div>
              <div class="premium-payment-step">
                <span class="premium-payment-step-no">2</span>
                <span>Upload screenshot</span>
              </div>
              <div class="premium-payment-step">
                <span class="premium-payment-step-no">3</span>
                <span>Admin verifies</span>
              </div>
            </div>

            {{-- Pay for this listing, or take the membership --}}
            @if (count($plans) > 1)
              <div class="btn-group w-100 mb-3" role="group" aria-label="How do you want to sell?">
                @foreach ($plans as $plan)
                  <input type="radio" class="btn-check js-ex-fee-plan" name="ex_fee_plan" id="exFeePlan{{ ucfirst($plan) }}" value="{{ $plan }}" autocomplete="off" @checked($plan === $firstPlan)>
                  <label class="btn btn-outline-success btn-sm" for="exFeePlan{{ ucfirst($plan) }}">
                    @if ($plan === 'post')
                      <i class="fa-solid fa-tag me-1"></i> This listing<br><strong class="js-ex-post-amount">{{ $postFee['formatted'] }}</strong>
                    @else
                      <i class="fa-solid fa-crown me-1"></i> Seller membership<br><strong>{{ $msFrom }}</strong>
                    @endif
                  </label>
                @endforeach
              </div>
            @endif

            @foreach ($plans as $plan)
              <div {!! $planAttrs($plan) !!}>
                @if ($membershipOnly)
                  <ul class="small text-muted ps-3 mb-3">
                    <li>{{ $forBookSeller ? 'Post items For Sale on Edu Exchange, in addition to your shop\'s Books & Uniforms.' : 'Post items For Sale on Edu Exchange with no posting charge and no high price charge.' }}</li>
                    <li>No 30-day limit: your listings stay up while your plan lasts (a plan with no end date: until you mark them Sold).</li>
                    <li>You will get a notification once the admin verifies your payment.</li>
                  </ul>
                @elseif ($plan === 'post')
                  <p class="small text-muted">Your {{ $context === 'listing' ? 'item' : 'listing' }} is sent with this payment. The admin confirms the payment and approves the {{ $context === 'listing' ? 'item' : 'listing' }} together, and you get a notification. Selling often? Take a seller membership plan instead: no charges per listing.</p>
                @elseif ($context === 'repost')
                  <p class="small text-muted">Once the admin verifies your membership payment, you will get a notification: then repost your listings with no charges.</p>
                @elseif ($context === 'listing')
                  <p class="small text-muted">Once the admin verifies your membership payment, you will get a notification: then add your For Sale items with no fee per item.</p>
                @else
                  <p class="small text-muted">Your listing details are saved as a draft on this device. Once the admin verifies your payment, you will get a notification: open this page again and submit your listing.</p>
                @endif
              </div>
            @endforeach

            @if ($membershipPending)
              <div class="alert alert-warning mb-0 js-ex-membership-pending" {!! $planAttrs('membership') !!}>
                <i class="fa-solid fa-clock me-1"></i>
                Your payment proof is under review.
                @if (! empty($fee['submitted_at']))
                  Submitted {{ $fee['submitted_at']->diffForHumans() }}.
                @endif
                {{ $membershipOnly ? 'Your membership starts once an admin confirms it.' : 'You can post items For Sale without a fee once an admin confirms it.'.(in_array('post', $plans, true) ? ' Meanwhile you can pay for this listing.' : ' Meanwhile you can still Donate, Exchange or post a Wanted request.') }}
              </div>
            @endif

            @if (! $membershipPending || in_array('post', $plans, true))
              @if (! empty($fee['last_rejected_note']))
                <div class="alert alert-danger" {!! $planAttrs('membership') !!}>
                  Previous submission was declined: {{ $fee['last_rejected_note'] }}
                </div>
              @endif

              <form id="exSellingFeeForm" action="{{ route('edu-exchange.selling-fee.submit') }}" enctype="multipart/form-data" novalidate @if ($membershipPending && $firstPlan === 'membership') hidden @endif>
                <div class="mb-3">
                  <label for="exSellingFeeScreenshot" class="form-label fw-semibold">Payment screenshot <span class="text-danger">*</span></label>
                  <label class="premium-file-drop" for="exSellingFeeScreenshot">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <span class="premium-file-drop-title">Click to upload payment screenshot</span>
                    <span class="premium-file-drop-hint">JPG, PNG, WEBP — max 5 MB</span>
                    <span class="premium-file-drop-name d-none" id="exSellingFeeFileName"></span>
                  </label>
                  <input type="file" class="visually-hidden" id="exSellingFeeScreenshot" name="screenshot" accept="image/*" required>
                </div>

                <div id="exSellingFeePreview" class="premium-payment-upload-preview d-none mb-3">
                  <img src="" alt="Payment screenshot preview" id="exSellingFeePreviewImage">
                </div>

                <div class="mb-3">
                  <label for="exSellingFeeReference" class="form-label fw-semibold">Transaction reference <span class="text-muted fw-normal">(optional)</span></label>
                  <input type="text" class="form-control" id="exSellingFeeReference" name="transaction_reference" maxlength="120" placeholder="UPI ref / transaction ID">
                </div>

                <div class="mb-3">
                  <label for="exSellingFeeNote" class="form-label fw-semibold">Note <span class="text-muted fw-normal">(optional)</span></label>
                  <textarea class="form-control" id="exSellingFeeNote" name="user_note" rows="2" maxlength="1000" placeholder="Any extra payment details for admin"></textarea>
                </div>

                {{-- The membership's plans (sent as plan_id) --}}
                @if (in_array('membership', $plans, true) && $msPlans !== [])
                  <fieldset class="mb-3 ex-ms-plans" {!! $planAttrs('membership') !!}>
                    <legend class="form-label fw-semibold fs-6 mb-2">Choose your plan <span class="text-danger">*</span></legend>
                    @foreach ($msPlans as $index => $msOption)
                      <label class="d-flex align-items-start gap-2 border rounded p-2 mb-2 ex-ms-plan" for="exMsPlan{{ $msOption['id'] }}" style="cursor:pointer">
                        <input type="radio" class="form-check-input mt-1 js-ex-ms-plan" name="plan_id" id="exMsPlan{{ $msOption['id'] }}" value="{{ $msOption['id'] }}" @checked($index === 0)
                          data-name="{{ $msOption['name'] }}" data-total="{{ $msOption['formatted'] }}" data-base="{{ $msOption['base'] }}" data-gst="{{ $msOption['gst'] }}">
                        <span class="flex-grow-1">
                          <span class="d-flex justify-content-between gap-2"><strong>{{ $msOption['name'] }}</strong><strong>{{ $msOption['formatted'] }}</strong></span>
                          <span class="d-block small text-muted">{{ $msOption['validity'] }} · {{ $msOption['listings'] }}</span>
                          @if (! empty($msOption['description']))<span class="d-block small text-muted">{{ $msOption['description'] }}</span>@endif
                        </span>
                      </label>
                    @endforeach
                  </fieldset>
                @endif

                <div id="exSellingFeeAlert" class="alert d-none" role="alert"></div>

                <button type="submit" class="btn btn-primary w-100 premium-payment-submit-btn" id="exSellingFeeSubmitBtn">
                  <i class="fa-solid fa-paper-plane me-1"></i>
                  @foreach ($plans as $plan)
                    <span {!! $planAttrs($plan) !!}>{{ $plan === 'post' ? ($context === 'repost' ? 'Pay & Repost' : 'Pay & Submit '.($context === 'listing' ? 'Item' : 'Listing')) : 'Submit Payment Proof' }}</span>
                  @endforeach
                </button>
              </form>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
