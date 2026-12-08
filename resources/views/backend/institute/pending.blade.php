@extends('backend.layouts.app')

@section('title', 'Approval Pending')

@section('content')
@php
    $isRejected = $institute?->status === 'rejected';
@endphp
<div class="admin-panel ems-page">
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="chart-card text-center py-5">
        <i class="fa-solid {{ $isRejected ? 'fa-circle-xmark text-danger' : 'fa-hourglass-half text-warning' }} fa-3x mb-3"></i>
        <h2 class="admin-title">{{ $isRejected ? $portalLabel.' application rejected' : 'Account pending approval' }}</h2>
        <p class="text-secondary col-lg-8 mx-auto">
            @if ($isRejected)
                Your {{ strtolower($portalLabel) }} application was rejected by the admin team. Please contact support for the next steps.
            @else
                Thank you for registering your {{ strtolower($portalLabel) }} on SoilNWater. Our team is reviewing your application.
                You will be able to access the {{ strtolower($portalLabel) }} portal once an administrator approves your account.
            @endif
        </p>
        @if($institute)
            <p class="small text-muted">{{ $institute->isBookSellerProfile() ? 'Shop / seller' : 'Institution' }}: <strong>{{ $institute->displayName() }}</strong></p>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">Logout</button>
        </form>
    </div>
</div>
@endsection
