{{-- Teachers only: sell this material, and how much of it visitors see before buying --}}
@php
  use App\Support\StudyMaterialPreview;

  $isPaid = (bool) old('is_paid', $material->isPaidMaterial());
  $sampleUrl = $material->preview_is_sample ? $material->previewFileUrl() : null;
@endphp
<section class="sm-upload-section js-paid-section" data-file-type="{{ strtolower((string) $material->file_type) }}" data-commission="{{ $commissionPercent }}">
  <div class="sm-upload-section__head">
    <span class="sm-upload-section__num">6</span>
    <h2 class="sm-upload-section__title">Free or Paid</h2>
  </div>

  <input type="hidden" name="is_paid" value="0">
  <div class="form-check form-switch mb-2">
    <input class="form-check-input" type="checkbox" role="switch" id="materialIsPaid" name="is_paid" value="1" @checked($isPaid)>
    <label class="form-check-label fw-semibold" for="materialIsPaid">This is a paid study material</label>
  </div>
  <small class="text-muted d-block">Off: everyone can read it for free. On: visitors see a preview, and read all of it after they buy it.</small>

  <div class="js-paid-fields mt-3 {{ $isPaid ? '' : 'd-none' }}">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="materialPrice">Price (₹) <span class="text-danger">*</span></label>
        <input type="number" name="price" id="materialPrice" class="form-control" min="1" max="999999" step="0.01" value="{{ old('price', $material->price) }}" placeholder="e.g. 99">
        <small class="text-muted d-block js-paid-share">SoilnWater keeps {{ \App\Services\TeacherPayoutService::percent($commissionPercent) }} of each sale. The rest is yours.</small>
      </div>

      <div class="col-md-6 js-preview-pages">
        <label class="form-label" for="previewPages">Pages to show in the free preview</label>
        <input type="number" name="preview_pages" id="previewPages" class="form-control" min="1" max="{{ StudyMaterialPreview::MAX_PAGES }}" value="{{ old('preview_pages', $material->preview_pages ?: StudyMaterialPreview::DEFAULT_PAGES) }}">
        <small class="text-muted d-block">Counted from the first page. At least one page always stays locked, so a one-page PDF needs a sample file.</small>
      </div>

      <div class="col-md-6 js-preview-percent d-none">
        <label class="form-label" for="previewPercent">How much to show in the free preview</label>
        <select name="preview_percent" id="previewPercent" class="form-select">
          @foreach(StudyMaterialPreview::PERCENTS as $percent)
            <option value="{{ $percent }}" @selected((int) old('preview_percent', $material->preview_percent ?: StudyMaterialPreview::DEFAULT_PERCENT) === $percent)>The first {{ $percent }}%</option>
          @endforeach
        </select>
      </div>

      <div class="col-12 js-preview-sample">
        <label class="form-label" for="previewFile">Sample file <span class="text-muted fw-normal">(optional)</span></label>
        <input type="file" name="preview_file" id="previewFile" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp">
        <small class="text-muted d-block js-preview-sample-hint">Shown as the preview instead of the first pages. PDF or picture, up to 10 MB.</small>
        @if($sampleUrl)
          <div class="d-flex flex-wrap align-items-center gap-3 mt-2 small">
            <a href="{{ $sampleUrl }}" target="_blank" rel="noopener"><i class="fa-solid fa-paperclip me-1" aria-hidden="true"></i>Current sample</a>
            <label class="sm-upload-option mb-0">
              <input class="form-check-input" type="checkbox" name="remove_preview_file" value="1">
              <span>Remove it</span>
            </label>
          </div>
        @endif
      </div>
    </div>

    <p class="small text-muted mt-3 mb-0">
      <i class="fa-solid fa-building-columns me-1" aria-hidden="true"></i>
      @if($bankAccount)
        Your payouts go to {{ $bankAccount->label() }}.
        <a href="{{ \App\Services\TeacherPayoutService::bankDetailsUrl() }}" target="_blank">Change bank details</a>
      @else
        Note: make sure to add your bank details, so we can pay you for your sales.
        <a href="{{ \App\Services\TeacherPayoutService::bankDetailsUrl() }}" target="_blank" class="fw-semibold">Add bank details</a>
      @endif
    </p>
  </div>
</section>
