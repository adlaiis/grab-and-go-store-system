// Prevents double submits: after a form is sent, its submit buttons show "Saving…"
// and further clicks are ignored. (The button isn't truly disabled, because a disabled
// button's name wouldn't be sent, and the server uses that name to know which form it is.)
(function () {
    // only the save forms (they carry a one-time token); delete forms have their own confirm dialog
    document.querySelectorAll('form').forEach(function (form) {
        if (!form.querySelector('input[name="form_token"]')) return;
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            form.querySelectorAll('[type="submit"]').forEach(function (btn) {
                btn.setAttribute('aria-disabled', 'true');
                btn.style.pointerEvents = 'none';
                btn.style.opacity = '0.6';
                if (btn.tagName === 'INPUT' && btn.name !== 'btnsearch') {
                    btn.dataset.label = btn.value;
                    btn.value = 'Saving…';
                }
            });
        });
    });

    // if the user comes back with the Back button, re-enable the form
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
            form.dataset.submitting = '';
            form.querySelectorAll('[type="submit"]').forEach(function (btn) {
                btn.removeAttribute('aria-disabled');
                btn.style.pointerEvents = '';
                btn.style.opacity = '';
                if (btn.dataset.label) btn.value = btn.dataset.label;
            });
        });
    });
})();
