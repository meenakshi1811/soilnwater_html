{{-- A book / uniform / other listing in the dashboard list: photo, name, price, approval and stock
     status, enquiries, and Edit / Out of stock (Available) / Hide (Show) / Delete --}}
@php
  $approvalTone = match ($material->approval_status) {
      \App\Models\InstituteMaterial::APPROVAL_APPROVED => 'text-success',
      \App\Models\InstituteMaterial::APPROVAL_DECLINED => 'text-danger',
      default => 'text-warning',
  };
@endphp
<div class="sch-manage-item inst-material-item mb-3"
     data-material-id="{{ $material->id }}"
     data-update-url="{{ $portalRoute('materials.update', $material) }}"
     data-material='@json($material->toFormPayload())'>
    <div class="inst-material-item__body">
        <div class="inst-material-item__thumb">
            @if($material->coverUrl())
                <img src="{{ $material->coverUrl() }}" alt="" loading="lazy">
            @else
                <i class="fa-solid {{ $material->categoryIcon() }}" aria-hidden="true"></i>
            @endif
        </div>
        <div class="flex-grow-1 min-w-0">
            <strong>{{ $material->title }}</strong>
            <div class="sch-manage-item__meta">
                <span><i class="fa-solid {{ $material->categoryIcon() }} me-1" aria-hidden="true"></i>{{ $material->categoryLabel() }}</span>
                @if($material->class_label)<span>{{ $material->class_label }}</span>@endif
                @if($material->school_name)<span><i class="fa-solid fa-school me-1" aria-hidden="true"></i>{{ $material->school_name }}</span>@endif
                @if($material->isSet() && $material->setSummary())<span>{{ $material->setSummary() }}</span>@endif
                <span class="{{ $material->isDonation() ? 'text-danger' : '' }}">
                    {{ $material->priceLabel() ?? '—' }}
                    @if($material->mrpLabel())<s class="text-muted ms-1">{{ $material->mrpLabel() }}</s>@endif
                </span>
                @if($material->quantity !== null)<span>{{ number_format($material->quantity) }} in stock</span>@endif
            </div>
            <div class="sch-manage-item__meta">
                <span class="{{ $approvalTone }}"><i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>{{ $material->approvalLabel() }}</span>
                <span class="{{ $material->status === 'available' ? 'text-success' : 'text-secondary' }}">{{ $material->statusLabel() }}</span>
                @if(($material->enquiries_count ?? 0) > 0)
                    <a href="{{ $portalRoute('enquiries.index') }}" class="text-decoration-none">
                        <i class="fa-solid fa-envelope me-1" aria-hidden="true"></i>{{ $material->enquiries_count }} {{ \Illuminate\Support\Str::plural('enquiry', $material->enquiries_count) }}
                    </a>
                @endif
            </div>
            @if($material->approval_status === \App\Models\InstituteMaterial::APPROVAL_DECLINED && $material->review_note)
                <p class="mb-0 mt-1 small text-danger">Admin note: {{ $material->review_note }}</p>
            @endif
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-2">
        <button type="button" class="btn btn-outline-primary btn-sm js-material-edit">
            <i class="fa-solid fa-pen me-1" aria-hidden="true"></i> Edit
        </button>
        @if($material->status === 'available')
            <button type="button" class="btn btn-outline-secondary btn-sm js-material-status" data-status="out_of_stock">Out of stock</button>
        @else
            <button type="button" class="btn btn-outline-success btn-sm js-material-status" data-status="available">Available</button>
        @endif
        @if($material->status !== 'hidden')
            <button type="button" class="btn btn-outline-secondary btn-sm js-material-status" data-status="hidden">Hide</button>
        @endif
        @if($material->isPubliclyVisible())
            <a href="{{ $material->publicUrl() }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-up-right-from-square me-1" aria-hidden="true"></i> View
            </a>
        @endif
        <button type="button" class="btn btn-outline-danger btn-sm js-material-delete" data-url="{{ $portalRoute('materials.destroy', $material) }}" aria-label="Delete listing">
            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
        </button>
    </div>
</div>
