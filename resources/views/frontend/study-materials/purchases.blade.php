@extends('frontend.layouts.app')
@section('meta_title', 'My Purchased Study Material | SoilnWater')

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/study-materials.css') }}">
@endpush

@section('content')
<div class="sm-page">
  <div class="container py-4">
    <nav class="sm-breadcrumb" aria-label="Breadcrumb">
      @include('frontend.partials.back-button', ['fallback' => route('study-materials.notes')])
      <a href="{{ route('study-materials.library') }}">Study Materials Library</a>
      <span aria-hidden="true">›</span>
      <span aria-current="page">My purchases</span>
    </nav>
    <h1 class="h3 mb-3">My purchases</h1>

    @if($pending->isNotEmpty())
      <div class="alert alert-warning">
        <strong>Waiting for the admin to verify your payment:</strong>
        <ul class="mb-0">
          @foreach($pending as $payment)
            <li>{{ $payment->listingDisplayName() }} · ₹{{ number_format((float) $payment->amount, 2) }} · sent {{ $payment->submitted_at?->format('d M Y') }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    @if($purchases->isEmpty())
      <p class="sm-empty">You haven't bought any study material yet. <a href="{{ route('study-materials.notes') }}">Browse the library</a></p>
    @else
      <div class="table-responsive bg-white rounded border">
        <table class="table align-middle mb-0">
          <thead><tr><th>Study material</th><th>Teacher</th><th>Paid</th><th>Bought on</th><th></th></tr></thead>
          <tbody>
            @foreach($purchases as $purchase)
              @php($item = $purchase->studyMaterial)
              <tr>
                <td class="fw-semibold">{{ $item?->title }}</td>
                <td>{{ $item?->educator?->display_name ?: '—' }}</td>
                <td>{{ $purchase->paymentSubmission ? '₹'.number_format((float) $purchase->paymentSubmission->amount, 2) : '—' }}</td>
                <td>{{ $purchase->granted_at?->format('d M Y') }}</td>
                <td class="text-end">
                  @if($item && in_array($item->status, ['approved', 'pending'], true))
                    <a href="{{ $item->publicUrl() }}" class="sm-btn sm-btn-primary">Open</a>
                  @else
                    <span class="text-muted small">Not available now</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="mt-3">{{ $purchases->links('pagination::bootstrap-5') }}</div>
    @endif
  </div>
</div>
@endsection
