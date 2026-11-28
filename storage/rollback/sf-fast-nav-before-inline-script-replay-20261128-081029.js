(function () {
    'use strict';
    var main = document.getElementById('main-content');
    if (!main || !window.fetch || !window.DOMParser) return;
    var busy = false;
    var activeRequest = null;
    var prefetched = new Map();
    var responseCache = new Map();
    // Short-lived only: this accelerates tab/filter back-and-forth without
    // turning a write on the same page into stale navigation data.
    var responseCacheTtl = 5000;
    var excluded = '#audit-tab-content, #cov-filter-form, .audit-tabs';

    function eligible(url) {
        return url.origin === location.origin && url.protocol === location.protocol && url.pathname !== '/logout';
    }
    function load(url, cacheable) {
        var key = url.href;
        if (activeRequest) activeRequest.abort();
        var cached = cacheable && responseCache.get(key);
        if (cached && (Date.now() - cached.time) < responseCacheTtl) return Promise.resolve(cached.html);
        if (prefetched.has(key)) return prefetched.get(key).then(function (html) { prefetched.delete(key); return html; });
        activeRequest = new AbortController();
        return fetch(key, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin', signal: activeRequest.signal })
            .then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.text(); })
            .then(function (html) {
                if (cacheable) responseCache.set(key, { html: html, time: Date.now() });
                return html;
            });
    }
    function syncTabState(url) {
        var target = url.pathname + url.search;
        document.querySelectorAll('[role="tab"], .tab-pill, [data-fast-tab]').forEach(function (tab) {
            if (!tab.href) return;
            var tabUrl;
            try { tabUrl = new URL(tab.href, location.href); } catch (e) { return; }
            var active = tabUrl.pathname + tabUrl.search === target;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }
    function swap(url, push) {
        // Tab/filter AJAX must not throw the user back to the page header.
        // Keep the current viewport position and clamp it after the new table
        // has been rendered (the result can be shorter than the previous one).
        var restoreScrollY = window.scrollY || window.pageYOffset || 0;
        // Navigation must not change the desktop sidebar rail state.
        var sidebarWasCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
        syncTabState(url);
        busy = true;
        main.classList.add('is-loading');
        load(url, url.pathname === location.pathname)
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var next = doc.getElementById('main-content');
                if (!next) throw new Error('main-content missing');
                main.innerHTML = next.innerHTML;
                if (doc.title) document.title = doc.title;
                if (push) history.pushState({ sfFastNav: true }, '', url.href);
                syncSidebar(url);
                if (window.innerWidth >= 1024) {
                    document.documentElement.classList.toggle('sidebar-collapsed', sidebarWasCollapsed);
                }
                if (url.hash) {
                    var anchor = document.getElementById(url.hash.slice(1));
                    if (anchor) anchor.scrollIntoView({ block: 'start' });
                    else window.scrollTo(0, restoreScrollY);
                } else {
                    var maxScrollY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
                    window.scrollTo(0, Math.min(restoreScrollY, maxScrollY));
                }
                document.dispatchEvent(new CustomEvent('sf:content-updated', { detail: { url: url.href } }));
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                window.location.assign(url.href);
            })
            .finally(function () {
                busy = false;
                if (!activeRequest || activeRequest.signal.aborted) activeRequest = null;
                main.classList.remove('is-loading');
            });
    }
    function isExcluded(el) { return el && el.closest && el.closest(excluded); }
    function isSidebarLink(el) {
        return !!(el && el.closest && el.closest('.sidebar-nav a, .sidebar-header-mobile a'));
    }
    function syncSidebar(url) {
        var current = url.pathname.replace(/^\/+|\/+$/g, '') || 'dashboard';
        var links = document.querySelectorAll('.sidebar-nav a.nav-item, .sidebar-header-mobile a[href]');
        var best = null;
        links.forEach(function (item) {
            var path;
            try { path = new URL(item.href, location.href).pathname.replace(/^\/+|\/+$/g, '') || 'dashboard'; }
            catch (e) { return; }
            var matches = current === path || current.indexOf(path + '/') === 0;
            if (matches && (!best || path.length > best.path.length)) best = { item: item, path: path };
        });
        // Only the most specific route is visually active. Parent routes may
        // still open their sidebar group, but must not appear selected too.
        links.forEach(function (item) {
            var itemPath = ''; try { itemPath = new URL(item.href, location.href).pathname.replace(/^\/+|\/+$/g, '') || 'dashboard'; } catch (e) {}
            var activeState = itemPath === current || !!(best && best.item === item); if (item.closest('.sidebar')) { item.style.removeProperty('background-color'); item.style.removeProperty('color'); item.style.removeProperty('font-weight'); item.style.removeProperty('box-shadow'); } item.classList.toggle('is-active', activeState);
        });
        var dashboardLink = document.querySelector('.topbar-brand');
        var periodLink = document.querySelector('.tb-period-sub');
        var isDashboard = current === 'dashboard' || current === '';
        var isBookPeriod = current === 'tahun-buku' || current.indexOf('tahun-buku/') === 0;
        if (dashboardLink) dashboardLink.classList.toggle('is-active', isDashboard);
        if (periodLink) periodLink.classList.toggle('is-active', isBookPeriod);
        document.querySelectorAll('.sidebar-group').forEach(function (group) {
            var active = !!(best && best.item.closest('.sidebar-group') === group);
            if (active) group.classList.add('is-open');
            var toggle = group.querySelector('.sidebar-group-toggle');
            if (toggle) toggle.setAttribute('aria-expanded', group.classList.contains('is-open') ? 'true' : 'false');
        });
    }

    // Inline scripts inside AJAX-rendered #main-content are not executed by
    // innerHTML. Keep the process-trail toggle working after every tab/filter
    // replacement while avoiding a double toggle on the initial page load.
    document.addEventListener('click', function (ev) {
        var toggle = ev.target && ev.target.closest ? ev.target.closest('#trail-toggle') : null;
        if (!toggle || toggle.dataset.trailBound === '1') return;
        var body = document.getElementById(toggle.getAttribute('aria-controls') || 'trail-body');
        if (!body) return;
        ev.preventDefault();
        ev.stopImmediatePropagation();
        toggle.dataset.trailBound = '1';
        var expanded = body.hidden;
        body.hidden = !expanded;
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        toggle.style.transform = expanded ? '' : 'rotate(-90deg)';
        try { localStorage.setItem('sf-trail-collapsed', expanded ? '0' : '1'); } catch (e) {}
    }, true);

    var itemFilterTimer = null;
    function submitItemsFilter(form) {
        var url = new URL(form.action || location.href, location.href);
        if (!eligible(url)) return;
        url.search = new URLSearchParams(new FormData(form)).toString();
        swap(url, true);
    }

    // Items re-renders #main-content during AJAX tab changes, so its inline
    // search/change listeners disappear. Keep one delegated listener alive.
    document.addEventListener('input', function (ev) {
        var input = ev.target;
        if (!input || !input.matches || !input.matches('#items-filter input[name="search"]')) return;
        ev.preventDefault();
        ev.stopImmediatePropagation();
        clearTimeout(itemFilterTimer);
        itemFilterTimer = setTimeout(function () {
            var form = document.getElementById('items-filter');
            if (form) submitItemsFilter(form);
        }, 350);
    }, true);
    document.addEventListener('change', function (ev) {
        var control = ev.target;
        if (!control || !control.matches || !control.matches('#items-filter select, #items-filter input[type="checkbox"], #items-filter input[type="radio"]')) return;
        ev.preventDefault();
        ev.stopImmediatePropagation();
        var form = control.form || document.getElementById('items-filter');
        if (form) submitItemsFilter(form);
    }, true);

    document.addEventListener('click', function (ev) {
        if (ev.defaultPrevented || ev.button || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
        var link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
        if (!link || link.target || link.hasAttribute('download') || isExcluded(link)) return;
        var isTab = link.matches('[role="tab"], .tab-pill, [data-fast-tab]');
        var isSidebar = isSidebarLink(link);
        if (!isTab && !isSidebar) return;
        if (link.hasAttribute('data-full-reload')) return;
        var url = new URL(link.href, location.href);
        if (!eligible(url)) return;
        ev.preventDefault();
        swap(url, true);
    }, true);

    document.addEventListener('pointerover', function (ev) {
        var link = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
        if (!link || (!link.matches('[role="tab"], .tab-pill, [data-fast-tab]') && !isSidebarLink(link)) || isExcluded(link)) return;
        if (link.hasAttribute('data-full-reload')) return;
        var url = new URL(link.href, location.href);
        if (!eligible(url) || prefetched.has(url.href)) return;
        var request = fetch(url.href, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) throw new Error(String(r.status)); return r.text(); })
            .catch(function () { prefetched.delete(url.href); return null; });
        prefetched.set(url.href, request);
    }, { passive: true });

    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (location.pathname === '/audit') return;
        if (!form || form.method.toLowerCase() === 'post' || isExcluded(form) || form.hasAttribute('data-full-reload')) {
            if (form && (form.method || 'get').toLowerCase() === 'post') responseCache.clear();
            return;
        }
        var url = new URL(form.action || location.href, location.href);
        if (!eligible(url)) return;
        ev.preventDefault();
        var params = new URLSearchParams(new FormData(form));
        url.search = params.toString();
        // Always consume GET filter submits, even while another request is active.
        // swap() aborts the older request and keeps only the newest filter state;
        // allowing the native submit here would cause the visible full refresh.
        swap(url, true);
    }, true);

    // Progress summary is rendered inside #main-content. Its inline script is
    // discarded by innerHTML during fast navigation, so keep the controls
    // alive through delegated handlers that resolve the current DOM each time.
    function progressSummaryRows() {
        var tbody = document.getElementById('sf-summary-tbody');
        return tbody ? Array.prototype.slice.call(tbody.querySelectorAll('.sf-summary-row')) : [];
    }
    function updateProgressSummary() {
        var search = document.getElementById('sf-summary-search');
        var active = document.querySelector('.sf-summary-chip.is-active');
        var filter = active ? (active.getAttribute('data-filter') || 'all') : 'all';
        var term = search ? (search.value || '').trim().toLowerCase() : '';
        var rows = progressSummaryRows();
        var shown = 0;
        rows.forEach(function (row) {
            var name = row.getAttribute('data-group-name') || '';
            var code = row.getAttribute('data-group-code') || '';
            var amount = parseFloat(row.getAttribute('data-diff-amount') || '0');
            var recount = row.getAttribute('data-is-recount') === '1';
            var matches = !term || name.indexOf(term) !== -1 || code.indexOf(term) !== -1;
            if (filter === 'diff') matches = matches && amount !== 0;
            else if (filter === 'deficit') matches = matches && amount < 0;
            else if (filter === 'surplus') matches = matches && amount > 0;
            else if (filter === 'recount') matches = matches && recount;
            row.style.display = matches ? '' : 'none';
            if (matches) shown++;
        });
        var empty = document.getElementById('sf-summary-no-match');
        if (empty) empty.style.display = shown === 0 ? '' : 'none';
        var label = document.getElementById('sf-summary-visible-count');
        if (label) label.innerHTML = 'Menampilkan <strong>' + shown + '</strong> group';
    }
    function sortProgressSummary(mode) {
        var tbody = document.getElementById('sf-summary-tbody');
        if (!tbody) return;
        var rows = progressSummaryRows();
        rows.sort(function (a, b) {
            var an = a.getAttribute('data-group-name') || '';
            var bn = b.getAttribute('data-group-name') || '';
            var aa = parseFloat(a.getAttribute('data-diff-amount') || '0');
            var ba = parseFloat(b.getAttribute('data-diff-amount') || '0');
            if (mode === 'name_desc') return bn.localeCompare(an);
            if (mode === 'diff_desc') return Math.abs(ba) - Math.abs(aa);
            if (mode === 'neg_first') return aa - ba;
            if (mode === 'pos_first') return ba - aa;
            return an.localeCompare(bn);
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
        var empty = document.getElementById('sf-summary-no-match');
        if (empty) tbody.appendChild(empty);
        updateProgressSummary();
    }
    document.addEventListener('click', function (ev) {
        var chip = ev.target && ev.target.closest ? ev.target.closest('.sf-summary-chip') : null;
        if (chip) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
            document.querySelectorAll('.sf-summary-chip').forEach(function (item) {
                var on = item === chip;
                item.classList.toggle('is-active', on);
                item.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            updateProgressSummary();
            return;
        }
        var sortName = ev.target && ev.target.closest ? ev.target.closest('#sf-btn-sort-name') : null;
        var sortAmount = ev.target && ev.target.closest ? ev.target.closest('#sf-btn-sort-amt') : null;
        if (sortName || sortAmount) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
            var select = document.getElementById('sf-summary-sort');
            var mode = sortName ? ((select && select.value === 'name_asc') ? 'name_desc' : 'name_asc') : ((select && select.value === 'neg_first') ? 'pos_first' : 'neg_first');
            if (select) select.value = mode;
            sortProgressSummary(mode);
        }
    }, true);
    document.addEventListener('input', function (ev) {
        if (!ev.target || ev.target.id !== 'sf-summary-search') return;
        ev.stopImmediatePropagation();
        updateProgressSummary();
    }, true);
    document.addEventListener('change', function (ev) {
        if (!ev.target || ev.target.id !== 'sf-summary-sort') return;
        ev.stopImmediatePropagation();
        sortProgressSummary(ev.target.value);
    }, true);

    window.addEventListener('popstate', function () { swap(new URL(location.href), false); });
}());

/* Keep the Rules User matrix wrapper aligned with its table height. */
(function(){
    function sizeRulesMatrix(){
        var wrap=document.querySelector("main.content .table-wrap.sf-reveal");
        var table=document.querySelector("main.content #table-user-rules");
        if(!wrap||!table)return;
        wrap.style.setProperty("height", Math.ceil(table.getBoundingClientRect().height)+"px", "important");
        wrap.style.setProperty("min-height", "1px", "important");
        wrap.style.setProperty("opacity", "1", "important");
        wrap.style.setProperty("transform", "none", "important");
    }
    document.addEventListener("DOMContentLoaded",sizeRulesMatrix);
    window.addEventListener("load",sizeRulesMatrix);
    document.addEventListener("sf:navigation-complete",sizeRulesMatrix);
    setTimeout(sizeRulesMatrix,300);
})();
