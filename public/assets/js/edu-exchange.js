/* Edu Exchange pages. Most forms are static; a form marked data-ex-submit (Donate / Request) is
   sent to the server, and a visitor who is not signed in is asked to sign in first. */
(function () {
  'use strict';

  var toastTimer;
  function showToast(message) {
    var toast = document.querySelector('.ex-toast');
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'ex-toast';
      toast.setAttribute('role', 'status');
      document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.classList.add('is-shown');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toast.classList.remove('is-shown'); }, 3200);
  }

  // Listing tabs
  document.querySelectorAll('.js-ex-tabs').forEach(function (bar) {
    bar.addEventListener('click', function (event) {
      var tab = event.target.closest('.ex-tab');
      if (!tab) return;
      bar.querySelectorAll('.ex-tab').forEach(function (other) {
        other.classList.toggle('is-active', other === tab);
        other.setAttribute('aria-selected', other === tab ? 'true' : 'false');
      });
    });
  });

  // Save (heart) buttons
  document.querySelectorAll('.js-ex-fav').forEach(function (button) {
    button.addEventListener('click', function () {
      var on = button.classList.toggle('is-on');
      button.setAttribute('aria-pressed', on ? 'true' : 'false');
      var icon = button.querySelector('i');
      if (icon) icon.className = (on ? 'fa-solid' : 'fa-regular') + ' fa-heart';
    });
  });

  // Quantity steppers
  // Description toolbar: writes simple marks into the text (**bold**, *italic*, ++underline++,
  // "- " / "1. " list lines, [text](https://link)); the listing page shows them as formatting
  document.querySelectorAll('.ex-editor').forEach(function (editor) {
    var area = editor.querySelector('textarea');
    if (!area) return;
    var replaceSelection = function (text, selectFrom, selectTo) {
      var start = area.selectionStart;
      var end = area.selectionEnd;
      var max = parseInt(area.getAttribute('maxlength') || '0', 10);
      var next = area.value.slice(0, start) + text + area.value.slice(end);
      if (max && next.length > max) { showToast('The description is at its maximum length.'); return; }
      area.value = next;
      area.focus();
      area.setSelectionRange(start + selectFrom, start + selectTo);
      area.dispatchEvent(new Event('input', { bubbles: true }));
    };
    var wrap = function (mark, sample) {
      var selected = area.value.slice(area.selectionStart, area.selectionEnd) || sample;
      replaceSelection(mark + selected + mark, mark.length, mark.length + selected.length);
    };
    var list = function (numbered) {
      var start = area.value.lastIndexOf('\n', area.selectionStart - 1) + 1;
      var endBreak = area.value.indexOf('\n', area.selectionEnd);
      var end = endBreak === -1 ? area.value.length : endBreak;
      area.setSelectionRange(start, end);
      var lines = (area.value.slice(start, end) || 'List item').split('\n').map(function (line, index) {
        var bare = line.replace(/^\s*(?:[-*\u2022]|\d+[.)])\s+/, '');
        return (numbered ? (index + 1) + '. ' : '- ') + bare;
      });
      var text = lines.join('\n');
      replaceSelection(text, text.length, text.length);
    };
    editor.querySelectorAll('[data-ex-format]').forEach(function (button) {
      button.addEventListener('mousedown', function (event) { event.preventDefault(); }); // (keep the selection)
      button.addEventListener('click', function () {
        switch (button.dataset.exFormat) {
          case 'bold': wrap('**', 'bold text'); break;
          case 'italic': wrap('*', 'italic text'); break;
          case 'underline': wrap('++', 'underlined text'); break;
          case 'ul': list(false); break;
          case 'ol': list(true); break;
          case 'link':
            var url = window.prompt('Link address (https://...)', 'https://');
            if (!url || url === 'https://') return;
            if (!/^https?:\/\//i.test(url)) url = 'https://' + url;
            var label = area.value.slice(area.selectionStart, area.selectionEnd) || 'link text';
            replaceSelection('[' + label + '](' + url.replace(/[\s)]/g, '') + ')', 1, 1 + label.length);
            break;
        }
      });
    });
  });

  document.querySelectorAll('.js-ex-qty').forEach(function (box) {
    var input = box.querySelector('input');
    box.querySelectorAll('button[data-step]').forEach(function (button) {
      button.addEventListener('click', function () {
        var min = parseInt(input.min, 10) || 1;
        var max = parseInt(input.max, 10) || 999;
        var next = (parseInt(input.value, 10) || min) + parseInt(button.dataset.step, 10);
        input.value = Math.min(max, Math.max(min, next));
      });
    });
  });

  // Character counts
  document.querySelectorAll('.js-ex-count').forEach(function (field) {
    var counter = field.closest('.ex-editor').querySelector('.js-ex-count-value');
    var update = function () { counter.textContent = field.value.length; };
    field.addEventListener('input', update);
    update();
  });

  // Photos: preview chosen files, remove thumbnails
  document.querySelectorAll('.js-ex-photos').forEach(function (grid) {
    var drop = grid.querySelector('.js-ex-drop');
    var fileInput = grid.querySelector('.js-ex-file');
    var addMore = grid.querySelector('.js-ex-add');

    var max = parseInt(grid.dataset.max || '0', 10);

    function addFiles(files) {
      var skipped = false;
      Array.prototype.forEach.call(files, function (file) {
        if (!/^image\/(jpeg|png)$/.test(file.type)) return;
        if (max && grid.querySelectorAll('.js-ex-thumb').length >= max) { skipped = true; return; }
        if (file.size > 5 * 1024 * 1024) {
          showToast(file.name + ' is larger than 5 MB.');
          return;
        }
        var thumb = document.createElement('div');
        thumb.className = 'ex-thumb js-ex-thumb';
        thumb.exFile = file; // sent as photos[] by a data-ex-submit form
        var img = document.createElement('img');
        img.alt = file.name;
        img.src = URL.createObjectURL(file);
        var remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'ex-thumb__remove js-ex-remove';
        remove.setAttribute('aria-label', 'Remove ' + file.name);
        remove.innerHTML = '<i class="fa-solid fa-xmark"></i>';
        thumb.appendChild(img);
        thumb.appendChild(remove);
        grid.insertBefore(thumb, addMore);
      });
      if (skipped) showToast('You can add up to ' + max + ' photos.');
    }

    fileInput.addEventListener('change', function () {
      addFiles(fileInput.files);
      fileInput.value = '';
    });
    addMore.addEventListener('click', function () { fileInput.click(); });

    ['dragenter', 'dragover'].forEach(function (name) {
      drop.addEventListener(name, function (event) { event.preventDefault(); drop.classList.add('is-over'); });
    });
    ['dragleave', 'drop'].forEach(function (name) {
      drop.addEventListener(name, function (event) { event.preventDefault(); drop.classList.remove('is-over'); });
    });
    drop.addEventListener('drop', function (event) {
      if (event.dataTransfer) addFiles(event.dataTransfer.files);
    });

    grid.addEventListener('click', function (event) {
      var remove = event.target.closest('.js-ex-remove');
      if (!remove) return;
      var thumb = remove.closest('.js-ex-thumb');
      var img = thumb.querySelector('img');
      if (img && img.src.indexOf('blob:') === 0) URL.revokeObjectURL(img.src);
      thumb.remove();
    });
  });

  // Donate / Request switch: swaps the wording marked with data-donate / data-request
  document.querySelectorAll('.js-ex-switch').forEach(function (bar) {
    var form = bar.parentElement.querySelector('.js-ex-form');
    function apply(mode) {
      bar.querySelectorAll('.ex-switch__btn').forEach(function (button) {
        var active = button.dataset.mode === mode;
        button.classList.toggle('is-active', active);
        button.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      if (!form) return;
      form.dataset.mode = mode;
      var modeInput = form.querySelector('.js-ex-mode');
      if (modeInput) modeInput.value = mode;
      // (the side boxes' wording too)
      (bar.closest('.ex-formwrap') || form).querySelectorAll('[data-donate][data-request]').forEach(function (el) {
        el.textContent = el.dataset[mode];
      });
      // Fields of the other mode: off, so they are not sent ("Open Donation" is for donations only)
      var openFor = form.querySelector('input[name="donation_for"][value="open"]');
      if (mode === 'request' && openFor && openFor.checked) {
        var first = form.querySelector('input[name="donation_for"]');
        if (first) first.checked = true;
      }
      form.querySelectorAll('.js-ex-request-only, .js-ex-donate-only').forEach(function (part) {
        var off = part.classList.contains('js-ex-request-only') ? mode !== 'request' : mode === 'request';
        part.querySelectorAll('input, select, textarea').forEach(function (field) { field.disabled = off; });
      });
      form.dispatchEvent(new CustomEvent('ex:mode-changed', { detail: { mode: mode } }));
      form.dispatchEvent(new Event('change'));
    }
    bar.addEventListener('click', function (event) {
      var button = event.target.closest('.ex-switch__btn');
      if (button) apply(button.dataset.mode);
    });
    if (form && form.dataset.mode) apply(form.dataset.mode);
  });

  // Post a Listing: the preview card in the sidebar, kept in step with the form (type, title,
  // category, condition, price / free / exchange for / budget, city)
  document.querySelectorAll('.js-ex-preview').forEach(function (preview) {
    var form = document.querySelector('.js-ex-form');
    if (!form) return;
    var $ = function (selector) { return preview.querySelector(selector); };
    var field = function (selector) { return form.querySelector(selector); };
    var badges = {
      sale: ['For Sale', 'ex-badge--sale'],
      donate: ['Donate', 'ex-badge--donate'],
      exchange: ['Exchange', 'ex-badge--exchange'],
      wanted: ['Wanted', 'ex-badge--wanted'],
    };
    var icons = [
      [/book/i, 'fa-book'], [/uniform|dress/i, 'fa-shirt'], [/stationery/i, 'fa-pencil'], [/bag/i, 'fa-bag-shopping'],
      [/shoe/i, 'fa-shoe-prints'], [/sport/i, 'fa-futbol'], [/equipment|gadget/i, 'fa-calculator'], [/lab|science/i, 'fa-flask'],
      [/art|craft/i, 'fa-palette'], [/hostel|essential/i, 'fa-bed'],
    ];
    var rupees = function (value) {
      var number = parseFloat(value);
      return isNaN(number) || number < 0 ? '' : '₹' + number.toLocaleString('en-IN');
    };
    var update = function () {
      var typeInput = form.querySelector('input[name="listing_type"]:checked');
      var type = typeInput ? typeInput.value : 'sale';
      var badge = $('.js-ex-preview-badge');
      badge.textContent = badges[type][0];
      badge.className = 'ex-badge js-ex-preview-badge ' + badges[type][1];

      var categorySelect = field('.js-ex-preview-category');
      var category = categorySelect && categorySelect.value ? categorySelect.options[categorySelect.selectedIndex].text : '';
      var icon = (icons.find(function (pair) { return pair[0].test(category); }) || [null, 'fa-box-open'])[1];
      $('.js-ex-preview-icon').className = 'fa-solid ' + icon + ' js-ex-preview-icon';

      var title = field('.js-ex-preview-title') ? field('.js-ex-preview-title').value.trim() : '';
      $('.js-ex-preview-title-out').textContent = title || (type === 'wanted' ? 'What you are looking for' : 'Your item title');

      var condition = form.querySelector('input[name="condition"]:checked');
      var conditionLabel = condition ? condition.parentElement.querySelector('span') : null;
      var conditionText = condition ? (condition.value === 'any' ? 'Any condition' : (conditionLabel ? conditionLabel.textContent : condition.value)) : '';
      $('.js-ex-preview-meta').textContent = (category || 'Category') + '  |  ' + conditionText;

      var priceOut = $('.js-ex-preview-price-out');
      priceOut.className = 'ex-item__price js-ex-preview-price-out';
      priceOut.textContent = '';
      if (type === 'donate') {
        priceOut.classList.add('ex-item__price--donate');
        priceOut.textContent = 'Free (Donation)';
      } else if (type === 'exchange') {
        var wants = field('.js-ex-preview-exchange') ? field('.js-ex-preview-exchange').value.trim() : '';
        priceOut.classList.add('ex-item__price--exchange');
        priceOut.textContent = 'Exchange for: ' + (wants || '…');
      } else if (type === 'wanted') {
        var budget = rupees(field('.js-ex-preview-budget') ? field('.js-ex-preview-budget').value : '');
        priceOut.classList.add('ex-item__price--wanted');
        priceOut.textContent = budget ? 'Wanted · Budget up to ' + budget : 'Wanted · Any budget';
      } else {
        var price = rupees(field('.js-ex-preview-price') ? field('.js-ex-preview-price').value : '');
        var mrp = rupees(field('.js-ex-preview-mrp') ? field('.js-ex-preview-mrp').value : '');
        priceOut.textContent = price || '₹ —';
        if (price && mrp && parseFloat(field('.js-ex-preview-mrp').value) > parseFloat(field('.js-ex-preview-price').value)) {
          var struck = document.createElement('s');
          struck.className = 'ex-item__mrp';
          struck.textContent = mrp;
          priceOut.appendChild(document.createTextNode(' '));
          priceOut.appendChild(struck);
        }
      }

      var city = field('.js-ex-city') ? field('.js-ex-city').value.trim() : '';
      $('.js-ex-preview-city').textContent = city || 'Your city';
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('ex:type-changed', update);
    update();
  });

  // A select with an "Other" option: its text box (data-other-field) shows, required, only when
  // "other" is chosen, and is cleared when another option is
  document.querySelectorAll('.js-ex-other-select').forEach(function (select) {
    var field = document.querySelector(select.dataset.otherField);
    if (!field) return;
    var sync = function (focus) {
      var isOther = select.value === 'other';
      field.classList.toggle('d-none', !isOther);
      field.required = isOther;
      if (isOther && focus) field.focus();
      if (!isOther) field.value = '';
    };
    select.addEventListener('change', function () { sync(true); });
    sync(false);
  });

  // Post a Listing: the Subcategory options follow the Main Category (data-ex-subcategories),
  // with "Other" for one that is not listed
  document.querySelectorAll('.js-ex-subcategory').forEach(function (select) {
    var category = document.querySelector(select.dataset.exCategory);
    var lists = {};
    try { lists = JSON.parse(select.dataset.exSubcategories || '{}'); } catch (e) { lists = {}; }
    if (!category) return;
    var fill = function () {
      var current = select.value;
      var names = lists[category.value] || [];
      select.innerHTML = '';
      var blank = document.createElement('option');
      blank.value = '';
      blank.textContent = category.value ? 'Select Subcategory' : 'Choose the main category first';
      select.appendChild(blank);
      names.forEach(function (name) {
        var option = document.createElement('option');
        option.value = name;
        option.textContent = name;
        select.appendChild(option);
      });
      if (category.value) {
        var other = document.createElement('option');
        other.value = 'other';
        other.textContent = 'Other (please specify)';
        select.appendChild(other);
      }
      select.value = names.indexOf(current) !== -1 || current === 'other' ? current : '';
      select.dispatchEvent(new Event('change'));
    };
    category.addEventListener('change', fill);
    fill();
  });

  // Post a Listing: parts that depend on the listing type (sale, donate, exchange, wanted).
  // data-ex-show-for="donate" shows only for those types, data-ex-hide-for="donate" hides for them;
  // the fields of a hidden part are disabled (a donation sends no price).
  document.querySelectorAll('form').forEach(function (form) {
    var radios = form.querySelectorAll('input[name="listing_type"]');
    var parts = form.querySelectorAll('[data-ex-show-for], [data-ex-hide-for]');
    if (!radios.length || !parts.length) return;
    // Texts and placeholders for each type: data-ex-text + data-text-{type}, data-ex-ph + data-ph-{type}
    // (without one for the type, the original text / placeholder)
    var texts = form.querySelectorAll('[data-ex-text]');
    var placeholders = form.querySelectorAll('[data-ex-ph]');
    texts.forEach(function (el) { el.dataset.textDefault = el.textContent; });
    placeholders.forEach(function (el) { el.dataset.phDefault = el.getAttribute('placeholder') || ''; });

    var apply = function () {
      var checked = form.querySelector('input[name="listing_type"]:checked');
      var type = checked ? checked.value : '';
      parts.forEach(function (part) {
        var show = part.hasAttribute('data-ex-show-for')
          ? part.getAttribute('data-ex-show-for').split(' ').indexOf(type) !== -1
          : part.getAttribute('data-ex-hide-for').split(' ').indexOf(type) === -1;
        part.classList.toggle('d-none', !show);
        part.querySelectorAll('input, select, textarea').forEach(function (field) { field.disabled = !show; });
      });
      texts.forEach(function (el) {
        el.textContent = el.getAttribute('data-text-' + type) || el.dataset.textDefault;
      });
      placeholders.forEach(function (el) {
        el.setAttribute('placeholder', el.getAttribute('data-ph-' + type) || el.dataset.phDefault);
      });
      // ("Any" condition is a Wanted request's only: back to Good for the others)
      var anyCondition = form.querySelector('input[name="condition"][value="any"]');
      if (anyCondition && anyCondition.checked && type !== 'wanted') {
        var good = form.querySelector('input[name="condition"][value="good"]');
        if (good) good.checked = true;
      }
      form.dispatchEvent(new Event('ex:type-changed'));
    };
    radios.forEach(function (radio) { radio.addEventListener('change', apply); });
    apply();
  });

  // Post a Listing, For Sale: "Delivery Charges" shows for Shipping / Both; the amount only when the
  // buyer pays, with the total (selling price + delivery charge)
  document.querySelectorAll('.js-ex-delivery-charges').forEach(function (box) {
    var form = box.closest('form');
    if (!form) return;
    var amount = box.querySelector('.js-ex-delivery-amount');
    var charge = box.querySelector('input[name="delivery_charge"]');
    var total = box.querySelector('.js-ex-delivery-total');
    var price = form.querySelector('input[name="price"]');
    var rupees = function (n) { return '\u20b9' + Math.round(n).toLocaleString('en-IN'); };
    var courier = box.hasAttribute('data-ex-courier');
    var apply = function () {
      var show;
      if (courier) {
        // Donate / Request form: for Courier / Shipping
        var handover = form.querySelector('input[name="handover"]:checked');
        show = !!handover && handover.value === 'courier';
      } else {
        var type = form.querySelector('input[name="listing_type"]:checked');
        var delivery = form.querySelector('input[name="delivery"]:checked');
        show = type && type.value === 'sale' && delivery && delivery.value !== 'pickup';
      }
      box.classList.toggle('d-none', !show);
      box.querySelectorAll('input').forEach(function (field) { field.disabled = !show; });
      var paidBy = box.querySelector('input[name="delivery_paid_by"]:checked');
      var buyerPays = show && paidBy && paidBy.value === 'buyer';
      amount.classList.toggle('d-none', !buyerPays);
      charge.disabled = !buyerPays;
      charge.required = buyerPays;
      if (!total) return;
      var p = parseFloat(price && price.value), c = parseFloat(charge.value);
      total.textContent = buyerPays && p >= 0 && c > 0
        ? 'Buyer pays ' + rupees(p) + ' + ' + rupees(c) + ' delivery = ' + rupees(p + c)
        : '';
    };
    form.addEventListener('change', apply);
    form.addEventListener('input', function (event) {
      if (event.target === charge || event.target === price) apply();
    });
    form.addEventListener('ex:type-changed', apply);
    apply();
  });

  // Location: State (a dropdown from the states table), City (Google's city suggestions, which also
  // fill State and PIN) and "Use my current location" (the phone's GPS, named by OpenStreetMap as
  // the header does). Names from Google / OpenStreetMap are matched to the dropdown's.
  document.querySelectorAll('.js-ex-location').forEach(function (row) {
    var section = row.closest('section') || document;
    var stateSelect = row.querySelector('.js-ex-state');
    var cityInput = row.querySelector('.js-ex-city');
    var pinInput = row.querySelector('.js-ex-pin');
    var detectButton = section.querySelector('.js-ex-detect-location');
    if (!stateSelect || !cityInput) return;

    var aliases = {
      'orissa': 'odisha',
      'pondicherry': 'puducherry',
      'national capital territory of delhi': 'delhi',
      'new delhi': 'delhi',
      'dadra and nagar haveli': 'dadra and nagar haveli and daman and diu',
      'daman and diu': 'dadra and nagar haveli and daman and diu',
      'andaman and nicobar': 'andaman and nicobar islands',
    };
    var normalise = function (name) {
      var value = String(name || '').toLowerCase().replace(/&/g, 'and').replace(/^nct of /, '').replace(/[^a-z ]/g, ' ').replace(/\s+/g, ' ').trim();
      return aliases[value] || value;
    };
    var setState = function (name) {
      var wanted = normalise(name);
      if (!wanted) return;
      var match = Array.prototype.find.call(stateSelect.options, function (option) {
        return option.value && normalise(option.value) === wanted;
      });
      if (match) stateSelect.value = match.value;
    };
    var setPin = function (pin) {
      var digits = String(pin || '').replace(/\D/g, '');
      if (pinInput && digits.length === 6) pinInput.value = digits;
    };

    // Google's city suggestions, once the Maps script (loaded by the layout) is ready
    var tries = 0;
    var bindCities = function () {
      var places = window.SoilnWaterGooglePlaces;
      if (places && window.google && google.maps && google.maps.places) {
        places.bindAutocomplete(cityInput, {
          preferLegacy: true,
          types: ['(cities)'],
          onPlaceChanged: function (place) {
            cityInput.value = places.getCity(place) || places.getPlaceName(place) || cityInput.value;
            setState(places.getState(place));
            setPin(places.getPincode(place));
          },
        });
        return;
      }
      if (++tries < 40) setTimeout(bindCities, 400);
    };
    bindCities();

    if (!detectButton) return;
    var label = detectButton.querySelector('span');
    var idleText = label ? label.textContent : '';
    var busy = function (on) {
      detectButton.disabled = on;
      if (label) label.textContent = on ? 'Detecting your location…' : idleText;
    };
    detectButton.addEventListener('click', function () {
      if (!navigator.geolocation) {
        showToast('Your browser cannot share its location. Please choose your state and city.');
        return;
      }
      busy(true);
      navigator.geolocation.getCurrentPosition(function (position) {
        var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&lat='
          + encodeURIComponent(position.coords.latitude) + '&lon=' + encodeURIComponent(position.coords.longitude);
        fetch(url, { headers: { Accept: 'application/json' } })
          .then(function (response) { return response.ok ? response.json() : null; })
          .then(function (payload) {
            var address = (payload && payload.address) || {};
            setState(address.state || address.region);
            cityInput.value = address.city || address.town || address.village || address.county || address.state_district || cityInput.value;
            setPin(address.postcode);
            showToast('Location filled in. Please check it.');
          })
          .catch(function () { showToast('Could not find your location. Please choose your state and city.'); })
          .then(function () { busy(false); });
      }, function () {
        busy(false);
        showToast('Location access was blocked. Please choose your state and city.');
      }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 300000 });
    });
  });

  // Static forms: nothing is saved yet
  document.querySelectorAll('.js-ex-form').forEach(function (form) {
    // Contact preference: one or both, never none
    var contactGroup = form.querySelector('.js-ex-contact-options');
    var contactError = form.querySelector('.js-ex-contact-error');
    var contactChosen = function () {
      return !contactGroup || contactGroup.querySelectorAll('input[type="checkbox"]:checked').length > 0;
    };
    if (contactGroup) {
      contactGroup.addEventListener('change', function () {
        if (contactError && contactChosen()) contactError.classList.add('d-none');
      });
    }

    // The "I confirm…" box: required
    var confirmBox = form.querySelector('.js-ex-confirm');
    var confirmError = form.querySelector('.js-ex-confirm-error');
    if (confirmBox) {
      confirmBox.addEventListener('change', function () {
        if (confirmError && confirmBox.checked) confirmError.classList.add('d-none');
      });
    }

    // "SoilnWater is only a platform…": required too
    var termsBox = form.querySelector('.js-ex-terms');
    var termsError = form.querySelector('.js-ex-terms-error');
    if (termsBox) {
      termsBox.addEventListener('change', function () {
        if (termsError && termsBox.checked) termsError.classList.add('d-none');
      });
    }

    // "Show Phone Number": the phone field, shown and required only then
    var phoneBox = form.querySelector('.js-ex-don-phone');
    var phoneInput = phoneBox ? phoneBox.querySelector('input') : null;
    var phoneError = form.querySelector('.js-ex-phone-error');
    var wantsPhone = function () {
      var chosen = form.querySelector('input[name="contact_preference"]:checked');
      var call = form.querySelector('input[name="contact[]"][value="call"]');
      return (!!chosen && chosen.value === 'phone') || (!!call && call.checked);
    };
    var phoneValid = function () {
      return /^[6-9][0-9]{9}$/.test(phoneInput.value.replace(/\D/g, ''));
    };
    if (phoneBox && phoneInput) {
      var syncPhone = function () {
        var show = wantsPhone();
        phoneBox.classList.toggle('d-none', !show);
        phoneInput.disabled = !show;
        phoneInput.required = show;
        if (!show && phoneError) phoneError.classList.add('d-none');
      };
      form.querySelectorAll('input[name="contact_preference"], input[name="contact[]"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          syncPhone();
          if (wantsPhone() && !phoneInput.value) phoneInput.focus();
        });
      });
      phoneInput.addEventListener('input', function () {
        phoneInput.value = phoneInput.value.replace(/[^0-9]/g, '').slice(0, 10);
        if (phoneError && phoneValid()) phoneError.classList.add('d-none');
        phoneInput.classList.remove('is-invalid');
      });
      syncPhone();
    }

    // "Donation For: Other": the text box (required) only while Other is chosen
    var forOtherBox = form.querySelector('.js-ex-for-other');
    var forOtherInput = forOtherBox ? forOtherBox.querySelector('input') : null;
    var forOtherError = form.querySelector('.js-ex-for-other-error');
    var forOtherMissing = function () {
      var chosen = form.querySelector('input[name="donation_for"]:checked');
      return !!forOtherInput && !!chosen && chosen.value === 'other' && forOtherInput.value.trim() === '';
    };
    if (forOtherBox && forOtherInput) {
      var syncForOther = function (focus) {
        var chosen = form.querySelector('input[name="donation_for"]:checked');
        var show = !!chosen && chosen.value === 'other';
        forOtherBox.classList.toggle('d-none', !show);
        forOtherInput.disabled = !show;
        forOtherInput.required = show;
        if (!show && forOtherError) forOtherError.classList.add('d-none');
        if (show && focus) forOtherInput.focus();
      };
      form.querySelectorAll('input[name="donation_for"]').forEach(function (radio) {
        radio.addEventListener('change', function () { syncForOther(true); });
      });
      forOtherInput.addEventListener('input', function () {
        forOtherInput.classList.remove('is-invalid');
        if (forOtherError && forOtherInput.value.trim() !== '') forOtherError.classList.add('d-none');
      });
      syncForOther(false);
    }

    // Request from a school / NGO: its name (required)
    var orgBox = form.querySelector('.js-ex-requester-name');
    var orgInput = orgBox ? orgBox.querySelector('input') : null;
    var orgNeeded = function () {
      var chosen = form.querySelector('input[name="donation_for"]:checked');
      return form.dataset.mode === 'request' && !!chosen && (chosen.value === 'school' || chosen.value === 'ngo');
    };
    if (orgBox && orgInput) {
      var orgLabel = orgBox.querySelector('.js-ex-requester-label');
      var syncOrg = function () {
        var show = orgNeeded();
        var chosen = form.querySelector('input[name="donation_for"]:checked');
        orgBox.classList.toggle('d-none', !show);
        orgInput.disabled = !show;
        orgInput.required = show;
        if (orgLabel && chosen) orgLabel.textContent = chosen.value === 'ngo' ? 'Name of the NGO / Organisation' : 'Name of the School / College';
        orgInput.placeholder = chosen && chosen.value === 'ngo' ? 'e.g. Asha Foundation, Dehradun' : 'e.g. Govt. Inter College, Sahaspur';
      };
      form.addEventListener('change', syncOrg);
      form.addEventListener('ex:mode-changed', syncOrg);
      orgInput.addEventListener('input', function () { orgInput.classList.remove('is-invalid'); });
      syncOrg();
    }

    // Request: verification documents (up to 3; JPG, PNG or PDF; 5 MB each)
    var docsInput = form.querySelector('.js-ex-req-docs');
    var docsError = form.querySelector('.js-ex-req-docs-error');
    var docsProblem = function () {
      if (!docsInput || docsInput.disabled || !docsInput.files) return '';
      if (docsInput.files.length > 3) return 'You can add up to 3 documents.';
      for (var i = 0; i < docsInput.files.length; i++) {
        var file = docsInput.files[i];
        if (!/\.(jpe?g|png|pdf)$/i.test(file.name)) return 'Documents must be JPG, PNG or PDF files.';
        if (file.size > 5 * 1024 * 1024) return 'Each document must be 5 MB or smaller.';
      }
      return '';
    };
    var showDocsProblem = function () {
      var problem = docsProblem();
      if (docsError) {
        docsError.classList.toggle('d-none', !problem);
        docsError.querySelector('span').textContent = problem;
      }
      if (docsInput) docsInput.classList.toggle('is-invalid', !!problem);
      return problem;
    };
    if (docsInput) docsInput.addEventListener('change', showDocsProblem);

    // Request: the reason (required, at least 10 characters)
    var reasonInput = form.querySelector('textarea[name="request_reason"]');
    var reasonMissing = function () {
      return !!reasonInput && !reasonInput.disabled && reasonInput.value.trim().length < 10;
    };
    if (reasonInput) reasonInput.addEventListener('input', function () { reasonInput.classList.remove('is-invalid'); });

    // For Sale: the selling price can never be more than the original price (when one is given);
    // said under the prices as soon as it is typed, and checked again on submit (and by the server)
    var priceInput = form.querySelector('input[name="price"]');
    var originalInput = form.querySelector('input[name="original_price"]');
    var priceError = form.querySelector('.js-ex-price-error');
    var priceTooHigh = function () {
      var sale = form.querySelector('input[name="listing_type"]:checked');
      if (!priceInput || !originalInput || (sale && sale.value !== 'sale')) return false;
      var price = parseFloat(priceInput.value);
      var original = parseFloat(originalInput.value);
      return original > 0 && price > original;
    };
    var showPriceProblem = function () {
      var tooHigh = priceTooHigh();
      if (priceInput) priceInput.classList.toggle('is-invalid', tooHigh);
      if (priceError) priceError.classList.toggle('d-none', !tooHigh);
      return tooHigh;
    };
    [priceInput, originalInput].forEach(function (input) {
      if (input) input.addEventListener('input', showPriceProblem);
    });
    form.querySelectorAll('input[name="listing_type"]').forEach(function (radio) {
      radio.addEventListener('change', showPriceProblem);
    });

    // "Show my listing for N days": the date it is shown until (counted from approval, so "about"),
    // and 1 to the most days allowed, or empty for the usual time
    var showDaysInput = form.querySelector('.js-ex-show-days');
    var showUntil = form.querySelector('.js-ex-show-until');
    var showDaysError = form.querySelector('.js-ex-show-days-error');
    var showDaysProblem = function () {
      if (!showDaysInput || showDaysInput.value.trim() === '') return false;
      var days = Number(showDaysInput.value);
      var max = parseInt(showDaysInput.getAttribute('max'), 10) || 365;
      return !(Number.isInteger(days) && days >= 1 && days <= max);
    };
    var updateShowDays = function () {
      if (!showDaysInput) return false;
      var problem = showDaysProblem();
      showDaysInput.classList.toggle('is-invalid', problem);
      if (showDaysError) showDaysError.classList.toggle('d-none', !problem);
      if (showUntil) {
        var days = Number(showDaysInput.value);
        if (showDaysInput.value.trim() === '' || problem) {
          showUntil.textContent = showUntil.dataset.usual || '';
        } else {
          var until = new Date();
          until.setDate(until.getDate() + days);
          showUntil.textContent = 'Shown for ' + days + (days === 1 ? ' day' : ' days') + ' after approval: until about '
            + until.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) + '.';
        }
      }
      return problem;
    };
    if (showDaysInput) showDaysInput.addEventListener('input', updateShowDays);

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var firstProblem = null;
      var problemText = '';
      if (showPriceProblem()) {
        firstProblem = priceInput;
        problemText = 'The selling price cannot be more than the original price.';
      }
      if (!firstProblem && updateShowDays()) {
        firstProblem = showDaysInput;
        problemText = 'Enter how many days to show your listing (1 to ' + showDaysInput.getAttribute('max') + '), or leave it empty.';
      }
      if (!firstProblem && reasonMissing()) {
        reasonInput.classList.add('is-invalid');
        firstProblem = reasonInput;
        problemText = 'Please tell us why you need these items (at least 10 characters).';
      }
      if (!firstProblem && orgInput && orgNeeded() && orgInput.value.trim() === '') {
        orgInput.classList.add('is-invalid');
        firstProblem = orgInput;
        problemText = 'Please enter the name of the school, college or NGO.';
      }
      if (!firstProblem && showDocsProblem()) {
        firstProblem = docsInput;
        problemText = docsProblem();
      }
      if (forOtherMissing()) {
        if (forOtherError) forOtherError.classList.remove('d-none');
        forOtherInput.classList.add('is-invalid');
        firstProblem = firstProblem || forOtherInput;
      }
      if (phoneInput && wantsPhone() && !phoneValid()) {
        if (phoneError) phoneError.classList.remove('d-none');
        phoneInput.classList.add('is-invalid');
        firstProblem = firstProblem || phoneInput;
      }
      if (!contactChosen()) {
        if (contactError) contactError.classList.remove('d-none');
        firstProblem = firstProblem || contactGroup;
      }
      if (termsBox && !termsBox.checked) {
        if (termsError) termsError.classList.remove('d-none');
        if (!firstProblem) problemText = 'Please accept that SoilnWater is only a platform connecting members.';
        firstProblem = firstProblem || termsBox;
      }
      if (confirmBox && !confirmBox.checked) {
        if (confirmError) confirmError.classList.remove('d-none');
        firstProblem = firstProblem || confirmBox;
      }
      if (firstProblem) {
        firstProblem.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showToast(problemText || (firstProblem === confirmBox
          ? 'Please tick the confirmation box before submitting.'
          : (firstProblem === forOtherInput ? 'Please say who it is for.'
            : (firstProblem === phoneInput ? 'Please enter a valid 10-digit mobile number.' : 'Choose at least one way to be contacted.'))));
        return;
      }
      if (form.hasAttribute('data-ex-submit')) {
        sendForm(form);
        return;
      }
      showToast(form.dataset.exMessage || 'Thanks! This form will be live soon.');
    });
    // Save as Draft: the filled-in fields are kept in this browser (not the photos) and filled back
    // in on the next visit; cleared once the listing is submitted
    var draftKey = form.dataset.exDraft ? 'ex-draft:' + form.dataset.exDraft : null;
    form.querySelectorAll('.js-ex-draft').forEach(function (button) {
      button.addEventListener('click', function () {
        if (!draftKey || !window.localStorage) { showToast('Your browser cannot keep a draft.'); return; }
        var values = {};
        form.querySelectorAll('input, select, textarea').forEach(function (el) {
          if (!el.name || el.type === 'file' || el.type === 'hidden' || el.name === '_token') return;
          if (el.type === 'radio') { if (el.checked) values[el.name] = el.value; return; }
          if (el.type === 'checkbox') {
            values[el.name] = values[el.name] || [];
            if (el.checked) values[el.name].push(el.value);
            return;
          }
          values[el.name] = el.value;
        });
        try {
          localStorage.setItem(draftKey, JSON.stringify(values));
          showToast('Draft saved on this device (photos are not kept). It will be filled in next time you open this page.');
        } catch (e) {
          showToast('Could not save the draft.');
        }
      });
    });
    if (draftKey && window.localStorage && localStorage.getItem(draftKey)) {
      try {
        var draft = JSON.parse(localStorage.getItem(draftKey)) || {};
        var setField = function (name) {
          var value = draft[name];
          form.querySelectorAll('[name="' + name + '"]').forEach(function (el) {
            if (el.type === 'radio') el.checked = el.value === value;
            else if (el.type === 'checkbox') el.checked = Array.isArray(value) && value.indexOf(el.value) !== -1;
            else el.value = value;
          });
        };
        // (the type and category first: they decide the other fields and the subcategories)
        ['listing_type', 'category'].forEach(function (name) {
          if (name in draft) { setField(name); var first = form.querySelector('[name="' + name + '"]'); if (first) first.dispatchEvent(new Event('change', { bubbles: true })); }
        });
        Object.keys(draft).forEach(function (name) {
          if (name === 'listing_type' || name === 'category') return;
          setField(name);
          var el = form.querySelector('[name="' + name + '"]');
          if (el) el.dispatchEvent(new Event(el.tagName === 'SELECT' || el.type === 'radio' || el.type === 'checkbox' ? 'change' : 'input', { bubbles: true }));
        });
        form.querySelectorAll('input[name="listing_type"]:checked').forEach(function (el) { el.dispatchEvent(new Event('change', { bubbles: true })); });
        showToast('Your saved draft has been filled in. Please add the photos again.');
      } catch (e) { /* (an unreadable draft is ignored) */ }
    }
  });

  // Save (favourite) buttons: data-ex-save="kind:id"; a visitor is asked to sign in first
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-ex-save]');
    if (!button) return;
    event.preventDefault();
    if (document.body.dataset.exSignedIn !== '1' && !button.closest('[data-ex-signed-in="1"]') && button.dataset.exSignedIn !== '1') {
      askToSignIn();
      return;
    }
    var parts = button.dataset.exSave.split(':');
    var data = new FormData();
    data.append('kind', parts[0]);
    data.append('id', parts[1]);
    button.disabled = true;
    postJson(button.dataset.exUrl, data)
      .then(function (result) {
        if (result.status === 401) { askToSignIn(); return; }
        var saved = !!(result.payload && result.payload.saved);
        document.querySelectorAll('[data-ex-save="' + button.dataset.exSave + '"]').forEach(function (other) {
          other.classList.toggle('is-on', saved);
          other.setAttribute('aria-pressed', saved ? 'true' : 'false');
          var icon = other.querySelector('i');
          if (icon) icon.className = (saved ? 'fa-solid' : 'fa-regular') + ' fa-bookmark';
          var label = other.querySelector('.js-ex-save-label');
          if (label) label.textContent = saved ? 'Saved' : 'Save';
        });
        showToast((result.payload && result.payload.message) || (saved ? 'Saved.' : 'Removed.'));
      })
      .catch(function () { showToast('Could not reach the server. Please try again.'); })
      .then(function () { button.disabled = false; });
  });

  // Share: the phone's share sheet, else the link is copied
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-ex-share]');
    if (!button) return;
    event.preventDefault();
    var url = button.dataset.exShare;
    var title = button.dataset.exShareTitle || document.title;
    if (navigator.share) {
      navigator.share({ title: title, url: url }).catch(function () {});
      return;
    }
    var copied = function () { showToast('Link copied. Share it on WhatsApp, email or anywhere.'); };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(copied, function () { window.prompt('Copy this link:', url); });
    } else {
      window.prompt('Copy this link:', url);
    }
  });

  // Report listing: the popup's form (a visitor is asked to sign in first)
  document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-ex-report-open]');
    if (!button) return;
    event.preventDefault();
    if (button.dataset.exSignedIn !== '1') { askToSignIn(); return; }
    var modal = document.getElementById('exReportModal');
    if (modal && window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(modal).show();
  });
  document.querySelectorAll('.js-ex-report-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var button = form.querySelector('[type="submit"]');
      if (!form.querySelector('[name="reason"]:checked')) { showToast('Please choose why you are reporting it.'); return; }
      if (button) button.disabled = true;
      postJson(form.action, new FormData(form))
        .then(function (result) {
          var payload = result.payload || {};
          if (result.status === 401) { askToSignIn(); return; }
          if (result.status === 422) { showToast(payload.message || 'Please check the form.'); return; }
          showToast(payload.message || 'Thank you. Our team will check this listing.');
          var modal = document.getElementById('exReportModal');
          if (modal && window.bootstrap && bootstrap.Modal) bootstrap.Modal.getOrCreateInstance(modal).hide();
          form.reset();
        })
        .catch(function () { showToast('Could not reach the server. Please try again.'); })
        .then(function () { if (button) button.disabled = false; });
    });
  });

  function postJson(url, data) {
    var token = document.querySelector('meta[name="csrf-token"]');
    if (token && !data.has('_token')) data.append('_token', token.content);
    return fetch(url, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    }).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (payload) {
        return { status: response.status, payload: payload };
      });
    });
  }

  // Platform Chat on a listing page: opens (or reopens) the member's private chat with the lister
  // in the SoilnWater Chat widget; the chat's own page if the widget is not on this page.
  // (one listener for the page, so it works on the cards that load as the visitor scrolls too)
  document.addEventListener('click', function (event) {
    var button = event.target.closest('.js-ex-platform-chat-start');
    if (!button) return;
    if (button.dataset.signedIn !== '1') {
      var text = document.querySelector('#exSignInModal .ex-signin__text');
      if (text && button.dataset.signinText) text.textContent = button.dataset.signinText;
      askToSignIn();
      return;
    }
    if (button.disabled) return;
    button.disabled = true;
    button.classList.add('is-busy');
    postJson(button.dataset.url, new FormData())
      .then(function (result) {
        var payload = result.payload || {};
        if (result.status === 401 || result.status === 419) { window.location.reload(); return; }
        if (result.status >= 400 || !payload.topic_id) {
          showToast(payload.message || 'Could not open the chat. Please try again.');
          return;
        }
        var widget = window.soilnwaterDiscussionWidget;
        if (widget && typeof widget.openTopic === 'function') {
          widget.openTopic(payload.topic_id);
        } else if (payload.url) {
          window.location.href = payload.url;
        }
      })
      .catch(function () { showToast('Could not reach the server. Please try again.'); })
      .then(function () { button.disabled = false; button.classList.remove('is-busy'); });
  });

  // A visitor who is not signed in: the "Please sign in first" popup (Bootstrap modal)
  function askToSignIn() {
    var modal = document.getElementById('exSignInModal');
    if (modal && window.bootstrap && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modal).show();
      return;
    }
    if (window.confirm('Please sign in first to submit this form. Go to the sign-in page?')) {
      window.location.href = '/login';
    }
  }

  // Server errors: mark the fields and say what is wrong
  function clearErrors(form) {
    form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
    form.querySelectorAll('.js-ex-server-error').forEach(function (el) { el.remove(); });
  }
  function showErrors(form, errors) {
    var first = null;
    Object.keys(errors).forEach(function (key) {
      var name = key.replace(/\.\d+$/, '');
      var field = form.querySelector('[name="' + name + '"]') || form.querySelector('[name="' + name + '[]"]');
      var anchor = field ? (field.closest('.ex-radio-grid, .ex-type-grid, .ex-qty, .ex-editor, .js-ex-photos') || field) : null;
      if (key.indexOf('photos') === 0) anchor = form.querySelector('.js-ex-photos');
      if (!anchor) return;
      if (field && field.matches('input[type="text"], input[type="number"], select, textarea')) field.classList.add('is-invalid');
      if (!anchor.parentElement.querySelector('.js-ex-server-error')) {
        var note = document.createElement('div');
        note.className = 'text-danger small mt-1 js-ex-server-error';
        note.textContent = errors[key][0];
        anchor.insertAdjacentElement('afterend', note);
      }
      first = first || anchor;
    });
    if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  // fee (optional): the payment for this For Sale listing from the popup (edu-seller-membership.js):
  // its fields, sent with the listing, and the popup's done / fail / close
  function sendForm(form, fee) {
    if (form.dataset.exSignedIn !== '1') {
      askToSignIn();
      return;
    }
    var button = form.querySelector('.js-ex-submit');
    if (button && button.disabled) return;

    // For Sale without the seller membership: the payment popup first (pay for this listing, or
    // take the membership)
    var chosenType = form.querySelector('input[name="listing_type"]:checked');
    if (!fee && chosenType && chosenType.value === 'sale' && form.dataset.exSellAccess && form.dataset.exSellAccess !== 'paid') {
      // (what this listing costs: nothing at all, e.g. only the high price charge is on and the price
      // is within the limit, then it is sent as it is)
      var listingQuote = window.exSellingFee && window.exSellingFee.quoteFor ? window.exSellingFee.quoteFor(form) : null;
      if (!listingQuote || !listingQuote.payPerPost || listingQuote.total > 0) {
        askForSellingFee(form, listingQuote);
        return;
      }
    }

    var data = new FormData(form);
    data.delete('photos[]');
    form.querySelectorAll('.js-ex-thumb').forEach(function (thumb) {
      if (thumb.exFile) data.append('photos[]', thumb.exFile, thumb.exFile.name);
    });
    if (fee) {
      Object.keys(fee.fields).forEach(function (key) {
        if (fee.fields[key]) data.append(key, fee.fields[key]);
      });
    }
    clearErrors(form);
    var sent = false;
    if (button) { button.disabled = true; button.classList.add('is-busy'); }

    fetch(form.action, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (payload) {
          return { status: response.status, payload: payload };
        });
      })
      .then(function (result) {
        var payload = result.payload || {};
        if (result.status === 401) { if (fee) fee.close(); askToSignIn(); return; }
        if (result.status === 419) {
          if (fee) fee.fail('This page has expired. Please refresh it and try again.');
          else showToast('This page has expired. Please refresh it and try again.');
          return;
        }
        if (payload.fee_quote && window.exSellingFee && window.exSellingFee.setQuote) window.exSellingFee.setQuote(payload.fee_quote);
        if (result.status === 402 && payload.fee_required) {
          if (fee) { fee.fail(payload.message); return; }
          form.dataset.exSellAccess = payload.fee_state || 'can_submit';
          askForSellingFee(form, payload.fee_quote);
          return;
        }
        if (result.status === 422) {
          var errors = payload.errors || {};
          if (fee) {
            // (the payment's own problems stay in the popup; the listing's go back to the form)
            var feeKey = Object.keys(errors).filter(function (key) { return key.indexOf('fee_') === 0; })[0];
            if (feeKey) { fee.fail(errors[feeKey][0]); return; }
            fee.close();
          }
          showErrors(form, errors);
          showToast(payload.message || 'Please check the highlighted fields.');
          return;
        }
        if (result.status >= 200 && result.status < 300) {
          if (fee) fee.done();
          showToast(payload.message || 'Thanks! Your listing was sent for review.');
          if (form.dataset.exDraft && window.localStorage) localStorage.removeItem('ex-draft:' + form.dataset.exDraft);
          if (payload.redirect) {
            sent = true; // keep the button off while the page moves on
            setTimeout(function () { window.location.href = payload.redirect; }, 1200);
          }
          return;
        }
        if (fee) fee.fail(payload.message);
        else showToast(payload.message || 'Something went wrong. Please try again.');
      })
      .catch(function () {
        if (fee) fee.fail('Could not reach the server. Please check your connection and try again.');
        else showToast('Could not reach the server. Please check your connection and try again.');
      })
      .then(function () { if (button && !sent) { button.disabled = false; button.classList.remove('is-busy'); } });
  }

  // The For Sale payment popup (partials/selling-fee-modal, edu-seller-membership.js): pay for this
  // listing (sent with it), or take the membership (the listing is kept as a draft meanwhile)
  function askForSellingFee(form, listingQuote) {
    var draftButton = form.querySelector('.js-ex-draft');
    if (draftButton) draftButton.click();
    if (window.exSellingFee) {
      window.exSellingFee.open(function (fields, popup) {
        sendForm(form, { fields: fields, done: popup.done, fail: popup.fail, close: popup.close });
      }, listingQuote);
    } else {
      showToast('Please pay for this listing to post it For Sale. Please refresh the page and try again.');
    }
  }
})();
