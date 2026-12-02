// Administration pages: "back" button of the message pages, confirmation of dangerous
// actions (data-adm-confirm="question"), "check every box" of a table (data-adm-check-all)
// and character counters (data-adm-count).
(function () {
    'use strict';
    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-adm-back]')) {
            event.preventDefault();
            history.back();
            return;
        }
        var confirmed = event.target.closest('[data-adm-confirm]');
        if (confirmed && !window.confirm(confirmed.getAttribute('data-adm-confirm'))) {
            event.preventDefault();
        }
    });
    // Live length of a field: <textarea data-adm-count="id of the counter">.
    function count(field) {
        var counter = document.getElementById(field.getAttribute('data-adm-count'));
        if (counter) {
            counter.textContent = String(field.value.length);
        }
    }
    document.addEventListener('input', function (event) {
        if (event.target.matches('[data-adm-count]')) {
            count(event.target);
        }
    });
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-adm-count]').forEach(count);
    });
    document.addEventListener('change', function (event) {
        var all = event.target.closest('[data-adm-check-all]');
        if (all) {
            all.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(function (box) {
                box.checked = all.checked;
            });
        }
    });
})();
