@extends('frontend.layouts.app')

@section('meta_title', ('Compare '.strtolower(\App\Support\SchoolInstituteHelper::pluralForListing($listingContext))).' | SoilnWater')

@section('content')
<div class="container py-5">
    <div class="snw-back-line">@include('frontend.partials.back-button', ['fallback' => route($listingContext.'.index')])</div>
    <h1 class="h3 fw-bold mb-2">{{ 'Compare '.strtolower(\App\Support\SchoolInstituteHelper::pluralForListing($listingContext)) }}</h1>
    <p class="text-secondary mb-4">Side-by-side view of profiles you added from the compare button (up to 3).</p>

    @if($items->isEmpty())
        <div class="alert alert-light border">Your compare list is empty. Open a profile and click <strong>Compare</strong>.</div>
        <a href="{{ route($listingContext.'.index') }}" class="btn btn-primary">Browse listings</a>
    @else
        <div class="table-responsive">
            <table class="table table-bordered align-middle bg-white">
                <tbody>
                <tr>
                    <th scope="row">Name</th>
                    @foreach($items as $item)
                        <td>
                            @if($item->institute->logoUrl())
                                <img src="{{ $item->institute->logoUrl() }}" alt="" class="d-block mb-2 rounded border bg-white" width="48" height="48" style="object-fit:contain">
                            @endif
                            <a href="{{ $item->institute->publicUrl() }}" class="fw-semibold">{{ $item->institute->displayName() }}</a>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <th scope="row">Location</th>
                    @foreach($items as $item)
                        <td>{{ $item->institute->locationLabel() ?: '—' }}</td>
                    @endforeach
                </tr>
                <tr>
                    <th scope="row">{{ $items->first()?->institute?->usesUniversityAffiliation() ? 'University / type' : 'Board / type' }}</th>
                    @foreach($items as $item)
                        <td>{{ $item->institute->affiliationValue() ?: $item->institute->institutionTypeLabel() }}</td>
                    @endforeach
                </tr>
                <tr>
                    <th scope="row">Established</th>
                    @foreach($items as $item)
                        <td>{{ $item->institute->establishedYear() ?: '—' }}</td>
                    @endforeach
                </tr>
                <tr>
                    <th scope="row">Contact</th>
                    @foreach($items as $item)
                        <td>
                            @if($item->institute->phoneNumbersList() !== [])<div>@include('frontend.partials.profile-phone-links', ['phones' => $item->institute->phoneNumbersList()])</div>@endif
                            @if($item->institute->email)<div>{{ $item->institute->email }}</div>@endif
                        </td>
                    @endforeach
                </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
