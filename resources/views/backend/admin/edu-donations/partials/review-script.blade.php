{{-- Approve / Decline (asks for a reason) / Delete buttons on the Donations & Requests pages --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
(function () {
  function notify(type, message) {
    if (window.toastr) window.toastr[type](message);
    else alert(message);
  }

  function send(url, method, body) {
    return fetch(url, {
      method: method,
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body ? JSON.stringify(body) : null
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) {
        if (!r.ok) throw new Error(data.message || 'Could not update it. Please try again.');
        return data;
      });
    });
  }

  function done(data) {
    notify('success', data.message || 'Updated.');
    // (the list page's DataTable reloads where it is, with its filters and page)
    if (window.eduListTable) {
      window.eduListTable.ajax.reload(null, false);
      return;
    }
    setTimeout(function () {
      if (data.redirect && !document.querySelector('.js-edd-list')) window.location.href = data.redirect;
      else window.location.reload();
    }, 700);
  }

  document.addEventListener('click', function (event) {
    var approve = event.target.closest('.js-edd-approve');
    var decline = event.target.closest('.js-edd-decline');
    var remove = event.target.closest('.js-edd-delete');

    if (approve) {
      approve.disabled = true;
      send(approve.dataset.url, 'POST').then(done).catch(function (e) { approve.disabled = false; notify('error', e.message); });
    }

    if (decline) {
      Swal.fire({
        title: 'Decline this listing?',
        input: 'textarea',
        inputLabel: 'Reason (the member sees it)',
        inputPlaceholder: 'e.g. Please add real photos of the items.',
        inputAttributes: { maxlength: 500 },
        showCancelButton: true,
        confirmButtonColor: '#d97706',
        confirmButtonText: 'Decline'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        send(decline.dataset.url, 'POST', { review_note: result.value || '' }).then(done).catch(function (e) { notify('error', e.message); });
      });
    }

    if (remove) {
      Swal.fire({
        title: 'Delete this listing?',
        text: 'Its photos and messages are deleted too. This cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Yes, delete'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        send(remove.dataset.url, 'DELETE').then(done).catch(function (e) { notify('error', e.message); });
      });
    }
  });
})();
</script>
