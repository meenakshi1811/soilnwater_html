@php
    // Page 2 onwards of a listing has its own address and title; a page after the last one is not indexed
    $listingPage = \App\Support\ListingPage::meta(get_defined_vars(), html_entity_decode($__env->yieldContent('meta_canonical', url()->current()), ENT_QUOTES), request());
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <script src="{{ asset('assets/js/csrf-refresh.js') }}?v={{ filemtime(public_path('assets/js/csrf-refresh.js')) }}"></script>
  <title>@yield('meta_title', 'SoilnWater – Local & National Marketplace'){{ $listingPage['suffix'] }}</title>
  <meta name="description" content="@yield('meta_description', 'Discover local and national deals on SoilnWater.')">
  @hasSection('meta_keywords')
    <meta name="keywords" content="@yield('meta_keywords')">
  @endif
  @hasSection('meta_robots')
    <meta name="robots" content="@yield('meta_robots')">
  @elseif($listingPage['missing'])
    <meta name="robots" content="noindex, follow">
  @endif
  <link rel="canonical" href="{{ $listingPage['canonical'] }}">
  <meta property="og:type" content="@yield('meta_type', 'website')">
  <meta property="og:title" content="@yield('meta_title', 'SoilnWater – Local & National Marketplace'){{ $listingPage['suffix'] }}">
  <meta property="og:description" content="@yield('meta_description', 'Discover local and national deals on SoilnWater.')">
  <meta property="og:url" content="{!! $listingPage['suffix'] !== '' ? e($listingPage['canonical']) : $__env->yieldContent('meta_url', url()->current()) !!}">
  <meta property="og:image" content="@yield('meta_image', asset('assets/images/logo_soilnwater.webp'))">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="@yield('meta_title', 'SoilnWater – Local & National Marketplace')">
  <meta name="twitter:description" content="@yield('meta_description', 'Discover local and national deals on SoilnWater.')">
  <meta name="twitter:image" content="@yield('meta_image', asset('assets/images/logo_soilnwater.webp'))">
  @stack('head')
  <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.png') }}">
  <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&amp;family=Inter:wght@400;500;600;700;800&amp;family=Manrope:wght@600;700;800&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/styles.css') }}" id="mainStylesheet">
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/header-hero-redesign.css') }}">
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/password-toggle.css') }}">
  <script src="{{ \App\Support\AssetVersion::url('assets/js/share-links.js') }}"></script>
  @include('partials.analytics')
  @stack('styles')
  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/listing-filters.css') }}">
</head>
<body>
  <div class="header-sticky-shell" id="headerStickyShell">
    @include('frontend.partials.header')
  </div>

  @yield('content')

  @if(request()->routeIs('community.*', 'frontend.community-posting-policy'))
    @include('frontend.partials.content-disclaimer')
  @endif

  @include('frontend.partials.footer')

  @include('frontend.ads.partials.modals')

  @include('discussions.partials.fab')

  {{-- "Complete your profile" for students, teachers and institutions, after they sign in --}}
  @include('backend.partials.profile-completion-modal')

  <link rel="stylesheet" href="{{ \App\Support\AssetVersion::url('assets/css/discussion.css') }}">

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script>
    window.soilnwaterAdModal = {
      isLoggedIn: @json(auth()->check()),
      reportBase: @json(url('/ads-market')),
    };
  </script>
  <script src="{{ \App\Support\AssetVersion::url('assets/js/ad-modal.js') }}"></script>
  <script src="{{ \App\Support\AssetVersion::url('assets/js/google-places-autocomplete.js') }}"></script>
  <script>window.initHeaderLocationAutocomplete = window.initHeaderLocationAutocomplete || function initHeaderLocationAutocomplete() {};</script>
  <script async defer src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_api_key') }}&libraries=places&callback=initHeaderLocationAutocomplete"></script>
  <script src="{{ \App\Support\AssetVersion::url('assets/js/main.js') }}" defer></script>
  <script src="{{ \App\Support\AssetVersion::url('assets/js/password-toggle.js') }}" defer></script>
  @stack('scripts')
  <script src="{{ \App\Support\AssetVersion::url('assets/js/listing-filters.js') }}"></script>
</body>
</html>
