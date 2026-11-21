/* ==========================================================================
   StockForge · SF-MOTION-X — Motion Pack
   --------------------------------------------------------------------------
   Enam efek, tanpa dependensi, semuanya menghormati prefers-reduced-motion:

     1. Number ticker / count-up   : .stat-value, .prg-kpi b, [data-sf-count]
     2. SVG path drawing           : path.sf-line, rect di svg.sf-chart, donut
        Chart morphing             : SFMotion.morphPath(), SFMotion.morphBars()
     3. Sliding pill tab indicator : .sf-tabs > .tab-pill
     4. Crosshair + floating tip   : svg.sf-chart / [data-sf-xhair]
     5. Theme crossfade            : [data-theme-toggle] + View Transitions
     6. Staggered fade & slide     : blok konten + baris tabel saat halaman dibuka
   --------------------------------------------------------------------------
   Idempoten: aman dipanggil ulang lewat event 'sf:refresh-motion'.
   ========================================================================== */
(function () {
    'use strict';

    var root = document.documentElement;
    var RM = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    function reduced() { return !!(RM && RM.matches); }
    function raf(fn) { return (window.requestAnimationFrame || function (f) { return setTimeout(f, 16); })(fn); }
    function now() { return (window.performance && performance.now) ? performance.now() : Date.now(); }
    var easeOutCubic = function (t) { return 1 - Math.pow(1 - t, 3); };
    var easeInOut = function (t) { return t < .5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2; };

    /* ============================================================ 1. TICKER */
    var NUM_TOKEN = /(-?\d[\d.,]*)/;

    function parseNumber(raw) {
        var m = NUM_TOKEN.exec(raw);
        if (!m) return null;
        var token = m[1];
        // Deteksi format: 1.234.567 (id) atau 1,234,567 (en) atau 12,5 (desimal id)
        var lastDot = token.lastIndexOf('.');
        var lastComma = token.lastIndexOf(',');
        var decSep = '';
        if (lastDot > -1 && lastComma > -1) {
            decSep = lastDot > lastComma ? '.' : ',';
        } else if (lastComma > -1) {
            // "12,5" -> desimal ; "1,234" -> ribuan
            decSep = (token.length - lastComma - 1) === 3 ? '' : ',';
        } else if (lastDot > -1) {
            decSep = (token.length - lastDot - 1) === 3 ? '' : '.';
        }
        var digits = token;
        var decimals = 0;
        if (decSep) {
            var parts = token.split(decSep);
            decimals = parts.length > 1 ? parts[parts.length - 1].length : 0;
            digits = parts.slice(0, -1).join('') + (parts.length > 1 ? '.' + parts[parts.length - 1] : '');
        }
        digits = digits.replace(/[.,]/g, '');
        var value = parseFloat(digits);
        if (!isFinite(value)) return null;
        if (decSep && decimals > 0) value = value / Math.pow(10, decimals);
        return {
            value: value,
            decimals: decimals,
            prefix: raw.slice(0, m.index),
            suffix: raw.slice(m.index + token.length)
        };
    }

    function fmt(n, decimals) {
        try {
            return n.toLocaleString('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
        } catch (e) {
            return String(Math.round(n));
        }
    }

    function tick(el, opt) {
        if (!el || el.dataset.sfXticked === '1') return;
        var raw = (el.textContent || '').trim();
        if (!raw) return;
        var parsed = parseNumber(raw);
        if (!parsed || Math.abs(parsed.value) < 1) { el.dataset.sfXticked = '1'; return; }
        // Batas aman: jangan animasi angka sangat panjang (mis. hash / tahun)
        if (String(Math.round(Math.abs(parsed.value))).length > 9) { el.dataset.sfXticked = '1'; return; }

        el.dataset.sfXticked = '1';
        var target = parsed.value;
        var dec = parsed.decimals;
        var dur = (opt && opt.duration) || 760;
        var delay = (opt && opt.delay) || 0;

        if (reduced()) { el.textContent = parsed.prefix + fmt(target, dec) + parsed.suffix; return; }

        el.classList.add('sf-ticking');
        var from = 0;
        var t0 = null;
        var done = false;
        function frame(ts) {
            if (t0 === null) t0 = ts;
            var p = Math.min(1, (ts - t0 - delay) / dur);
            if (p < 0) { raf(frame); return; }
            var eased = easeOutCubic(p);
            var v = from + (target - from) * eased;
            el.textContent = parsed.prefix + fmt(v, dec) + parsed.suffix;
            if (p < 1) raf(frame);
            else {
                done = true;
                el.textContent = parsed.prefix + fmt(target, dec) + parsed.suffix;
                el.classList.remove('sf-ticking');
            }
        }
        raf(frame);
        // jaring pengaman: rAF dibekukan (tab background) -> pastikan nilai akhir
        setTimeout(function () {
            if (done) return;
            el.textContent = parsed.prefix + fmt(target, dec) + parsed.suffix;
            el.classList.remove('sf-ticking');
        }, delay + dur + 260);
    }

    var TICK_SELECTOR = [
        '.stat-value',
        '.sf-hero-stat-value',
        '.prg-kpi b',
        '.sf-summary-kpis b',
        '.sf-kpi-value',
        '.sf-donut-center b',
        '[data-sf-count]'
    ].join(',');

    function initTickers(scope) {
        var els = (scope || document).querySelectorAll(TICK_SELECTOR);
        if (!('IntersectionObserver' in window) || reduced()) {
            for (var i = 0; i < els.length; i++) {
                // biarkan sf-motion.js lama yang mengurus kalau sudah ditandai
                if (els[i].dataset.sfCounted === '1') { els[i].dataset.sfXticked = '1'; continue; }
                tick(els[i]);
            }
            return;
        }
        var io = new IntersectionObserver(function (entries) {
            for (var k = 0; k < entries.length; k++) {
                var e = entries[k];
                if (!e.isIntersecting) continue;
                var el = e.target;
                if (el.dataset.sfCounted === '1') { el.dataset.sfXticked = '1'; io.unobserve(el); continue; }
                tick(el, { delay: 40 * (parseInt(el.dataset.sfStagger || '0', 10) || 0) });
                io.unobserve(el);
            }
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.15 });
        for (var j = 0; j < els.length; j++) {
            if (els[j].dataset.sfXticked === '1') continue;
            io.observe(els[j]);
        }
    }

    /* ================================================= 2. SVG DRAW & MORPH */
    function pathLength(p) {
        try { return p.getTotalLength(); } catch (e) { return 0; }
    }

    function drawPath(p, opt) {
        if (!p || p.dataset.sfDrawn === '1') return;
        var len = pathLength(p);
        if (!len) return;
        p.dataset.sfDrawn = '1';
        if (reduced()) return;
        var dur = (opt && opt.duration) || 900;
        var delay = (opt && opt.delay) || 0;
        p.style.strokeDasharray = len + ' ' + len;
        p.style.strokeDashoffset = String(len);
        p.classList.add('sf-draw');
        var t0 = null;
        function frame(ts) {
            if (t0 === null) t0 = ts;
            var p2 = Math.min(1, (ts - t0 - delay) / dur);
            if (p2 < 0) { raf(frame); return; }
            p.style.strokeDashoffset = String(len * (1 - easeOutCubic(p2)));
            if (p2 < 1) raf(frame);
            else {
                p.style.strokeDasharray = '';
                p.style.strokeDashoffset = '';
                p.classList.remove('sf-draw');
            }
        }
        raf(frame);
    }

    function drawBars(svg) {
        if (!svg || svg.dataset.sfBars === '1') return;
        var rects = svg.querySelectorAll('rect');
        if (!rects.length) return;
        svg.dataset.sfBars = '1';
        if (reduced()) return;
        for (var i = 0; i < rects.length; i++) {
            var r = rects[i];
            if (!r.getAttribute('height') || +r.getAttribute('height') <= 0) continue;
            r.classList.add('sf-bar-grow');
            (function (el, idx) {
                setTimeout(function () { el.classList.add('is-grown'); }, 60 + idx * 55);
            })(r, i);
        }
    }

    function drawDonut(svg) {
        var segs = svg.querySelectorAll('.sf-donut-seg');
        for (var i = 0; i < segs.length; i++) {
            var s = segs[i];
            if (s.dataset.sfDrawn === '1') continue;
            s.dataset.sfDrawn = '1';
            if (reduced()) continue;
            var arr = (s.getAttribute('stroke-dasharray') || '').split(/[\s,]+/);
            var len = parseFloat(arr[0]);
            if (!isFinite(len) || len <= 0) continue;
            var rest = parseFloat(arr[1] || '0');
            s.style.strokeDasharray = '0 ' + (len + rest);
            s.classList.add('sf-draw');
            (function (el, L, R, d) {
                setTimeout(function () {
                    el.style.transition = 'stroke-dasharray .7s cubic-bezier(.22,.61,.36,1)';
                    el.style.strokeDasharray = L + ' ' + R;
                    setTimeout(function () { el.style.transition = ''; el.style.strokeDasharray = ''; }, 760);
                }, d);
            })(s, len, rest, 80 + i * 90);
        }
    }

    /* Morph path `d` dengan sampling titik (jumlah titik sama). */
    function morphPath(p, dTo, dur) {
        if (!p || !dTo) return;
        var dFrom = p.getAttribute('d') || '';
        if (!dFrom) { p.setAttribute('d', dTo); return; }
        if (reduced()) { p.setAttribute('d', dTo); return; }

        var a = p.cloneNode(false);
        var b = p.cloneNode(false);
        a.setAttribute('d', dFrom);
        b.setAttribute('d', dTo);
        var host = p.ownerSVGElement || p.parentNode;
        host.appendChild(a); host.appendChild(b);

        var la = pathLength(a), lb = pathLength(b);
        var N = 48, ptsA = [], ptsB = [];
        for (var i = 0; i <= N; i++) {
            var t = i / N;
            ptsA.push(a.getPointAtLength(la * t));
            ptsB.push(b.getPointAtLength(lb * t));
        }
        host.removeChild(a); host.removeChild(b);

        var D = (dur || 620), t0 = null;
        function frame(ts) {
            if (t0 === null) t0 = ts;
            var t = Math.min(1, (ts - t0) / D);
            var e = easeInOut(t);
            var d = 'M';
            for (var k = 0; k <= N; k++) {
                var x = ptsA[k].x + (ptsB[k].x - ptsA[k].x) * e;
                var y = ptsA[k].y + (ptsB[k].y - ptsA[k].y) * e;
                d += (k ? 'L' : '') + x.toFixed(2) + ',' + y.toFixed(2);
            }
            p.setAttribute('d', d);
            if (t < 1) raf(frame);
            else p.setAttribute('d', dTo);
        }
        raf(frame);
    }

    /* Morph batang chart: nilai -> nilai lain (mis. Rupiah <-> Qty). */
    function morphBars(svg, values, opts) {
        if (!svg || !values) return;
        opts = opts || {};
        var rects = svg.querySelectorAll('rect');
        var baseY = opts.baseY;
        var plotH = opts.plotH;
        var max = opts.max;
        if (max === undefined) {
            max = 0;
            for (var i = 0; i < values.length; i++) max = Math.max(max, Math.abs(values[i]));
        }
        if (!max) max = 1;

        for (var j = 0; j < rects.length && j < values.length; j++) {
            (function (r, v, idx) {
                var h0 = +r.getAttribute('height') || 0;
                var y0 = +r.getAttribute('y') || 0;
                var h1 = Math.max(Math.round(Math.abs(v) / max * plotH), v === 0 ? 2 : 4);
                var y1 = baseY - h1;
                r.style.fill = v < 0 ? 'var(--danger)' : 'var(--success)';
                if (reduced()) { r.setAttribute('height', h1); r.setAttribute('y', y1); return; }
                var t0 = null, D = 520;
                function frame(ts) {
                    if (t0 === null) t0 = ts;
                    var p = Math.min(1, (ts - t0) / D);
                    var e = easeOutCubic(p);
                    r.setAttribute('height', (h0 + (h1 - h0) * e).toFixed(1));
                    r.setAttribute('y', (y0 + (y1 - y0) * e).toFixed(1));
                    if (p < 1) raf(frame);
                    else { r.setAttribute('height', h1); r.setAttribute('y', y1); }
                }
                setTimeout(function () { raf(frame); }, idx * 26);
            })(rects[j], values[j], j);
        }
    }

    /* morph antar-metrik: tinggi + label atas/bawah + warna + judul tooltip */
    function morphSeries(svg, series) {
        if (!svg || !series || !series.length) return;
        var base = parseFloat(svg.dataset.sfBase || '0');
        var groups = svg.querySelectorAll('g.sf-bar-g');
        if (!groups.length) return;
        var items = [];
        for (var i = 0; i < groups.length && i < series.length; i++) {
            var g = groups[i];
            var rect = g.querySelector('rect');
            var item = series[i];
            if (!rect || !item) continue;
            var texts = g.querySelectorAll('text');
            items.push({
                rect: rect,
                top: texts[0] || null,
                sub: texts[2] || null,
                title: g.querySelector('title'),
                h0: parseFloat(rect.getAttribute('height')) || 0,
                h1: Math.max(2, +item.h || 0),
                item: item
            });
        }
        if (!items.length) return;
        var D = reduced() ? 0 : 520;

        function paint(p) {
            var swap = p >= 0.5;
            items.forEach(function (it) {
                var h = it.h0 + (it.h1 - it.h0) * p;
                var y = base - h;
                it.rect.setAttribute('height', h.toFixed(1));
                it.rect.setAttribute('y', y.toFixed(1));
                if (it.item.fill) it.rect.style.fill = it.item.fill;
                if (it.top) {
                    it.top.setAttribute('y', Math.max(y - 8, 12).toFixed(1));
                    it.top.style.fill = it.item.ink || '';
                    it.top.style.opacity = p < 0.5 ? String(1 - p * 1.4) : String(Math.min(1, (p - 0.5) * 2));
                    if (swap) it.top.textContent = it.item.top;
                }
                if (it.sub && swap) it.sub.textContent = it.item.sub;
                if (it.title) it.title.textContent = it.item.title;
            });
        }

        if (!D) { paint(1); return; }
        var t0 = null, done = false;
        function frame(ts) {
            if (t0 === null) t0 = ts;
            var p = Math.min(1, (ts - t0) / D);
            paint(easeOutCubic(p));
            if (p < 1) raf(frame); else { done = true; paint(1); }
        }
        raf(frame);
        // jaring pengaman: pastikan kondisi akhir walau rAF dibekukan
        setTimeout(function () { if (!done) paint(1); }, D + 260);
    }

    /* ---------------- 4. segmented metric switch (morph grafik) ---------------- */
    function initSegs() {
        document.querySelectorAll('#sf-chart-metric').forEach(function (seg) {
            if (seg.dataset.sfSeg) return;
            seg.dataset.sfSeg = '1';
            var card = seg.closest('.card');
            var svg = card ? card.querySelector('svg.sf-chart') : null;
            if (!svg) return;
            seg.addEventListener('click', function (ev) {
                var btn = ev.target && ev.target.closest ? ev.target.closest('button[data-metric]') : null;
                if (!btn || btn.classList.contains('is-active')) return;
                seg.querySelectorAll('button[data-metric]').forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                var data;
                try { data = JSON.parse(svg.dataset.sfSeries || '{}'); } catch (err) { data = {}; }
                if (data[btn.dataset.metric]) morphSeries(svg, data[btn.dataset.metric]);
            });
        });
    }

    function initDraw(scope) {
        var s = scope || document;
        var lines = s.querySelectorAll('svg .sf-line');
        for (var i = 0; i < lines.length; i++) {
            var p = lines[i];
            var d = p.getAttribute('d');
            if (d && d.length > 4) drawPath(p, { delay: i * 90 });
        }
        var charts = s.querySelectorAll('svg.sf-chart');
        for (var j = 0; j < charts.length; j++) drawBars(charts[j]);
        var donuts = s.querySelectorAll('svg.sf-donut');
        for (var k = 0; k < donuts.length; k++) drawDonut(donuts[k]);
    }

    /* ============================================== 3. SLIDING PILL (tabs) */
    /* Penanda tab aktif yang reaktif terhadap SEMUA bentuk layout:
       satu baris, wrap multi-baris, kolom (audit/memo di mobile),
       strip yang bisa di-scroll, sticky, drawer/modal, zoom, rotasi.

       Akar masalah versi lama: posisi diukur sekali saat boot. Begitu
       breakpoint berubah (tab jadi flex:1 1 auto / flex-direction:column /
       min-height 48px), lebar tab berubah tapi lebar container tidak,
       sehingga ResizeObserver container tidak pernah terpicu dan pil
       tertinggal di tempat lama. Versi ini mengamati container DAN setiap
       tab, plus font-load, tema, scroll, dan viewport. */
    var PILL_BOXES = '.sf-tabs, .items-tabs, .audit-tabs, .memo-tabs';

    function pillBoxes(root) {
        var found = (root || document).querySelectorAll(PILL_BOXES);
        var out = [];
        for (var i = 0; i < found.length; i++) {
            var b = found[i];
            if (b.querySelectorAll('.tab-pill').length < 2) continue;  // bukan strip tab
            if (out.indexOf(b) > -1) continue;                          // .sf-tabs.items-tabs = 1 box
            out.push(b);
        }
        return out;
    }

    function pillActive(box) {
        var all = box.querySelectorAll('.tab-pill');
        for (var i = 0; i < all.length; i++) {
            if (all[i].classList.contains('is-active') ||
                all[i].getAttribute('aria-selected') === 'true') return all[i];
        }
        return null;
    }

    function pillEnsure(box) {
        var ind = box.querySelector(':scope > .sf-pill-ind');
        if (!ind) {
            ind = document.createElement('span');
            ind.className = 'sf-pill-ind';
            ind.setAttribute('aria-hidden', 'true');
            box.insertBefore(ind, box.firstChild);
        }
        if (window.getComputedStyle(box).position === 'static') box.style.position = 'relative';
        return ind;
    }

    function pillPlace(box) {
        var ind = pillEnsure(box);
        var el = pillActive(box);
        var ok = false;

        if (el) {
            var br = box.getBoundingClientRect();
            var er = el.getBoundingClientRect();
            // tab tanpa ukuran (display:none, accordion tertutup, strip di
            // drawer yang belum dibuka) -> jangan tebak, sembunyikan pil.
            if (er.width > 1 && er.height > 1) {
                // koordinat relatif terhadap padding-box container (tempat
                // anak position:absolute diposisikan) + kompensasi scroll
                var ox = er.left - br.left - (box.clientLeft || 0) + box.scrollLeft;
                var oy = er.top - br.top - (box.clientTop || 0) + box.scrollTop;
                // pakai nilai pecahan apa adanya: pembulatan ke bilangan bulat
                // membuat pil 1px lebih lebar/tinggi dari tab (tepi terlihat blur)
                var w = Math.round(er.width * 100) / 100;
                var h = Math.round(er.height * 100) / 100;
                var key = Math.round(w * 10) + 'x' + Math.round(h * 10) + '@' +
                          Math.round(ox * 10) + ',' + Math.round(oy * 10);

                if (ind.dataset.sfKey !== key) {
                    var first = !ind.classList.contains('is-ready');
                    if (first) ind.style.transition = 'none';   // jangan meluncur dari pojok saat pertama tampil
                    ind.dataset.sfKey = key;
                    ind.style.width = w + 'px';
                    ind.style.height = h + 'px';
                    ind.style.transform = 'translate3d(' +
                        (Math.round(ox * 100) / 100) + 'px,' +
                        (Math.round(oy * 100) / 100) + 'px,0)';
                    // radius ikut tab aktif (8px desktop, 999px pill, 28px kartu mobile)
                    ind.style.borderRadius = window.getComputedStyle(el).borderTopLeftRadius || '';
                    if (first) { void ind.offsetWidth; ind.style.transition = ''; }
                }
                ok = true;
            }
        }

        // Penentu tunggal: pil punya geometri? Kalau tidak, .sf-has-pill dilepas
        // supaya tab aktif kembali biru solid (tidak pernah teks putih di atas putih).
        if (box.classList.contains('sf-has-pill') !== ok) box.classList.toggle('sf-has-pill', ok);
        if (ind.classList.contains('is-ready') !== ok) ind.classList.toggle('is-ready', ok);
        if (!ok) ind.dataset.sfKey = '';
        return ok;
    }

    function pillBind(box) {
        if (box.dataset.sfPillBound === '1') { pillPlace(box); return; }
        box.dataset.sfPillBound = '1';

        var ind = pillEnsure(box);
        var queued = false;
        var raf = window.requestAnimationFrame || function (f) { return setTimeout(f, 16); };

        // rAF saja tidak cukup: di tab background / saat frame tidak diproduksi
        // callback rAF tidak jalan dan antrean bisa menggantung -> pil basi.
        // Karena itu selalu ada jaring-jaring setTimeout.
        function sync() {
            if (queued) return;
            queued = true;
            var done = false;
            function run() {
                if (done) return;
                done = true;
                queued = false;
                pillPlace(box);
            }
            raf(run);
            setTimeout(run, 64);
        }

        // 1. ukuran container DAN ukuran tiap tab. Breakpoint mengubah
        //    padding/lebar/tinggi tab tanpa mengubah lebar container ->
        //    RO container saja tidak cukup (ini akar masalah utamanya).
        if ('ResizeObserver' in window) {
            var ro = new ResizeObserver(sync);
            ro.observe(box);
            var tabs = box.querySelectorAll('.tab-pill');
            for (var i = 0; i < tabs.length; i++) ro.observe(tabs[i]);
        }

        // 2. tab aktif berpindah (class/aria), isi tab berubah (badge angka),
        //    atau tema berubah (radius & warna). Abaikan mutasi dari pil sendiri.
        if ('MutationObserver' in window) {
            new MutationObserver(function (muts) {
                for (var m = 0; m < muts.length; m++) {
                    if (muts[m].target !== ind) { sync(); return; }
                }
            }).observe(box, {
                attributes: true, subtree: true, childList: true,
                attributeFilter: ['class', 'aria-selected', 'style', 'hidden']
            });
            new MutationObserver(sync).observe(document.documentElement, {
                attributes: true, attributeFilter: ['data-theme', 'class', 'style']
            });
        }

        // 3. viewport: resize, rotasi, keyboard mobile, zoom, scroll halaman
        window.addEventListener('resize', sync, { passive: true });
        window.addEventListener('orientationchange', sync, { passive: true });
        if (window.visualViewport) {
            window.visualViewport.addEventListener('resize', sync, { passive: true });
            window.visualViewport.addEventListener('scroll', sync, { passive: true });
        }
        window.addEventListener('scroll', sync, { passive: true, capture: true });
        box.addEventListener('scroll', sync, { passive: true });

        // 4. font/ikon selesai dimuat -> lebar tab bergeser
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(sync).catch(function () {});
        }
        if (document.fonts && document.fonts.addEventListener) {
            document.fonts.addEventListener('loadingdone', sync);
        }

        // 5. kembali dari bfcache / tab browser diaktifkan lagi
        document.addEventListener('visibilitychange', sync);
        window.addEventListener('pageshow', sync);

        // 6. ekor layout: konten async (badge, filter, tabel) sering telat
        var delays = [0, 90, 260, 600, 1200, 2000];
        for (var d = 0; d < delays.length; d++) {
            (function (t) { setTimeout(sync, t); })(delays[d]);
        }

        pillPlace(box);
    }

    function initPills(scope) {
        var boxes = pillBoxes(scope);
        for (var i = 0; i < boxes.length; i++) pillBind(boxes[i]);
    }

    /* ============================================= 4. CROSSHAIR + TOOLTIP */
    function initCrosshair(scope) {
        var svgs = (scope || document).querySelectorAll('svg.sf-chart, svg[data-sf-xhair]');
        for (var i = 0; i < svgs.length; i++) {
            var svg = svgs[i];
            if (svg.dataset.sfXh === '1') continue;
            // Dashboard sudah punya crosshair sendiri (.sf-cursor) -> jangan dobel
            if (svg.querySelector('.sf-cursor')) continue;
            svg.dataset.sfXh = '1';
            buildCrosshair(svg);
        }
    }

    function buildCrosshair(svg) {
        var wrap = svg.parentNode;
        if (!wrap) return;
        wrap.classList.add('sf-xh-wrap');
        if (getComputedStyle(wrap).position === 'static') wrap.style.position = 'relative';

        var ns = 'http://www.w3.org/2000/svg';
        var line = document.createElementNS(ns, 'line');
        line.setAttribute('class', 'sf-xh-line');
        line.setAttribute('y1', '0');
        line.setAttribute('x2', '0');
        svg.appendChild(line);

        var tip = document.createElement('div');
        tip.className = 'sf-xh-tip';
        wrap.appendChild(tip);

        var groups = svg.querySelectorAll('g');
        var bars = svg.querySelectorAll('rect');

        function svgPoint(evt) {
            var r = svg.getBoundingClientRect();
            var vb = svg.viewBox && svg.viewBox.baseVal;
            var scaleX = vb && vb.width ? vb.width / r.width : 1;
            return { x: (evt.clientX - r.left) * scaleX, y: (evt.clientY - r.top) * scaleX };
        }

        function show(evt) {
            var pt = svgPoint(evt);
            var best = null, bestD = 1e9;
            for (var i = 0; i < bars.length; i++) {
                var b = bars[i];
                var x = +b.getAttribute('x') || 0;
                var w = +b.getAttribute('width') || 0;
                var cx = x + w / 2;
                var d = Math.abs(cx - pt.x);
                if (d < bestD) { bestD = d; best = b; }
            }
            if (!best) return;
            var bx = (+best.getAttribute('x') || 0) + (+best.getAttribute('width') || 0) / 2;
            var vb = svg.viewBox && svg.viewBox.baseVal;
            line.setAttribute('x1', bx);
            line.setAttribute('x2', bx);
            line.setAttribute('y1', '0');
            line.setAttribute('y2', vb ? vb.height : svg.getBoundingClientRect().height);
            line.classList.add('is-on');

            // Ambil teks dari <title> grup pembungkus, atau dari <text> di dekat batang
            var host = best.parentNode;
            var titleEl = host.querySelector ? host.querySelector('title') : null;
            var label = titleEl ? (titleEl.textContent || '').split(':')[0] : '';
            var val = titleEl ? (titleEl.textContent || '').split(':').slice(1).join(':').trim() : '';
            var sub = '';
            if (host.querySelectorAll) {
                var texts = host.querySelectorAll('text');
                if (texts.length >= 3) sub = (texts[2].textContent || '').trim();
            }
            tip.innerHTML = '<b>' + escapeHtml(label) + '</b><span class="sf-xh-val">' +
                escapeHtml(val) + '</span>' + (sub ? '<span class="sf-xh-sub">' + escapeHtml(sub) + '</span>' : '');

            var r = svg.getBoundingClientRect();
            var scale = vb && vb.width ? r.width / vb.width : 1;
            var px = bx * scale;
            var pw = wrap.clientWidth || r.width;
            var tw = tip.offsetWidth || 110;
            var left = Math.min(Math.max(px - tw / 2, 0), Math.max(pw - tw - 2, 0));
            tip.style.left = left + 'px';
            tip.style.top = '6px';
            tip.classList.add('is-on');
        }

        function hide() {
            line.classList.remove('is-on');
            tip.classList.remove('is-on');
        }

        svg.addEventListener('pointermove', show);
        svg.addEventListener('pointerleave', hide);
        svg.addEventListener('pointerdown', show);
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ================================================== 5. THEME CROSSFADE */
    // Catatan: perubahan tema tetap ditangani app.js / theme-toggle.js.
    // Modul ini HANYA mengamati atribut data-theme lalu memberi transisi
    // palet halus (crossfade) + veil tipis. Tidak ada handler klik ganda.
    var fadeTimer = null;
    function initThemeFade() {
        if (reduced()) return;
        var last = root.getAttribute('data-theme');
        try {
            new MutationObserver(function () {
                var now = root.getAttribute('data-theme');
                if (now === last) return;
                last = now;
                root.classList.add('sf-theme-fade');
                if (fadeTimer) clearTimeout(fadeTimer);
                fadeTimer = setTimeout(function () {
                    root.classList.remove('sf-theme-fade');
                    fadeTimer = null;
                }, 380);
            }).observe(root, { attributes: true, attributeFilter: ['data-theme'] });
        } catch (e) {}
    }

    /* ============================================ 6. STAGGER FADE & SLIDE */
    function initStagger(scope) {
        if (reduced()) return;
        var s = scope || document;
        var blocks = [];
        // Blok utama halaman (kartu/section) di dalam konten
        var content = s.querySelector('.content') || s.querySelector('main');
        if (content && !content.dataset.sfStag) {
            content.dataset.sfStag = '1';
            var kids = content.children;
            for (var i = 0; i < kids.length && blocks.length < 10; i++) {
                var k = kids[i];
                if (k.tagName === 'SCRIPT' || k.tagName === 'STYLE' || k.classList.contains('sf-hero')) continue;
                if (k.classList.contains('sf-reveal') && !k.classList.contains('is-shown')) continue;
                blocks.push(k);
            }
        }
        for (var b = 0; b < blocks.length; b++) {
            var el = blocks[b];
            if (el.dataset.sfStaggered === '1') continue;
            el.dataset.sfStaggered = '1';
            el.classList.add('sf-stagger-in');
            try {
                el.animate(
                    [
                        { opacity: 0, transform: 'translate3d(0,14px,0)' },
                        { opacity: 1, transform: 'translate3d(0,0,0)' }
                    ],
                    {
                        duration: 460,
                        delay: b * 55,
                        easing: 'cubic-bezier(.22,.61,.36,1)',
                        fill: 'both'
                    }
                );
            } catch (e) {}
        }

        // Baris tabel pertama: fade + geser halus (maks 12 baris per tabel terlihat)
        var tables = s.querySelectorAll('.table-wrap table tbody');
        for (var t = 0; t < tables.length; t++) {
            var tbody = tables[t];
            if (tbody.dataset.sfStagRows === '1') continue;
            tbody.dataset.sfStagRows = '1';
            var rows = tbody.querySelectorAll('tr');
            var n = Math.min(rows.length, 12);
            for (var r = 0; r < n; r++) {
                var row = rows[r];
                if (row.querySelector('td[colspan]')) continue;
                try {
                    row.animate(
                        [
                            { opacity: 0, transform: 'translate3d(-8px,0,0)' },
                            { opacity: 1, transform: 'translate3d(0,0,0)' }
                        ],
                        {
                            duration: 300,
                            delay: 80 + r * 24,
                            easing: 'cubic-bezier(.22,.61,.36,1)',
                            fill: 'both'
                        }
                    );
                } catch (e) {}
            }
        }
    }

    /* ================================================================ BOOT */
    var booted = false;
    function boot() {
        if (booted) { refresh(); return; }
        booted = true;
        var steps = [initTickers, initDraw, initPills, initCrosshair, initSegs, initStagger];
        for (var i = 0; i < steps.length; i++) {
            try { steps[i](document); } catch (e) { /* satu modul gagal tidak mematikan lainnya */ }
        }
        // Gambar ulang garis setelah layout stabil (d ditulis oleh script inline)
        setTimeout(function () { try { initDraw(document); } catch (e) {} }, 120);
        var sweep = [200, 450, 900, 1600];
        for (var w = 0; w < sweep.length; w++) {
            (function (delay) {
                setTimeout(function () {
                    try {
                        var boxes = document.querySelectorAll('.sf-tabs');
                        for (var b = 0; b < boxes.length; b++) pillPlace(boxes[b]);
                    } catch (e) {}
                }, delay);
            })(sweep[w]);
        }
    }

    function refresh() {
        try { initTickers(document); } catch (e) {}
        try { initDraw(document); } catch (e) {}
        try { initPills(document); } catch (e) {}
        try { initCrosshair(document); } catch (e) {}
        try { initSegs(); } catch (e) {}
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();

    initThemeFade();

    window.addEventListener('sf:refresh-motion', refresh);
    window.addEventListener('resize', function () {
        var groups = document.querySelectorAll('.sf-tabs');
        for (var i = 0; i < groups.length; i++) pillPlace(groups[i]);
    }, { passive: true });

    // Konten dinamis (filter/AJAX) -> pasang efek baru tanpa mengulang yang lama
    if ('MutationObserver' in window) {
        var mo = new MutationObserver(function (muts) {
            for (var i = 0; i < muts.length; i++) {
                if (muts[i].addedNodes && muts[i].addedNodes.length) {
                    clearTimeout(mo._t);
                    mo._t = setTimeout(refresh, 160);
                    return;
                }
            }
        });
        document.addEventListener('DOMContentLoaded', function () {
            mo.observe(document.body, { childList: true, subtree: true });
        });
        if (document.readyState !== 'loading') mo.observe(document.body, { childList: true, subtree: true });
    }

    /* API publik untuk view lain (mis. chart yang digambar ulang) */
    window.SFMotion = {
        countUp: tick,
        drawPath: drawPath,
        morphPath: morphPath,
        morphBars: morphBars,
        morphSeries: morphSeries,
        refresh: refresh,
        reduced: reduced
    };
})();
