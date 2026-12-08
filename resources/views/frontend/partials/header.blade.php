@php
  // The acting employee on community pages, otherwise the signed-in account: a user, or an employee
  // (signed in through the employee portal: still signed in on the public pages)
  $user = \App\Support\AuthActor::viewer() ?? \Illuminate\Support\Facades\Auth::guard('employee')->user();
  $isSignedIn = $user !== null;
  // ("Employee portal" only for staff: for anyone else it just opens the employee login)
  $showEmployeePortal = $isSignedIn && ($user->isAdmin() || $user->isEmployee());
  $isEmployeeViewer = $user instanceof \App\Models\Employee;
  $dashboardUrl = $isEmployeeViewer ? $user->dashboardUrl() : \App\Support\UserDashboard::url($user);
  $logoutUrl = $isEmployeeViewer ? route('employee.logout') : route('logout');
  $isHomepage = request()->routeIs('frontend.index');
  // Edu Exchange pages (a divider goes before the third link, between buying/selling and donating)
  $eduExchangeLinks = [
    ['label' => 'Browse Listings', 'route' => 'edu-exchange.index', 'icon' => 'fa-store'],
    ['label' => 'Post a Listing', 'route' => 'edu-exchange.post', 'icon' => 'fa-plus'],
    ['label' => 'Give Back to Education', 'route' => 'edu-exchange.give-back', 'icon' => 'fa-hand-holding-heart'],
    ['label' => 'Donate an Item', 'route' => 'edu-exchange.donate', 'icon' => 'fa-heart'],
  ];
  // Shops and sellers of books, uniforms and stationery: sign up, or (a book seller) their portal
  $bookSellerLink = null;
  if (! $isSignedIn) {
    $bookSellerLink = ['label' => 'Sell as a Book Seller', 'url' => route('register', ['role' => 'book_seller']), 'icon' => 'fa-store'];
  } elseif ($user instanceof \App\Models\User && $user->isBookSeller()) {
    $bookSellerLink = ['label' => 'My Book Seller Portal', 'url' => $dashboardUrl, 'icon' => 'fa-store'];
  }
@endphp

<header class="header{{ $isHomepage ? ' header--homepage' : '' }}" id="frontendHeader">
  <div class="header-inner">
  <a href="/" class="logo">
    <img class="logo-icon" src="{{ asset('assets/images/logo_soilnwater.webp') }}" alt="">
    <span class="logo-wordmark"><span class="logo-wordmark__soil">Soil</span>n<span class="logo-wordmark__water">Water</span></span>
  </a>

  {{-- Edu Exchange menu (on phones and tablets the same links are in the mobile menu below) --}}
  <nav class="header-main-nav header-main-nav--edu" aria-label="Edu Exchange">
    <div class="dropdown header-nav-dropdown">
      <button class="header-nav-link dropdown-toggle{{ request()->routeIs('edu-exchange.*') ? ' is-active' : '' }}" type="button" id="navEduExchange" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">Edu Exchange</button>
      <ul class="dropdown-menu" aria-labelledby="navEduExchange">
        @foreach ($eduExchangeLinks as $link)
          @if ($loop->index === 2)<li><hr class="dropdown-divider"></li>@endif
          <li><a class="dropdown-item{{ request()->routeIs($link['route']) ? ' active' : '' }}" href="{{ route($link['route']) }}"><i class="fa-solid {{ $link['icon'] }} fa-fw me-2" aria-hidden="true"></i>{{ $link['label'] }}</a></li>
        @endforeach
        @if ($bookSellerLink)
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="{{ $bookSellerLink['url'] }}"><i class="fa-solid {{ $bookSellerLink['icon'] }} fa-fw me-2" aria-hidden="true"></i>{{ $bookSellerLink['label'] }}</a></li>
        @endif
      </ul>
    </div>
  </nav>

  <div class="header-right-cluster">
    <div class="header-actions header-actions-desktop">
    @if($isSignedIn)
      <div class="dropdown user-menu-dropdown">
        <button
          class="btn-login dropdown-toggle user-menu-toggle"
          type="button"
          id="headerUserMenu"
          data-bs-toggle="dropdown"
          aria-expanded="false"
        >
          @if($user->profile_image)
            <img src="{{ asset($user->profile_image) }}" alt="" width="28" height="28" class="rounded-circle object-fit-cover me-1">
          @endif
          My Account
        </button>
        <ul class="dropdown-menu dropdown-menu-end user-menu" aria-labelledby="headerUserMenu">
          <li><a class="dropdown-item" href="{{ $dashboardUrl }}">Dashboard</a></li>
          @if($showEmployeePortal)
            <li><a class="dropdown-item" href="{{ route('employee.login') }}">Employee portal</a></li>
          @endif
          <li><a class="dropdown-item" href="{{ $isSignedIn ? route('post-offer') : route('login') }}">Post Offer</a></li>
          <li><a class="dropdown-item" href="{{ $isSignedIn ? route('ads.create.size') : route('login') }}">Post Ad</a></li>
          @if($user->isVendor() && ! $user->vendor?->is_premium)
            <li><a class="dropdown-item" href="{{ route('frontend.premium.show', 'vendor') }}"><i class="fa-solid fa-crown text-warning me-1"></i> Get Premium</a></li>
          @elseif($user->isConsultant() && ! $user->consultant?->is_premium)
            <li><a class="dropdown-item" href="{{ route('frontend.premium.show', 'consultant') }}"><i class="fa-solid fa-crown text-warning me-1"></i> Get Premium</a></li>
          @elseif($user->isServiceProvider() && ! $user->serviceProvider?->is_premium)
            <li><a class="dropdown-item" href="{{ route('frontend.premium.show', 'service') }}"><i class="fa-solid fa-crown text-warning me-1"></i> Get Premium</a></li>
          @endif
          <li>
            <form method="POST" action="{{ $logoutUrl }}">
              @csrf
              <button type="submit" class="dropdown-item">Logout</button>
            </form>
          </li>
        </ul>
      </div>
    @else
      <a class="btn-login btn-login--outline" href="{{ route('login') }}">Sign In</a>
      <a class="btn-signup" href="{{ route('register') }}">Sign Up</a>
    @endif
    </div>
  </div>
  </div>

  <button class="header-menu-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#mobileHeaderMenu" aria-controls="mobileHeaderMenu" aria-expanded="false" aria-label="Toggle header menu">
    <i class="fa-solid fa-bars"></i>
  </button>

  <div class="collapse header-mobile-menu" id="mobileHeaderMenu">
    <div class="header-mobile-menu-top">
      <button class="header-menu-close" type="button" data-bs-toggle="collapse" data-bs-target="#mobileHeaderMenu" aria-controls="mobileHeaderMenu" aria-expanded="true" aria-label="Close header menu">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <div class="header-mobile-group" role="group" aria-label="Edu Exchange">
      <span class="header-mobile-group__title">Edu Exchange</span>
      @foreach ($eduExchangeLinks as $link)
        <a class="header-mobile-group__link{{ request()->routeIs($link['route']) ? ' is-active' : '' }}" href="{{ route($link['route']) }}"><i class="fa-solid {{ $link['icon'] }} fa-fw" aria-hidden="true"></i>{{ $link['label'] }}</a>
      @endforeach
      @if ($bookSellerLink)
        <a class="header-mobile-group__link" href="{{ $bookSellerLink['url'] }}"><i class="fa-solid {{ $bookSellerLink['icon'] }} fa-fw" aria-hidden="true"></i>{{ $bookSellerLink['label'] }}</a>
      @endif
    </div>
    @if($isSignedIn)
      <a class="btn-login" href="{{ $dashboardUrl }}">My Account</a>
      @if($showEmployeePortal)
        <a class="btn-offer" href="{{ route('employee.login') }}">Employee portal</a>
      @endif
      <a class="btn-offer" href="{{ $isSignedIn ? route('post-offer') : route('login') }}">Post Offer</a>
      <a class="btn-offer" href="{{ $isSignedIn ? route('ads.create.size') : route('login') }}">Post Ad</a>
      @if($user->isVendor() && ! $user->vendor?->is_premium)
        <a class="btn-offer" href="{{ route('frontend.premium.show', 'vendor') }}">Get Premium</a>
      @elseif($user->isConsultant() && ! $user->consultant?->is_premium)
        <a class="btn-offer" href="{{ route('frontend.premium.show', 'consultant') }}">Get Premium</a>
      @elseif($user->isServiceProvider() && ! $user->serviceProvider?->is_premium)
        <a class="btn-offer" href="{{ route('frontend.premium.show', 'service') }}">Get Premium</a>
      @endif
      <form method="POST" action="{{ $logoutUrl }}" class="header-mobile-logout">
        @csrf
        <button type="submit" class="btn-login">Logout</button>
      </form>
    @else
      <a class="btn-login" href="{{ route('login') }}">Sign In</a>
      <a class="btn-signup" href="{{ route('register') }}">Sign Up</a>
    @endif
  </div>
</header>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const header = document.getElementById('frontendHeader');
    const menu = document.getElementById('mobileHeaderMenu');
    const moduleSelect = header?.querySelector('.search-module-select');
    const searchInput = header?.querySelector('.search-query-input');

    if (moduleSelect && searchInput) {
      const placeholders = JSON.parse(searchInput.dataset.searchPlaceholders || '{}');
      moduleSelect.addEventListener('change', function () {
        searchInput.placeholder = placeholders[moduleSelect.value] || 'Search...';
      });
    }

    const heroSearchInput = document.getElementById('heroSearchQuery');
    const heroModuleSelect = document.querySelector('#heroSearchForm .search-module-select');
    if (heroModuleSelect && heroSearchInput) {
      const placeholders = JSON.parse(heroSearchInput.dataset.searchPlaceholders || '{}');
      heroModuleSelect.addEventListener('change', function () {
        heroSearchInput.placeholder = placeholders[heroModuleSelect.value] || 'Search...';
      });
    }

    function jumpToHeroSearch() {
      const mobileDock = document.getElementById('homepageMobileSearchDock');
      const mobileInput = document.getElementById('mobileHomeSearchQuery');
      if (mobileDock && mobileInput && window.matchMedia('(max-width: 991.98px)').matches) {
        mobileDock.scrollIntoView({ behavior: 'smooth', block: 'start' });
        window.setTimeout(function () { mobileInput.focus(); }, 350);
        return;
      }
      const target = document.getElementById('heroSearchDock') || document.getElementById('heroSearchQuery');
      if (!target) return;
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      const input = document.getElementById('heroSearchQuery');
      if (input) {
        window.setTimeout(function () { input.focus(); }, 350);
      }
    }

    const searchJump = document.getElementById('headerSearchJump');
    if (searchJump) {
      searchJump.addEventListener('click', jumpToHeroSearch);
    }

    const mobileSearchJump = document.getElementById('mobileHeaderSearchJump');
    if (mobileSearchJump) {
      mobileSearchJump.addEventListener('click', function () {
        jumpToHeroSearch();
        const mobileMenu = document.getElementById('mobileHeaderMenu');
        if (mobileMenu && typeof bootstrap !== 'undefined') {
          bootstrap.Collapse.getOrCreateInstance(mobileMenu, { toggle: false }).hide();
        }
      });
    }

    // Homepage location: the banner box and the mobile bar open the location picker; their
    // labels follow the chosen place (the input is wired up in main.js)
    const headerLocationInput = document.getElementById('headerCurrentLocation');
    const locationPicker = document.getElementById('locationPickerDialog');
    const locationTriggers = [document.getElementById('heroLocationTrigger'), document.getElementById('mobileHomeLocBar')].filter(Boolean);
    const locationLabels = [
      { el: document.getElementById('heroLocationTitle'), fallback: 'Select Location' },
      { el: document.getElementById('mobileHomeLocLabel'), fallback: 'Select location' },
    ].filter(function (label) { return label.el; });

    if (headerLocationInput && locationPicker) {
      const pickerError = document.getElementById('locationPickerError');
      const gpsButton = document.getElementById('locationPickerUseGps');

      const syncLocationLabels = function () {
        const value = (headerLocationInput.value || '').trim();
        locationLabels.forEach(function (label) {
          label.el.textContent = value || label.fallback;
        });
      };

      let pickerOpener = null;

      const openPicker = function (event) {
        pickerOpener = event && event.currentTarget ? event.currentTarget : null;
        if (pickerError) pickerError.hidden = true;
        locationPicker.hidden = false;
        document.body.classList.add('location-picker-open');
        headerLocationInput.focus();
        headerLocationInput.select();
      };

      const closePicker = function () {
        if (locationPicker.hidden) return;
        locationPicker.hidden = true;
        document.body.classList.remove('location-picker-open');
        if (pickerOpener) pickerOpener.focus();
      };

      locationTriggers.forEach(function (trigger) {
        trigger.addEventListener('click', openPicker);
        trigger.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openPicker(event);
          }
        });
      });

      document.getElementById('locationPickerClose')?.addEventListener('click', closePicker);

      // The dark backdrop closes it (Google's suggestion list is outside the overlay, so a
      // click on a suggestion never lands here)
      locationPicker.addEventListener('click', function (event) {
        if (event.target === locationPicker) {
          closePicker();
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !locationPicker.hidden) {
          closePicker();
        }
      });

      if (gpsButton) {
        gpsButton.addEventListener('click', function () {
          if (typeof window.soilnwaterUseMyLocation !== 'function') return;
          if (pickerError) pickerError.hidden = true;
          gpsButton.disabled = true;
          gpsButton.textContent = 'Detecting your location…';
          window.soilnwaterUseMyLocation(function (message) {
            gpsButton.disabled = false;
            gpsButton.innerHTML = '<i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Use my current location';
            if (pickerError) {
              pickerError.textContent = message;
              pickerError.hidden = false;
            }
          });
        });
      }

      // Only a picked/detected place updates the labels (main.js fires "change"), not typing
      headerLocationInput.addEventListener('change', syncLocationLabels);
      syncLocationLabels();
    }

    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
      document.querySelectorAll('.header-nav-dropdown > .dropdown-toggle[data-bs-toggle="dropdown"]').forEach(function (toggle) {
        bootstrap.Dropdown.getOrCreateInstance(toggle, { display: 'static' });
      });
    }

    if (!header || !menu || typeof bootstrap === 'undefined') {
      return;
    }

    menu.addEventListener('shown.bs.collapse', function () {
      header.classList.add('header-mobile-open');
    });

    menu.addEventListener('hide.bs.collapse', function () {
      header.classList.remove('header-mobile-open');
    });

    menu.addEventListener('hidden.bs.collapse', function () {
      header.classList.remove('header-mobile-open');
    });
  });
</script>

@push('scripts')
<script>
  (function () {
    function initHeaderNavDropdowns() {
      if (typeof bootstrap === 'undefined' || !bootstrap.Dropdown) {
        return;
      }
      document.querySelectorAll('.header-nav-dropdown > .dropdown-toggle[data-bs-toggle="dropdown"]').forEach(function (toggle) {
        bootstrap.Dropdown.getOrCreateInstance(toggle, { display: 'static' });
      });
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initHeaderNavDropdowns);
    } else {
      initHeaderNavDropdowns();
    }
  })();
</script>
@endpush
