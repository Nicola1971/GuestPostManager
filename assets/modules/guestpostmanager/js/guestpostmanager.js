/* GuestPostManager 0.6.0 */
(function () {
    'use strict';
    var by = function (id) { return document.getElementById(id); };
    // the panel of the sections
    var pick = by('gpSec'), find = by('gpSecFind');
    if (pick && find) {
        var labels = [].slice.call(pick.querySelectorAll('.gp-pick-list label'));
        find.addEventListener('input', function () {
            var words = find.value.trim().toLowerCase();
            pick.classList.toggle('gp-finding', words !== '');
            labels.forEach(function (l) { l.hidden = words !== '' && l.querySelector('span').firstChild.nodeValue.toLowerCase().indexOf(words) < 0; });
        });
        find.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
        pick.addEventListener('toggle', function () { if (pick.open) { find.focus(); } });
        document.addEventListener('click', function (e) { if (pick.open && !pick.contains(e.target)) { pick.open = false; } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && pick.open) { pick.open = false; } });
    }

    // lists: selection, buttons of one row
    var form = by('gpForm');
    if (form) {
        var all = by('gpAll');
        var checks = [].slice.call(form.querySelectorAll('.gp-check'));
        var buttons = [].slice.call(form.querySelectorAll('[data-sel]'));
        var update = function () {
            var n = checks.filter(function (c) { return c.checked; }).length;
            buttons.forEach(function (b) { b.disabled = !n; });
            if (all) { all.checked = n > 0 && n === checks.length; all.indeterminate = n > 0 && n < checks.length; }
        };
        var send = function (name, value, what) {
            [[name, value], ['gp_do', what]].forEach(function (p) {
                if (!p[0]) { return; }
                var h = document.createElement('input');
                h.type = 'hidden'; h.name = p[0]; h.value = p[1];
                form.appendChild(h);
            });
            form.submit();
        };
        checks.forEach(function (c) { c.addEventListener('change', update); });
        if (all) { all.addEventListener('change', function () { checks.forEach(function (c) { c.checked = all.checked; }); update(); }); }
        form.addEventListener('click', function (e) {
            var one = e.target.closest('[data-one]'), site = e.target.closest('[data-ignore]');
            if (one) {
                var own = one.closest('tr').querySelector('.gp-check');
                checks.forEach(function (c) { c.checked = c === own; });
                send('', '', one.getAttribute('data-one'));
            } else if (site) {
                send('gp_host[]', site.getAttribute('data-ignore'), 'ignore');
            }
        });
        // client or months for the selected posts
        var what = by('gpWhat'), value = by('gpValue'), go = by('gpBulkGo');
        if (what) {
            var kind = function () {
                var client = what.value === 'set_client';
                go.value = what.value;
                value.placeholder = client ? value.dataset.client : value.dataset.months;
                if (client) { value.setAttribute('list', 'gpClients'); } else { value.removeAttribute('list'); }
                value.inputMode = client ? 'text' : 'numeric';
            };
            what.addEventListener('change', function () { value.value = ''; kind(); value.focus(); });
            // Enter applies, it does not press the first button of the bar
            value.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); if (!go.disabled) { go.click(); } } });
            kind();
        }
        update();
    }

    // clients: the articles of each one; those open stay open after the agreement is saved
    var accs = [].slice.call(document.querySelectorAll('.gp-acc'));
    if (accs.length) {
        var key = 'guestpostmanager_clients', kept = [];
        try { kept = JSON.parse(sessionStorage.getItem(key)) || []; } catch (e) { kept = []; }
        var turn = function (a, on) { a.setAttribute('aria-expanded', String(on)); by(a.getAttribute('aria-controls')).hidden = !on; };
        accs.forEach(function (a) {
            if (kept.indexOf(a.dataset.client) >= 0) { turn(a, true); }
            a.addEventListener('click', function () {
                turn(a, a.getAttribute('aria-expanded') !== 'true');
                try { sessionStorage.setItem(key, JSON.stringify(accs.filter(function (x) { return x.getAttribute('aria-expanded') === 'true'; }).map(function (x) { return x.dataset.client; }))); } catch (e) { /* not kept */ }
            });
        });
    }

    // after a mark on a link: the same line again, also inside a client that was opened just now
    if (/^#gpLink\d+$/.test(location.hash) && by(location.hash.slice(1))) {
        by(location.hash.slice(1)).scrollIntoView({block: 'center'});
    }

    // columns and formats of the export
    var open = by('gpExportOpen'), panel = by('gpExport');
    if (open && panel) {
        open.addEventListener('click', function () { panel.hidden = !panel.hidden; open.setAttribute('aria-expanded', String(!panel.hidden)); });
    }

    // do the sites of the clients answer? A few at a time
    var watch = function (check, text, chosen) {
        if (!check) { return; }
        var done = 0, docs = null;
        var step = function () {
            var f = new FormData();
            f.append('gp_do', 'check');
            f.append('gp_token', check.dataset.token);
            f.append('gp_since', check.dataset.now);
            if (docs) { docs.forEach(function (d) { f.append('gp_sel[]', d); }); }
            fetch(check.dataset.url, {method: 'POST', body: f, credentials: 'same-origin'}).then(function (r) { return r.json(); }).then(function (r) {
                done += r.done;
                if (r.left > 0 && r.done > 0) {
                    text.textContent = text.dataset.run + ' ' + done + '/' + (done + r.left);
                    setTimeout(step, 300);
                } else {
                    text.textContent = text.dataset.end;
                    location.reload();
                }
            }).catch(function () { text.textContent = text.dataset.net; check.disabled = false; });
        };
        check.addEventListener('click', function () { docs = chosen ? chosen() : null; check.disabled = true; done = 0; text.textContent = text.dataset.run; step(); });
    };
    watch(by('gpCheck'), by('gpCheckText'));
    watch(by('gpCheckSel'), by('gpCheckSelText'), function () {
        return [].slice.call(document.querySelectorAll('#gpForm .gp-check:checked')).map(function (c) { return c.value; });
    });

    // clients: a year is a period from its first to its last day
    var year = by('gpYear');
    if (year) {
        year.addEventListener('change', function () {
            if (year.value === '-') { return; }
            by('gpFrom').value = year.value ? year.value + '-01-01' : '';
            by('gpTo').value = year.value ? year.value + '-12-31' : '';
            year.form.submit();
        });
    }

    // agreement: the last day, while the person writes
    if (by('gpEdit')) {
        var forever = by('gpForever'), months = by('gpMonths'), start = by('gpStart'), days = by('gpHomeDays'), homeStart = by('gpHomeStart');
        var same = homeStart.value === start.value;
        var day = function (v) { var m = /^(\d{4})-(\d\d)-(\d\d)$/.exec(v); return m ? new Date(Date.UTC(+m[1], m[2] - 1, +m[3])) : null; };
        var write = function (el, d) {
            var p = function (n) { return (n < 10 ? '0' : '') + n; };
            el.textContent = d ? el.dataset.text.replace('{date}', p(d.getUTCDate()) + '/' + p(d.getUTCMonth() + 1) + '/' + d.getUTCFullYear()) : '';
        };
        var show = function () {
            var d = day(start.value), n = parseInt(months.value, 10), h = day(homeStart.value), k = parseInt(days.value, 10);
            months.readOnly = forever.checked;
            if (d && !forever.checked && n >= 0) {
                var last = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + n + 1, 0)).getUTCDate();
                d = new Date(Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + n, Math.min(d.getUTCDate(), last)));
            } else { d = null; }
            write(by('gpUntil'), d);
            if (h && k > 0) { h.setUTCDate(h.getUTCDate() + k); } else { h = null; }
            write(by('gpHomeUntil'), h);
        };
        // the home page usually starts with the publication
        start.addEventListener('input', function () { if (same) { homeStart.value = start.value; } });
        homeStart.addEventListener('input', function () { same = homeStart.value === start.value; });
        [forever, months, start, days, homeStart].forEach(function (f) { f.addEventListener('input', show); f.addEventListener('change', show); });
        show();
    }
}());
