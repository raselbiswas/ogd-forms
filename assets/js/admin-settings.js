(function () {
    var provider = document.getElementById('fl-provider');
    if (!provider) {
        return;
    }
    var recaptchaRows = document.querySelectorAll('.ogd-forms-row-recaptcha');
    var turnstileRows = document.querySelectorAll('.ogd-forms-row-turnstile');
    function toggle() {
        var value = provider.value;
        var showRecaptcha = value === 'recaptcha_v2' || value === 'recaptcha_v3';
        var showTurnstile = value === 'turnstile';
        recaptchaRows.forEach(function (row) {
            row.style.display = showRecaptcha ? '' : 'none';
        });
        turnstileRows.forEach(function (row) {
            row.style.display = showTurnstile ? '' : 'none';
        });
    }
    provider.addEventListener('change', toggle);
    toggle();
})();
