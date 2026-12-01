window.initHeaderLocationAutocomplete = window.initHeaderLocationAutocomplete || function initHeaderLocationAutocomplete() {};

(function (global) {
  global.carouselTrackOverflows = function (scrollEl) {
    if (!scrollEl) {
      return false;
    }

    return scrollEl.scrollWidth - scrollEl.clientWidth > 2;
  };

  global.syncCarouselChrome = function (config) {
    var scrollEl = config.scrollEl;
    var navEl = config.navEl;
    var rootEl = config.rootEl;
    var scrollable = global.carouselTrackOverflows(scrollEl);

    if (rootEl) {
      rootEl.classList.toggle('is-carousel-scrollable', scrollable);
    }

    if (navEl) {
      navEl.hidden = !scrollable;
    }

    return scrollable;
  };

  global.bindCarouselChromeSync = function (rootEl, scrollEl, navEl) {
    if (!scrollEl || !rootEl) {
      return function () {};
    }

    var sync = function () {
      return global.syncCarouselChrome({
        scrollEl: scrollEl,
        navEl: navEl,
        rootEl: rootEl,
      });
    };

    sync();
    global.requestAnimationFrame(sync);

    var resizeTimer;
    global.addEventListener('resize', function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(sync, 120);
    });
    global.addEventListener('load', sync);

    if (typeof ResizeObserver !== 'undefined') {
      new ResizeObserver(sync).observe(scrollEl);
    }

    return sync;
  };
})(window);

(function(){
  const scroller = document.getElementById('catScroller');
  const btnL = document.getElementById('catLeft');
  const btnR = document.getElementById('catRight');

  if (!scroller || !btnL || !btnR) return;

  const getStep = () => scroller.clientWidth;

  btnL.addEventListener('click', () => {
    scroller.scrollBy({ left: -getStep(), behavior: 'smooth' });
  });

  btnR.addEventListener('click', () => {
    scroller.scrollBy({ left: getStep(), behavior: 'smooth' });
  });

  let autoDir = 1;
  let autoTimer;

  function autoScroll(){
    const maxScroll = scroller.scrollWidth - scroller.clientWidth;
    const step = getStep();

    if (scroller.scrollLeft >= maxScroll - 5) autoDir = -1;
    if (scroller.scrollLeft <= 5) autoDir = 1;

    scroller.scrollBy({ left: step * autoDir, behavior: 'smooth' });
  }

  function startAuto(){
    stopAuto();
    autoTimer = setInterval(autoScroll, 3500);
  }

  function stopAuto(){
    if (autoTimer) clearInterval(autoTimer);
  }

  scroller.addEventListener('mouseenter', stopAuto);
  scroller.addEventListener('mouseleave', startAuto);

  startAuto();
})();

// Autoplay for the ad sliders and card carousels below. One timer per slider, never more: a
// slider moves on its own only while it is on screen, the tab is visible, and nobody is
// hovering (mouse), keyboard-browsing, touching or swiping it. After a touch, swipe or arrow
// click it waits a few seconds before moving again. Off on a device opened once with
// ?autoplay=off (back on with ?autoplay=on), the same switch as the homepage featured row.
(function (global) {
  const QUIET_AFTER_VISITOR = 5000;

  const deviceOff = (function () {
    try {
      const choice = new URLSearchParams(global.location.search).get('autoplay');
      if (choice === 'off') global.localStorage.setItem('snw_autoplay_off', '1');
      if (choice === 'on') global.localStorage.removeItem('snw_autoplay_off');
      return global.localStorage.getItem('snw_autoplay_off') === '1';
    } catch (e) {
      return false;
    }
  })();

  // TEMP (memory check): the homepage sets window.snwAutoplayPausedUntil; until then nothing moves
  const globallyPaused = () => Date.now() < (global.snwAutoplayPausedUntil || 0);

  // One observer and one tab-visibility listener shared by every slider
  const controllers = new Map();
  const observer = typeof IntersectionObserver !== 'undefined'
    ? new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        const controller = controllers.get(entry.target);
        if (controller) controller.setInView(entry.isIntersecting);
      });
    }, { threshold: 0.25 })
    : null;

  document.addEventListener('visibilitychange', function () {
    controllers.forEach(function (controller) { controller.wake(); });
  });

  // options: step() moves on one slide/card; canRun() says whether there is anywhere to move;
  // halt() stops a move under way; intervalMs / initialDelayMs as before; pauseOnHover (default true).
  global.snwAutoplay = function (root, options) {
    if (controllers.has(root)) return controllers.get(root);

    const canRun = options.canRun || function () { return true; };
    let timer = null;
    let enabled = false;
    let hovering = false;
    let focused = false;
    let touching = false;
    let inView = !observer;
    let quietUntil = 0;
    let hasMoved = false;
    let lastStepAt = 0;

    const clear = function () {
      if (timer) clearTimeout(timer);
      timer = null;
    };

    const blocked = function () {
      return !enabled || deviceOff || hovering || focused || touching || !inView || document.hidden || !canRun();
    };

    // (Re)plan the single timer, or drop it while something is holding the slider still
    const plan = function (delay) {
      clear();
      if (blocked()) return;
      timer = setTimeout(tick, Math.max(delay, quietUntil - Date.now()));
    };

    function tick() {
      timer = null;
      if (blocked()) return;
      if (Date.now() < quietUntil) {
        plan(0);
        return;
      }
      if (!globallyPaused()) {
        options.step();
        lastStepAt = Date.now();
      }
      hasMoved = true;
      plan(options.intervalMs);
    }

    // Something that held it still has gone: carry on, unless a timer is already waiting
    const wake = function () {
      if (blocked()) {
        clear();
      } else if (!timer) {
        plan(hasMoved ? options.intervalMs : options.initialDelayMs);
      }
    };

    const visitorMoved = function () {
      quietUntil = Date.now() + QUIET_AFTER_VISITOR;
      plan(options.intervalMs);
    };

    if (options.pauseOnHover !== false) {
      root.addEventListener('pointerenter', function (event) {
        if (event.pointerType !== 'mouse') return;
        hovering = true;
        clear();
      });
      root.addEventListener('pointerleave', function (event) {
        if (event.pointerType !== 'mouse') return;
        hovering = false;
        wake();
      });
    }

    // Keyboard focus holds it still; a mouse click on an arrow button does not
    root.addEventListener('focusin', function (event) {
      let keyboard = true;
      try { keyboard = event.target.matches(':focus-visible'); } catch (e) { /* older browsers */ }
      if (!keyboard) return;
      focused = true;
      clear();
    });
    root.addEventListener('focusout', function (event) {
      if (event.relatedTarget && root.contains(event.relatedTarget)) return;
      focused = false;
      wake();
    });

    root.addEventListener('touchstart', function () {
      touching = true;
      clear();
      // A finger landing on an automatic move still under way stops it there
      if (options.halt && Date.now() - lastStepAt < 2000) options.halt();
    }, { passive: true });
    ['touchend', 'touchcancel'].forEach(function (type) {
      root.addEventListener(type, function () {
        touching = false;
        visitorMoved();
      }, { passive: true });
    });
    // Sideways trackpad / shift+wheel scrolling counts as the visitor moving it
    root.addEventListener('wheel', function (event) {
      if (Math.abs(event.deltaX) > Math.abs(event.deltaY)) visitorMoved();
    }, { passive: true });

    const controller = {
      // Switch autoplay on; keeps a timer that is already waiting instead of starting another
      start: function () {
        enabled = true;
        if (!timer) plan(options.initialDelayMs);
      },
      stop: function () {
        enabled = false;
        clear();
      },
      // The visitor moved it with an arrow or a dot
      visitorMoved: visitorMoved,
      setInView: function (value) {
        inView = value;
        wake();
      },
      wake: wake,
    };

    controllers.set(root, controller);
    if (observer) observer.observe(root);
    return controller;
  };
})(window);

(function(){
  const sliders = Array.from(document.querySelectorAll('.ad-slider, .auto-ad-slider'))
    .filter((element, index, all) => all.indexOf(element) === index);

  if (!sliders.length) return;

  sliders.forEach((slider, sliderIndex) => {
    if (slider.dataset.sliderReady === 'true') return;
    if (slider.dataset.slideBy === 'card') return;

    const slides = Array.from(slider.children).filter((child) =>
      child.classList.contains('ad-slide') ||
      child.classList.contains('side-card') ||
      child.classList.contains('side-ad-promo') ||
      child.classList.contains('ad-wide-content') ||
      child.classList.contains('vendor-top-ad') ||
      child.classList.contains('adv-strip')
    );

    if (slides.length <= 1) {
      if (slides[0]) {
        slides[0].classList.add('ad-slide', 'is-active');
        slides[0].hidden = false;
      }
      slider.dataset.sliderReady = 'true';
      return;
    }

    slider.dataset.sliderReady = 'true';

    slides.forEach((slide, index) => {
      slide.classList.add('ad-slide');
      const isActive = index === 0;
      slide.classList.toggle('is-active', isActive);
      slide.hidden = !isActive;
    });

    let activeIndex = 0;
    let dots = [];

    const baseIntervalMs = Number(slider.dataset.intervalMs) > 0 ? Number(slider.dataset.intervalMs) : 3500;
    const auto = window.snwAutoplay(slider, {
      step: () => goTo(activeIndex + 1),
      intervalMs: Number(slider.dataset.intervalMs) > 0
        ? Number(slider.dataset.intervalMs)
        : (baseIntervalMs + ((sliderIndex % 5) * 250)),
      initialDelayMs: Number(slider.dataset.initialDelayMs) >= 0
        ? Number(slider.dataset.initialDelayMs)
        : (600 + ((sliderIndex % 7) * 300)),
      pauseOnHover: slider.dataset.pauseOnHover !== 'false',
    });

    const updateDots = (index) => {
      if (!dots.length) return;
      dots.forEach((dot, dotIndex) => {
        const isActive = dotIndex === index;
        dot.classList.toggle('is-active', isActive);
        dot.setAttribute('aria-selected', String(isActive));
      });
    };

    const showSlide = (index) => {
      slides.forEach((slide, slideIndex) => {
        const isActive = slideIndex === index;
        slide.classList.toggle('is-active', isActive);
        slide.hidden = !isActive;
      });
      updateDots(index);
    };

    const goTo = (nextIndex) => {
      activeIndex = (nextIndex + slides.length) % slides.length;
      showSlide(activeIndex);
    };

    const showArrows = slider.dataset.showArrows !== 'false';

    if (showArrows) {
      const controlsWrap = document.createElement('div');
      controlsWrap.className = 'ad-slider-arrows';

      const prevBtn = document.createElement('button');
      prevBtn.className = 'ad-slider-arrow ad-slider-arrow-prev';
      prevBtn.type = 'button';
      prevBtn.setAttribute('aria-label', 'Previous ad');
      prevBtn.innerHTML = '&#10094;';

      const nextBtn = document.createElement('button');
      nextBtn.className = 'ad-slider-arrow ad-slider-arrow-next';
      nextBtn.type = 'button';
      nextBtn.setAttribute('aria-label', 'Next ad');
      nextBtn.innerHTML = '&#10095;';

      prevBtn.addEventListener('click', () => {
        goTo(activeIndex - 1);
        auto.visitorMoved();
      });

      nextBtn.addEventListener('click', () => {
        goTo(activeIndex + 1);
        auto.visitorMoved();
      });

      controlsWrap.appendChild(prevBtn);
      controlsWrap.appendChild(nextBtn);
      slider.appendChild(controlsWrap);
    }

    const showDots = slider.dataset.showDots === 'true';
    if (showDots) {
      const dotsWrap = document.createElement('div');
      dotsWrap.className = 'ad-slider-dots';
      dotsWrap.setAttribute('role', 'tablist');
      dotsWrap.setAttribute('aria-label', 'Slider pagination');

      dots = slides.map((_, index) => {
        const dotBtn = document.createElement('button');
        dotBtn.className = `ad-slider-dot${index === 0 ? ' is-active' : ''}`;
        dotBtn.type = 'button';
        dotBtn.setAttribute('role', 'tab');
        dotBtn.setAttribute('aria-label', `Go to slide ${index + 1}`);
        dotBtn.setAttribute('aria-selected', String(index === 0));
        dotBtn.addEventListener('click', () => {
          goTo(index);
          auto.visitorMoved();
        });
        dotsWrap.appendChild(dotBtn);
        return dotBtn;
      });

      slider.appendChild(dotsWrap);
    }

    auto.start();
  });
})();

window.initCardCarousels = function initCardCarousels(){
  const carousels = Array.from(document.querySelectorAll('[data-slide-by="card"]'));

  if (!carousels.length) return;

  carousels.forEach((slider, sliderIndex) => {
    if (slider.dataset.sliderReady === 'true') return;

    const track = slider.querySelector('.card-carousel-track, .recent-ads-track');
    if (!track) return;

    const items = Array.from(track.querySelectorAll('.card-carousel-item, .recent-ads-carousel-item'));
    slider.dataset.sliderReady = 'true';

    const getGap = () => {
      const styles = getComputedStyle(track);
      return parseFloat(styles.columnGap || styles.gap) || 0;
    };

    const getStep = () => {
      const firstItem = items[0];
      if (!firstItem) return 0;
      return firstItem.getBoundingClientRect().width + getGap();
    };

    const scrollByStep = (direction) => {
      const step = getStep();
      if (!step) return;

      const maxScroll = track.scrollWidth - track.clientWidth;
      if (direction > 0 && track.scrollLeft >= maxScroll - 2) {
        track.scrollTo({ left: 0, behavior: 'smooth' });
        return;
      }

      if (direction < 0 && track.scrollLeft <= 2) {
        track.scrollTo({ left: maxScroll, behavior: 'smooth' });
        return;
      }

      track.scrollBy({ left: direction * step, behavior: 'smooth' });
    };

    const canAutoScroll = () => {
      if (items.length <= 1) return false;
      return track.scrollWidth - track.clientWidth > 2;
    };

    const baseIntervalMs = Number(slider.dataset.intervalMs) > 0 ? Number(slider.dataset.intervalMs) : 3500;
    const auto = window.snwAutoplay(slider, {
      step: () => scrollByStep(1),
      halt: () => track.scrollTo({ left: track.scrollLeft, behavior: 'auto' }),
      canRun: canAutoScroll,
      intervalMs: Number(slider.dataset.intervalMs) > 0
        ? Number(slider.dataset.intervalMs)
        : (baseIntervalMs + ((sliderIndex % 5) * 250)),
      initialDelayMs: Number(slider.dataset.initialDelayMs) >= 0
        ? Number(slider.dataset.initialDelayMs)
        : (600 + ((sliderIndex % 7) * 300)),
      pauseOnHover: slider.dataset.pauseOnHover !== 'false',
    });

    const showArrows = slider.dataset.showArrows !== 'false';
    let controlsWrap = null;

    if (showArrows && items.length > 1) {
      controlsWrap = document.createElement('div');
      controlsWrap.className = 'ad-slider-arrows';
      controlsWrap.hidden = true;

      const prevBtn = document.createElement('button');
      prevBtn.className = 'ad-slider-arrow ad-slider-arrow-prev';
      prevBtn.type = 'button';
      prevBtn.setAttribute('aria-label', 'Previous slide');
      prevBtn.innerHTML = '&#10094;';

      const nextBtn = document.createElement('button');
      nextBtn.className = 'ad-slider-arrow ad-slider-arrow-next';
      nextBtn.type = 'button';
      nextBtn.setAttribute('aria-label', 'Next slide');
      nextBtn.innerHTML = '&#10095;';

      prevBtn.addEventListener('click', () => {
        scrollByStep(-1);
        auto.visitorMoved();
      });

      nextBtn.addEventListener('click', () => {
        scrollByStep(1);
        auto.visitorMoved();
      });

      controlsWrap.appendChild(prevBtn);
      controlsWrap.appendChild(nextBtn);
      slider.appendChild(controlsWrap);
    }

    const syncCarouselUi = window.bindCarouselChromeSync(slider, track, controlsWrap);

    // Resizes (on phones also the address bar showing/hiding while scrolling) only switch autoplay
    // on or off; they no longer throw away the waiting timer and start a new one
    const refreshAuto = function () {
      syncCarouselUi();
      if (slider.classList.contains('auto-ad-slider') && canAutoScroll()) {
        auto.start();
      } else {
        auto.stop();
      }
    };

    refreshAuto();
    window.requestAnimationFrame(refreshAuto);

    if (!slider.dataset.carouselResizeBound) {
      slider.dataset.carouselResizeBound = 'true';
      window.addEventListener('resize', function () {
        refreshAuto();
      });
      window.addEventListener('load', refreshAuto);
    }
  });
};
window.initCardCarousels();

(function(){
  const topSidebarAds = document.querySelector('.top-sidebar-ads');
  const topFoldMain = document.querySelector('.top-fold-main');

  if (!topSidebarAds || !topFoldMain) return;

  const desktopMedia = window.matchMedia('(min-width: 992px)');

  const resetInlineHeights = () => {
    const adSlots = topSidebarAds.querySelectorAll('.ad-slider, .auto-ad-slider');
    topSidebarAds.style.height = '';
    topSidebarAds.style.minHeight = '';
    adSlots.forEach((slot) => {
      slot.style.height = '';
      slot.style.minHeight = '';
      slot.style.flex = '';
      slot.style.overflow = '';
    });
  };

  const applySidebarLayout = () => {
    if (!desktopMedia.matches) {
      resetInlineHeights();
      return;
    }

    const adSlots = Array.from(topSidebarAds.querySelectorAll('.ad-slider, .auto-ad-slider'));
    if (!adSlots.length) {
      resetInlineHeights();
      return;
    }

    const computedStyle = window.getComputedStyle(topSidebarAds);
    const gap = parseFloat(computedStyle.rowGap || computedStyle.gap || '0') || 0;
    const sponsoredSections = Array.from(topFoldMain.querySelectorAll('.sec'));
    const sectionHeights = sponsoredSections
      .map((section) => Math.ceil(section.getBoundingClientRect().height))
      .filter((height) => height > 0);

    if (!sectionHeights.length) return;

    const resolvedSlotHeights = adSlots.map((slot, index) => {
      const matchedSectionHeight = sectionHeights[index] || sectionHeights[sectionHeights.length - 1];
      return matchedSectionHeight;
    });

    const totalSidebarHeight = resolvedSlotHeights.reduce((sum, height) => sum + height, 0) + (gap * Math.max(0, adSlots.length - 1));

    topSidebarAds.style.height = `${totalSidebarHeight}px`;
    topSidebarAds.style.minHeight = `${totalSidebarHeight}px`;

    adSlots.forEach((slot, index) => {
      const slotHeight = resolvedSlotHeights[index];
      slot.style.height = `${slotHeight}px`;
      slot.style.minHeight = `${slotHeight}px`;
      slot.style.flex = `0 0 ${slotHeight}px`;
      slot.style.overflow = 'hidden';
    });
  };

  window.addEventListener('load', applySidebarLayout);
  window.addEventListener('resize', applySidebarLayout);
  window.setTimeout(applySidebarLayout, 60);
  window.setInterval(applySidebarLayout, 1200);

  if (typeof ResizeObserver !== 'undefined') {
    const observer = new ResizeObserver(applySidebarLayout);
    observer.observe(topSidebarAds);
    observer.observe(topFoldMain);
  }
})();



(function(){
  const ppngSideSlider = document.querySelector('.ppng-side-slider');
  const ppngCards = Array.from(document.querySelectorAll('.ppng-listings .listing-card'));
  const desktopMedia = window.matchMedia('(min-width: 992px)');

  if (!ppngSideSlider || !ppngCards.length) return;

  const getActiveSideCard = () =>
    ppngSideSlider.querySelector('.side-card.is-active') || ppngSideSlider.querySelector('.side-card');

  const clearCardHeight = () => {
    ppngCards.forEach((card) => {
      card.style.minHeight = '';
      card.style.height = '';
    });
  };

  const syncPpngCardHeight = () => {
    if (!desktopMedia.matches) {
      clearCardHeight();
      return;
    }

    const activeSideCard = getActiveSideCard();
    if (!activeSideCard) return;

    const sideCardHeight = Math.ceil(activeSideCard.getBoundingClientRect().height);
    if (!sideCardHeight) return;

    ppngCards.forEach((card) => {
      card.style.minHeight = `${sideCardHeight}px`;
      card.style.height = `${sideCardHeight}px`;
    });
  };

  window.addEventListener('load', syncPpngCardHeight);
  window.addEventListener('resize', syncPpngCardHeight);
  window.setInterval(syncPpngCardHeight, 1200);

  if (typeof ResizeObserver !== 'undefined') {
    const observer = new ResizeObserver(syncPpngCardHeight);
    observer.observe(ppngSideSlider);
  }
})();


(function(){
  const buildersSection = document.querySelector('.builders-developers-sec');
  const buildersSideStack = document.querySelector('.builders-side-ads-stack');
  const buildersSideSliders = Array.from(document.querySelectorAll('.builders-side-ads-stack .builders-side-slider'));
  const desktopMedia = window.matchMedia('(min-width: 992px)');

  if (!buildersSection || !buildersSideStack || !buildersSideSliders.length) return;

  const clearHeights = () => {
    buildersSideStack.style.height = '';
    buildersSideStack.style.minHeight = '';
    buildersSideSliders.forEach((slider) => {
      slider.style.height = '';
      slider.style.minHeight = '';
    });
  };

  const syncBuildersHeights = () => {
    if (!desktopMedia.matches) {
      clearHeights();
      return;
    }

    const sectionHeight = Math.ceil(buildersSection.getBoundingClientRect().height);
    if (!sectionHeight) return;

    buildersSideStack.style.height = `${sectionHeight}px`;
    buildersSideStack.style.minHeight = `${sectionHeight}px`;
  };

  window.addEventListener('load', syncBuildersHeights);
  window.addEventListener('resize', syncBuildersHeights);
  window.setTimeout(syncBuildersHeights, 100);
  window.setInterval(syncBuildersHeights, 1200);

  if (typeof ResizeObserver !== 'undefined') {
    const observer = new ResizeObserver(syncBuildersHeights);
    observer.observe(buildersSection);
    observer.observe(buildersSideStack);
  }
})();

(function(){
  const promoLayout = document.querySelector('.promo-layout');
  if (!promoLayout) return;

  const leftColumn = promoLayout.querySelector('.offer-coupon-wrap');
  const rightSlider = promoLayout.querySelector('.promo-side-slider');
  const desktopMedia = window.matchMedia('(min-width: 1200px)');

  if (!leftColumn || !rightSlider) return;

  const syncHeights = () => {
    rightSlider.style.height = '';
    rightSlider.style.minHeight = '';

    if (!desktopMedia.matches) return;

    const leftHeight = Math.ceil(leftColumn.getBoundingClientRect().height);
    if (leftHeight > 0) {
      rightSlider.style.height = `${leftHeight}px`;
      rightSlider.style.minHeight = `${leftHeight}px`;
    }
  };

  window.addEventListener('load', syncHeights);
  window.addEventListener('resize', syncHeights);
  window.setTimeout(syncHeights, 80);
  window.setInterval(syncHeights, 1200);
})();

(function () {
  const trigger = document.getElementById('googleRegisterTrigger');
  const modalElement = document.getElementById('googleRoleModal');
  const roleSelect = document.getElementById('google_role');
  const continueBtn = document.getElementById('googleRoleContinueBtn');
  const registerRoleSelect = document.getElementById('role');
  const addressInput = document.getElementById('google_address');
  const cityInput = document.getElementById('google_city');
  const pincodeInput = document.getElementById('google_pincode');
  const phoneInput = document.getElementById('google_phone_number');
  const whatsappInput = document.getElementById('google_whatsapp_number');
  const sameAsPhoneCheckbox = document.getElementById('google_whatsapp_same_as_phone');
  const googleRegisterForm = document.getElementById('googleRegisterRoleForm');
  const latitudeInput = document.getElementById('google_latitude');
  const longitudeInput = document.getElementById('google_longitude');
  const dateOfBirthInput = document.getElementById('google_date_of_birth');

  if (!trigger || !modalElement || !roleSelect || !continueBtn) return;
  if (typeof bootstrap === 'undefined' || !bootstrap.Modal) return;

  const roleModal = new bootstrap.Modal(modalElement);
  const requiredInputs = [roleSelect, phoneInput, addressInput, cityInput, pincodeInput, dateOfBirthInput].filter(Boolean);

  const syncGoogleWhatsappFromPhone = () => {
    if (sameAsPhoneCheckbox?.checked && phoneInput && whatsappInput) {
      whatsappInput.value = phoneInput.value;
    }
  };

  const syncContinueState = () => {
    syncGoogleWhatsappFromPhone();
    const needsWhatsapp = !sameAsPhoneCheckbox?.checked;
    continueBtn.disabled = requiredInputs.some((input) => input.value.trim() === '')
      || (needsWhatsapp && whatsappInput && whatsappInput.value.trim() === '');
  };

  if (registerRoleSelect && registerRoleSelect.value) {
    roleSelect.value = registerRoleSelect.value;
  }

  syncContinueState();

  if (modalElement.dataset.openOnError === 'true') {
    window.setTimeout(() => {
      syncContinueState();
      roleModal.show();
    }, 120);
  }

  trigger.addEventListener('click', () => {
    if (registerRoleSelect && registerRoleSelect.value) {
      roleSelect.value = registerRoleSelect.value;
    }

    syncContinueState();
    roleModal.show();
  });

  requiredInputs.forEach((input) => {
    input.addEventListener('input', syncContinueState);
    input.addEventListener('change', () => {
      if (input === roleSelect && registerRoleSelect) {
        registerRoleSelect.value = roleSelect.value;
      }
      syncContinueState();
    });
  });

  sameAsPhoneCheckbox?.addEventListener('change', syncContinueState);
  whatsappInput?.addEventListener('input', syncContinueState);

  googleRegisterForm?.addEventListener('submit', () => {
    syncGoogleWhatsappFromPhone();
  });

  if (addressInput) {
    addressInput.addEventListener('input', () => {
      if (addressInput.dataset.placeJustSelected === '1') {
        delete addressInput.dataset.placeJustSelected;
        return;
      }

      if (latitudeInput) latitudeInput.value = '';
      if (longitudeInput) longitudeInput.value = '';
    });
  }

  modalElement.addEventListener('shown.bs.modal', () => {
    if (window.FormHelper && typeof window.FormHelper.initGoogleRegisterPlaceAutocomplete === 'function') {
      window.FormHelper.initGoogleRegisterPlaceAutocomplete(syncContinueState);
    }
    roleSelect.focus();
  });
})();

(function () {
  if (document.body.classList.contains('admin-body')) {
    return;
  }

  const hash = window.location.hash;
  if (hash !== '#post-ad' && hash !== '#post-offer') {
    return;
  }

  const target = document.querySelector(hash);
  if (!target) {
    return;
  }

  window.requestAnimationFrame(() => {
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();


(function () {
  const locationInput = document.getElementById('headerCurrentLocation');
  const eligiblePaths = ['/', '/offers-market', '/ads-market'];
  const isEligiblePath = eligiblePaths.includes(window.location.pathname);

  function updateLocationLabel(value) {
    const resolved = value || (locationInput && locationInput.dataset.defaultLocation) || 'Your Location';
    if (!locationInput) return;
    locationInput.value = resolved;
    locationInput.setAttribute('title', resolved);
    // Let the location labels on the page (banner box, mobile bar) follow the detected place
    locationInput.dispatchEvent(new Event('change'));
  }

  function getRegisteredLocationLabel() {
    if (!locationInput) return '';
    return (locationInput.dataset.registeredLocation || '').trim();
  }

  function showSearchOnlyLocationField() {
    if (!locationInput) return;
    const registeredLocation = getRegisteredLocationLabel();

    if (registeredLocation) {
      updateLocationLabel(registeredLocation);
      locationInput.placeholder = 'Search location';
      return;
    }

    const locationWrapElement = locationInput.closest('.loc-wrap');
    const locationPin = locationWrapElement ? locationWrapElement.querySelector('.loc-pin') : null;
    const locationCaretElement = locationWrapElement ? locationWrapElement.querySelector('.loc-caret') : null;

    locationInput.value = '';
    locationInput.placeholder = 'Search location';
    locationInput.setAttribute('title', 'Search location');

    if (locationPin) locationPin.style.display = 'none';
    if (locationCaretElement) locationCaretElement.style.display = 'none';

    if (locationWrapElement) {
      locationWrapElement.removeAttribute('role');
      locationWrapElement.removeAttribute('tabindex');
      locationWrapElement.removeAttribute('aria-haspopup');
      locationWrapElement.setAttribute('aria-expanded', 'false');
    }
  }
function syncLocationToSession(lat, lng) {
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) return Promise.resolve();

  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  return fetch('/frontend/location', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': csrfToken,
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: JSON.stringify({ lat, lng })
  })
  .then(response => {
    if (response.ok) {
      // reload after successful response
      window.location.reload();
    }
  })
  .catch(() => null);
}

  async function fetchLocationName(lat, lng) {
    try {
      const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(String(lat))}&lon=${encodeURIComponent(String(lng))}`);
      if (!response.ok) return null;
      const payload = await response.json();
      const address = payload && payload.address ? payload.address : {};
      return address.city || address.town || address.village || address.suburb || payload.display_name || null;
    } catch (error) {
      return null;
    }
  }


  const locationWrap = document.querySelector('.loc-wrap');
  const locationCaret = locationWrap ? locationWrap.querySelector('.loc-caret') : null;

  if (locationWrap && locationInput) {
    locationWrap.addEventListener('click', (event) => {
      if (event.target === locationInput) return;
      locationInput.focus();
    });
  }

  if (locationCaret && locationInput) {
    locationCaret.addEventListener('click', () => {
      locationInput.focus();
    });
  }
  window.initHeaderLocationAutocomplete = function initHeaderLocationAutocomplete() {
    if (!locationInput || !window.google || !google.maps || !google.maps.places || !window.SoilnWaterGooglePlaces) return;

    window.SoilnWaterGooglePlaces.bindAutocomplete(locationInput, {
      geometry: true,
      preferLegacy: true,
      onPlaceChanged: function (place) {
        const lat = place && place.geometry && place.geometry.location ? place.geometry.location.lat() : null;
        const lng = place && place.geometry && place.geometry.location ? place.geometry.location.lng() : null;
        const selectedLocation = window.SoilnWaterGooglePlaces.getSelectedAddress(place);

        if (!selectedLocation || typeof lat !== 'number' || typeof lng !== 'number') return;

        locationInput.value = selectedLocation;
        updateLocationLabel(selectedLocation);
        localStorage.setItem('frontendLocationName', selectedLocation);

        syncLocationToSession(lat, lng).then(() => {
          sessionStorage.setItem('frontendLocationSynced', '1');
        });
      },
    });
  };

  window.initHeaderLocationAutocomplete();

  // "Use my current location" button in the location picker
  window.soilnwaterUseMyLocation = function soilnwaterUseMyLocation(onError) {
    if (!navigator.geolocation) {
      if (typeof onError === 'function') onError('Your browser cannot share its location.');
      return;
    }

    navigator.geolocation.getCurrentPosition(async (position) => {
      const lat = position.coords.latitude;
      const lng = position.coords.longitude;
      const name = await fetchLocationName(lat, lng);
      const resolvedName = name || 'Current location';

      updateLocationLabel(resolvedName);
      localStorage.setItem('frontendLocationName', resolvedName);
      syncLocationToSession(lat, lng).then(() => {
        sessionStorage.setItem('frontendLocationSynced', '1');
      });
    }, () => {
      if (typeof onError === 'function') onError('Location access was blocked. Search for your city or area instead.');
    }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 300000 });
  };

  const searchParams = new URLSearchParams(window.location.search);
  const rawLat = searchParams.get('lat');
  const rawLng = searchParams.get('lng');
  const hasCoordinatesInUrl = rawLat !== null && rawLat !== '' && rawLng !== null && rawLng !== '';

  if (hasCoordinatesInUrl) {
    sessionStorage.removeItem('frontendLocationSynced');
    const currentLat = Number(rawLat);
    const currentLng = Number(rawLng);

    if (Number.isFinite(currentLat) && Number.isFinite(currentLng)) {
      fetchLocationName(currentLat, currentLng).then((name) => {
        const resolvedName = name || 'Current location';
        updateLocationLabel(resolvedName);
        localStorage.setItem('frontendLocationName', resolvedName);
      });
      return;
    }
  }

  if (navigator.permissions && navigator.permissions.query) {
    navigator.permissions.query({ name: 'geolocation' }).then((permissionStatus) => {
      permissionStatus.onchange = () => {
        if (permissionStatus.state === 'granted') {
          window.location.reload();
        }
      };
    }).catch(() => null);
  }

  const hasSessionSyncMarker = sessionStorage.getItem('frontendLocationSynced') === '1';
  const cachedLocationName = localStorage.getItem('frontendLocationName');

  if (hasSessionSyncMarker) {
    if (cachedLocationName) updateLocationLabel(cachedLocationName);
    return;
  }

  if (!navigator.geolocation || !isEligiblePath) {
    showSearchOnlyLocationField();
    return;
  }

  navigator.geolocation.getCurrentPosition(async (position) => {
    const lat = position.coords.latitude;
    const lng = position.coords.longitude;

    const name = await fetchLocationName(lat, lng);
    const resolvedName = name || 'Current location';
    updateLocationLabel(resolvedName);
    localStorage.setItem('frontendLocationName', resolvedName);

    syncLocationToSession(lat, lng).then(() => {
      sessionStorage.setItem('frontendLocationSynced', '1');
    });
  }, () => {
    showSearchOnlyLocationField();
  }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 300000 });
})();
