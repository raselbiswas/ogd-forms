(function () {
    var form = document.getElementById('ogd-forms-entries-search');
    var container = document.getElementById('ogd-forms-entries-results');
    if (!form || !container || typeof ogdFormsEntries === 'undefined') {
        return;
    }
    var input = document.getElementById('ogd-forms-search-input');
    var formIdInput = form.querySelector('input[name="form_id"]');
    var button = form.querySelector('input[type="submit"]');
    function formId() {
        return formIdInput ? parseInt(formIdInput.value || '0', 10) || 0 : 0;
    }
    function pageUrl(search, paged) {
        var url = 'admin.php?page=ogd-forms-entries';
        var id = formId();
        if (id > 0) {
            url += '&form_id=' + id;
        }
        if (search) {
            url += '&ogd_forms_search=' + encodeURIComponent(search);
        }
        if (paged > 1) {
            url += '&paged=' + paged;
        }
        return url;
    }
    function load(search, paged) {
        container.style.opacity = '0.5';
        if (button) {
            button.disabled = true;
        }
        var data = new FormData();
        data.append('action', 'ogd_forms_entries');
        data.append('nonce', ogdFormsEntries.nonce);
        data.append('form_id', formId());
        data.append('search', search);
        data.append('paged', paged);
        fetch(ogdFormsEntries.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (!result || !result.success || !result.data || !result.data.html) {
                    window.location.href = pageUrl(search, paged);
                    return;
                }
                container.innerHTML = result.data.html;
                container.style.opacity = '';
                if (button) {
                    button.disabled = false;
                }
                if (window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', pageUrl(search, paged));
                }
            })
            .catch(function () {
                window.location.href = pageUrl(search, paged);
            });
    }
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        load(input ? input.value.trim() : '', 1);
    });
    container.addEventListener('click', function (event) {
        var link = event.target.closest('a');
        if (!link || !link.href) {
            return;
        }
        if (!link.closest('.tablenav-pages')) {
            return;
        }
        event.preventDefault();
        var url = new URL(link.href);
        var paged = parseInt(url.searchParams.get('paged') || '1', 10) || 1;
        load(url.searchParams.get('ogd_forms_search') || '', paged);
    });
})();
