// Dashboard: a school's / college's / institute's books, uniforms and other items for sale or
// donation. The form adds one, or (after Edit) saves changes to one; it shows only the fields of
// the chosen category. The list's buttons mark an item out of stock / available / hidden, and delete.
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
    var editing = null; // the update URL of the item being edited

    var titleLabels = {
        book: ['Book name', 'e.g. Mathematics Textbook for Class 5'],
        book_set: ['Set name', 'e.g. Class 5 complete book set (CBSE)'],
        uniform: ['Item name', 'e.g. Summer uniform shirt (boys)'],
        stationery: ['Item name', 'e.g. Class 5 notebook pack (12 notebooks)'],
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
        var donate = $form.find('[name="listing_type"]:checked').val() === 'donate';
        $('.js-mat-price-wrap').toggleClass('d-none', donate);
        if (donate) {
            $('#mat_price').val('');
        }
    }

    function addSetBook(values) {
        var $row = $($('#matSetBookTemplate').html());
        $row.find('[data-name]').each(function () {
            var key = $(this).data('name');
            $(this).val(values && values[key] ? values[key] : '');
        });
        $setBooks.append($row);
        renumberSetBooks();
    }

    function renumberSetBooks() {
        $setBooks.children('.js-mat-set-row').each(function (index) {
            $(this).find('[data-name]').each(function () {
                $(this).attr('name', 'set_items[' + index + '][' + $(this).data('name') + ']');
            });
        });
    }

    // The photos it already has (kept unless removed), shown above the file picker
    function renderKeptPhotos(photos) {
        $photos.empty();
        (photos || []).forEach(function (photo) {
            var $thumb = $('<div class="inst-material-photos__item"></div>');
            $thumb.append($('<img alt="">').attr('src', photo.url));
            $thumb.append($('<input type="hidden" name="keep_photos[]">').val(photo.path));
            $thumb.append('<button type="button" class="inst-material-photos__remove js-mat-remove-photo" aria-label="Remove photo">&times;</button>');
            $photos.append($thumb);
        });
    }

    function keptPhotosCount() {
        return $photos.find('input[name="keep_photos[]"]').length;
    }

    // Back to adding a new one
    function resetForm() {
        editing = null;
        $form.trigger('reset');
        $setBooks.empty();
        renderKeptPhotos([]);
        $('.js-material-form-title').text('Add an item');
        $('.js-material-submit .btn-text').text(routes.byAdmin ? 'Publish listing' : 'Submit for approval');
        $('.js-material-cancel, .js-mat-status-wrap').addClass('d-none');
        $('.inst-material-item').removeClass('is-editing');
        applyCategory();
        applyListingType();
    }

    $form.on('change', '[name="category"]', applyCategory);
    $form.on('change', '[name="listing_type"]', applyListingType);
    $form.on('click', '.js-mat-add-book', function () { addSetBook({}); });
    $form.on('click', '.js-mat-remove-book', function () {
        $(this).closest('.js-mat-set-row').remove();
        renumberSetBooks();
    });
    $form.on('click', '.js-mat-remove-photo', function () {
        $(this).closest('.inst-material-photos__item').remove();
    });

    $fileInput.on('change', function () {
        var chosen = this.files ? this.files.length : 0;
        if (keptPhotosCount() + chosen > maxPhotos) {
            notify('warning', 'You can have up to ' + maxPhotos + ' photos. Remove some first, or choose fewer.');
            this.value = '';
        }
    });

    $form.on('submit', function (event) {
        event.preventDefault();
        var $btn = $form.find('.js-material-submit');
        var data = new FormData($form[0]);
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
                notify('success', response.message || 'Saved.');
                if (editing) {
                    $('.inst-material-item[data-update-url="' + editing + '"]').replaceWith(response.html || '');
                } else {
                    $('#instMaterialsEmpty').remove();
                    $('#instMaterialsList').prepend(response.html || '');
                }
                resetForm();
            })
            .fail(showErrors)
            .always(function () {
                setSubmitting($btn, false);
            });
    });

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
            $form.find('[name="' + name + '"]').val(values[name] === null ? '' : values[name]);
        });
        $setBooks.empty();
        (values.set_items || []).forEach(addSetBook);
        renderKeptPhotos(values.photos || []);
        applyCategory();
        applyListingType();
        editing = $item.data('update-url');
        $item.addClass('is-editing');
        $('.js-material-form-title').text('Edit item');
        $('.js-material-submit .btn-text').text(routes.byAdmin ? 'Save changes' : 'Save and send for approval');
        $('.js-material-cancel, .js-mat-status-wrap').removeClass('d-none');
        $('html, body').animate({ scrollTop: $form.closest('.chart-card').offset().top - 90 }, 250);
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
