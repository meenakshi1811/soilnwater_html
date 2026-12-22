// Dashboard: a school's / college's / institute's books, uniforms and other items for sale or
// donation. The form adds one, or (after Edit) saves changes to one; it shows only the fields of
// the chosen category. Photos: the ones it has (kept unless removed) and new ones (chosen or
// dropped), each with a preview. The list's buttons mark an item out of stock / available /
// hidden, and delete.
(function ($) {
    'use strict';

    if (!$) {
        return;
    }

    var csrfToken = $('meta[name="csrf-token"]').attr('content');
    var routes = window.instMaterialRoutes || {};
    var maxPhotos = routes.maxPhotos || 5;
    var $form = $('#instMaterialForm');
    var $setBooks = $('#matSetBooks');
    var $photos = $('#matPhotos');
    var $fileInput = $('#mat_photos');
    var $drop = $('.js-mat-drop');
    var editing = null; // the update URL of the item being edited
    var keptPhotos = []; // [{path, url}] it already has
    var newPhotos = []; // [{file, url}] chosen now

    var titleLabels = {
        book: ['Book name', 'e.g. Mathematics Textbook for Class 5'],
        book_set: ['Set name', 'e.g. Class 5 complete book set (CBSE)'],
        uniform: ['Item name', 'e.g. Summer uniform shirt (boys)'],
        notebook: ['Notebook name', 'e.g. Long notebook, 200 pages (pack of 6)'],
        stationery: ['Item name', 'e.g. Geometry box, colour pencils'],
        bag_shoes: ['Item name', 'e.g. School shoes (black)'],
        other: ['Item name', 'e.g. School diary 2026'],
    };

    function notify(type, message) {
        if (window.toastr) {
            toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 4000 };
            toastr[type](message);
            return;
        }
        var alertEl = document.getElementById('instMaterialsAlert');
        if (alertEl) {
            alertEl.textContent = message;
            alertEl.className = 'alert alert-' + (type === 'success' ? 'success' : type === 'warning' ? 'warning' : 'danger');
        }
    }

    function showErrors(xhr) {
        var response = xhr.responseJSON || {};
        var messages = [];
        if (response.errors) {
            Object.keys(response.errors).forEach(function (key) {
                messages = messages.concat(response.errors[key]);
            });
        } else if (response.message) {
            messages.push(response.message);
        }
        if (xhr.status === 413) {
            messages = ['The photos are too large to upload together. Try fewer or smaller photos.'];
        }
        (messages.length ? messages : ['Unable to save right now. Please try again.']).forEach(function (message) {
            notify('warning', message);
        });
    }

    function setSubmitting($btn, busy) {
        $btn.prop('disabled', busy);
        $btn.find('.btn-text').toggleClass('d-none', busy);
        $btn.find('.btn-loader').toggleClass('d-none', !busy);
    }

    function category() {
        return $form.find('[name="category"]:checked').val() || 'book';
    }

    function isDonation() {
        return $form.find('[name="listing_type"]:checked').val() === 'donate';
    }

    // Only the chosen category's fields; book name / item name; class required for books and sets
    function applyCategory() {
        var current = category();
        $form.find('[data-mat-for]').each(function () {
            var kinds = String($(this).data('mat-for')).split(' ');
            $(this).toggleClass('d-none', kinds.indexOf(current) === -1);
        });
        var label = titleLabels[current] || titleLabels.other;
        $('.js-mat-title-label').text(label[0]);
        $('#mat_title').attr('placeholder', label[1]);
        $('.js-mat-class-required').toggleClass('d-none', current !== 'book' && current !== 'book_set');
        if (current === 'book_set' && !$setBooks.children().length) {
            addSetBook({});
        }
    }

    // A donation has no selling price
    function applyListingType() {
        var donate = isDonation();
        $('.js-mat-price-wrap').toggleClass('d-none', donate);
        $('.js-mat-free-note').toggleClass('d-none', !donate);
        $('.js-mat-donate-field').toggleClass('d-none', !donate);
        if (donate) {
            $('#mat_price').val('');
        }
        updateDiscount();
    }

    // For Sale: the selling price can never be more than the MRP (when one is given; the server checks it too)
    function priceAboveMrp() {
        var mrp = parseFloat($('#mat_mrp').val());
        var price = parseFloat($('#mat_price').val());
        return !isDonation() && mrp > 0 && price > mrp;
    }

    // "40% off the MRP" under the selling price, or that it is more than the MRP
    function updateDiscount() {
        var mrp = parseFloat($('#mat_mrp').val());
        var price = parseFloat($('#mat_price').val());
        var $off = $('.js-mat-off');
        var tooHigh = priceAboveMrp();
        $('#mat_price').toggleClass('is-invalid', tooHigh);
        $('.js-mat-price-error').toggleClass('d-none', !tooHigh);
        if (isDonation() || !(mrp > 0) || isNaN(price) || price >= mrp) {
            $off.addClass('d-none').text('');
            return;
        }
        $off.removeClass('d-none').text(Math.round((1 - price / mrp) * 100) + '% off the MRP');
    }

    function addSetBook(values) {
        var $row = $($('#matSetBookTemplate').html());
        $row.find('[data-name]').each(function () {
            var key = $(this).data('name');
            var value = values && values[key] ? values[key] : '';
            // (a new row: a book, one of it)
            if (key === 'kind' && !value) value = 'book';
            if (key === 'quantity' && !value) value = 1;
            $(this).val(value);
        });
        $setBooks.append($row);
        renumberSetBooks();
    }

    function renumberSetBooks() {
        var $rows = $setBooks.children('.js-mat-set-row');
        $rows.each(function (index) {
            $(this).find('.js-mat-set-no').text(index + 1);
            $(this).find('[data-name]').each(function () {
                $(this).attr('name', 'set_items[' + index + '][' + $(this).data('name') + ']');
            });
        });
        $('.js-mat-set-count').text($rows.length + ($rows.length === 1 ? ' item' : ' items'));
    }

    // The previews: kept photos first, then the new ones; the first is the cover
    function renderPhotos() {
        $photos.empty();
        var position = 0;
        keptPhotos.forEach(function (photo, index) {
            $photos.append(photoTile(photo.url, position++ === 0, 'kept', index)
                .append($('<input type="hidden" name="keep_photos[]">').val(photo.path)));
        });
        newPhotos.forEach(function (photo, index) {
            $photos.append(photoTile(photo.url, position++ === 0, 'new', index));
        });
        var total = keptPhotos.length + newPhotos.length;
        $('.js-mat-photos-hint').toggleClass('d-none', total === 0);
        $drop.toggleClass('is-full', total >= maxPhotos);
        $drop.find('strong').text(total >= maxPhotos ? 'Photo limit reached (' + maxPhotos + ')' : 'Click to add photos');
    }

    function photoTile(url, isCover, kind, index) {
        var $tile = $('<div class="inst-mat-photo"></div>');
        $tile.append($('<img alt="">').attr('src', url));
        if (isCover) {
            $tile.append('<span class="inst-mat-photo__cover">Cover</span>');
        }
        if (kind === 'new') {
            $tile.append('<span class="inst-mat-photo__new">New</span>');
        }
        $tile.append($('<button type="button" class="inst-mat-photo__remove js-mat-remove-photo" aria-label="Remove photo"><i class="fa-solid fa-xmark"></i></button>')
            .attr('data-kind', kind).attr('data-index', index));
        return $tile;
    }

    function addFiles(files) {
        var skipped = 0;
        Array.prototype.forEach.call(files || [], function (file) {
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                skipped++;
                return;
            }
            if (file.size > 4 * 1024 * 1024) {
                notify('warning', file.name + ' is larger than 4 MB.');
                return;
            }
            if (keptPhotos.length + newPhotos.length >= maxPhotos) {
                skipped++;
                return;
            }
            newPhotos.push({ file: file, url: URL.createObjectURL(file) });
        });
        if (skipped) {
            notify('warning', 'Only JPG, PNG or WebP photos, and up to ' + maxPhotos + ' in all.');
        }
        renderPhotos();
    }

    function clearNewPhotos() {
        newPhotos.forEach(function (photo) { URL.revokeObjectURL(photo.url); });
        newPhotos = [];
    }

    // Back to adding a new one
    function resetForm() {
        editing = null;
        $form.trigger('reset');
        $setBooks.empty();
        keptPhotos = [];
        clearNewPhotos();
        renderPhotos();
        $('.js-material-form-title').text('Add an item');
        $('.js-material-submit .btn-text').text(routes.byAdmin ? 'Publish listing' : 'Submit for approval');
        $('.js-material-cancel, .js-mat-status-wrap').addClass('d-none');
        $('.inst-material-item').removeClass('is-editing');
        applyCategory();
        applyListingType();
    }

    $form.on('change', '[name="category"]', applyCategory);
    $form.on('change', '[name="listing_type"]', applyListingType);
    $form.on('input', '#mat_mrp, #mat_price', updateDiscount);
    $form.on('click', '.js-mat-add-book', function () { addSetBook({}); });
    $form.on('click', '.js-mat-remove-book', function () {
        $(this).closest('.js-mat-set-row').remove();
        renumberSetBooks();
    });
    $form.on('click', '.js-mat-remove-photo', function () {
        var index = parseInt($(this).attr('data-index'), 10);
        if ($(this).attr('data-kind') === 'new') {
            URL.revokeObjectURL(newPhotos[index].url);
            newPhotos.splice(index, 1);
        } else {
            keptPhotos.splice(index, 1);
        }
        renderPhotos();
    });

    $fileInput.on('change', function () {
        addFiles(this.files);
        this.value = '';
    });
    $drop.on('dragenter dragover', function (event) {
        event.preventDefault();
        $drop.addClass('is-over');
    });
    $drop.on('dragleave drop', function (event) {
        event.preventDefault();
        $drop.removeClass('is-over');
    });
    $drop.on('drop', function (event) {
        var transfer = event.originalEvent && event.originalEvent.dataTransfer;
        if (transfer) {
            addFiles(transfer.files);
        }
    });

    $form.on('submit', function (event) {
        event.preventDefault();
        if (priceAboveMrp()) {
            updateDiscount();
            notify('warning', 'The selling price cannot be more than the original price (MRP).');
            $('#mat_price').trigger('focus');
            return;
        }
        send(null);
    });

    // fee (optional): a book seller's payment for this For Sale item, from the payment popup
    // (selling-fee-modal, edu-seller-membership.js): its fields and the popup's done / fail / close.
    // Without the seller membership the server asks for it first (402).
    function send(fee) {
        var $btn = $form.find('.js-material-submit');
        var data = new FormData($form[0]);
        newPhotos.forEach(function (photo) {
            data.append('photos[]', photo.file, photo.file.name);
        });
        if (fee) {
            Object.keys(fee.fields).forEach(function (key) {
                if (fee.fields[key]) data.append(key, fee.fields[key]);
            });
        }
        // (the fields of other categories are sent empty and cleared by the server)
        if (editing) {
            data.append('_method', 'PUT');
        } else {
            data.delete('status');
        }
        setSubmitting($btn, true);

        $.ajax({
            url: editing || routes.store,
            method: 'POST',
            data: data,
            processData: false,
            contentType: false,
            headers: { Accept: 'application/json' },
        })
            .done(function (response) {
                if (fee) fee.done();
                notify('success', response.message || 'Saved.');
                if (editing) {
                    $('.inst-material-item[data-update-url="' + editing + '"]').replaceWith(response.html || '');
                } else {
                    $('#instMaterialsEmpty').remove();
                    $('#instMaterialsList').prepend(response.html || '');
                }
                resetForm();
                $('html, body').animate({ scrollTop: $('#instMaterialsList').offset().top - 120 }, 250);
            })
            .fail(function (xhr) {
                var response = xhr.responseJSON || {};
                // (what this item costs, worked out by the server: the popup shows each part)
                if (response.fee_quote && window.exSellingFee && window.exSellingFee.setQuote) window.exSellingFee.setQuote(response.fee_quote);
                if (xhr.status === 402 && response.fee_required) {
                    if (fee) { fee.fail(response.message); return; }
                    if (window.exSellingFee) {
                        window.exSellingFee.open(function (fields, popup) { send({ fields: fields, done: popup.done, fail: popup.fail, close: popup.close }); }, response.fee_quote);
                    } else {
                        notify('warning', response.message || 'Please pay for this listing to post it For Sale.');
                    }
                    return;
                }
                if (fee) {
                    // (the payment's own problems stay in the popup; the item's go back to the form)
                    var feeKey = Object.keys(response.errors || {}).filter(function (key) { return key.indexOf('fee_') === 0; })[0];
                    if (feeKey) { fee.fail(response.errors[feeKey][0]); return; }
                    if (xhr.status === 419) { fee.fail('This page has expired. Please refresh it and try again.'); return; }
                    fee.close();
                }
                showErrors(xhr);
            })
            .always(function () {
                setSubmitting($btn, false);
            });
    }

    // Edit: its details into the form
    $(document).on('click', '.js-material-edit', function () {
        var $item = $(this).closest('.inst-material-item');
        var values = $item.data('material') || {};
        resetForm();
        $form.find('[name="category"][value="' + values.category + '"]').prop('checked', true);
        $form.find('[name="listing_type"][value="' + values.listing_type + '"]').prop('checked', true);
        Object.keys(values).forEach(function (name) {
            if (['category', 'listing_type', 'set_items', 'photos'].indexOf(name) !== -1) {
                return;
            }
            // (an older donation without these keeps the form's defaults)
            if (values[name] === null && (name === 'donation_for' || name === 'handover')) {
                return;
            }
            $form.find('[name="' + name + '"]').val(values[name] === null ? '' : values[name]);
        });
        $setBooks.empty();
        (values.set_items || []).forEach(addSetBook);
        keptPhotos = (values.photos || []).slice();
        renderPhotos();
        applyCategory();
        applyListingType();
        editing = $item.data('update-url');
        $item.addClass('is-editing');
        $('.js-material-form-title').text('Edit item');
        $('.js-material-submit .btn-text').text(routes.byAdmin ? 'Save changes' : 'Save and send for approval');
        $('.js-material-cancel, .js-mat-status-wrap').removeClass('d-none');
        $('html, body').animate({ scrollTop: $form.closest('.inst-mat-card').offset().top - 90 }, 250);
        $form.find('[name="title"]').trigger('focus');
    });

    $(document).on('click', '.js-material-cancel', resetForm);

    $(document).on('click', '.js-material-status', function () {
        var $btn = $(this);
        var $item = $btn.closest('.inst-material-item');
        $.ajax({
            url: $item.data('update-url'),
            method: 'POST',
            data: { _token: csrfToken, _method: 'PUT', status: $btn.data('status') },
            headers: { Accept: 'application/json' },
        })
            .done(function (response) {
                notify('success', response.message || 'Updated.');
                if (response.html) {
                    $item.replaceWith(response.html);
                }
            })
            .fail(showErrors);
    });

    $(document).on('click', '.js-material-delete', function () {
        var $btn = $(this);
        var $item = $btn.closest('.inst-material-item');
        if (!window.confirm('Delete this listing? It will be removed from your profile and Edu Exchange.')) {
            return;
        }
        $.ajax({ url: $btn.data('url'), method: 'POST', data: { _token: csrfToken, _method: 'DELETE' }, headers: { Accept: 'application/json' } })
            .done(function (response) {
                notify('success', response.message || 'Deleted.');
                if (editing === $item.data('update-url')) {
                    resetForm();
                }
                $item.remove();
            })
            .fail(showErrors);
    });

    resetForm();
})(window.jQuery);
