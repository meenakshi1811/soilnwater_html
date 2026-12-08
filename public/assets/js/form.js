(function ($) {
    if (!$) {
        return;
    }

    var FormHelper = {
        alertTimers: {},
        toastTimers: {},

        hideStackedAlerts: function ($alert) {
            if (!$alert || !$alert.length) {
                return;
            }

            var $scope = $alert.closest('.card-body');
            if (!$scope.length) {
                $scope = $alert.parent();
            }

            $scope.find('.alert, .login-alert-floating').not($alert).addClass('d-none');
        },

        autoHideAlert: function ($alert, type) {
            if (!$alert || !$alert.length) {
                return;
            }

            var shouldAutoHide = type === 'success' || type === 'danger';
            var alertId = $alert.attr('id') || $alert.data('alert-key') || ('alert-' + Math.random().toString(36).slice(2));
            $alert.data('alert-key', alertId);

            if (this.alertTimers[alertId]) {
                clearTimeout(this.alertTimers[alertId]);
                delete this.alertTimers[alertId];
            }

            if (!shouldAutoHide) {
                return;
            }

            this.alertTimers[alertId] = setTimeout(function () {
                $alert.addClass('d-none').empty();
            }, 10000);
        },

        ensureButtonParts: function ($button) {
            var $text = $button.find('.btn-text');
            if (!$text.length) {
                var currentHtml = $.trim($button.html());
                $button.html('<span class="btn-text">' + currentHtml + '</span>');
                $text = $button.find('.btn-text');
            }

            var $loader = $button.find('.btn-loader');
            if (!$loader.length) {
                $loader = $('<span class="btn-loader d-none" aria-hidden="true"></span>');
                $button.append(' ');
                $button.append($loader);
            }

            return { text: $text, loader: $loader };
        },

        setButtonLoading: function ($button, isLoading, loadingText, defaultText) {
            if (!$button || !$button.length) {
                return;
            }

            var parts = this.ensureButtonParts($button);
            $button.prop('disabled', isLoading);
            parts.text.text(isLoading ? loadingText : defaultText);
            parts.loader.toggleClass('d-none', !isLoading);
        },

        showAlert: function ($alert, type, message) {
            if (!$alert || !$alert.length) {
                return;
            }
            this.hideStackedAlerts($alert);
            $alert.removeClass('d-none alert-success alert-danger alert-warning alert-info')
                .addClass('alert-' + type)
                .text(message);
            this.autoHideAlert($alert, type);
        },

        showAlertHtml: function ($alert, type, html) {
            if (!$alert || !$alert.length) {
                return;
            }
            this.hideStackedAlerts($alert);
            $alert.removeClass('d-none alert-success alert-danger alert-warning alert-info')
                .addClass('alert-' + type)
                .html(html);
            this.autoHideAlert($alert, type);
        },

        getToastContainer: function () {
            var containerId = 'jqueryToastContainer';
            var $container = $('#' + containerId);
            if ($container.length) {
                return $container;
            }

            $container = $('<div id="' + containerId + '" class="jquery-toast-container" aria-live="polite" aria-atomic="true"></div>');
            $('body').append($container);
            return $container;
        },

        showToast: function (type, message) {
            var toastrType = type === 'danger' ? 'error' : type;
            if (window.toastr && typeof window.toastr[toastrType] === 'function') {
                window.toastr.options = $.extend({}, window.toastr.options || {}, {
                    closeButton: true,
                    progressBar: true,
                    positionClass: 'toast-top-right',
                    timeOut: 4500
                });
                window.toastr[toastrType](message || '');
                return;
            }

            var styles = {
                success: '#198754',
                danger: '#dc3545',
                warning: '#fd7e14',
                info: '#0d6efd'
            };
            var bg = styles[type] || styles.info;
            var toastId = 'toast-' + Date.now() + '-' + Math.floor(Math.random() * 10000);
            var $container = this.getToastContainer();
            var $toast = $(
                '<div id="' + toastId + '" class="jquery-toast-item" role="status">' +
                    '<button type="button" class="jquery-toast-close" aria-label="Close">&times;</button>' +
                    '<div class="jquery-toast-message"></div>' +
                '</div>'
            );

            $toast.css({
                backgroundColor: bg,
                color: '#fff',
                padding: '12px 42px 12px 14px',
                borderRadius: '8px',
                boxShadow: '0 10px 24px rgba(0,0,0,0.2)',
                fontSize: '14px',
                lineHeight: '1.4',
                position: 'relative',
                marginTop: '10px',
                minWidth: '260px',
                maxWidth: '380px',
                opacity: 0,
                transform: 'translateY(-8px)',
                transition: 'all 0.2s ease'
            });

            $toast.find('.jquery-toast-message').text(message || '');
            $toast.find('.jquery-toast-close').css({
                position: 'absolute',
                top: '8px',
                right: '10px',
                border: 0,
                background: 'transparent',
                color: '#fff',
                fontSize: '18px',
                lineHeight: 1,
                cursor: 'pointer'
            });

            $container.css({
                position: 'fixed',
                top: '16px',
                right: '16px',
                zIndex: 1080
            });

            $container.append($toast);
            requestAnimationFrame(function () {
                $toast.css({ opacity: 1, transform: 'translateY(0)' });
            });

            var self = this;
            var removeToast = function () {
                $toast.css({ opacity: 0, transform: 'translateY(-8px)' });
                setTimeout(function () {
                    $toast.remove();
                }, 220);
            };

            if (self.toastTimers[toastId]) {
                clearTimeout(self.toastTimers[toastId]);
            }
            self.toastTimers[toastId] = setTimeout(removeToast, 4500);

            $toast.find('.jquery-toast-close').on('click', function () {
                clearTimeout(self.toastTimers[toastId]);
                removeToast();
            });
        },

        clearFormErrors: function ($form) {
            $form.find('.is-invalid').removeClass('is-invalid');
            $form.find('span.ajax-error').remove();
        },

        resolveFormField: function ($form, field) {
            var candidates = [field];

            if (field.indexOf('.') !== -1) {
                var parts = field.split('.');
                var bracketName = parts[0];
                for (var i = 1; i < parts.length; i++) {
                    bracketName += '[' + parts[i] + ']';
                }
                candidates.push(bracketName);
            }

            var match = field.match(/^(.+)\.(\d+)$/);
            if (match) {
                candidates.push(match[1] + '[' + match[2] + ']');
            }

            for (var c = 0; c < candidates.length; c++) {
                var $input = $form.find('[name="' + candidates[c] + '"]');
                if ($input.length) {
                    return $input.first();
                }
            }

            return $();
        },

        renderFieldErrors: function ($form, errors) {
            var self = this;
            var firstField = null;

            $.each(errors, function (field, messages) {
                var $input = self.resolveFormField($form, field);
                if (!$input.length) {
                    return;
                }

                if (!firstField) {
                    firstField = $input;
                }

                $input.addClass('is-invalid');
                var $target = $input.closest('.sm-upload-cover-box, .sm-upload-dropzone, .form-check, .mb-3, .col-md-6, .col-md-4, .col-md-3, .col-12').first();
                if (!$target.length || $target.is('input, textarea, select')) {
                    $target = $input;
                }

                if ($target.next('.ajax-error').length) {
                    $target.next('.ajax-error').text(messages[0]);
                    return;
                }

                $('<span class="invalid-feedback d-block ajax-error"></span>')
                    .text(messages[0])
                    .insertAfter($target);
            });

            return firstField;
        },

        attachAjaxForm: function (config) {
            var self = this;
            var $form = $(config.formSelector);
            if (!$form.length) {
                return;
            }

            var $button = $(config.buttonSelector);
            var $alert = $(config.alertSelector);
            var defaultText = config.defaultText || 'Submit';
            var loadingText = config.loadingText || 'Please wait...';
            var csrfToken = $('meta[name="csrf-token"]').attr('content');

            self.ensureButtonParts($button);

            if (config.showLoaderOnClick === true && $button.length) {
                $button.off('click.ajaxLoader').on('click.ajaxLoader', function () {
                    self.setButtonLoading($button, true, loadingText, defaultText);
                });
            }

            var sendRequest = function (isRetry) {
                    self.clearFormErrors($form);
                    if ($alert.length) {
                        $alert.addClass('d-none').text('');
                    }

                    if (typeof config.beforeSubmit === 'function') {
                        config.beforeSubmit({ form: $form, button: $button, alert: $alert });
                    }

                    self.setButtonLoading($button, true, loadingText, defaultText);

                    var hasFileInputs = $form.find('input[type="file"]').length > 0;
                    var isMultipart = (($form.attr('enctype') || '').toLowerCase() === 'multipart/form-data');
                    // (the token changes on login, so read the current one now; see csrf-refresh.js)
                    var currentToken = (window.SnwCsrf && window.SnwCsrf.token()) || csrfToken;
                    if (currentToken) {
                        $form.find('input[name="_token"]').val(currentToken);
                    }
                    var requestData = (hasFileInputs || isMultipart) ? new FormData($form.get(0)) : $form.serialize();
                    var retrying = false;

                    $.ajax({
                        url: $form.attr('action'),
                        method: config.method || $form.attr('method') || 'POST',
                        data: requestData,
                        processData: !(hasFileInputs || isMultipart),
                        contentType: (hasFileInputs || isMultipart) ? false : 'application/x-www-form-urlencoded; charset=UTF-8',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': currentToken || ''
                        }
                    }).done(function (response) {
                        if (typeof config.onSuccess === 'function') {
                            config.onSuccess(response, { form: $form, button: $button, alert: $alert });
                            return;
                        }

                        self.showAlert($alert, 'success', response.message || 'Request successful.');
                    }).fail(function (xhr) {
                        // Refused for an old CSRF token (after a login, or an expired session): the
                        // response carries the current token, so send it once more with that
                        var freshToken = xhr.status === 419 ? (xhr.getResponseHeader('X-CSRF-TOKEN') || '') : '';
                        if (freshToken && !isRetry) {
                            if (window.SnwCsrf) {
                                window.SnwCsrf.set(freshToken);
                            }
                            csrfToken = freshToken;
                            retrying = true;
                            sendRequest(true);
                            return;
                        }

                        if (xhr.status === 419) {
                            var expiredMessage = 'Your session has expired. Please refresh the page and try again.';
                            if (typeof config.onError === 'function') {
                                config.onError(xhr, expiredMessage, { form: $form, button: $button, alert: $alert });
                                return;
                            }

                            self.showAlert($alert, 'danger', expiredMessage);
                            return;
                        }

                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            self.renderFieldErrors($form, xhr.responseJSON.errors);
                            var validationMessage = config.validationMessage || 'Please fix the highlighted fields and try again.';
                            if (typeof config.onValidationError === 'function') {
                                config.onValidationError(xhr, validationMessage, { form: $form, button: $button, alert: $alert });
                                return;
                            }

                            self.showAlert($alert, 'warning', validationMessage);
                            return;
                        }

                        var message = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : (config.fallbackErrorMessage || 'Something went wrong. Please try again.');

                        if (typeof config.onError === 'function') {
                            config.onError(xhr, message, { form: $form, button: $button, alert: $alert });
                            return;
                        }

                        self.showAlert($alert, 'danger', message);
                    }).always(function () {
                        if (!retrying) {
                            self.setButtonLoading($button, false, loadingText, defaultText);
                        }
                    });
            };

            var submitViaAjax = function () {
                sendRequest(false);
            };

            if ($.fn && typeof $.fn.validate === 'function') {
                $form.validate({
                    errorElement: 'span',
                    errorPlacement: function (error, element) {
                        error.addClass('invalid-feedback d-block');
                        error.insertAfter(element);
                    },
                    highlight: function (element) {
                        $(element).addClass('is-invalid');
                    },
                    unhighlight: function (element) {
                        $(element).removeClass('is-invalid');
                    },
                    invalidHandler: function () {
                        self.setButtonLoading($button, false, loadingText, defaultText);
                        if (typeof config.onInvalid === 'function') {
                            config.onInvalid({ form: $form, button: $button, alert: $alert });
                        }
                    },
                    rules: config.rules || {},
                    messages: config.messages || {},
                    submitHandler: submitViaAjax
                });
            } else {
                $form.off('submit.ajaxForm').on('submit.ajaxForm', function (e) {
                    e.preventDefault();
                    submitViaAjax();
                });
            }
        },

        initOtpTimer: function (selector) {
            var $timer = $(selector);
            if (!$timer.length) {
                return;
            }

            var expiresAtRaw = $timer.data('expires-at');
            if (!expiresAtRaw) {
                return;
            }

            var expiresAt = new Date(expiresAtRaw).getTime();
            if (isNaN(expiresAt)) {
                return;
            }

            var updateCountdown = function () {
                var distance = expiresAt - Date.now();

                if (distance <= 0) {
                    $timer.text('00:00 (Expired)');
                    return;
                }

                var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                $timer.text(String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0'));
            };

            updateCountdown();
            var existingInterval = $timer.data('timer-interval');
            if (existingInterval) {
                clearInterval(existingInterval);
            }

            var intervalId = setInterval(updateCountdown, 1000);
            $timer.data('timer-interval', intervalId);
        },

        resetOtpTimer: function (selector, expiresAt) {
            var $timer = $(selector);
            if (!$timer.length || !expiresAt) {
                return;
            }

            $timer.attr('data-expires-at', expiresAt);
            $timer.data('expires-at', expiresAt);
            this.initOtpTimer(selector);
        },

        placeAutocompleteComponentValue: function (components, type) {
            if (window.SoilnWaterGooglePlaces) {
                return window.SoilnWaterGooglePlaces.getComponent(components, type);
            }

            var match = (components || []).find(function (component) {
                return component.types.indexOf(type) !== -1;
            });

            return match ? match.long_name : '';
        },

        bindRegisterPlaceAutocomplete: function (options) {
            var addressInput = document.getElementById(options.addressInputId);
            var cityInput = options.cityInputId ? document.getElementById(options.cityInputId) : null;
            var stateInput = options.stateInputId ? document.getElementById(options.stateInputId) : null;
            var pincodeInput = options.pincodeInputId ? document.getElementById(options.pincodeInputId) : null;
            var latitudeInput = options.latitudeInputId ? document.getElementById(options.latitudeInputId) : null;
            var longitudeInput = options.longitudeInputId ? document.getElementById(options.longitudeInputId) : null;
            var placeIdInput = options.placeIdInputId ? document.getElementById(options.placeIdInputId) : null;
            var retryMethod = options.retryMethod;
            var onPlaceChanged = typeof options.onPlaceChanged === 'function' ? options.onPlaceChanged : null;

            if (!addressInput || addressInput.dataset.googlePlacesReady === 'true') {
                return;
            }

            if (!window.google || !google.maps || !google.maps.places || !window.SoilnWaterGooglePlaces) {
                var attempts = Number(addressInput.dataset.googlePlacesAttempts || 0);
                if (attempts >= 20) {
                    return;
                }

                addressInput.dataset.googlePlacesAttempts = String(attempts + 1);
                window.setTimeout(function () {
                    if (window.FormHelper && retryMethod) {
                        window.FormHelper[retryMethod](options.onPlaceChanged);
                    }
                }, 500);
                return;
            }

            var self = this;

            window.SoilnWaterGooglePlaces.bindAutocomplete(addressInput, {
                geometry: !!(latitudeInput && longitudeInput),
                placeId: !!placeIdInput,
                onPlaceChanged: function (place) {
                    var components = place.address_components || [];
                    var selectedAddress = window.SoilnWaterGooglePlaces.getSelectedAddress(place);

                    if (selectedAddress) {
                        addressInput.value = selectedAddress;
                    }

                    var city = window.SoilnWaterGooglePlaces.getCity(components);
                    var state = window.SoilnWaterGooglePlaces.getState(components);
                    var pincode = window.SoilnWaterGooglePlaces.getPincode(components);

                    if (cityInput && city) {
                        cityInput.value = city;
                        $(cityInput).trigger('input').trigger('change');
                    }

                    if (stateInput && state) {
                        stateInput.value = state;
                        $(stateInput).trigger('input').trigger('change');
                    }

                    if (pincodeInput && pincode) {
                        pincodeInput.value = pincode;
                        $(pincodeInput).trigger('input').trigger('change');
                    }

                    if (placeIdInput) {
                        placeIdInput.value = place.place_id || '';
                    }

                    if (latitudeInput && longitudeInput && place.geometry && place.geometry.location) {
                        var lat = place.geometry.location.lat();
                        var lng = place.geometry.location.lng();

                        if (typeof lat === 'number' && Number.isFinite(lat)) {
                            latitudeInput.value = String(lat);
                        }

                        if (typeof lng === 'number' && Number.isFinite(lng)) {
                            longitudeInput.value = String(lng);
                        }

                        addressInput.dataset.placeJustSelected = '1';
                    }

                    $(addressInput).trigger('input').trigger('change');

                    if (onPlaceChanged) {
                        onPlaceChanged();
                    }
                },
            });

            if (!addressInput.dataset.instituteAddressClearBound) {
                addressInput.addEventListener('input', function () {
                    if (addressInput.dataset.placeJustSelected === '1') {
                        delete addressInput.dataset.placeJustSelected;
                        return;
                    }

                    if (!addressInput.value.trim()) {
                        if (latitudeInput) {
                            latitudeInput.value = '';
                        }
                        if (longitudeInput) {
                            longitudeInput.value = '';
                        }
                        if (placeIdInput) {
                            placeIdInput.value = '';
                        }
                    }
                });
                addressInput.dataset.instituteAddressClearBound = 'true';
            }
        },

        initRegisterPlaceAutocomplete: function () {
            if (!$('#registerForm').length && !$('#googleCompleteForm').length) {
                return;
            }

            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'address',
                cityInputId: 'city',
                pincodeInputId: 'pincode',
                retryMethod: 'initRegisterPlaceAutocomplete'
            });
        },

        initEducatorProfilePlaceAutocomplete: function () {
            if (!document.getElementById('educatorProfileForm') || !document.getElementById('address')) {
                return;
            }

            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'address',
                cityInputId: 'city',
                pincodeInputId: 'pincode',
                latitudeInputId: 'latitude',
                longitudeInputId: 'longitude',
                retryMethod: 'initEducatorProfilePlaceAutocomplete'
            });
        },

        initGoogleRegisterPlaceAutocomplete: function (onPlaceChanged) {
            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'google_address',
                cityInputId: 'google_city',
                pincodeInputId: 'google_pincode',
                latitudeInputId: 'google_latitude',
                longitudeInputId: 'google_longitude',
                retryMethod: 'initGoogleRegisterPlaceAutocomplete',
                onPlaceChanged: onPlaceChanged
            });
        },

        initRegisterBusinessFields: function () {
            var $role = $('#role');
            var $businessFields = $('#businessRegistrationFields');
            var $pan = $('#pan_number');
            var $gstWrap = $('#gstNumberWrap');
            var $gst = $('#gst_number');
            var $certificate = $('#government_certificate_number');
            var $profileImageWrap = $('#profileImageWrap');
            var $profileImage = $('#profile_image');

            // Only run on registration / Google complete forms — otherwise this clears shared fields like PAN on profile pages.
            if (! $role.length) {
                return;
            }

            if (!$('#registerForm').length && !$('#googleCompleteForm').length) {
                return;
            }

            var isBusinessRole = function () {
                var role = $role.val();
                return role === 'vendor' || role === 'consultant' || role === 'service_provider' || role === 'school' || role === 'college' || role === 'institute' || role === 'book_seller';
            };
            var toggleGst = function () {
                var showGst = isBusinessRole() && $('input[name="has_gst"]:checked').val() === '1';
                $gstWrap.toggleClass('d-none', !showGst);
                $gst.prop('required', showGst);
                if (!showGst) {
                    $gst.val('');
                }
            };
            var toggleBusinessFields = function () {
                var role = $role.val();
                var showBusinessFields = isBusinessRole();
                var showProfileImage = role === 'user' || role === 'vendor' || role === 'consultant' || role === 'service_provider' || role === 'teacher' || role === 'student' || role === 'school' || role === 'college' || role === 'institute' || role === 'book_seller';
                $businessFields.toggleClass('d-none', !showBusinessFields);
                $profileImageWrap.toggleClass('d-none', !showProfileImage);
                $profileImage.prop('required', showProfileImage);
                $pan.prop('required', showBusinessFields);
                $('input[name="has_gst"]').prop('required', showBusinessFields);
                if (!showProfileImage) {
                    $profileImage.val('');
                }
                if (!showBusinessFields) {
                    $pan.val('');
                    $certificate.val('');
                    $('#has_gst_no').prop('checked', true);
                }
                toggleGst();
            };

            $role.off('change.businessFields').on('change.businessFields', toggleBusinessFields);
            $('input[name="has_gst"]').off('change.businessFields').on('change.businessFields', toggleGst);
            toggleBusinessFields();
        },

        initRegisterRoleDobRules: function () {
            var $role = $('#role');
            var $dob = $('#date_of_birth');
            var $hint = $('#dateOfBirthHint');

            if (! $role.length || ! $dob.length || !$('#registerForm').length) {
                return;
            }

            var studentIneligibleMessage = 'You are not eligible for this as you are not 16+. Please tell your parent to create a user profile here and enable parent mode.';

            var syncDobRules = function () {
                var role = $role.val();
                var isStudent = role === 'student';

                $dob.attr('max', isStudent ? ($dob.data('studentMax') || '') : ($dob.data('defaultMax') || ''));

                if ($hint.length) {
                    $hint.text(isStudent
                        ? 'Students must be at least 16 years old to register.'
                        : 'You must be at least 18 years old to register.');
                }
            };

            $.validator.addMethod('registerDobEligible', function (value) {
                if (!value) {
                    return true;
                }

                var role = $role.val();
                var dob = new Date(value + 'T00:00:00');
                var today = new Date();
                today.setHours(0, 0, 0, 0);

                if (Number.isNaN(dob.getTime()) || dob > today) {
                    return false;
                }

                var minBirthDate = new Date(today);
                minBirthDate.setFullYear(today.getFullYear() - (role === 'student' ? 16 : 18));

                return dob <= minBirthDate;
            }, function () {
                return $role.val() === 'student'
                    ? studentIneligibleMessage
                    : 'You must be at least 18 years old to register.';
            });

            $role.off('change.registerDob').on('change.registerDob', syncDobRules);
            syncDobRules();
        },

        initGoogleCompleteForm: function () {
            if (!document.getElementById('googleCompleteForm')) {
                return;
            }

            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'address',
                cityInputId: 'city',
                pincodeInputId: 'pincode',
                latitudeInputId: 'complete_latitude',
                longitudeInputId: 'complete_longitude',
                retryMethod: 'initGoogleCompleteForm'
            });
            this.initRegisterBusinessFields();
        },

        initAdminCreateUserPlaceAutocomplete: function () {
            if (!document.getElementById('createAddress')) {
                return;
            }

            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'createAddress',
                cityInputId: 'createCity',
                pincodeInputId: 'createPincode',
                latitudeInputId: 'createLatitude',
                longitudeInputId: 'createLongitude',
                retryMethod: 'initAdminCreateUserPlaceAutocomplete'
            });
        },

        initUserProfilePlaceAutocomplete: function () {
            if (!document.getElementById('userProfileForm') || !document.getElementById('address')) {
                return;
            }

            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'address',
                cityInputId: 'city',
                stateInputId: 'state',
                pincodeInputId: 'pincode',
                latitudeInputId: 'latitude',
                longitudeInputId: 'longitude',
                retryMethod: 'initUserProfilePlaceAutocomplete'
            });
        },

        initSchoolInstituteProfilePlaceAutocomplete: function () {
            var profileForm = document.getElementById('schoolInstituteProfileForm')
                || document.getElementById('instituteProfileForm');

            if (!profileForm || !document.getElementById('address')) {
                return;
            }

            this.bindRegisterPlaceAutocomplete({
                addressInputId: 'address',
                cityInputId: 'city',
                stateInputId: 'state',
                pincodeInputId: 'pincode',
                latitudeInputId: 'latitude',
                longitudeInputId: 'longitude',
                placeIdInputId: 'place_id',
                retryMethod: 'initSchoolInstituteProfilePlaceAutocomplete'
            });
        },

        initInstituteProfilePlaceAutocomplete: function () {
            this.initSchoolInstituteProfilePlaceAutocomplete();
        },

        bindExperienceOrganizationAutocomplete: function (input) {
            if (!input || !window.SoilnWaterGooglePlaces) {
                return;
            }

            window.SoilnWaterGooglePlaces.initSchoolInstituteSearchFields(input.parentElement || document);
        },

        initEducatorExperienceOrganizationAutocomplete: function () {
            if (window.SoilnWaterGooglePlaces && typeof window.SoilnWaterGooglePlaces.initSchoolInstituteSearchFields === 'function') {
                window.SoilnWaterGooglePlaces.initSchoolInstituteSearchFields();
            }
        },

        initSchoolInstituteSearchFields: function (root) {
            if (window.SoilnWaterGooglePlaces && typeof window.SoilnWaterGooglePlaces.initSchoolInstituteSearchFields === 'function') {
                window.SoilnWaterGooglePlaces.initSchoolInstituteSearchFields(root || document);
            }
        },

        initTuitionPointAddressAutocomplete: function () {
            var addressInput = document.getElementById('tuition_point_address');
            var placeIdInput = document.getElementById('tuition_place_id');
            var latitudeInput = document.getElementById('tuition_latitude');
            var longitudeInput = document.getElementById('tuition_longitude');

            if (!addressInput || addressInput.dataset.googlePlacesReady === 'true') {
                return;
            }

            if (!window.google || !google.maps || !google.maps.places || !window.SoilnWaterGooglePlaces) {
                var attempts = Number(addressInput.dataset.googlePlacesAttempts || 0);
                if (attempts >= 20) {
                    return;
                }

                addressInput.dataset.googlePlacesAttempts = String(attempts + 1);
                window.setTimeout(function () {
                    if (window.FormHelper) {
                        window.FormHelper.initTuitionPointAddressAutocomplete();
                    }
                }, 500);
                return;
            }

            window.SoilnWaterGooglePlaces.bindAutocomplete(addressInput, {
                geometry: true,
                placeId: true,
                onPlaceChanged: function (place) {
                    var selectedAddress = window.SoilnWaterGooglePlaces.getSelectedAddress(place);

                    if (selectedAddress) {
                        addressInput.value = selectedAddress;
                    }

                    if (placeIdInput) {
                        placeIdInput.value = place.place_id || '';
                    }

                    if (latitudeInput && longitudeInput && place.geometry && place.geometry.location) {
                        latitudeInput.value = String(place.geometry.location.lat());
                        longitudeInput.value = String(place.geometry.location.lng());
                    }

                    $(addressInput).trigger('input').trigger('change');
                },
            });

            addressInput.addEventListener('input', function () {
                if (addressInput.value.trim() === '') {
                    if (placeIdInput) {
                        placeIdInput.value = '';
                    }
                    if (latitudeInput) {
                        latitudeInput.value = '';
                    }
                    if (longitudeInput) {
                        longitudeInput.value = '';
                    }
                }
            });
        },

        initRegisterWhatsappSync: function (options) {
            options = options || {};
            var phoneSelector = options.phoneSelector || '#phone_number';
            var whatsappSelector = options.whatsappSelector || '#whatsapp_number';
            var sameSelector = options.sameSelector || '#whatsapp_same_as_phone';
            var wrapSelector = options.wrapSelector || '#whatsappNumberWrap';

            var $phone = $(phoneSelector);
            var $whatsapp = $(whatsappSelector);
            var $same = $(sameSelector);
            var $wrap = $(wrapSelector);

            if (!$phone.length || !$whatsapp.length || !$same.length || !$wrap.length) {
                return;
            }

            var syncWhatsappFromPhone = function () {
                if ($same.is(':checked')) {
                    $whatsapp.val($phone.val());
                }
            };

            var toggleWhatsappField = function () {
                var same = $same.is(':checked');
                $wrap.toggleClass('d-none', same);
                if (same) {
                    syncWhatsappFromPhone();
                }
            };

            $same.off('change.registerWhatsapp').on('change.registerWhatsapp', toggleWhatsappField);
            $phone.off('input.registerWhatsapp change.registerWhatsapp').on('input.registerWhatsapp change.registerWhatsapp', function () {
                syncWhatsappFromPhone();
            });

            toggleWhatsappField();
        },

        initRegisterForm: function () {
            this.initRegisterPlaceAutocomplete();
            this.initRegisterBusinessFields();
            this.initRegisterRoleDobRules();
            this.initRegisterWhatsappSync();
            this.initRegisterWhatsappSync({
                phoneSelector: '#google_phone_number',
                whatsappSelector: '#google_whatsapp_number',
                sameSelector: '#google_whatsapp_same_as_phone',
                wrapSelector: '#googleWhatsappNumberWrap'
            });
            this.attachAjaxForm({
                formSelector: '#registerForm',
                buttonSelector: '#registerSubmitBtn',
                alertSelector: '#registerAlert',
                defaultText: 'Create Account',
                loadingText: 'Creating Account...',
                rules: {
                    fullname: { required: true, minlength: 3, maxlength: 255 },
                    email: { required: true, email: true },
                    phone_number: { required: true, digits: true, minlength: 10, maxlength: 15 },
                    whatsapp_number: {
                        required: function () {
                            return !$('#whatsapp_same_as_phone').is(':checked');
                        },
                        digits: true,
                        minlength: 10,
                        maxlength: 15
                    },
                    address: { required: true, minlength: 5, maxlength: 500 },
                    city: { required: true, maxlength: 120 },
                    pincode: { required: true, digits: true, minlength: 4, maxlength: 10 },
                    role: { required: true },
                    pan_number: {
                        required: function () {
                            var role = $('#role').val();
                            return role === 'vendor' || role === 'consultant' || role === 'service_provider' || role === 'school' || role === 'college' || role === 'institute' || role === 'book_seller';
                        },
                        maxlength: 20
                    },
                    has_gst: {
                        required: function () {
                            var role = $('#role').val();
                            return role === 'vendor' || role === 'consultant' || role === 'service_provider' || role === 'school' || role === 'college' || role === 'institute' || role === 'book_seller';
                        }
                    },
                    gst_number: {
                        required: function () {
                            return $('input[name="has_gst"]:checked').val() === '1';
                        },
                        maxlength: 20
                    },
                    government_certificate_number: { maxlength: 100 },
                    profile_image: {
                        required: function () {
                            var role = $('#role').val();
                            return role === 'user' || role === 'vendor' || role === 'consultant' || role === 'service_provider' || role === 'teacher' || role === 'student' || role === 'school' || role === 'college' || role === 'institute' || role === 'book_seller';
                        }
                    },
                    date_of_birth: { required: true, date: true, registerDobEligible: true },
                    password: { required: true, minlength: 8 },
                    password_confirmation: { required: true, equalTo: '#password' },
                    accept_terms: { required: true }
                },
                messages: {
                    fullname: {
                        required: 'Please enter your full name.',
                        minlength: 'Full name must be at least 3 characters.'
                    },
                    email: {
                        required: 'Please enter your email address.',
                        email: 'Please enter a valid email address.'
                    },
                    phone_number: {
                        required: 'Please enter your phone number.',
                        digits: 'Phone number should contain only digits.',
                        minlength: 'Phone number must be at least 10 digits.',
                        maxlength: 'Phone number cannot exceed 15 digits.'
                    },
                    whatsapp_number: {
                        required: 'Please enter your WhatsApp number.',
                        digits: 'WhatsApp number should contain only digits.',
                        minlength: 'WhatsApp number must be at least 10 digits.',
                        maxlength: 'WhatsApp number cannot exceed 15 digits.'
                    },
                    address: {
                        required: 'Please enter your address.',
                        minlength: 'Address must be at least 5 characters.'
                    },
                    city: {
                        required: 'Please enter your city.'
                    },
                    pincode: {
                        required: 'Please enter your pincode.',
                        digits: 'Pincode should contain only digits.',
                        minlength: 'Pincode must be at least 4 digits.',
                        maxlength: 'Pincode cannot exceed 10 digits.'
                    },
                    role: {
                        required: 'Please select your role.'
                    },
                    pan_number: {
                        required: 'Please enter your PAN number.',
                        maxlength: 'PAN number cannot exceed 20 characters.'
                    },
                    has_gst: {
                        required: 'Please select whether you have a GST number.'
                    },
                    gst_number: {
                        required: 'Please enter your GST number.',
                        maxlength: 'GST number cannot exceed 20 characters.'
                    },
                    government_certificate_number: {
                        maxlength: 'Government certificate number cannot exceed 100 characters.'
                    },
                    date_of_birth: {
                        required: 'Please enter your date of birth.',
                        date: 'Please enter a valid date of birth.'
                    },
                    password: {
                        required: 'Please create a password.',
                        minlength: 'Password must be at least 8 characters long.'
                    },
                    password_confirmation: {
                        required: 'Please confirm your password.',
                        equalTo: 'Password confirmation does not match.'
                    },
                    accept_terms: {
                        required: 'Please accept the terms and conditions to continue.'
                    }
                },
                fallbackErrorMessage: 'Unable to register right now. Please try again.',
                validationMessage: 'Please fix the highlighted fields and try again.',
                beforeSubmit: function () {
                    if ($('#whatsapp_same_as_phone').is(':checked')) {
                        $('#whatsapp_number').val($('#phone_number').val());
                    }
                    FormHelper.showToast('info', 'Submitting your registration...');
                },
                onInvalid: function () {
                    FormHelper.showToast('warning', 'Please fix the highlighted fields and try again.');
                },
                onValidationError: function (xhr, message) {
                    FormHelper.showToast('warning', message || 'Please fix the highlighted fields and try again.');
                    FormHelper.showAlert($('#registerAlert'), 'warning', message || 'Please fix the highlighted fields and try again.');
                },
                onError: function (xhr, message) {
                    FormHelper.showToast('danger', message || 'Unable to register right now. Please try again.');
                    FormHelper.showAlert($('#registerAlert'), 'danger', message || 'Unable to register right now. Please try again.');
                },
                onSuccess: function (response) {
                    var successMessage = response.message || 'Registration successful. Redirecting...';
                    FormHelper.showToast('success', successMessage);
                    FormHelper.showAlert($('#registerAlert'), 'success', successMessage);
                    window.setTimeout(function () {
                        window.location.href = response.redirect || '/verification/contact';
                    }, 1500);
                }
            });
        },

        initLoginForms: function () {
            // The password login takes an email address or the phone number
            if ($.validator && !$.validator.methods.emailOrPhone) {
                $.validator.addMethod('emailOrPhone', function (value, element) {
                    var v = $.trim(value || '');
                    if (this.optional(element)) {
                        return true;
                    }
                    if (/^\+?[0-9\s\-()]{10,20}$/.test(v)) {
                        var digits = v.replace(/\D+/g, '');
                        return digits.length >= 10 && digits.length <= 15;
                    }
                    return $.validator.methods.email.call(this, v, element);
                });
            }

            this.attachAjaxForm({
                formSelector: '#passwordLoginForm',
                buttonSelector: '#passwordSubmitBtn',
                alertSelector: '#loginAlert',
                defaultText: 'Login with Password',
                loadingText: 'Signing in...',
                rules: {
                    login: { required: true, emailOrPhone: true },
                    password: { required: true, minlength: 8 }
                },
                messages: {
                    login: {
                        required: 'Please enter your email address or phone number.',
                        emailOrPhone: 'Please enter a valid email address or phone number.'
                    },
                    password: {
                        required: 'Please enter your password.',
                        minlength: 'Password must be at least 8 characters long.'
                    }
                },
                fallbackErrorMessage: 'Unable to sign in right now. Please try again.',
                beforeSubmit: function (ctx) {
                    var $loginInput = ctx.form.find('[name="login"]');
                    if ($loginInput.length) {
                        $loginInput.val($.trim($loginInput.val()));
                    }

                    if ($loginInput.length && $loginInput.val()) {
                        return;
                    }

                    var legacyLoginValue = $.trim(ctx.form.find('[name="email"]').val() || '');
                    if (!legacyLoginValue) {
                        return;
                    }

                    if ($loginInput.length) {
                        $loginInput.val(legacyLoginValue);
                        return;
                    }

                    $('<input type="hidden" name="login">')
                        .val(legacyLoginValue)
                        .appendTo(ctx.form);
                },
                onError: function (xhr, message) {
                    var firstError = message;
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        if (xhr.responseJSON.errors.login && xhr.responseJSON.errors.login[0]) {
                            firstError = xhr.responseJSON.errors.login[0];
                        } else if (xhr.responseJSON.errors.email && xhr.responseJSON.errors.email[0]) {
                            firstError = xhr.responseJSON.errors.email[0];
                        }
                    }
                    if (xhr.responseJSON && xhr.responseJSON.verification_redirect) {
                        var verificationLink = xhr.responseJSON.verification_redirect;
                        FormHelper.showAlertHtml(
                            $('#loginAlert'),
                            'warning',
                            firstError + ' <a href="' + verificationLink + '" class="fw-semibold ms-1">Verify your account</a>'
                        );
                        return;
                    }

                    FormHelper.showAlert($('#loginAlert'), 'warning', firstError);
                },
                onSuccess: function (response) {
                    FormHelper.showAlert($('#loginAlert'), 'success', 'Login successful. Redirecting...');
                    window.location.href = response.redirect || '/home';
                }
            });

            this.attachAjaxForm({
                formSelector: '#otpSendForm',
                buttonSelector: '#otpSendBtn',
                alertSelector: '#loginAlert',
                defaultText: 'Send OTP',
                loadingText: 'Sending OTP...',
                rules: {
                    login_contact: { required: true, email: true }
                },
                messages: {
                    login_contact: {
                        required: 'Please enter your email address.',
                        email: 'Please enter a valid email address.'
                    }
                },
                fallbackErrorMessage: 'Unable to send OTP right now. Please try again.',
                onError: function (xhr, message) {
                    var firstError = message;
                    if (xhr.responseJSON && xhr.responseJSON.errors) {
                        if (xhr.responseJSON.errors.login_contact && xhr.responseJSON.errors.login_contact[0]) {
                            firstError = xhr.responseJSON.errors.login_contact[0];
                        } else if (xhr.responseJSON.errors.email && xhr.responseJSON.errors.email[0]) {
                            firstError = xhr.responseJSON.errors.email[0];
                        }
                    }

                    if (xhr.responseJSON && xhr.responseJSON.verification_redirect) {
                        var verificationLink = xhr.responseJSON.verification_redirect;
                        FormHelper.showAlertHtml(
                            $('#loginAlert'),
                            'warning',
                            firstError + ' <a href="' + verificationLink + '" class="fw-semibold ms-1">Verify your account</a>'
                        );
                        return;
                    }

                    FormHelper.showAlert($('#loginAlert'), 'warning', firstError);
                },
                onSuccess: function (response) {
                    FormHelper.showAlert($('#loginAlert'), 'success', response.message || 'OTP sent successfully. Redirecting...');
                    window.location.href = response.redirect || '/login/otp';
                }
            });

            this.attachAjaxForm({
                formSelector: '#resendVerificationForm',
                buttonSelector: '#resendVerificationBtn',
                alertSelector: '#loginAlert',
                defaultText: 'Resend Verification Email',
                loadingText: 'Sending verification link...',
                rules: {
                    email: { required: true, email: true }
                },
                fallbackErrorMessage: 'Unable to send verification email right now. Please try again.'
            });
        },

        initOtpVerifyForm: function () {
            this.attachAjaxForm({
                formSelector: '#otpVerifyForm',
                buttonSelector: '#otpVerifyBtn',
                alertSelector: '#otpAlert',
                defaultText: 'Verify & Login',
                loadingText: 'Verifying...',
                rules: {
                    otp: { required: true, digits: true, minlength: 6, maxlength: 6 }
                },
                messages: {
                    otp: {
                        required: 'Please enter the OTP sent to your email.',
                        digits: 'OTP must contain only numbers.',
                        minlength: 'OTP must be 6 digits.',
                        maxlength: 'OTP must be 6 digits.'
                    }
                },
                fallbackErrorMessage: 'Unable to verify OTP right now. Please try again.',
                onError: function (xhr, message) {
                    if (xhr.responseJSON && xhr.responseJSON.verification_redirect) {
                        FormHelper.showAlertHtml(
                            $('#otpAlert'),
                            'warning',
                            message + ' <a href="' + xhr.responseJSON.verification_redirect + '" class="fw-semibold ms-1">Verify your account</a>'
                        );
                        return;
                    }

                    FormHelper.showAlert($('#otpAlert'), 'danger', message);
                },
                onSuccess: function (response) {
                    FormHelper.showAlert($('#otpAlert'), 'success', 'OTP verified. Redirecting...');
                    window.location.href = response.redirect || '/home';
                }
            });

            this.attachAjaxForm({
                formSelector: '#contactVerifyForm',
                buttonSelector: '#contactVerifyBtn',
                alertSelector: '#contactVerifyAlert',
                defaultText: 'Verify Account',
                loadingText: 'Verifying...',
                rules: {
                    email_otp: { required: true, digits: true, minlength: 6, maxlength: 6 },
                    phone_otp: { required: true, digits: true, minlength: 6, maxlength: 6 }
                },
                messages: {
                    email_otp: {
                        required: 'Please enter the email verification code.',
                        digits: 'Email code must contain only numbers.',
                        minlength: 'Email code must be 6 digits.',
                        maxlength: 'Email code must be 6 digits.'
                    },
                    phone_otp: {
                        required: 'Please enter the phone verification code.',
                        digits: 'Phone code must contain only numbers.',
                        minlength: 'Phone code must be 6 digits.',
                        maxlength: 'Phone code must be 6 digits.'
                    }
                },
                fallbackErrorMessage: 'Unable to verify code right now. Please try again.',
                onSuccess: function (response) {
                    FormHelper.showAlert($('#contactVerifyAlert'), 'success', response.message || 'Verified. Redirecting...');
                    window.location.href = response.redirect || '/login';
                }
            });

            this.attachAjaxForm({
                formSelector: '#contactResendForm',
                buttonSelector: '#contactResendBtn',
                alertSelector: '#contactVerifyAlert',
                defaultText: 'Resend Verification Code',
                loadingText: 'Sending code...',
                fallbackErrorMessage: 'Unable to resend code right now. Please try again.',
                onSuccess: function (response) {
                    FormHelper.showAlert($('#contactVerifyAlert'), 'success', response.message || 'Verification code resent successfully.');

                    if (response.expires_at) {
                        FormHelper.resetOtpTimer('#otp-timer', response.expires_at);
                    }

                    if (response.debug_email_otp) {
                        $('#stagingEmailOtp').text(response.debug_email_otp);
                        $('#email_otp').val(response.debug_email_otp);
                    }

                    if (response.debug_phone_otp) {
                        $('#stagingPhoneOtp').text(response.debug_phone_otp);
                        $('#phone_otp').val(response.debug_phone_otp);
                    }
                }
            });
        },

        initPhoneVerificationForm: function () {
            this.attachAjaxForm({
                formSelector: '#phoneOtpSendForm',
                buttonSelector: '#phoneOtpSendBtn',
                alertSelector: '#phoneVerifyAlert',
                defaultText: 'Send OTP',
                loadingText: 'Sending OTP...',
                rules: {
                    phone_number: { required: true, digits: true, minlength: 10, maxlength: 15 }
                },
                messages: {
                    phone_number: {
                        required: 'Please enter your mobile number.',
                        digits: 'Mobile number should contain only digits.',
                        minlength: 'Mobile number must be at least 10 digits.',
                        maxlength: 'Mobile number cannot exceed 15 digits.'
                    }
                },
                fallbackErrorMessage: 'Unable to send OTP right now. Please try again.',
                beforeSubmit: function (ctx) {
                    var $phoneInput = ctx.form.find('[name="phone_number"]');
                    if (!$phoneInput.length) {
                        return;
                    }

                    var normalizedPhoneNumber = $.trim($phoneInput.val() || '').replace(/\D+/g, '');
                    $phoneInput.val(normalizedPhoneNumber);
                },
                onSuccess: function (response, ctx) {
                    FormHelper.showAlert($('#phoneVerifyAlert'), 'success', response.message || 'OTP sent successfully.');

                    if (ctx && ctx.form && ctx.form.length) {
                        var currentPhoneNumber = $.trim(ctx.form.find('[name="phone_number"]').val() || '');
                        $('form#phoneOtpVerifyForm').find('input[name="phone_number"]').val(currentPhoneNumber);
                    }

                    if (response.expires_at) {
                        FormHelper.resetOtpTimer('#otp-timer', response.expires_at);
                    }
                }
            });

            this.attachAjaxForm({
                formSelector: '#phoneOtpVerifyForm',
                buttonSelector: '#phoneOtpVerifyBtn',
                alertSelector: '#phoneVerifyAlert',
                defaultText: 'Verify Number',
                loadingText: 'Verifying...',
                rules: {
                    phone_number: { required: true, digits: true, minlength: 10, maxlength: 15 },
                    otp: { required: true, digits: true, minlength: 6, maxlength: 6 }
                },
                messages: {
                    phone_number: {
                        required: 'Please enter your mobile number.',
                        digits: 'Mobile number should contain only digits.',
                        minlength: 'Mobile number must be at least 10 digits.',
                        maxlength: 'Mobile number cannot exceed 15 digits.'
                    },
                    otp: {
                        required: 'Please enter the OTP sent to your mobile number.',
                        digits: 'OTP must contain only numbers.',
                        minlength: 'OTP must be 6 digits.',
                        maxlength: 'OTP must be 6 digits.'
                    }
                },
                fallbackErrorMessage: 'Unable to verify OTP right now. Please try again.',
                beforeSubmit: function (ctx) {
                    var $phoneInput = ctx.form.find('[name="phone_number"]');
                    if (!$phoneInput.length) {
                        return;
                    }

                    var normalizedPhoneNumber = $.trim($phoneInput.val() || '').replace(/\D+/g, '');
                    $phoneInput.val(normalizedPhoneNumber);
                },
                onSuccess: function (response) {
                    FormHelper.showAlert($('#phoneVerifyAlert'), 'success', response.message || 'Mobile number verified successfully.');
                    window.location.href = response.redirect || '/login';
                }
            });
        },

        initAdminProfileForm: function () {
            this.attachAjaxForm({
                formSelector: '#adminProfileForm',
                buttonSelector: '#adminProfileSubmitBtn',
                alertSelector: '#adminProfileAlert',
                defaultText: 'Save Changes',
                loadingText: 'Saving...',
                rules: $.extend({
                    name: { required: true, minlength: 3, maxlength: 255 },
                    email: { required: true, email: true, maxlength: 255 },
                    password: { minlength: 8 },
                    password_confirmation: {
                        required: function () {
                            return $.trim($('#password').val()).length > 0;
                        },
                        equalTo: '#password'
                    }
                }, window.ProfilePhoneNumbers ? ProfilePhoneNumbers.validationRules() : {
                    phone_number: { required: true, digits: true, minlength: 10, maxlength: 15 }
                }),
                messages: $.extend({
                    name: {
                        required: 'Please enter your full name.',
                        minlength: 'Full name must be at least 3 characters.'
                    },
                    email: {
                        required: 'Please enter your email address.',
                        email: 'Please enter a valid email address.'
                    },
                    password: {
                        minlength: 'Password must be at least 8 characters long.'
                    },
                    password_confirmation: {
                        required: 'Please confirm your password.',
                        equalTo: 'Password confirmation does not match.'
                    }
                }, window.ProfilePhoneNumbers ? ProfilePhoneNumbers.validationMessages() : {
                    phone_number: {
                        required: 'Please enter your phone number.',
                        digits: 'Phone number should contain only digits.',
                        minlength: 'Phone number must be at least 10 digits.',
                        maxlength: 'Phone number cannot exceed 15 digits.'
                    }
                }),
                fallbackErrorMessage: 'Unable to update profile right now. Please try again.',
                onSuccess: function (response, ctx) {
                    if (ctx && ctx.form && ctx.form.length) {
                        ctx.form.find('input[name="password"], input[name="password_confirmation"]').val('');
                    }

                    FormHelper.showAlert(
                        $('#adminProfileAlert'),
                        'success',
                        response.message || 'Profile updated successfully.'
                    );
                }
            });
        },

        profileValidationRules: function (includeMarketplaceFields) {
            var phoneRules = window.ProfilePhoneNumbers
                ? ProfilePhoneNumbers.validationRules()
                : { phone_number: { required: true, digits: true, minlength: 10, maxlength: 15 } };
            var rules = $.extend({
                name: { required: true, minlength: 3, maxlength: 255 },
                whatsapp_number: { required: true, digits: true, minlength: 10, maxlength: 15 },
            }, phoneRules);
            rules = $.extend(rules, {
                address: { required: true, minlength: 5, maxlength: 500 },
                city: { required: true, maxlength: 120 },
                state: { maxlength: 120 },
                pincode: { required: true, digits: true, minlength: 4, maxlength: 10 },
                date_of_birth: {
                    required: function () {
                        return !document.getElementById('date_of_birth_display');
                    },
                    date: true
                },
                password: { minlength: 8 },
                password_confirmation: {
                    required: function () {
                        return $.trim($('#password').val()).length > 0;
                    },
                    equalTo: '#password'
                }
            });

            if (includeMarketplaceFields) {
                rules.pan_number = { required: true, maxlength: 20 };
                rules.has_gst = { required: true };
                rules.gst_number = {
                    required: function () {
                        return $('input[name="has_gst"]:checked').val() === '1';
                    },
                    maxlength: 20
                };
                rules.government_certificate_number = { maxlength: 100 };
            }

            return rules;
        },

        profileValidationMessages: function (includeMarketplaceFields) {
            var phoneMessages = window.ProfilePhoneNumbers
                ? ProfilePhoneNumbers.validationMessages()
                : {
                    phone_number: {
                        required: 'Please enter your phone number.',
                        digits: 'Phone number should contain only digits.',
                        minlength: 'Phone number must be at least 10 digits.',
                        maxlength: 'Phone number cannot exceed 15 digits.'
                    }
                };
            var messages = $.extend({
                name: {
                    required: 'Please enter your full name.',
                    minlength: 'Full name must be at least 3 characters.'
                },
                whatsapp_number: {
                    required: 'Please enter your WhatsApp number.',
                    digits: 'WhatsApp number should contain only digits.',
                    minlength: 'WhatsApp number must be at least 10 digits.',
                    maxlength: 'WhatsApp number cannot exceed 15 digits.'
                },
                address: {
                    required: 'Please enter your address.',
                    minlength: 'Address must be at least 5 characters.'
                },
                city: {
                    required: 'Please enter your city.'
                },
                pincode: {
                    required: 'Please enter your pincode.',
                    digits: 'Pincode should contain only digits.',
                    minlength: 'Pincode must be at least 4 digits.',
                    maxlength: 'Pincode cannot exceed 10 digits.'
                },
                date_of_birth: {
                    required: 'Please enter your date of birth.',
                    date: 'Please enter a valid date of birth.'
                },
                password: {
                    minlength: 'Password must be at least 8 characters long.'
                },
                password_confirmation: {
                    required: 'Please confirm your password.',
                    equalTo: 'Password confirmation does not match.'
                }
            }, phoneMessages);

            if (includeMarketplaceFields) {
                messages.pan_number = {
                    required: 'Please enter your PAN number.',
                    maxlength: 'PAN number cannot exceed 20 characters.'
                };
                messages.has_gst = {
                    required: 'Please select whether you have a GST number.'
                };
                messages.gst_number = {
                    required: 'Please enter your GST number.',
                    maxlength: 'GST number cannot exceed 20 characters.'
                };
                messages.government_certificate_number = {
                    maxlength: 'Government certificate number cannot exceed 100 characters.'
                };
            }

            return messages;
        },

        toggleGstProfileField: function () {
            var hasGst = $('input[name="has_gst"]:checked').val() === '1';
            $('.js-gst-number-field').toggleClass('d-none', !hasGst);
            if (!hasGst) {
                $('#gst_number').val('').removeClass('is-invalid');
            }
        },

        profileFormBeforeSubmit: function (ctx) {
            ctx.form.find('.js-lines').each(function () {
                var el = this;
                var name = el.getAttribute('data-name');
                if (!name) {
                    return;
                }
                $(el).parent().find('input[type=hidden][data-generated="' + name + '"]').remove();
                String(el.value || '').split(/\r?\n/).map(function (value) {
                    return $.trim(value);
                }).filter(Boolean).forEach(function (line) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name + '[]';
                    input.value = line;
                    input.setAttribute('data-generated', name);
                    el.parentElement.appendChild(input);
                });
            });
            if (window.ProfilePhoneNumbers) {
                ProfilePhoneNumbers.normalizeInputs(ctx.form);
            } else {
                ctx.form.find('[name="phone_number"]').each(function () {
                    $(this).val($.trim($(this).val() || '').replace(/\D+/g, ''));
                });
            }
            ctx.form.find('[name="whatsapp_number"], [name="pincode"]').each(function () {
                $(this).val($.trim($(this).val() || '').replace(/\D+/g, ''));
            });
        },

        profileFormOnSuccess: function (response, ctx, alertSelector, onSaved) {
            var message = response.message || 'Profile updated successfully.';

            if (ctx && ctx.form && ctx.form.length) {
                ctx.form.find('input[name="password"], input[name="password_confirmation"]').val('');
            }

            if (response.redirect) {
                FormHelper.showToast('warning', message);
                window.setTimeout(function () {
                    window.location.href = response.redirect;
                }, 1500);
                return;
            }

            FormHelper.showToast('success', message);
            FormHelper.showAlert($(alertSelector), 'success', message);

            if (typeof onSaved === 'function') {
                onSaved(response, ctx);
            }
        },

        attachProfileUpdateForm: function (formSelector, buttonSelector, alertSelector, includeMarketplaceFields) {
            var self = this;
            this.attachAjaxForm({
                formSelector: formSelector,
                buttonSelector: buttonSelector,
                alertSelector: alertSelector,
                defaultText: 'Save Changes',
                loadingText: 'Saving...',
                rules: this.profileValidationRules(includeMarketplaceFields),
                messages: this.profileValidationMessages(includeMarketplaceFields),
                fallbackErrorMessage: 'Unable to update profile right now. Please try again.',
                validationMessage: 'Please fix the highlighted fields and try again.',
                beforeSubmit: function (ctx) {
                    self.profileFormBeforeSubmit(ctx);
                },
                onInvalid: function () {
                    self.showToast('warning', 'Please fix the highlighted fields and try again.');
                },
                onValidationError: function (xhr, message) {
                    self.showToast('warning', message);
                    self.showAlert($(alertSelector), 'warning', message);
                },
                onError: function (xhr, message) {
                    self.showToast('error', message);
                    self.showAlert($(alertSelector), 'danger', message);
                },
                onSuccess: function (response, ctx) {
                    self.profileFormOnSuccess(response, ctx, alertSelector);
                }
            });
        },

        initEducatorProfileForm: function () {
            var self = this;
            if (!$('#educatorProfileForm').length) {
                return;
            }

            this.attachAjaxForm({
                formSelector: '#educatorProfileForm',
                buttonSelector: '#educatorProfileSubmitBtn',
                alertSelector: '#educatorProfileAlert',
                defaultText: 'Save changes',
                loadingText: 'Saving...',
                rules: this.profileValidationRules(false),
                messages: this.profileValidationMessages(false),
                fallbackErrorMessage: 'Unable to update profile right now. Please try again.',
                validationMessage: 'Please fix the highlighted fields and try again.',
                beforeSubmit: function (ctx) {
                    self.profileFormBeforeSubmit(ctx);
                },
                onInvalid: function () {
                    self.showToast('warning', 'Please fix the highlighted fields and try again.');
                },
                onValidationError: function (xhr, message) {
                    self.showToast('warning', message);
                    self.showAlert($('#educatorProfileAlert'), 'warning', message);
                },
                onError: function (xhr, message) {
                    self.showToast('error', message);
                    self.showAlert($('#educatorProfileAlert'), 'danger', message);
                },
                onSuccess: function (response, ctx) {
                    self.profileFormOnSuccess(response, ctx, '#educatorProfileAlert', function (payload) {
                        if (payload.display_name) {
                            $('.edu-profile-hero__title').text(payload.display_name);
                        }

                        if (payload.photo_url) {
                            var cacheBustedUrl = payload.photo_url + (payload.photo_url.indexOf('?') >= 0 ? '&' : '?') + 't=' + Date.now();
                            var $preview = $('#eduProfilePhotoPreview');
                            if ($preview.length) {
                                if ($preview.is('img')) {
                                    $preview.attr('src', cacheBustedUrl);
                                } else {
                                    var $img = $('<img>', {
                                        src: cacheBustedUrl,
                                        alt: '',
                                        class: 'edu-photo-upload__preview',
                                        id: 'eduProfilePhotoPreview'
                                    });
                                    $preview.replaceWith($img);
                                }
                            }

                            var $heroAvatar = $('.edu-profile-hero__avatar');
                            if ($heroAvatar.length && $heroAvatar.is('img')) {
                                $heroAvatar.attr('src', cacheBustedUrl);
                            } else if ($heroAvatar.length) {
                                var $heroImg = $('<img>', {
                                    src: cacheBustedUrl,
                                    alt: '',
                                    class: 'edu-profile-hero__avatar'
                                });
                                $heroAvatar.replaceWith($heroImg);
                            }
                        }

                        if (typeof payload.take_tuitions === 'boolean') {
                            var $badge = $('.edu-profile-type-badge');
                            $badge.toggleClass('edu-profile-type-badge--tutor', payload.take_tuitions);
                            $badge.toggleClass('edu-profile-type-badge--teacher', !payload.take_tuitions);
                            $badge.html(payload.take_tuitions
                                ? '<i class="fa-solid fa-chalkboard-user" aria-hidden="true"></i> Tutor profile'
                                : '<i class="fa-solid fa-school" aria-hidden="true"></i> Experienced teacher profile');
                        }

                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    });
                }
            });
        },

        initUserProfileForm: function () {
            this.attachProfileUpdateForm('#userProfileForm', '#userProfileSubmitBtn', '#userProfileAlert', false);
        },

        initMarketplaceProfileForms: function () {
            this.toggleGstProfileField();
            $(document).off('change.profileGst', 'input[name="has_gst"]').on('change.profileGst', 'input[name="has_gst"]', function () {
                FormHelper.toggleGstProfileField();
            });

            this.attachProfileUpdateForm('#vendorProfileForm', '#vendorProfileSubmitBtn', '#vendorProfileAlert', true);
            this.attachProfileUpdateForm('#consultantProfileForm', '#consultantProfileSubmitBtn', '#consultantProfileAlert', true);
        },

        init: function () {
            this.initRegisterForm();
            this.initGoogleCompleteForm();
            this.initAdminCreateUserPlaceAutocomplete();
            this.initLoginForms();
            this.initOtpVerifyForm();
            this.initPhoneVerificationForm();
            this.initAdminProfileForm();
            this.initUserProfileForm();
            this.initMarketplaceProfileForms();
            this.initEducatorProfileForm();
            this.initOtpTimer('#otp-timer');
        }
    };

    window.FormHelper = FormHelper;

    $(function () {
        FormHelper.init();
    });
})(window.jQuery);
