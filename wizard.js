/* Staff transaction wizard.
   All five steps are in one <form>, so switching steps never loses data. This script only shows/hides steps, finds
   existing customers, previews prices and checks the same required fields the server checks. The server recalculates
   every price and validates everything again on submit. */
(function () {
    'use strict';
    var form = document.getElementById('wizard');
    if (!form) { return; }

    var cfg = JSON.parse(document.getElementById('wizard-config').textContent);
    var pricing = cfg.pricing;
    var services = {};
    pricing.services.forEach(function (s) { services[s.id] = s; });

    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
    var money = function (n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var STEPS = 5;
    var current = 1;
    var touched = {};
    var tried = false;                  // true after a failed attempt to submit: problem steps are then highlighted
    var dirty = false;
    var submitting = false;
    var customer = null;                // selected existing customer (with vehicles) or null

    var el = {
        customerId: $('#customer-id'), name: $('#customer-name'), phone: $('#customer-phone'), email: $('#customer-email'),
        address: $('#customer-address'), search: $('#customer-search'), results: $('#customer-results'),
        picked: $('#customer-picked'), phoneMatch: $('#phone-match'),
        vehicleId: $('#vehicle-id'), vType: $('#vehicle-type'), vClass: $('#moto-class'), classField: $('#moto-class-field'),
        brand: $('#vehicle-brand'), plate: $('#vehicle-plate'), color: $('#vehicle-color'),
        vOptions: $('#vehicle-options'), vNew: $('#vehicle-new'), sizeNote: $('#vehicle-size-note'),
        total: $('#total-amount'), back: $('#btn-back'), next: $('#btn-next')
    };

    /* ------------------------------------------------------------ helpers */
    function normPhone(v) {
        var d = (v || '').replace(/\D/g, '');
        if (d.length === 12 && d.indexOf('63') === 0) { return '0' + d.slice(2); }
        return d;
    }
    function plateOk(p) { return /^[A-Z0-9][A-Z0-9 \-]{1,14}$/i.test((p || '').trim()); }
    function selectedIds() {
        return $$('input[name="service_ids[]"]', form).filter(function (c) { return c.checked; }).map(function (c) { return parseInt(c.value, 10); });
    }
    function currentVehicle() {
        var id = el.vehicleId.value;
        if (id && customer) {
            var found = (customer.vehicles || []).filter(function (v) { return String(v.id) === String(id); })[0];
            if (found) { return { existing: true, id: found.id, type: found.vehicle_type, cls: found.motorcycle_class || '', brand: found.brand || '', model: '', plate: found.plate_number || '', color: found.color || '' }; }
        }
        return { existing: false, id: '', type: el.vType.value, cls: el.vClass.value, brand: el.brand.value.trim(), model: '', plate: el.plate.value.trim(), color: el.color.value.trim() };
    }
    function pricingKey(type, cls) {
        if (!type) { return null; }
        if (type === 'Motorcycle') { return cls ? 'Motorcycle ' + cls : null; }
        return pricing.sizeMap[type] || null;
    }
    function priceOf(service, key) {
        if (!service.bySize) { return service.price; }
        if (!key) { return null; }
        var p = service.sizePrices && service.sizePrices[key];
        return p === undefined || p === null ? null : Number(p);
    }

    /* ------------------------------------------------------------ prices */
    function updatePrices() {
        var v = currentVehicle();
        var key = pricingKey(v.type, v.cls);
        var sum = 0, unknown = false;
        pricing.services.forEach(function (s) {
            var priceEl = $('[data-price-for="' + s.id + '"]');
            var p = priceOf(s, key);
            if (priceEl) { priceEl.textContent = p === null ? 'from ' + money(s.price) : money(p); }
        });
        selectedIds().forEach(function (id) {
            var p = priceOf(services[id], key);
            if (p === null) { unknown = true; } else { sum += p; }
        });
        el.total.textContent = money(sum) + (unknown ? '+' : '');
        el.total.title = unknown ? 'The wash package price is added once the vehicle type is chosen.' : '';
        return { total: sum, unknown: unknown, key: key };
    }

    /* ------------------------------------------------------------ step 1: service cards */
    $$('.service-card', form).forEach(function (card) {
        var box = $('input', card);
        box.addEventListener('change', function () {
            if (box.checked && card.dataset.bySize === '1') {          // only one wash package per vehicle
                $$('.service-card[data-by-size="1"] input', form).forEach(function (other) { if (other !== box) { other.checked = false; } });
            }
            refreshCards();
            refresh();
        });
    });
    function refreshCards() {
        $$('.service-card', form).forEach(function (card) {
            var on = $('input', card).checked;
            card.classList.toggle('is-selected', on);
            $('.pick-text', card).textContent = on ? 'Selected ✓' : 'Tap to select';
        });
    }

    /* ------------------------------------------------------------ step 2: customer search */
    var timer = null;
    function lookup(q, cb) {
        fetch(cfg.lookupUrl + '&q=' + encodeURIComponent(q), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : []; }).then(cb).catch(function () { cb([]); });
    }
    el.search.addEventListener('input', function () {
        window.clearTimeout(timer);
        var q = el.search.value.trim();
        if (q.length < 2) { el.results.textContent = ''; return; }
        timer = window.setTimeout(function () {
            lookup(q, function (list) {
                el.results.textContent = '';
                if (!list.length) {
                    var none = document.createElement('p');
                    none.className = 'muted small';
                    none.textContent = 'No existing customer found. Fill in the details below to add a new one.';
                    el.results.appendChild(none);
                    return;
                }
                list.forEach(function (c) {
                    var b = document.createElement('button');
                    b.type = 'button'; b.className = 'pick-card';
                    var n = document.createElement('strong'); n.textContent = c.full_name;
                    var d = document.createElement('div'); d.className = 'muted small';
                    d.textContent = c.phone + ' · ' + (c.vehicles.length ? c.vehicles.map(function (v) { return (v.plate_number || v.vehicle_type); }).join(', ') : 'no vehicles yet');
                    b.appendChild(n); b.appendChild(d);
                    b.addEventListener('click', function () { selectCustomer(c); el.results.textContent = ''; el.search.value = ''; });
                    el.results.appendChild(b);
                });
            });
        }, 250);
    });

    function lockCustomerFields(lock) {
        [el.name, el.phone, el.email, el.address].forEach(function (f) { f.readOnly = lock; });
        el.picked.hidden = !lock;
    }
    function selectCustomer(c, keepVehicle) {
        customer = c;
        if (!keepVehicle) { el.vehicleId.value = ''; }
        el.customerId.value = c.id;
        el.name.value = c.full_name; el.phone.value = c.phone; el.email.value = c.email || ''; el.address.value = c.address || '';
        lockCustomerFields(true);
        el.phoneMatch.hidden = true;
        renderVehicleOptions();
        refresh(); dirty = true;
    }
    $('#customer-clear').addEventListener('click', function () {
        customer = null;
        el.customerId.value = ''; el.vehicleId.value = '';
        [el.name, el.phone, el.email, el.address].forEach(function (f) { f.value = ''; });
        lockCustomerFields(false);
        renderVehicleOptions();
        refresh(); el.name.focus();
    });
    // A typed phone number that already belongs to a customer: offer that record instead of creating a duplicate.
    el.phone.addEventListener('input', function () {
        if (customer) { return; }
        var p = normPhone(el.phone.value);
        el.phoneMatch.hidden = true;
        if (p.length !== 11) { return; }
        lookup(p, function (list) {
            var hit = list.filter(function (c) { return normPhone(c.phone) === p; })[0];
            if (!hit || customer) { return; }
            el.phoneMatch.textContent = '';
            el.phoneMatch.appendChild(document.createTextNode('This number already belongs to ' + hit.full_name + '. '));
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'btn btn-ghost btn-sm'; b.textContent = 'Use this customer';
            b.addEventListener('click', function () { selectCustomer(hit); });
            el.phoneMatch.appendChild(b);
            el.phoneMatch.hidden = false;
        });
    });

    /* ------------------------------------------------------------ step 3: vehicle */
    function setNewVehicleEnabled(on) {
        el.vNew.hidden = !on;
        $$('input, select', el.vNew).forEach(function (f) { f.disabled = !on; });
    }
    function renderVehicleOptions() {
        el.vOptions.textContent = '';
        var list = customer ? (customer.vehicles || []) : [];
        if (!list.length) {
            el.vOptions.hidden = true;
            if (!customer) { el.vehicleId.value = ''; }
            setNewVehicleEnabled(true);
            updateVehicleUi();
            return;
        }
        el.vOptions.hidden = false;
        var title = document.createElement('p');
        title.className = 'muted small';
        title.textContent = 'This customer has ' + list.length + ' saved vehicle' + (list.length > 1 ? 's' : '') + '. Choose one or register a new one.';
        el.vOptions.appendChild(title);
        var wrap = document.createElement('div'); wrap.className = 'vehicle-options';
        var typed = !!(el.brand.value.trim() || el.plate.value.trim());
        function add(value, label, sub, checked) {
            var l = document.createElement('label'); l.className = 'vehicle-option';
            var r = document.createElement('input'); r.type = 'radio'; r.name = 'vehicle_choice'; r.value = value; r.checked = checked;
            var t = document.createElement('div');
            var s = document.createElement('strong'); s.textContent = label;
            t.appendChild(s);
            if (sub) { var d = document.createElement('div'); d.className = 'muted small'; d.textContent = sub; t.appendChild(d); }
            l.appendChild(r); l.appendChild(t);
            r.addEventListener('change', function () { chooseVehicle(value); });
            wrap.appendChild(l);
        }
        list.forEach(function (v) {
            add(String(v.id), v.brand + ' · ' + (v.plate_number || 'no plate'),
                v.vehicle_type + (v.motorcycle_class ? ' / ' + v.motorcycle_class : '') + (v.color ? ' · ' + v.color : ''),
                String(v.id) === String(el.vehicleId.value));
        });
        add('', 'Register a new vehicle', 'For a vehicle this customer has not brought in before', !el.vehicleId.value && typed);
        el.vOptions.appendChild(wrap);
        chooseVehicle(el.vehicleId.value, true);
    }
    function chooseVehicle(id, silent) {
        el.vehicleId.value = id || '';
        var picked = !!id;
        setNewVehicleEnabled(!picked);
        if (!silent) { dirty = true; }
        updateVehicleUi();
        refresh();
    }
    function updateVehicleUi() {
        var isMoto = el.vType.value === 'Motorcycle';
        el.classField.hidden = !isMoto;
        el.vClass.disabled = !isMoto || el.vNew.hidden;
        var v = currentVehicle();
        var key = pricingKey(v.type, v.cls);
        el.sizeNote.textContent = v.existing ? 'Using a saved vehicle. Its details are not changed by this transaction.'
            : (v.type ? 'Size class for pricing: ' + (key || 'choose the motorcycle class') + '.' : '');
    }
    [el.vType, el.vClass].forEach(function (f) { f.addEventListener('change', function () { updateVehicleUi(); refresh(); }); });
    el.plate.addEventListener('input', function () { el.plate.value = el.plate.value.toUpperCase(); });

    /* ------------------------------------------------------------ validation (same rules as the server) */
    function validate() {
        var out = { 1: [], 2: [], 3: [], 4: [] };
        var chosenPackages = $$('.service-card[data-by-size="1"] input', form).filter(function (c) { return c.checked; }).length;
        if (chosenPackages !== 1) { out[1].push('Choose exactly one main washing service, Basic Wash or Premium Wash.'); }
        if (!el.customerId.value) {
            if (!el.name.value.trim()) { out[2].push('Enter the customer name.'); }
            if (!/^09\d{9}$/.test(normPhone(el.phone.value))) { out[2].push('Enter a valid Philippine mobile number, e.g. 09171234567.'); }
        }
        var v = currentVehicle();
        if (customer && !v.existing && !el.vehicleId.value && !(el.brand.value.trim() || el.plate.value.trim() || el.vType.value) && (customer.vehicles || []).length) {
            out[3].push('Choose one of the customer’s vehicles or register a new one.');
        }
        if (!v.existing) {
            if (!v.type) { out[3].push('Choose the vehicle type.'); }
            if (v.type === 'Motorcycle' && !v.cls) { out[3].push('Choose Standard or Big Bike.'); }
            if (!v.brand) { out[3].push('Enter the vehicle brand.'); }
            if (!v.plate) { out[3].push('Enter the plate number.'); } else if (!plateOk(v.plate)) { out[3].push('Plate number can only contain letters, numbers, spaces and dashes.'); }
        }
        return out;
    }
    var STEP_NAMES = { 1: 'Washing Services', 2: 'Customer Information', 3: 'Vehicle Information', 4: 'Transaction Summary' };

    /* ------------------------------------------------------------ summaries */
    function text(tag, str, cls) { var n = document.createElement(tag); n.textContent = str; if (cls) { n.className = cls; } return n; }
    function fillSummary() {
        var v = currentVehicle();
        var sumC = $('#sum-customer'), sumV = $('#sum-vehicle'), sumS = $('#sum-services');
        sumC.textContent = '';
        if (el.name.value.trim() || el.phone.value.trim()) {
            sumC.className = '';
            sumC.appendChild(text('strong', el.name.value.trim() || '(no name)'));
            sumC.appendChild(text('div', el.phone.value.trim() || '(no number)', 'muted'));
            if (el.customerId.value) { sumC.appendChild(text('div', 'Existing customer', 'muted small')); }
        } else { sumC.className = 'muted'; sumC.textContent = 'Not entered yet'; }

        sumV.textContent = '';
        if (v.type || v.existing) {
            sumV.className = '';
            sumV.appendChild(text('strong', v.brand || v.type));
            sumV.appendChild(text('div', [v.type + (v.cls ? ' / ' + v.cls : ''), v.plate, v.color].filter(Boolean).join(' · '), 'muted'));
            if (v.existing) { sumV.appendChild(text('div', 'Saved vehicle', 'muted small')); }
        } else { sumV.className = 'muted'; sumV.textContent = 'Not entered yet'; }

        var p = updatePrices();
        sumS.textContent = '';
        var ids = selectedIds();
        ids.forEach(function (id) {
            var price = priceOf(services[id], p.key);
            var li = document.createElement('li');
            li.appendChild(text('span', services[id].name));
            li.appendChild(text('span', price === null ? 'price set after vehicle type' : money(price)));
            sumS.appendChild(li);
        });
        if (!ids.length) { sumS.appendChild(text('li', 'No service selected yet')); } else {
            var t = document.createElement('li');
            t.appendChild(text('span', 'Total amount'));
            t.appendChild(text('span', money(p.total) + (p.unknown ? ' + package' : '')));
            sumS.appendChild(t);
        }
    }
    function fillFinal(problems) {
        var list = $('#final-checklist'), status = $('#final-status'), box = $('#final-summary');
        list.textContent = '';
        var bad = 0;
        [1, 2, 3].forEach(function (n) {
            var li = document.createElement('li');
            var mark = text('span', problems[n].length ? '!' : '✓', 'mark');
            var body = document.createElement('div');
            var head = document.createElement('div');
            var link = document.createElement('a'); link.href = '#'; link.textContent = STEP_NAMES[n]; link.dataset.goto = String(n);
            head.appendChild(link);
            head.appendChild(document.createTextNode(problems[n].length ? ' — incomplete' : ' — complete'));
            body.appendChild(head);
            problems[n].forEach(function (m) { bad++; body.appendChild(text('div', m, 'field-error')); });
            li.className = problems[n].length ? 'bad' : '';
            li.appendChild(mark); li.appendChild(body);
            list.appendChild(li);
        });
        status.className = 'notice ' + (bad ? 'notice-warning' : 'notice-success');
        status.textContent = bad ? 'Some required information is missing. Use the links below to complete each step.' : 'Everything required is filled in. Review the summary, then submit.';

        box.textContent = '';
        var v = currentVehicle(), p = updatePrices();
        var arr = ($('input[name="payment_arrangement"]:checked', form) || {}).value === 'pay_later' ? 'Pay Later (unpaid until the Cashier collects)' : 'Pay Now (Cashier confirms payment)';
        [['Customer', (el.name.value.trim() || '—') + ' · ' + (el.phone.value.trim() || '—')],
         ['Vehicle', [v.brand, v.plate].filter(Boolean).join(' ') + (v.type ? ' (' + v.type + (v.cls ? ' / ' + v.cls : '') + ')' : '') || '—'],
         ['Services', selectedIds().map(function (id) { return services[id].name; }).join(', ') || '—'],
         ['Total', money(p.total) + (p.unknown ? ' + package' : '')],
         ['Payment', arr]].forEach(function (row) {
            var d = document.createElement('div'); d.className = 'row row-between';
            d.appendChild(text('span', row[0], 'muted')); d.appendChild(text('strong', row[1]));
            box.appendChild(d);
        });
        return bad;
    }

    /* ------------------------------------------------------------ navigation */
    function go(n) {
        n = Math.max(1, Math.min(STEPS, n));
        touched[current] = true;
        current = n;
        $$('.wizard-panel', form).forEach(function (p) { p.classList.toggle('is-active', parseInt(p.dataset.step, 10) === n); });
        $$('[data-step-tab]', form).forEach(function (b) {
            var on = parseInt(b.dataset.stepTab, 10) === n;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        el.back.style.visibility = n === 1 ? 'hidden' : 'visible';
        el.next.hidden = n === STEPS;
        refresh();
        var top = form.getBoundingClientRect().top + window.pageYOffset - 70;
        window.scrollTo({ top: Math.max(0, top), behavior: 'auto' });
    }
    function refresh() {
        updateVehicleUi();
        fillSummary();
        var problems = validate();
        fillFinal(problems);
        $$('[data-step-tab]', form).forEach(function (b) {
            var n = parseInt(b.dataset.stepTab, 10);
            var invalid = problems[n] && problems[n].length;
            b.classList.toggle('is-done', n <= 3 && !invalid && (touched[n] || n === current));
            b.classList.toggle('is-problem', n <= 3 && !!invalid && tried);
        });
    }
    el.next.addEventListener('click', function () { go(current + 1); });
    el.back.addEventListener('click', function () { go(current - 1); });
    form.addEventListener('click', function (e) {
        var tab = e.target.closest('[data-step-tab]');
        if (tab) { go(parseInt(tab.dataset.stepTab, 10)); return; }
        var jump = e.target.closest('[data-goto]');
        if (jump) { e.preventDefault(); go(parseInt(jump.dataset.goto, 10)); }
    });

    form.addEventListener('input', function () { dirty = true; refresh(); });
    form.addEventListener('change', function () { dirty = true; refresh(); });
    // Enter inside a field must not submit the whole transaction by accident.
    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.type !== 'submit') { e.preventDefault(); }
    });

    // Final submit: block it (with a clear list) while anything required is missing; the confirm dialog comes from app.js.
    $('#submit-btn').addEventListener('click', function (e) {
        var problems = validate();
        var bad = [1, 2, 3].some(function (n) { return problems[n].length; });
        if (bad) {
            e.preventDefault(); e.stopPropagation();
            tried = true; refresh(); go(5);
            var st = $('#final-status'); st.focus && st.setAttribute('tabindex', '-1'); st.focus();
        } else { submitting = true; }
    });
    form.addEventListener('submit', function () { submitting = true; });
    window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });

    /* ------------------------------------------------------------ start */
    refreshCards();
    if (cfg.customer) { selectCustomer(cfg.customer, true); }
    else { renderVehicleOptions(); }
    if ($('#server-errors')) { tried = true; }
    dirty = false;
    go(cfg.startStep || 1);
})();
