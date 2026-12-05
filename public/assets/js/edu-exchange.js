/* Edu Exchange pages: static behaviour only (no saving yet). */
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

    function addFiles(files) {
      Array.prototype.forEach.call(files, function (file) {
        if (!/^image\/(jpeg|png)$/.test(file.type)) return;
        var thumb = document.createElement('div');
        thumb.className = 'ex-thumb js-ex-thumb';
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
      form.querySelectorAll('[data-donate][data-request]').forEach(function (el) {
        el.textContent = el.dataset[mode];
      });
    }
    bar.addEventListener('click', function (event) {
      var button = event.target.closest('.ex-switch__btn');
      if (button) apply(button.dataset.mode);
    });
    if (form && form.dataset.mode) apply(form.dataset.mode);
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

  // Post a Listing: parts that depend on the listing type (sale, donate, exchange, wanted).
  // data-ex-show-for="donate" shows only for those types, data-ex-hide-for="donate" hides for them;
  // the fields of a hidden part are disabled (a donation sends no price).
  document.querySelectorAll('form').forEach(function (form) {
    var radios = form.querySelectorAll('input[name="listing_type"]');
    var parts = form.querySelectorAll('[data-ex-show-for], [data-ex-hide-for]');
    if (!radios.length || !parts.length) return;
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
    };
    radios.forEach(function (radio) { radio.addEventListener('change', apply); });
    apply();
  });

  // Static forms: nothing is saved yet
  document.querySelectorAll('.js-ex-form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      showToast(form.dataset.exMessage || 'Thanks! This form will be live soon.');
    });
    form.querySelectorAll('.js-ex-draft').forEach(function (button) {
      button.addEventListener('click', function () { showToast('Draft saving will be available soon.'); });
    });
  });
})();
