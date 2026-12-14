/* CalorieTrack — interaksi sisi browser (vanilla JavaScript, tanpa library).
 * Semua fitur inti tetap berjalan tanpa JavaScript; skrip ini menambah kenyamanan:
 * grafik, Real-time Balance, tambah/hapus baris, konfirmasi hapus, dan auto-submit filter.
 */
(function () {
    'use strict';

    var nf = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });
    var fmt = function (n) { return nf.format(Math.round(n * 100) / 100); };
    var signed = function (n) {
        n = Math.round(n * 100) / 100;
        return n > 0 ? '+' + fmt(n) : (n < 0 ? '−' + fmt(Math.abs(n)) : '0');
    };
    var statusOf = function (b) {
        b = Math.round(b * 100) / 100;
        return b > 0 ? 'surplus' : (b < 0 ? 'deficit' : 'balanced');
    };
    var toneOf = function (b) { return b > 0 ? 'tone-pos' : (b < 0 ? 'tone-neg' : 'tone-zero'); };
    var $ = function (sel, root) { return (root || document).querySelector(sel); };
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ---------- Flash message ---------- */
    $$('[data-dismiss]').forEach(function (btn) {
        btn.addEventListener('click', function () { btn.closest('.flash').remove(); });
    });
    $$('.flash-stack .flash--success, .flash-stack .flash--info').forEach(function (el) {
        setTimeout(function () { if (el.isConnected) { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(function () { el.remove(); }, 300); } }, 6000);
    });

    /* ---------- Auto-submit (pengalih profil, filter bulan, jumlah baris) ---------- */
    $$('form[data-autosubmit] select').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });
    $$('[data-autosubmit-field]').forEach(function (sel) {
        sel.addEventListener('change', function () { sel.form.submit(); });
    });

    /* ---------- Filter "Semua Waktu" (FR-14) ---------- */
    $$('[data-range-select]').forEach(function (sel) {
        var box = $('[data-date-range]', sel.form);
        sel.addEventListener('change', function () {
            if (sel.value === 'custom') {
                box.classList.add('is-open');
                var first = $('input', box);
                if (first) { first.focus(); }
            } else {
                box.classList.remove('is-open');
                sel.form.submit();
            }
        });
    });

    /* ---------- Modal konfirmasi hapus (FR-09) ---------- */
    var modal = $('#confirm-modal');
    var pendingForm = null;
    var lastFocus = null;
    function openModal(form) {
        pendingForm = form;
        lastFocus = document.activeElement;
        $('#confirm-text').textContent = form.getAttribute('data-confirm');
        modal.hidden = false;
        $('#confirm-ok').focus();
    }
    function closeModal() {
        modal.hidden = true;
        pendingForm = null;
        if (lastFocus) { lastFocus.focus(); }
    }
    if (modal) {
        $$('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (ev) {
                if (form.dataset.confirmed === '1') { return; }
                ev.preventDefault();
                openModal(form);
            });
        });
        $$('[data-close]', modal).forEach(function (el) { el.addEventListener('click', closeModal); });
        $('#confirm-ok').addEventListener('click', function () {
            if (!pendingForm) { return; }
            var form = pendingForm;
            form.dataset.confirmed = '1';
            this.disabled = true;
            this.textContent = 'Menghapus…';
            form.submit();
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && !modal.hidden) { closeModal(); }
        });
    }

    /* ---------- Form record: baris dinamis + Real-time Balance (FR-05, FR-10, FR-11) ---------- */
    var recordForm = $('[data-record-form]');
    if (recordForm) {
        var readTotal = function (type) {
            return $$('[data-cal="' + type + '"]', recordForm).reduce(function (sum, input) {
                var v = parseFloat(String(input.value).replace(',', '.'));
                return sum + (isFinite(v) && v > 0 ? v : 0);
            }, 0);
        };

        var updateBalance = function () {
            var tin = readTotal('in');
            var tout = readTotal('out');
            var bal = Math.round((tin - tout) * 100) / 100;
            var status = statusOf(bal);

            $$('[data-total="in"], [data-subtotal="in"]', recordForm).forEach(function (el) { el.textContent = fmt(tin); });
            $$('[data-total="out"], [data-subtotal="out"]', recordForm).forEach(function (el) { el.textContent = fmt(tout); });

            var balEl = $('[data-balance]', recordForm);
            balEl.textContent = signed(bal);
            balEl.className = 'balance-panel__value mono ' + toneOf(bal);

            var badge = $('[data-status]', recordForm);
            badge.className = 'badge badge--' + status;
            badge.textContent = status.toUpperCase();

            var total = tin + tout;
            $('[data-meter="in"]', recordForm).style.width = (total ? tin / total * 100 : 50) + '%';
            $('[data-meter="out"]', recordForm).style.width = (total ? tout / total * 100 : 50) + '%';
        };

        var reindex = function (type) {
            $$('[data-list="' + type + '"] [data-row]', recordForm).forEach(function (row, i) {
                $$('[name]', row).forEach(function (el) {
                    el.name = el.name.replace(new RegExp('^' + type + '\\[[^\\]]+\\]'), type + '[' + i + ']');
                });
                $$('[id]', row).forEach(function (el) {
                    var old = el.id;
                    el.id = old.replace(new RegExp('^' + type + '-[^-]+-'), type + '-' + i + '-');
                    var label = $('label[for="' + old + '"]', row);
                    if (label) { label.htmlFor = el.id; }
                });
            });
        };

        $$('[data-add-row]', recordForm).forEach(function (btn) {
            btn.addEventListener('click', function () {
                var type = btn.getAttribute('data-add-row');
                var list = $('[data-list="' + type + '"]', recordForm);
                var tpl = $('template[data-template="' + type + '"]', recordForm);
                var count = $$('[data-row]', list).length;
                var html = tpl.innerHTML.replace(/__INDEX__/g, String(count));
                var holder = document.createElement('div');
                holder.innerHTML = html.trim();
                var row = holder.firstElementChild;
                row.classList.add('is-new');
                list.appendChild(row);
                var first = $('select', row);
                var prev = $$('[data-row]', list)[count - 1];
                if (prev && first) {
                    var prevSel = $('select', prev);
                    if (prevSel && prevSel.value) { first.value = prevSel.value; }
                }
                var nameInput = $('input[type="text"]', row);
                if (nameInput) { nameInput.focus(); }
            });
        });

        recordForm.addEventListener('click', function (ev) {
            var btn = ev.target.closest('[data-remove-row]');
            if (!btn) { return; }
            var row = btn.closest('[data-row]');
            var list = row.parentElement;
            var type = list.getAttribute('data-list');
            if ($$('[data-row]', list).length > 1) {
                row.remove();
                reindex(type);
            } else {
                $$('input', row).forEach(function (el) { el.value = ''; });
                $$('select', row).forEach(function (el) { el.value = ''; });
                $$('.field-error', row).forEach(function (el) { el.remove(); });
                $$('.is-invalid', row).forEach(function (el) { el.classList.remove('is-invalid'); });
            }
            updateBalance();
        });

        recordForm.addEventListener('input', function (ev) {
            if (ev.target.matches('[data-cal]')) { updateBalance(); }
            if (ev.target.classList.contains('is-invalid')) {
                ev.target.classList.remove('is-invalid');
                var err = ev.target.closest('.field') && $('.field-error', ev.target.closest('.field'));
                if (err) { err.remove(); }
            }
        });

        recordForm.addEventListener('submit', function () {
            var btn = $('button[type="submit"]', recordForm);
            if (btn) { btn.disabled = true; btn.lastChild.textContent = 'Menyimpan…'; }
        });

        updateBalance();
    }

    /* Penghitung karakter catatan */
    $$('[data-counter]').forEach(function (area) {
        var out = document.getElementById(area.getAttribute('data-counter'));
        area.addEventListener('input', function () { out.textContent = String(area.value.length); });
    });

    /* ---------- Preview BMI di form profil ---------- */
    var userForm = $('[data-user-form]');
    if (userForm) {
        var h = $('[data-bmi="height"]', userForm);
        var w = $('[data-bmi="weight"]', userForm);
        var out = $('[data-bmi-value]', userForm);
        var label = $('[data-bmi-label]', userForm);
        var calc = function () {
            var hm = parseFloat(h.value) / 100;
            var kg = parseFloat(w.value);
            if (!(hm > 0.5 && kg > 0)) { out.textContent = '–'; label.textContent = ''; return; }
            var bmi = kg / (hm * hm);
            out.textContent = bmi.toFixed(1);
            label.textContent = bmi < 18.5 ? 'Berat badan kurang' : bmi < 25 ? 'Normal' : bmi < 30 ? 'Berat badan berlebih' : 'Obesitas';
        };
        h.addEventListener('input', calc);
        w.addEventListener('input', calc);
        calc();
    }

    /* ---------- Grafik Daily Calorie Comparison (FR-03) ---------- */
    var chartEl = $('#calorie-chart');
    if (chartEl) {
        var series = [];
        try { series = JSON.parse(chartEl.getAttribute('data-series') || '[]'); } catch (e) { series = []; }
        var tooltip = $('#chart-tooltip');
        var scaleLabel = $('#chart-scale');
        var card = chartEl.closest('.chart-card');
        var range = 7;
        var NS = 'http://www.w3.org/2000/svg';

        var el = function (name, attrs, text) {
            var node = document.createElementNS(NS, name);
            Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
            if (text !== undefined) { node.textContent = text; }
            return node;
        };

        var dayDiff = function (a, b) { return Math.round((Date.parse(b) - Date.parse(a)) / 864e5); };

        var niceStep = function (raw) {
            var steps = [50, 100, 200, 250, 500, 1000, 2000, 2500, 5000, 10000];
            for (var i = 0; i < steps.length; i++) { if (steps[i] >= raw) { return steps[i]; } }
            return Math.pow(10, Math.ceil(Math.log10(raw)));
        };

        var hideTip = function () {
            tooltip.hidden = true;
            $$('.group.is-hover', chartEl).forEach(function (g) { g.classList.remove('is-hover'); });
        };

        var showTip = function (d, group) {
            $$('.group.is-hover', chartEl).forEach(function (g) { g.classList.remove('is-hover'); });
            group.classList.add('is-hover');
            var status = statusOf(d.balance);
            tooltip.innerHTML = '';
            var title = document.createElement('strong');
            title.textContent = new Date(d.date + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' });
            tooltip.appendChild(title);
            [['in', 'Calories In', fmt(d['in'])], ['out', 'Calories Out', fmt(d.out)], ['net', 'Net Balance', signed(d.balance) + ' (' + status + ')']].forEach(function (r) {
                var row = document.createElement('div');
                row.className = 'row';
                var a = document.createElement('span');
                var sw = document.createElement('i');
                sw.className = 'swatch swatch--' + r[0];
                a.appendChild(sw);
                a.appendChild(document.createTextNode(r[1]));
                var b = document.createElement('span');
                b.textContent = r[2];
                row.appendChild(a);
                row.appendChild(b);
                tooltip.appendChild(row);
            });
            var gRect = group.getBoundingClientRect();
            var cRect = card.getBoundingClientRect();
            var x = gRect.left + gRect.width / 2 - cRect.left;
            var y = gRect.top - cRect.top + 18;
            tooltip.hidden = false;
            var half = tooltip.offsetWidth / 2;
            x = Math.max(half + 8, Math.min(cRect.width - half - 8, x));
            tooltip.style.left = x + 'px';
            tooltip.style.top = Math.max(tooltip.offsetHeight + 16, y) + 'px';
        };

        var render = function () {
            hideTip();
            chartEl.innerHTML = '';
            if (!series.length) { return; }
            var last = series[series.length - 1].date;
            var data = series.filter(function (d) { return dayDiff(d.date, last) < range; });

            var height = chartEl.clientHeight || 290;
            var padL = 84, padR = 8, padT = 14, padB = 44;
            var minGroup = 52;
            var avail = chartEl.clientWidth;
            var width = Math.max(avail, padL + padR + data.length * minGroup);
            var plotW = width - padL - padR;
            var plotH = height - padT - padB;
            var maxVal = data.reduce(function (m, d) { return Math.max(m, d['in'], d.out, Math.abs(d.balance)); }, 0) || 1000;
            var step = niceStep(maxVal / 3);
            var top = Math.ceil(maxVal / step) * step;
            var y = function (v) { return padT + plotH - (v / top) * plotH; };

            var svg = el('svg', { width: width, height: height, viewBox: '0 0 ' + width + ' ' + height });
            var defs = el('defs');
            var pattern = el('pattern', { id: 'hatch', width: 5, height: 5, patternUnits: 'userSpaceOnUse', patternTransform: 'rotate(45)' });
            pattern.appendChild(el('rect', { width: 5, height: 5, fill: '#dbeafe' }));
            pattern.appendChild(el('line', { x1: 0, y1: 0, x2: 0, y2: 5, stroke: '#3b82f6', 'stroke-width': 2.2 }));
            defs.appendChild(pattern);
            svg.appendChild(defs);

            for (var t = 0; t <= top + 0.001; t += step) {
                var gy = y(t);
                svg.appendChild(el('line', { x1: padL, x2: width - padR, y1: gy, y2: gy, 'class': t === 0 ? 'base-line' : 'grid-line' }));
                svg.appendChild(el('text', { x: padL - 12, y: gy + 3.5, 'text-anchor': 'end', 'class': 'axis-label' }, fmt(t) + ' kcal'));
            }

            var gw = plotW / data.length;
            var barW = Math.max(7, Math.min(18, gw * 0.2));
            var gap = Math.max(2, Math.min(5, gw * 0.05));
            data.forEach(function (d, i) {
                var cx = padL + gw * i + gw / 2;
                var g = el('g', { 'class': 'group', tabindex: 0, role: 'button', 'aria-label': d.label + ': in ' + fmt(d['in']) + ', out ' + fmt(d.out) + ', balance ' + signed(d.balance) });
                g.appendChild(el('rect', { 'class': 'hit', x: cx - gw / 2 + 2, y: padT, width: gw - 4, height: plotH, rx: 8 }));
                var bars = [
                    { v: d['in'], fill: '#10b981' },
                    { v: d.out, fill: '#ef4444' },
                    { v: Math.abs(d.balance), fill: d.balance < 0 ? 'url(#hatch)' : '#3b82f6', stroke: d.balance < 0 ? '#3b82f6' : 'none' }
                ];
                var startX = cx - (barW * 3 + gap * 2) / 2;
                bars.forEach(function (b, j) {
                    var h = Math.max(b.v > 0 ? 2 : 0, (b.v / top) * plotH);
                    g.appendChild(el('rect', {
                        'class': 'bar', x: startX + j * (barW + gap), y: padT + plotH - h, width: barW, height: h,
                        rx: Math.min(3, barW / 3), fill: b.fill, stroke: b.stroke || 'none', 'stroke-width': b.stroke ? 1 : 0
                    }));
                });
                g.appendChild(el('text', { x: cx, y: height - padB + 18, 'text-anchor': 'middle', 'class': 'x-label' }, d.label));
                var balColor = d.balance > 0 ? '#047857' : (d.balance < 0 ? '#ef4444' : '#475569');
                g.appendChild(el('text', { x: cx, y: height - padB + 32, 'text-anchor': 'middle', 'class': 'x-bal', fill: balColor }, signed(d.balance)));

                g.addEventListener('mouseenter', function () { showTip(d, g); });
                g.addEventListener('mouseleave', hideTip);
                g.addEventListener('focus', function () { showTip(d, g); });
                g.addEventListener('blur', hideTip);
                g.addEventListener('click', function (ev) { ev.stopPropagation(); showTip(d, g); });
                svg.appendChild(g);
            });

            chartEl.appendChild(svg);
            if (scaleLabel) { scaleLabel.textContent = 'Scale: 0 – ' + fmt(top) + ' kcal baseline'; }
        };

        $$('[data-range]', card).forEach(function (btn) {
            btn.addEventListener('click', function () {
                range = parseInt(btn.getAttribute('data-range'), 10);
                $$('[data-range]', card).forEach(function (b) {
                    b.classList.toggle('is-active', b === btn);
                    b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                });
                render();
            });
        });

        document.addEventListener('click', function (ev) { if (!ev.target.closest('#calorie-chart')) { hideTip(); } });
        chartEl.addEventListener('scroll', hideTip, { passive: true });

        var resizeTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(render, 120);
        });
        render();
    }
})();
