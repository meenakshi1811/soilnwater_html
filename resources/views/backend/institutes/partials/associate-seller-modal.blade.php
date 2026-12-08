{{-- Admin > Book Sellers: add an associate seller (no login; the admin posts their listings) --}}
@php
    $associateStates = \App\Models\State::grouped();
@endphp
<div class="modal fade" id="associateSellerModal" tabindex="-1" aria-labelledby="associateSellerModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content ems-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="associateSellerModalTitle">Add associate book seller</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="associateSellerForm" method="POST" action="{{ route('admin.book-sellers.associates.store') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="modal-body">
                    <p class="text-secondary small mb-3">
                        An associate seller has no login. You post their books, uniforms and other items from the admin
                        panel, and they show in Edu Exchange straight away. Buyers see the phone and WhatsApp number you
                        enter here, and their enquiries come to the admins.
                    </p>
                    <div id="associateSellerAlert" class="alert alert-danger d-none" role="alert"></div>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="assocName">Shop / seller name *</label>
                            <input type="text" name="institution_name" id="assocName" class="form-control" maxlength="255" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="assocType">What do they sell? *</label>
                            <select name="institution_type" id="assocType" class="form-select" required>
                                @foreach(\App\Support\SchoolInstituteHelper::institutionTypeOptions('book_seller') as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="assocContact">Contact person *</label>
                            <input type="text" name="contact_person" id="assocContact" class="form-control" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="assocTagline">Tagline <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" name="tagline" id="assocTagline" class="form-control" maxlength="255">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="assocPhone">Phone for buyers *</label>
                            <input type="tel" name="phone" id="assocPhone" class="form-control" inputmode="numeric" maxlength="15" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="assocWhatsapp">WhatsApp <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="tel" name="whatsapp" id="assocWhatsapp" class="form-control" inputmode="numeric" maxlength="15">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="assocEmail">Email <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="email" name="email" id="assocEmail" class="form-control" maxlength="255">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="assocAddress">Address *</label>
                            <input type="text" name="address" id="assocAddress" class="form-control" maxlength="500" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="assocCity">City *</label>
                            <input type="text" name="city" id="assocCity" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="assocState">State *</label>
                            <select name="state" id="assocState" class="form-select" required>
                                <option value="">Select state</option>
                                @foreach($associateStates as $groupLabel => $names)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach($names as $name)
                                            <option value="{{ $name }}">{{ $name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="assocPincode">Pincode *</label>
                            <input type="text" name="pincode" id="assocPincode" class="form-control" inputmode="numeric" maxlength="10" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="assocAbout">About <span class="text-muted fw-normal">(optional)</span></label>
                            <textarea name="about" id="assocAbout" class="form-control" rows="3" maxlength="5000"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="assocGst">GST number <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="text" name="gst_number" id="assocGst" class="form-control" maxlength="20">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="assocLogo">Logo <span class="text-muted fw-normal">(optional)</span></label>
                            <input type="file" name="logo" id="assocLogo" class="form-control" accept="image/jpeg,image/png,image/webp">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="associateSellerSubmit" class="btn btn-primary ems-btn-primary">Add seller &amp; post items</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('associateSellerForm');
    if (!form) return;
    var alertBox = document.getElementById('associateSellerAlert');
    var submit = document.getElementById('associateSellerSubmit');

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        alertBox.classList.add('d-none');
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        submit.disabled = true;

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) { return { ok: response.ok, data: data }; });
        }).then(function (result) {
            if (result.ok && result.data.redirect) {
                window.location.href = result.data.redirect;
                return;
            }
            var errors = result.data.errors || {};
            var messages = [];
            Object.keys(errors).forEach(function (field) {
                var input = form.querySelector('[name="' + field + '"]');
                if (input) input.classList.add('is-invalid');
                messages.push(errors[field][0]);
            });
            if (!messages.length) messages.push(result.data.message || 'Could not add the seller. Please try again.');
            alertBox.innerHTML = messages.map(function (m) { var d = document.createElement('div'); d.textContent = m; return d.outerHTML; }).join('');
            alertBox.classList.remove('d-none');
            alertBox.scrollIntoView({ block: 'nearest' });
            submit.disabled = false;
        }).catch(function () {
            alertBox.textContent = 'Could not add the seller. Please check your connection and try again.';
            alertBox.classList.remove('d-none');
            submit.disabled = false;
        });
    });
});
</script>
