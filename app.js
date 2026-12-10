/* QUADRO HUB shared behaviour: menu drawer, form validation messages, confirm dialog, double-submit guard,
   cash change, payment method switch, printing and the Cashier's new-submission notice. No libraries. */
(function () {
    'use strict';
    document.documentElement.classList.add('js');
    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ---- mobile menu ---- */
    var toggle = $('[data-nav-toggle]');
    function setNav(open) {
        document.body.classList.toggle('nav-open', open);
        if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    if (toggle) { toggle.addEventListener('click', function () { setNav(!document.body.classList.contains('nav-open')); }); }
    $$('[data-nav-close]').forEach(function (el) { el.addEventListener('click', function () { setNav(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setNav(false); } });

    /* ---- validation messages (shown only after the user tries to submit; never styles the browser's :invalid) ---- */
    function clearError(field) {
        var wrap = field.closest('.field');
        if (!wrap) { return; }
        wrap.classList.remove('is-invalid');
        var msg = $('.field-error', wrap);
        if (msg) { msg.remove(); }
        field.removeAttribute('aria-invalid');
    }
    function showError(field, text) {
        var wrap = field.closest('.field');
        if (!wrap) { return; }
        clearError(field);
        wrap.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');
        var msg = document.createElement('span');
        msg.className = 'field-error';
        msg.textContent = text;
        wrap.appendChild(msg);
    }
    function messageFor(field) {
        var v = field.validity;
        if (v.valueMissing) { return 'This field is required.'; }
        if (v.typeMismatch) { return 'Enter a valid value.'; }
        if (v.tooShort) { return 'Use at least ' + field.minLength + ' characters.'; }
        if (v.rangeUnderflow) { return 'The value must be at least ' + field.min + '.'; }
        if (v.rangeOverflow) { return 'The value must be at most ' + field.max + '.'; }
        if (v.patternMismatch) { return field.title || 'The format is not valid.'; }
        return 'Please check this value.';
    }
    window.QH = window.QH || {};
    window.QH.showError = showError;
    window.QH.clearError = clearError;

    $$('form[data-validate]').forEach(function (form) {
        form.setAttribute('novalidate', '');
        form.addEventListener('input', function (e) { clearError(e.target); });
        form.addEventListener('submit', function (e) {
            var first = null;
            $$('input, select, textarea', form).forEach(function (f) {
                if (f.disabled || f.type === 'hidden' || f.closest('[hidden]')) { return; }
                if (!f.checkValidity()) { showError(f, messageFor(f)); first = first || f; }
            });
            if (first) { e.preventDefault(); first.focus(); }
        });
    });

    /* ---- confirm dialog: <form data-confirm="..."> or <button data-confirm="..."> ---- */
    var dialog = $('#confirm-dialog');
    function confirmThen(text, title, okLabel, run) {
        if (!dialog || typeof dialog.showModal !== 'function') { if (window.confirm(text)) { run(); } return; }
        $('#confirm-title').textContent = title || 'Please confirm';
        $('#confirm-text').textContent = text;
        $('#confirm-ok').textContent = okLabel || 'Confirm';
        dialog.returnValue = '';
        dialog.onclose = function () { if (dialog.returnValue === 'ok') { run(); } };
        dialog.showModal();
    }
    window.QH.confirm = confirmThen;
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('button[data-confirm], a[data-confirm]');
        if (!btn || btn.dataset.confirmed) { return; }
        e.preventDefault();
        confirmThen(btn.dataset.confirm, btn.dataset.confirmTitle, btn.dataset.confirmOk, function () {
            if (btn.tagName === 'A') { window.location = btn.href; return; }
            btn.dataset.confirmed = '1';
            if (btn.form && typeof btn.form.requestSubmit === 'function') { btn.form.requestSubmit(btn); } else { btn.click(); }
        });
    });

    /* ---- double-submit guard: the button shows a spinner and cannot be pressed again ---- */
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.dataset.noGuard !== undefined) { return; }
        var btns = $$('button[type="submit"], button:not([type])', form);
        window.setTimeout(function () {
            btns.forEach(function (b) { b.classList.add('is-loading'); b.setAttribute('disabled', 'disabled'); });
        }, 0);
        window.setTimeout(function () { btns.forEach(function (b) { b.classList.remove('is-loading'); b.removeAttribute('disabled'); }); }, 15000);
    });
    window.addEventListener('pageshow', function (e) {          // back button: unlock forms
        if (e.persisted) { $$('button.is-loading').forEach(function (b) { b.classList.remove('is-loading'); b.removeAttribute('disabled'); }); }
    });

    /* ---- QH loading screen: login page only. Shows for LOADER_MS when the page opens and again when signing in. ---- */
    var loader = $('#qh-loader');
    var loginForm = $('.login-card form');
    if (loader && loginForm) {
        var LOADER_MS = 1000;                                      // how long the loading screen shows when signing in (milliseconds)
        var hideAfterMin = function () { window.setTimeout(function () { loader.classList.add('is-hidden'); }, Math.max(0, LOADER_MS - window.performance.now())); };
        if (document.readyState === 'complete') { hideAfterMin(); } else { window.addEventListener('load', hideAfterMin); }   // shows when the login page opens
        loginForm.addEventListener('submit', function (e) {
            if (e.defaultPrevented || loginForm.dataset.qhGo) { return; }   // invalid form or already waited: let it through
            e.preventDefault();
            loader.style.animation = 'none';
            loader.classList.remove('is-hidden');
            window.setTimeout(function () { loginForm.dataset.qhGo = '1'; loginForm.submit(); }, LOADER_MS);
        });
        window.addEventListener('pageshow', function (e) {         // back button: never leave the loader stuck on screen
            if (e.persisted) { loader.classList.add('is-hidden'); delete loginForm.dataset.qhGo; }
        });
    }

    /* ---- printing ---- */
    $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });

    /* ---- Cashier payment page: method switch + cash change ---- */
    var payForm = $('[data-pay-form]');
    if (payForm) {
        var methodInputs = $$('input[name="method"]', payForm);
        var panels = $$('.method-panel', payForm);
        var amount = $('[data-amount]', payForm);
        var received = $('[data-received]', payForm);
        var change = $('[data-change]', payForm);
        var money = function (n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
        var syncMethod = function () {
            var chosen = (methodInputs.filter(function (i) { return i.checked; })[0] || {}).value || 'cash';
            panels.forEach(function (p) {
                var on = p.dataset.method === chosen;
                p.hidden = !on;
                $$('input, textarea', p).forEach(function (i) { i.disabled = !on; });
            });
            updateChange();
        };
        var updateChange = function () {
            if (!amount || !received || !change) { return; }
            var due = parseFloat(amount.value) || 0;
            var got = parseFloat(received.value) || 0;
            var diff = Math.round((got - due) * 100) / 100;
            change.classList.toggle('is-short', got > 0 && diff < 0 || (got === 0 && due > 0));
            change.textContent = got <= 0 ? 'Enter the cash received.' : (diff < 0 ? 'Short by ' + money(-diff) : 'Change: ' + money(diff));
        };
        methodInputs.forEach(function (i) { i.addEventListener('change', syncMethod); });
        if (amount) { amount.addEventListener('input', updateChange); }
        if (received) { received.addEventListener('input', updateChange); }
        $$('[data-set-received]', payForm).forEach(function (b) {
            b.addEventListener('click', function () { received.value = b.dataset.setReceived; updateChange(); received.focus(); });
        });
        syncMethod();
        var rejectBox = $('[data-reject-box]');
        var rejectBtn = $('[data-reject-toggle]');
        if (rejectBtn && rejectBox) { rejectBtn.addEventListener('click', function () { rejectBox.hidden = !rejectBox.hidden; if (!rejectBox.hidden) { $('textarea', rejectBox).focus(); } }); }
    }
})();
