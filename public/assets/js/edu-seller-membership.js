/* Edu Exchange's For Sale payment popup (partials/selling-fee-modal), wherever it is on the page:
   - the book seller dashboard: the seller membership, opened once per login (data-ex-auto-open) and
     from the membership card (.js-ex-membership-open)
   - Post a Listing (edu-exchange.js) and a book seller's Books & Uniforms page (institute-materials.js):
     window.exSellingFee.open(onPost) when a For Sale item is submitted without the membership.
   Two plans: "post" pays for this one listing (the screenshot goes with the listing: onPost gets the
   payment fields and the popup's callbacks), "membership" is a seller membership plan picked in the
   popup (plan_id; its proof goes to EduSellerFeeController for an admin to verify).
   What a listing costs (the fee per listing, and the high price charge: for a New item, a percentage
   of the selling price when it is more than the set limit of the original price / MRP) is worked out here the
   same way as EduListingFee::quote(), from the form's data-ex-fee-rules; the server checks it again. */
(function () {
  'use strict';

  function round(value, places) {
    var factor = Math.pow(10, places);
    return Math.round((value + Number.EPSILON) * factor) / factor;
  }
  function money(amount) {
    return '\u20B9' + Number(amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function percent(value) {
    return String(round(Number(value) || 0, 2)) + '%';
  }
  function rulesOf(form) {
    try { return form && form.dataset.exFeeRules ? JSON.parse(form.dataset.exFeeRules) : null; } catch (e) { return null; }
  }

  // The item's condition: the checked radio, or the select, marked data-ex-fee-condition
  function conditionOf(form) {
    var checked = form.querySelector('input[data-ex-fee-condition]:checked');
    if (checked) return checked.value;
    var select = form.querySelector('select[data-ex-fee-condition]');
    return select ? select.value : '';
  }

  // The high price charge for this price (null: none). New items only (EduListingFee::MARKUP_CONDITION).
  function markupCharge(rules, price, original, condition) {
    var markup = rules && rules.markup;
    if (!markup || !markup.active || condition !== 'new') return null;
    // (charged when the selling price is more than limit × the original price, e.g. 0.60 × ₹300 = ₹180)
    if (!(price > 0) || !(original > 0) || round(price, 2) <= round(original * markup.limit / 100, 2)) return null;
    return { charge: round(price * markup.percent / 100, 2), percent: markup.percent, limit: markup.limit, share: round(price / original * 100, 1) };
  }

  // What someone without the membership pays to post this item For Sale
  function quote(rules, price, original, condition) {
    price = parseFloat(price) || 0;
    original = parseFloat(original) || 0;
    var lines = [];
    if (rules && !rules.member && rules.available) {
      if (rules.required) lines.push({ key: 'listing', label: 'Fee for this listing', detail: null, amount: Number(rules.amount) });
      var markup = markupCharge(rules, price, original, condition);
      if (markup) {
        lines.push({
          key: 'markup',
          label: 'High price charge: ' + percent(markup.percent) + ' of the selling price ' + money(price),
          detail: 'The selling price is ' + percent(markup.share) + ' of the original price ' + money(original) + ' (more than ' + percent(markup.limit) + ')',
          amount: markup.charge,
        });
      }
    }
    var total = round(lines.reduce(function (sum, line) { return sum + line.amount; }, 0), 2);
    return { total: total, formatted: money(total), lines: lines, payPerPost: !!(rules && rules.available) };
  }

  function quoteFor(form) {
    var rules = rulesOf(form);
    if (!rules) return null;
    var price = form.querySelector('[data-ex-fee-price]');
    var original = form.querySelector('[data-ex-fee-original]');
    return quote(rules, price ? price.value : 0, original ? original.value : 0, conditionOf(form));
  }

  // Under the Selling Price: what the high price charge will be, as soon as the price is past the limit
  document.querySelectorAll('form[data-ex-fee-rules]').forEach(function (form) {
    var rules = rulesOf(form);
    var price = form.querySelector('[data-ex-fee-price]');
    var original = form.querySelector('[data-ex-fee-original]');
    var note = form.querySelector('.js-ex-fee-note');
    var charges = form.querySelector('.js-ex-charges');
    if (!rules || rules.member || !rules.available || !price || !original || !note) return;
    var update = function () {
      var condition = conditionOf(form);
      // The "Posting charges" box at the end of the form: the high price charge and the total
      if (charges) {
        var listingQuote = quote(rules, price.value, original.value, condition);
        var markupLine = listingQuote.lines.filter(function (line) { return line.key === 'markup'; })[0];
        var markupOut = charges.querySelector('.js-ex-charges-markup');
        var totalOut = charges.querySelector('.js-ex-charges-total');
        if (markupOut) markupOut.textContent = markupLine ? money(markupLine.amount) : 'Not applicable';
        if (totalOut) totalOut.textContent = money(listingQuote.total);
      }
      var markup = markupCharge(rules, parseFloat(price.value) || 0, parseFloat(original.value) || 0, condition);
      note.hidden = !markup;
      if (!markup) return;
      note.innerHTML = '<i class="fa-solid fa-circle-info me-1"></i>';
      note.appendChild(document.createTextNode(
        'Your selling price is ' + percent(markup.share) + ' of the original price (more than ' + percent(markup.limit) + '). '
        + 'Without the seller membership, you will be charged ' + percent(markup.percent) + ' of the selling price: ' + money(markup.charge)
        + (rules.required ? ', in addition to the ' + money(rules.amount) + ' fee for this listing.' : '.')
      ));
    };
    ['input', 'change'].forEach(function (type) {
      price.addEventListener(type, update);
      original.addEventListener(type, update);
    });
    // (the charge is for New items only: picking another condition clears it)
    form.querySelectorAll('[data-ex-fee-condition]').forEach(function (field) {
      field.addEventListener('change', update);
    });
    form.addEventListener('reset', function () { setTimeout(update, 0); });
    update();
  });

  window.exSellingFee = { quote: quote, quoteFor: quoteFor, open: function () {}, setQuote: function () {} };

  // My Listings: "Repost" an expired listing. The server says what it costs (402 with the amount):
  // then the payment popup, the same as posting it, and the repost is sent again with the payment.
  function repost(button, fields, callbacks) {
    var data = new FormData();
    var token = document.querySelector('meta[name="csrf-token"]');
    if (token) data.append('_token', token.content);
    Object.keys(fields || {}).forEach(function (key) { if (fields[key]) data.append(key, fields[key]); });
    button.disabled = true;
    return fetch(button.dataset.url, {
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
        button.disabled = false;
        if (result.status === 419) { window.location.reload(); return; }
        if (result.status === 402 && payload.fee_quote && !callbacks) {
          window.exSellingFee.open(function (feeFields, popupCallbacks) {
            repost(button, feeFields, popupCallbacks);
          }, payload.fee_quote);
          return;
        }
        if (result.status === 402 && !callbacks) {
          // (only the seller membership is charged: its plans)
          var membershipButton = document.querySelector('.js-ex-membership-open');
          if (membershipButton) membershipButton.click(); else window.alert(payload.message || 'Please take a seller membership plan first.');
          return;
        }
        if (result.status >= 400) {
          var firstError = payload.errors ? Object.keys(payload.errors).map(function (key) { return payload.errors[key][0]; })[0] : null;
          if (payload.fee_quote) window.exSellingFee.setQuote(payload.fee_quote);
          if (callbacks) callbacks.fail(firstError || payload.message); else window.alert(firstError || payload.message || 'Could not repost it. Please try again.');
          return;
        }
        if (callbacks) callbacks.done();
        window.alert(payload.message || 'Reposted.');
        window.location.reload();
      })
      .catch(function () {
        button.disabled = false;
        if (callbacks) callbacks.fail('Could not reach the server. Please try again.'); else window.alert('Could not reach the server. Please try again.');
      });
  }
  document.querySelectorAll('.js-ex-repost').forEach(function (button) {
    button.addEventListener('click', function () {
      if (!button.disabled) repost(button, null, null);
    });
  });

  var modal = document.getElementById('exSellingFeeModal');
  if (!modal || typeof bootstrap === 'undefined') return;
  var popup = bootstrap.Modal.getOrCreateInstance(modal);

  var form = document.getElementById('exSellingFeeForm');
  var input = document.getElementById('exSellingFeeScreenshot');
  var previewWrap = document.getElementById('exSellingFeePreview');
  var previewImage = document.getElementById('exSellingFeePreviewImage');
  var fileName = document.getElementById('exSellingFeeFileName');
  var alertBox = document.getElementById('exSellingFeeAlert');
  var submit = document.getElementById('exSellingFeeSubmitBtn');
  var submitHtml = submit ? submit.innerHTML : '';
  var token = document.querySelector('meta[name="csrf-token"]');
  var membershipPending = modal.dataset.exMembershipPending === '1';
  var plan = modal.dataset.exPlanFirst || 'membership';
  var onPost = null; // (set by open(): sends the listing with the payment)
  var currentQuote = null; // (what this listing costs, shown in the "This listing" plan)

  var showAlert = function (message, type) {
    if (!alertBox) return;
    alertBox.textContent = message;
    alertBox.className = 'alert alert-' + type;
  };
  var hideAlert = function () {
    if (alertBox) alertBox.className = 'alert d-none';
  };

  // The chosen plan's texts and amounts; the membership's form is hidden while its payment is reviewed
  function showPlan(chosen) {
    plan = chosen;
    modal.querySelectorAll('[data-ex-plan]').forEach(function (el) {
      el.hidden = el.getAttribute('data-ex-plan') !== plan;
    });
    if (form) form.hidden = plan === 'membership' && membershipPending;
    hideAlert();
  }
  modal.querySelectorAll('.js-ex-fee-plan').forEach(function (radio) {
    radio.addEventListener('change', function () { if (radio.checked) showPlan(radio.value); });
  });

  // The membership plan picked: its name and amounts in the payment summary and the QR hint
  function showMembershipPlan() {
    var picked = modal.querySelector('.js-ex-ms-plan:checked');
    if (!picked) return;
    var fill = function (selector, value) {
      modal.querySelectorAll(selector).forEach(function (el) { el.textContent = value; });
    };
    fill('.js-ex-ms-name', picked.dataset.name || '');
    fill('.js-ex-ms-total', picked.dataset.total || '');
    fill('.js-ex-ms-base', picked.dataset.base || '');
    fill('.js-ex-ms-gst', picked.dataset.gst || '');
  }
  modal.querySelectorAll('.js-ex-ms-plan').forEach(function (radio) {
    radio.addEventListener('change', showMembershipPlan);
  });
  showMembershipPlan();

  function resetButton() {
    if (!submit) return;
    submit.disabled = false;
    submit.innerHTML = submitHtml;
    showPlan(plan);
  }

  // The "This listing" plan's amounts: each part of the payment, the total and its GST
  function setQuote(listingQuote) {
    if (!listingQuote) return;
    currentQuote = listingQuote;
    var total = Number(listingQuote.total) || 0;
    modal.querySelectorAll('.js-ex-post-amount').forEach(function (el) { el.textContent = money(total); });
    modal.querySelectorAll('.js-ex-post-gst').forEach(function (el) { el.textContent = money(round(total - total / 1.18, 2)); });
    modal.querySelectorAll('.js-ex-post-lines').forEach(function (box) {
      box.innerHTML = '';
      (listingQuote.lines || []).forEach(function (line) {
        var row = document.createElement('div');
        row.className = 'premium-amount-row';
        var label = document.createElement('span');
        label.textContent = line.label;
        if (line.detail) {
          var detail = document.createElement('small');
          detail.className = 'd-block text-muted';
          detail.textContent = line.detail;
          label.appendChild(detail);
        }
        var amount = document.createElement('span');
        amount.textContent = money(line.amount);
        row.appendChild(label);
        row.appendChild(amount);
        box.appendChild(row);
      });
    });
  }

  window.exSellingFee.setQuote = setQuote;
  /** Opens the popup; onPost(fields, callbacks) sends the listing with its payment ("post" plan) */
  window.exSellingFee.open = function (handler, listingQuote) {
    onPost = typeof handler === 'function' ? handler : null;
    setQuote(listingQuote);
    // (nothing to pay for this listing on its own: only the membership is offered here)
    var postRadio = document.getElementById('exFeePlanPost');
    var membershipRadio = document.getElementById('exFeePlanMembership');
    if (listingQuote && postRadio && !postRadio.checked && listingQuote.total > 0) {
      postRadio.checked = true;
      showPlan('post');
    } else if (listingQuote && listingQuote.payPerPost === false && membershipRadio) {
      membershipRadio.checked = true;
      showPlan('membership');
    }
    popup.show();
  };

  // "Take membership" / "View membership plans": the popup on the membership (its plans)
  document.querySelectorAll('.js-ex-membership-open').forEach(function (button) {
    button.addEventListener('click', function () {
      var membershipRadio = document.getElementById('exFeePlanMembership');
      if (membershipRadio && !membershipRadio.checked) {
        membershipRadio.checked = true;
        showPlan('membership');
      }
      popup.show();
    });
  });
  if (modal.hasAttribute('data-ex-auto-open')) popup.show();

  if (!form) return;

  if (input) {
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) {
        if (previewWrap) previewWrap.classList.add('d-none');
        if (fileName) fileName.classList.add('d-none');
        return;
      }
      if (previewImage) previewImage.src = URL.createObjectURL(file);
      if (previewWrap) previewWrap.classList.remove('d-none');
      if (fileName) { fileName.textContent = file.name; fileName.classList.remove('d-none'); }
    });
  }

  // The membership is under review now: the listing forms still offer paying per listing
  function membershipSubmitted(message) {
    membershipPending = true;
    var pending = modal.querySelector('.js-ex-membership-pending');
    if (!pending) {
      pending = document.createElement('div');
      pending.className = 'alert alert-warning mb-0 js-ex-membership-pending';
      pending.setAttribute('data-ex-plan', 'membership');
      form.insertAdjacentElement('beforebegin', pending);
    }
    pending.innerHTML = '<i class="fa-solid fa-clock me-1"></i> ';
    pending.appendChild(document.createTextNode(message || 'Payment proof submitted. Admin will verify it shortly.'));
    form.reset();
    showMembershipPlan();
    if (previewWrap) previewWrap.classList.add('d-none');
    if (fileName) fileName.classList.add('d-none');
    resetButton();
    if (!modal.querySelector('.js-ex-fee-plan')) form.remove();

    document.querySelectorAll('form[data-ex-sell-access]').forEach(function (listingForm) {
      if (listingForm.dataset.exSellAccess !== 'paid') listingForm.dataset.exSellAccess = 'pending';
    });
    // (the dashboard card: under review now)
    document.querySelectorAll('.js-ex-membership-card').forEach(function (card) {
      card.innerHTML = '<div class="d-flex align-items-center gap-2"><i class="fa-solid fa-clock text-warning"></i><span>Your seller membership payment is under review. You will be notified once it is verified.</span></div>';
    });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (submit && submit.disabled) return;
    if (!input || !input.files || !input.files.length) {
      showAlert('Please upload a payment screenshot.', 'danger');
      return;
    }
    if (submit) {
      submit.disabled = true;
      submit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Submitting...';
    }
    hideAlert();

    // Pay for this listing: the listing goes with the payment
    if (plan === 'post') {
      if (!onPost) {
        resetButton();
        showAlert('Please close this popup and submit your listing again.', 'danger');
        return;
      }
      var reference = document.getElementById('exSellingFeeReference');
      var note = document.getElementById('exSellingFeeNote');
      onPost({
        fee_screenshot: input.files[0],
        fee_reference: reference ? reference.value.trim() : '',
        fee_note: note ? note.value.trim() : '',
        // (the amount shown here: the server checks it is still the amount due)
        fee_total: currentQuote ? String(currentQuote.total) : '',
      }, {
        done: function () { popup.hide(); },
        fail: function (message) { resetButton(); showAlert(message || 'Something went wrong. Please try again.', 'danger'); },
        close: function () { resetButton(); popup.hide(); },
      });
      return;
    }

    var data = new FormData(form);
    if (token && !data.has('_token')) data.append('_token', token.content);

    fetch(form.action, {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
      .then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (payload) {
          if (response.status === 419) throw new Error('This page has expired. Please refresh it and try again.');
          if (!response.ok) {
            var firstError = payload.errors ? Object.keys(payload.errors).map(function (key) { return payload.errors[key][0]; })[0] : null;
            throw new Error(firstError || payload.message || 'Unable to submit payment proof.');
          }
          return payload;
        });
      })
      .then(function (payload) { membershipSubmitted(payload.message); })
      .catch(function (error) {
        resetButton();
        showAlert(error.message || 'Something went wrong. Please try again.', 'danger');
      });
  });
})();
