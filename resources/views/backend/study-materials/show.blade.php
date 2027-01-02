@extends('backend.layouts.app')
@section('title', 'View Study Material')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
@endpush

@section('content')
@php
  $status = $material->status ?? 'pending';
  $contents = collect($material->contents ?? []);
  $tags = collect($material->tags ?? []);
@endphp
<div class="admin-panel ems-page">
  <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-2">
    <div>
      <p class="ems-kicker mb-1">Admin Portal</p>
      <h2 class="admin-title mb-1">{{ $material->title }}</h2>
      <span class="badge bg-{{ $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($status) }}</span>
      <span class="badge bg-light text-dark border">{{ $material->materialTypeLabel() }}</span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      @if(($canApprove ?? true) && $status !== 'approved')
        <button type="button" class="btn btn-success js-approve" data-id="{{ $material->id }}">Approve</button>
      @endif
      @if(($canApprove ?? true) && $status !== 'rejected')
        <button type="button" class="btn btn-outline-warning js-reject" data-id="{{ $material->id }}">Reject</button>
      @endif
      @if($canDelete ?? true)
        <button type="button" class="btn btn-outline-danger js-delete" data-id="{{ $material->id }}">Delete</button>
      @endif
      <a href="{{ route('admin.study-materials.index') }}" class="btn btn-light">Back to list</a>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="chart-card mb-4">
        <h5 class="mb-3">Description</h5>
        @if(filled($material->description))
          <div class="sm-richtext">{!! \App\Support\RichText::clean($material->description) !!}</div>
        @else
          <p class="text-secondary mb-0">No description provided.</p>
        @endif

        @if($tags->isNotEmpty())
          <div class="mt-3 d-flex flex-wrap gap-2">
            @foreach($tags as $tag)
              <span class="badge text-bg-light border">#{{ $tag }}</span>
            @endforeach
          </div>
        @endif
      </div>

      <div class="chart-card mb-4">
        <h5 class="mb-3">Details</h5>
        <dl class="row mb-0">
          <dt class="col-sm-4">Category</dt><dd class="col-sm-8">{{ $material->category ?: '—' }}</dd>
          <dt class="col-sm-4">Subject</dt><dd class="col-sm-8">{{ $material->subject ?: '—' }}</dd>
          <dt class="col-sm-4">Class / Course</dt><dd class="col-sm-8">{{ $material->class_course ?: '—' }}</dd>
          <dt class="col-sm-4">Board / University</dt><dd class="col-sm-8">{{ $material->board_university ?: '—' }}</dd>
          <dt class="col-sm-4">Topic / Chapter</dt><dd class="col-sm-8">{{ $material->topic_chapter ?: '—' }}</dd>
          <dt class="col-sm-4">Exam / Test</dt><dd class="col-sm-8">{{ $material->exam_test ?: '—' }}</dd>
          @if($material->material_type === 'sample_papers')
            <dt class="col-sm-4">Marks obtained</dt><dd class="col-sm-8">{{ data_get($material->meta, 'marks_obtained') ?: '—' }}</dd>
          @endif
          <dt class="col-sm-4">Language</dt><dd class="col-sm-8">{{ $material->language ?: '—' }}</dd>
          <dt class="col-sm-4">Difficulty</dt><dd class="col-sm-8">{{ $material->difficulty ?: '—' }}</dd>
          <dt class="col-sm-4">Academic year</dt><dd class="col-sm-8">{{ $material->academic_year ?: '—' }}</dd>
          <dt class="col-sm-4">Pages</dt><dd class="col-sm-8">{{ $material->pages ?: '—' }}</dd>
          <dt class="col-sm-4">Price</dt><dd class="col-sm-8">{{ $material->isPaidMaterial() ? $material->formattedPrice() : 'Free' }}</dd>
          @if($material->isPaidMaterial())
            <dt class="col-sm-4">Free preview</dt>
            <dd class="col-sm-8">
              {{ $material->previewLabel() ?: 'None: visitors see nothing of it before they buy it' }}
              @if($material->previewFileUrl())
                · <a href="{{ $material->previewFileUrl() }}" target="_blank" rel="noopener">Open preview</a>
              @endif
            </dd>
          @endif
          <dt class="col-sm-4">Last viewed</dt>
          <dd class="col-sm-8">{{ \App\Models\StudyMaterial::dashboardTime($material->last_viewed_at, 'Not viewed yet') }}</dd>
          <dt class="col-sm-4">Updated</dt>
          <dd class="col-sm-8">{{ \App\Models\StudyMaterial::dashboardTime($material->updated_at) }}</dd>
        </dl>
      </div>

      @if($material->hasSolvedWorksheet())
        <div class="chart-card mb-4">
          <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-3">
            <h5 class="mb-0">Solved Worksheet</h5>
            @if($material->solvedWorksheetFileUrl())
              <a href="{{ route('admin.study-materials.solved-worksheet-download', $material) }}" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-download me-1"></i> Download solved worksheet
              </a>
            @endif
          </div>

          @if($material->isCustomSolvedWorksheet())
            <div class="ck-content border rounded-3 p-3 bg-white">
              {!! $material->customSolvedWorksheetHtml() !!}
            </div>
          @elseif($material->canPreviewSolvedWorksheetInline() && $material->solvedWorksheetFileUrl())
            @if(str_contains((string) $material->solvedWorksheetFileType(), 'pdf'))
              <iframe src="{{ $material->solvedWorksheetFileUrl() }}#page=1" title="Solved worksheet" class="w-100 rounded border" style="min-height:480px;"></iframe>
            @else
              <img src="{{ $material->solvedWorksheetFileUrl() }}" alt="Solved worksheet" class="img-fluid rounded border">
            @endif
            <p class="small text-muted mt-2 mb-0">{{ $material->solvedWorksheetFileName() }} · {{ strtoupper((string) $material->solvedWorksheetFileType()) }} · {{ $material->solvedWorksheetFileSizeLabel() }}</p>
          @else
            <p class="mb-1 fw-semibold">{{ $material->solvedWorksheetFileName() ?: 'Solved worksheet file' }}</p>
            <p class="small text-muted mb-0">{{ strtoupper((string) $material->solvedWorksheetFileType()) }} · {{ $material->solvedWorksheetFileSizeLabel() }}</p>
          @endif
        </div>
      @endif

      @if($material->hasBoardSolution())
        <div class="chart-card mb-4">
          <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-3">
            <h5 class="mb-0">Board Paper Solution</h5>
            @if($material->solutionFileUrl())
              <a href="{{ route('admin.study-materials.solution-download', $material) }}" class="btn btn-sm btn-outline-primary">
                <i class="fa-solid fa-download me-1"></i> Download solution file
              </a>
            @endif
          </div>

          @if($material->isCustomBoardSolution())
            <div class="ck-content border rounded-3 p-3 bg-white">
              {!! $material->customSolutionHtml() !!}
            </div>
          @elseif($material->canPreviewSolutionInline() && $material->solutionFileUrl())
            @if(str_contains((string) $material->solutionFileType(), 'pdf'))
              <iframe src="{{ $material->solutionFileUrl() }}#page=1" title="Board paper solution" class="w-100 rounded border" style="min-height:480px;"></iframe>
            @else
              <img src="{{ $material->solutionFileUrl() }}" alt="Board paper solution" class="img-fluid rounded border">
            @endif
            <p class="small text-muted mt-2 mb-0">{{ $material->solutionFileName() }} · {{ strtoupper((string) $material->solutionFileType()) }} · {{ $material->solutionFileSizeLabel() }}</p>
          @else
            <p class="mb-1 fw-semibold">{{ $material->solutionFileName() ?: 'Solution file' }}</p>
            <p class="small text-muted mb-0">{{ strtoupper((string) $material->solutionFileType()) }} · {{ $material->solutionFileSizeLabel() }}</p>
          @endif
        </div>
      @endif

      <div class="chart-card">
        <h5 class="mb-3">Table of contents</h5>
        @forelse($contents as $index => $item)
          <div class="py-2 border-bottom">{{ $index + 1 }}. {{ $item }}</div>
        @empty
          <p class="text-secondary mb-0">No contents outline provided.</p>
        @endforelse
      </div>
    </div>

    <div class="col-lg-4">
      <div class="chart-card mb-4 text-center">
        @if($material->thumbnailUrl())
          <img src="{{ $material->thumbnailUrl() }}" alt="{{ $material->title }}" class="img-fluid rounded mb-3" style="max-height:200px">
        @endif
        <h5 class="mb-2">File</h5>
        <p class="mb-1 fw-semibold">{{ $material->file_name ?: 'Study file' }}</p>
        <p class="small text-muted mb-3">{{ strtoupper((string) $material->file_type) }} · {{ $material->fileSizeLabel() }}</p>
        @if($material->file_path)
          <a href="{{ route('admin.study-materials.download', $material) }}" class="btn btn-primary w-100">
            <i class="fa-solid fa-download me-1"></i> Download file
          </a>
        @elseif($material->hasCustomWrittenContent())
          <p class="text-success mb-2 small"><i class="fa-solid fa-pen-to-square me-1"></i> {{ $material->customWrittenContentLabel() }}</p>
          <div class="ck-content border rounded-3 p-3 bg-white text-start">
            {!! $material->customNoteHtml() !!}
          </div>
        @else
          <p class="text-secondary mb-0">No file uploaded.</p>
        @endif
      </div>

      <div class="chart-card mb-4">
        <h5 class="mb-3">Educator</h5>
        <p class="mb-1"><strong>{{ $material->educator?->display_name ?: $material->user?->name ?: '—' }}</strong></p>
        <p class="mb-1 small">{{ $material->educator?->email ?: $material->user?->email ?: '—' }}</p>
        <p class="mb-0 small">{{ $material->educator?->phone ?: $material->user?->phone_number ?: '—' }}</p>
        @if($material->educator)
          <a href="{{ route('admin.educators.show', $material->educator) }}" class="btn btn-sm btn-outline-secondary mt-3">View educator</a>
        @endif
      </div>

      <div class="chart-card">
        <h5 class="mb-3">Approval info</h5>
        <p class="mb-1 small">Approved at: {{ $material->approved_at?->format('d M Y H:i') ?: '—' }}</p>
        <p class="mb-0 small">Approved by: {{ $material->approver?->name ?: '—' }}</p>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
  function notify(type, message) {
    if (window.toastr) window.toastr[type](message);
  }

  function postAction(id, action) {
    var url = action === 'approve'
      ? @json(url('/admin/study-materials')) + '/' + id + '/approve'
      : @json(url('/admin/study-materials')) + '/' + id + '/reject';

    fetch(url, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    }).then(function (r) {
      if (!r.ok) throw new Error();
      return r.json().catch(function () { return {}; });
    }).then(function (data) {
      notify('success', data.message || 'Updated.');
      setTimeout(function () { window.location.reload(); }, 700);
    }).catch(function () {
      notify('error', 'Unable to update study material.');
    });
  }

  document.querySelectorAll('.js-approve').forEach(function (btn) {
    btn.addEventListener('click', function () { postAction(this.dataset.id, 'approve'); });
  });
  document.querySelectorAll('.js-reject').forEach(function (btn) {
    btn.addEventListener('click', function () { postAction(this.dataset.id, 'reject'); });
  });
  document.querySelectorAll('.js-delete').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = this.dataset.id;
      Swal.fire({
        title: 'Delete this material?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Yes, delete',
        cancelButtonText: 'Cancel'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        fetch(@json(url('/admin/study-materials')) + '/' + id, {
          method: 'DELETE',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        }).then(function (r) {
          if (!r.ok) throw new Error();
          return r.json().catch(function () { return {}; });
        }).then(function (data) {
          notify('success', data.message || 'Study material deleted.');
          setTimeout(function () {
            window.location.href = @json(route('admin.study-materials.index'));
          }, 700);
        }).catch(function () {
          notify('error', 'Unable to delete study material.');
        });
      });
    });
  });
})();
</script>
@endpush
