{{-- Edu Exchange selling fee: shown (edu-exchange.js) when a member who has not paid it submits a
     For Sale listing. The same popup, QR and steps as Get Premium (frontend/premium/show); the proof
     goes to EduSellerFeeController for an admin to verify under Premium Payments.
     Params: fee (EduSellerFee::state()) --}}
@php
  $feeTotal = (float) $fee['amount'];
  $feeBase = round($feeTotal / 1.18, 2);
  $feeGst = round($feeTotal - $feeBase, 2);
@endphp
<div class="modal fade premium-qr-modal" id="exSellingFeeModal" tabindex="-1" aria-labelledby="exSellingFeeModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable premium-qr-modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="exSellingFeeModalLabel">
            <i class="fa-solid fa-tag me-2 text-warning"></i>
            Sell on Edu Exchange
          </h5>
          <p class="premium-modal-subtitle mb-0">To post items For Sale, pay the one-time selling fee of {{ $fee['formatted'] }}, then upload proof for admin verification</p>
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
              <div class="premium-amount-banner">
                <span class="premium-amount-banner-label">Payment summary</span>
                <span class="premium-amount-banner-note">Edu Exchange selling fee (one-time)</span>
                <div class="premium-amount-breakdown">
                  <div class="premium-amount-row">
                    <span>Base amount</span>
                    <span>{{ \App\Models\PremiumPrice::formatAmount($feeBase) }}</span>
                  </div>
                  <div class="premium-amount-row">
                    <span>GST (18%)</span>
                    <span>{{ \App\Models\PremiumPrice::formatAmount($feeGst) }}</span>
                  </div>
                  <div class="premium-amount-row premium-amount-row-total">
                    <span>Total to pay</span>
                    <strong class="premium-amount-banner-value">{{ $fee['formatted'] }}</strong>
                  </div>
                </div>
              </div>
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
                <p class="premium-qr-hint">Pay exactly {{ $fee['formatted'] }} using PhonePe, Google Pay, Paytm, or any UPI app</p>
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

            <p class="small text-muted">Your listing details are saved as a draft on this device. Once the admin verifies your payment, you will get a notification: open this page again and submit your listing.</p>

            @if (($fee['mode'] ?? '') === 'pending')
              <div class="alert alert-warning mb-0">
                <i class="fa-solid fa-clock me-1"></i>
                Your payment proof is under review.
                @if (! empty($fee['submitted_at']))
                  Submitted {{ $fee['submitted_at']->diffForHumans() }}.
                @endif
                You can post items For Sale once an admin confirms it. Meanwhile you can still Donate, Exchange or post a Wanted request.
              </div>
            @else
              @if (! empty($fee['last_rejected_note']))
                <div class="alert alert-danger">
                  Previous submission was declined: {{ $fee['last_rejected_note'] }}
                </div>
              @endif

              <form id="exSellingFeeForm" action="{{ route('edu-exchange.selling-fee.submit') }}" enctype="multipart/form-data" novalidate>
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

                <div id="exSellingFeeAlert" class="alert d-none" role="alert"></div>

                <button type="submit" class="btn btn-primary w-100 premium-payment-submit-btn" id="exSellingFeeSubmitBtn">
                  <i class="fa-solid fa-paper-plane me-1"></i> Submit Payment Proof
                </button>
              </form>
            @endif
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
