(function () {
    function showErrors(form, errors) {
        form.querySelectorAll('.ogd-forms-error').forEach(function (el) {
            el.textContent = '';
        });
        Object.keys(errors || {}).forEach(function (key) {
            var el = form.querySelector('[data-error-for="' + key + '"]');
            if (el) {
                el.textContent = errors[key];
            }
        });
    }

    function submitForm(form) {
        var message = form.querySelector('.ogd-forms-message');
        var button = form.querySelector('.ogd-forms-submit');
        var data = new FormData(form);
        data.append('action', 'ogd_forms_submit');
        data.append('form_id', form.dataset.formId);

        button.disabled = true;
        message.textContent = '';

        fetch(window.ogdFormsAjax.url, {
            method: 'POST',
            body: data,
            credentials: 'same-origin'
        }).then(function (res) {
            return res.json();
        }).then(function (json) {
            button.disabled = false;
            if (json && json.success) {
                form.reset();
                showErrors(form, {});
                message.textContent = (json.data && json.data.message) || 'Thank you.';
                message.classList.remove('ogd-forms-failed');
                message.classList.add('ogd-forms-success');
            } else {
                var errors = (json && json.data && json.data.errors) || {};
                var msg = (json && json.data && json.data.message) || '';
                showErrors(form, errors);
                if (msg) {
                    message.textContent = msg;
                }
                message.classList.remove('ogd-forms-success');
                if (msg || Object.keys(errors).length) {
                    message.classList.add('ogd-forms-failed');
                }
            }
        }).catch(function () {
            button.disabled = false;
            message.textContent = 'Something went wrong. Please try again.';
            message.classList.remove('ogd-forms-success');
            message.classList.add('ogd-forms-failed');
        });
    }

    document.querySelectorAll('.ogd-forms-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var provider = form.dataset.spam;
            var settings = window.ogdFormsSpam || {};
            if (provider === 'recaptcha_v3' && window.grecaptcha && settings.recaptchaSiteKey) {
                window.grecaptcha.ready(function () {
                    window.grecaptcha.execute(settings.recaptchaSiteKey, { action: 'ogd-forms' }).then(function (token) {
                        var input = form.querySelector('input[name="fl_recaptcha_token"]');
                        if (!input) {
                            input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'fl_recaptcha_token';
                            form.appendChild(input);
                        }
                        input.value = token;
                        submitForm(form);
                    });
                });
            } else {
                submitForm(form);
            }
        });
    });
})();
