// SIMAPEL — perilaku formulir global (tanpa dependensi, kompatibel dengan CSP 'self').
//  - data-confirm="..." pada tombol submit: minta konfirmasi sebelum mengirim.
//  - Cegah kirim ganda dan tampilkan status "Memproses…" pada tombol.
//  - data-copy-target="id-elemen" pada tombol: salin isi elemen ke clipboard;
//    data-copy-status="id-elemen" (opsional) menerima pesan hasilnya.
'use strict';

document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    var button = event.submitter;
    if (button && button.dataset.confirm && !window.confirm(button.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    if (form.id === 'ai-assistant-form') {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';

    if (button) {
        button.dataset.originalLabel = button.textContent;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Memproses…';
    }
});

// Pulihkan tombol bila halaman kembali dari bfcache (tombol Back browser).
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting]').forEach(function (form) {
        delete form.dataset.submitting;
    });

    document.querySelectorAll('button[data-original-label]').forEach(function (button) {
        button.textContent = button.dataset.originalLabel;
        button.removeAttribute('aria-busy');
        delete button.dataset.originalLabel;
    });
});

// Salin teks (mis. template WA) tanpa script inline.
document.addEventListener('click', function (event) {
    var button = event.target instanceof Element ? event.target.closest('[data-copy-target]') : null;
    if (!button) {
        return;
    }

    var source = document.getElementById(button.dataset.copyTarget);
    var status = button.dataset.copyStatus ? document.getElementById(button.dataset.copyStatus) : null;
    if (!source) {
        return;
    }

    var text = 'value' in source ? source.value : source.textContent;
    var report = function (message) {
        if (status) {
            status.textContent = message;
        }
    };

    var fallback = function () {
        if (typeof source.select === 'function') {
            source.select();
            report(document.execCommand('copy') ? 'Teks tersalin.' : 'Gagal menyalin; salin manual dari kotak teks.');
        } else {
            report('Gagal menyalin; salin manual dari kotak teks.');
        }
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(function () {
            report('Teks tersalin.');
        }, fallback);
    } else {
        fallback();
    }
});

// Dialog formulir tanpa route tambahan.
document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    var closer = target ? target.closest('[data-dialog-close]') : null;
    if (closer) {
        var parentDialog = closer.closest('dialog');
        if (parentDialog instanceof HTMLDialogElement) {
            parentDialog.close();
        }
        return;
    }

    var opener = target ? target.closest('[data-dialog-open]') : null;

    if (opener) {
        if (opener.tagName === 'TR' && target.closest('a, button, form, input, select, textarea, dialog')) {
            return;
        }
        var dialog = document.getElementById(opener.dataset.dialogOpen);
        if (dialog instanceof HTMLDialogElement && !dialog.open) {
            var currentDialog = opener.closest('dialog');
            if (currentDialog instanceof HTMLDialogElement && currentDialog.open && currentDialog !== dialog) {
                currentDialog.close();
            }
            dialog.showModal();
        }
    }
});

document.querySelectorAll('[data-dialog-open-on-load]').forEach(function (dialog) {
    if (dialog instanceof HTMLDialogElement && !dialog.open) {
        dialog.showModal();
    }
});

document.querySelectorAll('dialog.app-dialog').forEach(function (dialog) {
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            dialog.close();
        }
    });
});


document.addEventListener('click', (event) => {
    const trigger = event.target instanceof Element ? event.target.closest('[data-print]') : null;
    if (trigger) {
        event.preventDefault();
        window.print();
    }
});

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    const toggleBtn = target.closest('[data-drawer-toggle]');
    if (toggleBtn) {
        const drawerId = toggleBtn.getAttribute('data-drawer-toggle');
        const drawer = drawerId ? document.getElementById(drawerId) : null;
        const backdrop = drawerId ? document.querySelector(`[data-drawer-backdrop="${drawerId}"]`) : null;
        if (drawer) {
            const isOpen = drawer.classList.toggle('is-open');
            toggleBtn.classList.toggle('is-open', isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (backdrop) backdrop.classList.toggle('is-open', isOpen);
        }
        return;
    }

    const closeBtn = target.closest('[data-drawer-close]');
    if (closeBtn) {
        const drawerId = closeBtn.getAttribute('data-drawer-close');
        const drawer = drawerId ? document.getElementById(drawerId) : null;
        const backdrop = drawerId ? document.querySelector(`[data-drawer-backdrop="${drawerId}"]`) : null;
        const toggle = drawerId ? document.querySelector(`[data-drawer-toggle="${drawerId}"]`) : null;
        if (drawer) drawer.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-open');
        if (toggle) {
            toggle.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }
    }
});

document.addEventListener('change', (event) => {
    const input = event.target instanceof Element ? event.target.closest('[data-auto-submit]') : null;
    if (input && input.form) {
        input.form.submit();
    }
});


// Tombol mata kata sandi (tekan-tahan / press-and-hold: kursor & sentuh).
(function () {
    var EYE_OPEN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
    var EYE_CLOSED = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';

    var activeHiders = [];

    function attachPasswordToggle(input) {
        if (!(input instanceof HTMLInputElement) || input.dataset.passwordToggleReady === 'true') {
            return;
        }
        input.dataset.passwordToggleReady = 'true';

        var wrapper = document.createElement('div');
        wrapper.className = 'password-field';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'password-toggle';
        btn.setAttribute('aria-pressed', 'false');
        btn.setAttribute('aria-label', 'Tahan untuk melihat kata sandi');
        btn.setAttribute('title', 'Tahan untuk melihat kata sandi');
        btn.innerHTML = EYE_CLOSED;
        wrapper.appendChild(btn);

        function show() {
            if (input.type === 'text') {
                return;
            }
            input.type = 'text';
            btn.setAttribute('aria-pressed', 'true');
            btn.setAttribute('aria-label', 'Lepas untuk menyembunyikan kata sandi');
            btn.setAttribute('title', 'Lepas untuk menyembunyikan kata sandi');
            btn.innerHTML = EYE_OPEN;
        }

        function hide() {
            if (input.type === 'password') {
                return;
            }
            input.type = 'password';
            btn.setAttribute('aria-pressed', 'false');
            btn.setAttribute('aria-label', 'Tahan untuk melihat kata sandi');
            btn.setAttribute('title', 'Tahan untuk melihat kata sandi');
            btn.innerHTML = EYE_CLOSED;
        }

        activeHiders.push(hide);

        btn.addEventListener('pointerdown', function (e) {
            e.preventDefault();
            show();
        });
        btn.addEventListener('pointerup', hide);
        btn.addEventListener('pointercancel', hide);
        btn.addEventListener('pointerleave', hide);

        btn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            show();
        });
        btn.addEventListener('mouseup', hide);
        btn.addEventListener('mouseleave', hide);

        btn.addEventListener('touchstart', function (e) {
            e.preventDefault();
            show();
        }, { passive: false });
        btn.addEventListener('touchend', hide);
        btn.addEventListener('touchcancel', hide);
    }

    function initPasswordToggles() {
        document.querySelectorAll('input[type="password"]').forEach(attachPasswordToggle);
    }

    window.addEventListener('blur', function () {
        activeHiders.forEach(function (hide) {
            hide();
        });
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPasswordToggles);
    } else {
        initPasswordToggles();
    }
})();


// Floating Toast auto-dismiss 5000 ms (jeda saat hover, tombol tutup manual).
(function () {
    var TOAST_DURATION = 5000;

    function setupToast(toast) {
        if (!(toast instanceof HTMLElement) || toast.dataset.toastReady === 'true') {
            return;
        }
        toast.dataset.toastReady = 'true';

        var remaining = TOAST_DURATION;
        var startedAt = Date.now();
        var timerId = null;
        var closed = false;

        function dismiss() {
            if (closed) {
                return;
            }
            closed = true;
            if (timerId !== null) {
                window.clearTimeout(timerId);
            }
            toast.classList.add('is-leaving');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 260);
        }

        function startTimer() {
            if (closed) {
                return;
            }
            startedAt = Date.now();
            timerId = window.setTimeout(dismiss, remaining);
        }

        function pauseTimer() {
            if (closed || timerId === null) {
                return;
            }
            window.clearTimeout(timerId);
            timerId = null;
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
        }

        var closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) {
            closeBtn.addEventListener('click', dismiss);
        }

        toast.addEventListener('mouseenter', pauseTimer);
        toast.addEventListener('mouseleave', startTimer);

        startTimer();
    }

    function initToasts() {
        document.querySelectorAll('[data-toast]').forEach(setupToast);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initToasts);
    } else {
        initToasts();
    }
})();


// Popover push-and-hold pada sel matriks Beban Kerja.
(function () {
    var popoverEl = null;

    function ensurePopover() {
        if (!popoverEl) {
            popoverEl = document.createElement('div');
            popoverEl.className = 'workload-popover';
            popoverEl.setAttribute('role', 'tooltip');
            popoverEl.hidden = true;
            document.body.appendChild(popoverEl);
        }
        return popoverEl;
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showPopover(cell) {
        var pop = ensurePopover();
        var employee = cell.getAttribute('data-employee') || '';
        var period = cell.getAttribute('data-period') || '';
        var conflict = cell.getAttribute('data-conflict') === '1';
        var overlapDates = (cell.getAttribute('data-overlap-dates') || '').trim();
        var trainings = [];
        try {
            trainings = JSON.parse(cell.getAttribute('data-trainings') || '[]');
        } catch (err) {
            trainings = [];
        }

        var html = '<div class="workload-popover-head">' + escapeHtml(employee) + '</div>';
        html += '<div class="workload-popover-meta">Periode: ' + escapeHtml(period) + '</div>';

        if (trainings.length > 0) {
            html += '<ul class="workload-popover-list">';
            trainings.forEach(function (t) {
                html += '<li>' + escapeHtml(t.name) + '<span class="workload-popover-dates">' + escapeHtml(t.dates) + '</span></li>';
            });
            html += '</ul>';
        } else {
            html += '<div class="workload-popover-empty">Tidak ada pelatihan aktif pada periode ini.</div>';
        }

        if (conflict) {
            var conflictText = overlapDates
                ? '⚠ Terdapat penugasan beririsan (' + overlapDates + ')'
                : '⚠ Terdapat penugasan beririsan';
            html += '<div class="workload-popover-conflict">' + escapeHtml(conflictText) + '</div>';
        }

        pop.innerHTML = html;
        pop.hidden = false;

        var rect = cell.getBoundingClientRect();
        var popRect = pop.getBoundingClientRect();
        var top = rect.top - popRect.height - 8;
        if (top < 12) {
            top = rect.bottom + 8;
        }
        var left = rect.left + (rect.width / 2) - (popRect.width / 2);
        left = Math.max(12, Math.min(left, window.innerWidth - popRect.width - 12));

        pop.style.top = top + 'px';
        pop.style.left = left + 'px';
    }

    function hidePopover() {
        if (popoverEl) {
            popoverEl.hidden = true;
        }
    }

    function getWorkloadCell(target) {
        return target instanceof Element ? target.closest('td[data-workload-cell]') : null;
    }

    document.addEventListener('pointerdown', function (e) {
        var cell = getWorkloadCell(e.target);
        if (cell) {
            e.preventDefault();
            showPopover(cell);
        }
    });
    document.addEventListener('pointerup', hidePopover);
    document.addEventListener('pointercancel', hidePopover);

    document.addEventListener('mousedown', function (e) {
        var cell = getWorkloadCell(e.target);
        if (cell) {
            e.preventDefault();
            showPopover(cell);
        }
    });
    document.addEventListener('mouseup', hidePopover);

    document.addEventListener('touchstart', function (e) {
        var cell = getWorkloadCell(e.target);
        if (cell) {
            e.preventDefault();
            showPopover(cell);
        }
    }, { passive: false });
    document.addEventListener('touchend', hidePopover);
    document.addEventListener('touchcancel', hidePopover);

    window.addEventListener('blur', hidePopover);
})();


// Gestur swipe kiri/kanan untuk membuka dan menutup panel drop-side di HP/touch.
(function () {
    var SWIPE_THRESHOLD = 55;
    var EDGE_ZONE = 40;
    var startX = 0;
    var startY = 0;
    var tracking = false;
    var fromRightEdge = false;

    function getActiveDrawer() {
        return document.querySelector('.settings-drawer.is-open');
    }

    function getDefaultDrawer() {
        return document.querySelector('.settings-drawer');
    }

    function setDrawerState(drawer, open) {
        if (!drawer) return;
        var drawerId = drawer.id;
        var backdrop = drawerId ? document.querySelector('[data-drawer-backdrop="' + drawerId + '"]') : null;
        var toggle = drawerId ? document.querySelector('[data-drawer-toggle="' + drawerId + '"]') : null;
        drawer.classList.toggle('is-open', open);
        if (backdrop) backdrop.classList.toggle('is-open', open);
        if (toggle) {
            toggle.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    document.addEventListener('touchstart', function (e) {
        if (e.touches.length !== 1) return;
        var touch = e.touches[0];
        startX = touch.clientX;
        startY = touch.clientY;
        fromRightEdge = (window.innerWidth - startX) <= EDGE_ZONE;
        tracking = Boolean(getActiveDrawer()) || fromRightEdge;
    }, { passive: true });

    document.addEventListener('touchend', function (e) {
        if (!tracking || e.changedTouches.length !== 1) {
            tracking = false;
            return;
        }
        tracking = false;
        var touch = e.changedTouches[0];
        var dx = touch.clientX - startX;
        var dy = touch.clientY - startY;

        if (Math.abs(dx) < SWIPE_THRESHOLD || Math.abs(dx) < Math.abs(dy) * 1.2) {
            return;
        }

        var openDrawer = getActiveDrawer();
        if (openDrawer && dx > SWIPE_THRESHOLD) {
            setDrawerState(openDrawer, false);
        } else if (!openDrawer && fromRightEdge && dx < -SWIPE_THRESHOLD) {
            setDrawerState(getDefaultDrawer(), true);
        }
    }, { passive: true });
})();


// Filter kelengkapan berbasis drop-side pada halaman Detail Pelatihan & Ubah Draft.
(function () {
    function isValueEmpty(text) {
        var t = (text || '').trim();
        return t === '' || t === '—' || t === '-' || t.indexOf('Belum diisi') !== -1 || t.indexOf('Belum ada') !== -1;
    }

    function collectItems() {
        var items = [];
        document.querySelectorAll('main.content .card').forEach(function (card, idx) {
            var h2 = card.querySelector('h2');
            var sectionName = h2 ? h2.textContent.trim() : ('Bagian ' + (idx + 1));

            // Mode Detail (dt + dd dalam .meta-list)
            card.querySelectorAll('.meta-list dt').forEach(function (dt) {
                var dd = dt.nextElementSibling;
                if (!dd || dd.tagName !== 'DD') return;
                var label = dt.textContent.trim();
                var empty = isValueEmpty(dd.textContent);
                items.push({ card: card, section: sectionName, label: label, empty: empty, els: [dt, dd] });
            });

            // Mode Ubah Draft (.field)
            card.querySelectorAll('.field').forEach(function (field) {
                var lbl = field.querySelector('label');
                var ctrl = field.querySelector('input, select, textarea');
                if (!ctrl) return;
                var label = lbl ? lbl.textContent.trim() : (ctrl.name || 'Field');
                var empty = false;
                if (ctrl.type === 'checkbox' || ctrl.type === 'radio') {
                    empty = !ctrl.checked;
                } else {
                    empty = (ctrl.value || '').trim() === '';
                }
                items.push({ card: card, section: sectionName, label: label, empty: empty, els: [field], highlightEl: field });
            });
        });
        return items;
    }

    function initTrainingDetailFilter() {
        var drawer = document.getElementById('training-detail-filter-drawer');
        if (!drawer) return;

        var statusSel = drawer.querySelector('[data-td-status]');
        var sectionSel = drawer.querySelector('[data-td-section]');
        var searchInput = drawer.querySelector('[data-td-search]');
        var resetBtn = drawer.querySelector('[data-td-reset]');
        var summaryEl = drawer.querySelector('[data-td-summary]');

        var items = collectItems();
        var sections = [];
        items.forEach(function (it) {
            if (sections.indexOf(it.section) === -1) sections.push(it.section);
        });
        if (sectionSel) {
            sections.forEach(function (sec) {
                var opt = document.createElement('option');
                opt.value = sec;
                opt.textContent = sec;
                sectionSel.appendChild(opt);
            });
        }

        function updateSummary() {
            var emptyCount = items.filter(function (i) { return i.empty; }).length;
            var filledCount = items.length - emptyCount;
            if (summaryEl) {
                summaryEl.textContent = 'Total ' + items.length + ' : ' + emptyCount + ' masih kosong, ' + filledCount + ' sudah terisi.';
            }
        }

        function applyFilter() {
            var statusVal = statusSel ? statusSel.value : 'all';
            var sectionVal = sectionSel ? sectionSel.value : 'all';
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';

            var visiblePerCard = new Map();
            items.forEach(function (it) {
                var matchStatus = statusVal === 'all' || (statusVal === 'empty' && it.empty) || (statusVal === 'filled' && !it.empty);
                var matchSection = sectionVal === 'all' || it.section === sectionVal;
                var matchQuery = query === '' || it.label.toLowerCase().indexOf(query) !== -1 || it.section.toLowerCase().indexOf(query) !== -1;
                var show = matchStatus && matchSection && matchQuery;

                it.els.forEach(function (el) {
                    el.classList.toggle('td-is-hidden', !show);
                });
                if (it.highlightEl) {
                    it.highlightEl.classList.toggle('td-is-empty-highlight', show && statusVal === 'empty' && it.empty);
                }
                if (show) {
                    visiblePerCard.set(it.card, (visiblePerCard.get(it.card) || 0) + 1);
                }
            });

            document.querySelectorAll('main.content .card').forEach(function (card) {
                var hasItems = items.some(function (i) { return i.card === card; });
                if (!hasItems) return;
                card.classList.toggle('td-is-hidden', !visiblePerCard.get(card));
            });
        }

        if (statusSel) statusSel.addEventListener('change', applyFilter);
        if (sectionSel) sectionSel.addEventListener('change', applyFilter);
        if (searchInput) searchInput.addEventListener('input', applyFilter);
        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                if (statusSel) statusSel.value = 'all';
                if (sectionSel) sectionSel.value = 'all';
                if (searchInput) searchInput.value = '';
                applyFilter();
            });
        }

        updateSummary();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTrainingDetailFilter);
    } else {
        initTrainingDetailFilter();
    }
})();


// Tombol navigasi slide < dan > otomatis untuk semua .table-wrap yang memiliki overflow horizontal.
(function () {
    function setupTableSlide(wrap) {
        if (!(wrap instanceof HTMLElement) || wrap.dataset.tableSlideReady === 'true') {
            return;
        }
        wrap.dataset.tableSlideReady = 'true';

        var nav = document.createElement('div');
        nav.className = 'table-slide-nav';
        nav.hidden = true;

        var prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'table-slide-btn';
        prevBtn.textContent = '<';
        prevBtn.setAttribute('aria-label', 'Geser tabel ke kiri');
        prevBtn.setAttribute('title', 'Geser tabel ke kiri');

        var nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'table-slide-btn';
        nextBtn.textContent = '>';
        nextBtn.setAttribute('aria-label', 'Geser tabel ke kanan');
        nextBtn.setAttribute('title', 'Geser tabel ke kanan');

        nav.appendChild(prevBtn);
        nav.appendChild(nextBtn);
        wrap.parentNode.insertBefore(nav, wrap.nextSibling);

        function updateState() {
            var hasOverflow = wrap.scrollWidth > wrap.clientWidth + 1;
            nav.hidden = !hasOverflow;
            if (!hasOverflow) return;

            prevBtn.disabled = wrap.scrollLeft <= 0;
            nextBtn.disabled = wrap.scrollLeft + wrap.clientWidth >= wrap.scrollWidth - 1;
        }

        function slide(direction) {
            var step = Math.max(180, Math.round(wrap.clientWidth * 0.55));
            wrap.scrollBy({ left: direction * step, behavior: 'smooth' });
        }

        prevBtn.addEventListener('click', function () { slide(-1); });
        nextBtn.addEventListener('click', function () { slide(1); });
        wrap.addEventListener('scroll', updateState, { passive: true });
        window.addEventListener('resize', updateState, { passive: true });
        if (typeof window.ResizeObserver === 'function') {
            new window.ResizeObserver(updateState).observe(wrap);
        }

        updateState();
    }

    function initTableSlides() {
        document.querySelectorAll('.table-wrap').forEach(setupTableSlide);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTableSlides);
    } else {
        initTableSlides();
    }
})();


// Baris tabel interaktif penuh (data-row-href) tanpa nested anchor dan tetap menghormati seleksi teks.
document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    if (!target) return;
    if (target.closest('a, button, input, select, textarea, label')) return;

    var selection = window.getSelection ? window.getSelection().toString().trim() : '';
    if (selection !== '') return;

    var row = target.closest('tr[data-row-href]');
    if (!row) return;

    var href = row.getAttribute('data-row-href');
    if (href) {
        window.location.href = href;
    }
});





// Peningkatan gestur swipe HP (area tepi 48px + tab trapesium) & animasi GPU >= 30 FPS.
(function () {
    var SWIPE_THRESHOLD = 45;
    var EDGE_ZONE = 48;
    var startX = 0;
    var startY = 0;
    var tracking = false;
    var fromRightEdge = false;

    function setDrawerSmooth(drawer, open) {
        if (!drawer) return;
        drawer.classList.add('is-animating');
        window.requestAnimationFrame(function () {
            var drawerId = drawer.id;
            var backdrop = drawerId ? document.querySelector('[data-drawer-backdrop="' + drawerId + '"]') : null;
            var toggle = drawerId ? document.querySelector('[data-drawer-toggle="' + drawerId + '"]') : null;
            drawer.classList.toggle('is-open', open);
            if (backdrop) backdrop.classList.toggle('is-open', open);
            if (toggle) {
                toggle.classList.toggle('is-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            window.setTimeout(function () {
                drawer.classList.remove('is-animating');
            }, 220);
        });
    }

    document.addEventListener('touchstart', function (e) {
        if (e.touches.length !== 1) return;
        var touch = e.touches[0];
        var target = e.target instanceof Element ? e.target : null;
        startX = touch.clientX;
        startY = touch.clientY;
        fromRightEdge = (window.innerWidth - startX) <= EDGE_ZONE || Boolean(target && target.closest('.sticky-trapezoid-tab'));
        tracking = Boolean(document.querySelector('.settings-drawer.is-open')) || fromRightEdge;
    }, { passive: true });

    document.addEventListener('touchend', function (e) {
        if (!tracking || e.changedTouches.length !== 1) {
            tracking = false;
            return;
        }
        tracking = false;
        var touch = e.changedTouches[0];
        var dx = touch.clientX - startX;
        var dy = touch.clientY - startY;

        if (Math.abs(dx) < SWIPE_THRESHOLD || Math.abs(dx) < Math.abs(dy) * 1.1) {
            return;
        }

        var openDrawer = document.querySelector('.settings-drawer.is-open');
        if (openDrawer && dx > SWIPE_THRESHOLD) {
            setDrawerSmooth(openDrawer, false);
        } else if (!openDrawer && fromRightEdge && dx < -SWIPE_THRESHOLD) {
            setDrawerSmooth(document.querySelector('.settings-drawer'), true);
        }
    }, { passive: true });
})();


// Live-filter drop-side via fetch() + history.replaceState() tanpa menutup panel drop-side.
(function () {
    function buildUrl(form) {
        var action = form.getAttribute('action') || window.location.pathname;
        var params = new URLSearchParams(new FormData(form));
        var qs = params.toString();
        return qs ? (action + '?' + qs) : action;
    }

    function applyLiveUpdate(url, form) {
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var newMain = doc.querySelector('main.content');
                var curMain = document.querySelector('main.content');
                if (!newMain || !curMain) return;

                // Ganti hanya konten di balik drop-side (pertahankan drawer, backdrop, dan tab).
                Array.from(curMain.children).forEach(function (ch) {
                    if (!ch.matches('.settings-drawer, .settings-drawer-backdrop, .sticky-trapezoid-tab')) {
                        ch.remove();
                    }
                });
                Array.from(newMain.children).forEach(function (ch) {
                    if (!ch.matches('.settings-drawer, .settings-drawer-backdrop, .sticky-trapezoid-tab')) {
                        curMain.appendChild(document.importNode(ch, true));
                    }
                });

                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', url);
                }

                // Re-inisialisasi komponen interaktif pada konten baru.
                if (typeof window.dispatchEvent === 'function') {
                    window.dispatchEvent(new Event('resize'));
                }
            })
            .catch(function () {
                form.submit();
            });
    }

    document.querySelectorAll('form[data-auto-filter]').forEach(function (form) {
        var debounceTimer = null;

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            applyLiveUpdate(buildUrl(form), form);
        });

        form.addEventListener('change', function (event) {
            var target = event.target;
            if (!(target instanceof HTMLElement)) return;
            if (target.matches('select, input[type="date"], input[type="checkbox"], input[type="radio"]')) {
                applyLiveUpdate(buildUrl(form), form);
            }
        });

        form.addEventListener('input', function (event) {
            var target = event.target;
            if (!(target instanceof HTMLElement)) return;
            if (target.matches('input[type="text"], input[type="search"]')) {
                if (debounceTimer !== null) window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(function () {
                    applyLiveUpdate(buildUrl(form), form);
                }, 350);
            }
        });

        var drawer = form.closest('.settings-drawer');
        var resetLink = drawer ? drawer.querySelector('.settings-drawer-actions a[aria-label="Reset filter"]') : null;
        if (resetLink) {
            resetLink.addEventListener('click', function (event) {
                event.preventDefault();
                form.reset();
                form.querySelectorAll('input[type="text"], input[type="search"]').forEach(function (inp) {
                    inp.value = '';
                });
                applyLiveUpdate(resetLink.getAttribute('href') || buildUrl(form), form);
            });
        }
    });
})();


// Handler tunggal hold + swipe drop-side: progres 0..100% (<50% tutup 0%, >50% buka 100%).
(function () {
    var LOCK_THRESHOLD = 10;

    document.querySelectorAll('.sticky-trapezoid-tab[data-drawer-toggle]').forEach(function (tab) {
        var drawerId = tab.getAttribute('data-drawer-toggle');
        var drawer = drawerId ? document.getElementById(drawerId) : null;
        if (!drawer) return;

        var header = drawer.querySelector('.settings-drawer-head');
        var handles = header ? [tab, header] : [tab];
        var suppressClick = false;

        tab.addEventListener('click', function (e) {
            if (suppressClick) {
                e.preventDefault();
                e.stopImmediatePropagation();
                suppressClick = false;
            }
        }, true);

        handles.forEach(function (handle) {
            var startX = 0;
            var startY = 0;
            var baseProgress = 0;
            var progress = 0;
            var active = false;
            var axisLock = null;
            var rafId = null;
            var currentDx = 0;
            var drawerWidth = 360;

            function renderProgressFrame() {
                rafId = null;
                var tx = ((100 - progress) / 100) * drawerWidth;
                var tabDx = tx - drawerWidth;
                drawer.style.transform = 'translate3d(' + tx + 'px, 0, 0)';
                tab.style.transform = 'translate3d(' + tabDx + 'px, -50%, 0)';
            }

            handle.addEventListener('pointerdown', function (e) {
                // Metode 1 (Laptop/Mouse): gunakan klik biasa; Metode 2 (Hold + Swipe): khusus layar sentuh.
                if (e.pointerType === 'mouse') return;
                if (handle === header && e.target instanceof Element && e.target.closest('button, a, input, select')) return;
                startX = e.clientX;
                startY = e.clientY;
                baseProgress = drawer.classList.contains('is-open') ? 100 : 0;
                progress = baseProgress;
                active = true;
                axisLock = null;
                currentDx = 0;
                drawerWidth = drawer.offsetWidth || 360;
            });

            handle.addEventListener('pointermove', function (e) {
                if (!active) return;
                var dx = e.clientX - startX;
                var dy = e.clientY - startY;

                if (axisLock === null) {
                    if (Math.abs(dx) < LOCK_THRESHOLD && Math.abs(dy) < LOCK_THRESHOLD) return;
                    if (Math.abs(dx) > Math.abs(dy)) {
                        axisLock = 'x';
                        drawer.classList.add('is-dragging');
                        tab.classList.add('is-dragging');
                    } else {
                        axisLock = 'y';
                        active = false;
                        return;
                    }
                }

                if (axisLock !== 'x') return;
                currentDx = dx;
                var deltaPct = (-dx / drawerWidth) * 100;
                progress = Math.max(0, Math.min(100, baseProgress + deltaPct));
                if (rafId === null) {
                    rafId = window.requestAnimationFrame(renderProgressFrame);
                }
            });

            function releaseHold() {
                if (!active && axisLock !== 'x') return;
                active = false;
                if (rafId !== null) {
                    window.cancelAnimationFrame(rafId);
                    rafId = null;
                }
                if (axisLock !== 'x') {
                    axisLock = null;
                    return;
                }
                axisLock = null;
                suppressClick = true;
                window.setTimeout(function () { suppressClick = false; }, 120);

                drawer.classList.remove('is-dragging');
                tab.classList.remove('is-dragging');
                drawer.style.transform = '';
                tab.style.transform = '';

                var shouldOpen = progress > 50 || (progress === 50 && currentDx <= 0);
                var backdrop = drawerId ? document.querySelector('[data-drawer-backdrop="' + drawerId + '"]') : null;
                drawer.classList.toggle('is-open', shouldOpen);
                if (backdrop) backdrop.classList.toggle('is-open', shouldOpen);
                tab.classList.toggle('is-open', shouldOpen);
                tab.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            }

            handle.addEventListener('pointerup', releaseHold);
            handle.addEventListener('pointercancel', releaseHold);
        });
    });
})();


// Visibilitas tombol + Tambah mitra di HP: sembunyikan di paling atas, munculkan saat Daftar mitra terlihat.
(function () {
    var fab = document.querySelector('.floating-action[data-dialog-open="add-partner-dialog"]');
    var listHeading = document.getElementById('list-heading');
    if (!fab || !listHeading) return;

    var listCard = listHeading.closest('.card') || listHeading;
    var ticking = false;

    function updateFabVisibility() {
        ticking = false;
        if (window.innerWidth > 768) {
            fab.classList.add('is-visible');
            return;
        }
        var rect = listCard.getBoundingClientRect();
        var isCardVisible = rect.top < window.innerHeight && rect.bottom > 0;
        var show = window.scrollY > 0 && isCardVisible;
        fab.classList.toggle('is-visible', show);
    }

    function onScrollOrResize() {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(updateFabVisibility);
        }
    }

    window.addEventListener('scroll', onScrollOrResize, { passive: true });
    window.addEventListener('resize', onScrollOrResize, { passive: true });
    updateFabVisibility();
})();


// Pembersihan state animasi/drawer/popover/password saat halaman kembali dari BFCache (pageshow).
window.addEventListener('pageshow', function (event) {
    if (!event.persisted) return;

    document.querySelectorAll('.settings-drawer, .sticky-trapezoid-tab').forEach(function (el) {
        el.classList.remove('is-dragging', 'is-animating');
        el.style.transform = '';
    });

    document.querySelectorAll('.workload-popover').forEach(function (pop) {
        pop.hidden = true;
    });

    document.querySelectorAll('input[data-password-toggle-ready="true"]').forEach(function (inp) {
        if (inp.type === 'text') {
            inp.type = 'password';
        }
    });
});

// Navigasi klik 1 baris/card ke halaman detail/ubah tanpa mengganggu tombol aksi di dalamnya
document.addEventListener('click', function (event) {
    var target = event.target;
    if (!(target instanceof Element)) return;
    if (target.closest('a, button, form, input, select, textarea, dialog')) return;
    var row = target.closest('[data-row-href]');
    if (row && row.dataset.rowHref) {
        window.location.href = row.dataset.rowHref;
    }
});

// Visitor counter floating widget
document.addEventListener('click', function (event) {
    var target = event.target instanceof Element ? event.target : null;
    if (!target) {
        return;
    }

    var toggle = target.closest('[data-visitor-toggle]');
    if (toggle) {
        var widget = toggle.closest('[data-visitor-widget]');
        var card = widget ? widget.querySelector('#visitor-stats-card') : null;
        if (card) {
            var isHidden = card.hasAttribute('hidden');
            if (isHidden) {
                card.removeAttribute('hidden');
                toggle.setAttribute('aria-expanded', 'true');
            } else {
                card.setAttribute('hidden', '');
                toggle.setAttribute('aria-expanded', 'false');
            }
        }
        return;
    }

    var closer = target.closest('[data-visitor-close]');
    if (closer) {
        var parentWidget = closer.closest('[data-visitor-widget]');
        var parentCard = parentWidget ? parentWidget.querySelector('#visitor-stats-card') : null;
        var parentToggle = parentWidget ? parentWidget.querySelector('[data-visitor-toggle]') : null;
        if (parentCard) {
            parentCard.setAttribute('hidden', '');
        }
        if (parentToggle) {
            parentToggle.setAttribute('aria-expanded', 'false');
        }
    }
});

// Toggle Light / Dark Mode dengan persistensi localStorage + cookie (CSP-safe)
(function () {
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.style.colorScheme = theme;
        try { localStorage.setItem('simapel_theme', theme); } catch (e) {}
        try { document.cookie = 'simapel_theme=' + theme + '; path=/; max-age=31536000; SameSite=Lax'; } catch (e) {}
        var isLight = theme === 'light';
        document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
            var nextLabel = isLight ? 'Aktifkan Mode Gelap' : 'Aktifkan Mode Terang';
            btn.setAttribute('aria-checked', isLight ? 'false' : 'true');
            btn.setAttribute('aria-label', nextLabel);
            btn.setAttribute('title', nextLabel);
        });
    }

    var saved = '';
    try { saved = localStorage.getItem('simapel_theme') || ''; } catch (e) {}
    if (saved !== 'light' && saved !== 'dark') {
        var match = document.cookie.match(/(?:^|;\s*)simapel_theme=(light|dark)/);
        saved = match ? match[1] : (document.documentElement.getAttribute('data-theme') || 'dark');
    }
    applyTheme(saved === 'light' ? 'light' : 'dark');

    document.addEventListener('click', function (event) {
        var btn = event.target instanceof Element ? event.target.closest('[data-theme-toggle]') : null;
        if (!btn) return;
        var active = document.documentElement.getAttribute('data-theme') || 'dark';
        applyTheme(active === 'light' ? 'dark' : 'light');
    });
})();


// Calendar Horizontal Month Strip: auto-center active pill, sync with Today badge, & desktop wheel scroll
document.addEventListener('DOMContentLoaded', function () {
    var strip = document.querySelector('[data-cal-strip]');
    if (!strip) return;

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function centerChip(chip, smooth) {
        if (!chip) return;
        var targetLeft = chip.offsetLeft - (strip.clientWidth / 2) + (chip.offsetWidth / 2);
        var maxScroll = Math.max(0, strip.scrollWidth - strip.clientWidth);
        var clamped = Math.max(0, Math.min(maxScroll, targetLeft));
        strip.scrollTo({
            left: clamped,
            behavior: (smooth && !reducedMotion) ? 'smooth' : 'auto'
        });
    }

    function setActiveChip(targetChip, smooth) {
        if (!targetChip) return;
        var chips = strip.querySelectorAll('.cal-month-chip');
        for (var i = 0; i < chips.length; i++) {
            chips[i].classList.remove('is-active');
            chips[i].removeAttribute('aria-current');
        }
        targetChip.classList.add('is-active');
        targetChip.setAttribute('aria-current', 'page');
        centerChip(targetChip, smooth);
    }

    // Initial center on load
    var initialActive = strip.querySelector('.cal-month-chip.is-active');
    if (initialActive) {
        centerChip(initialActive, false);
    }

    // Sync active pill when clicking a same-year month chip
    strip.addEventListener('click', function (e) {
        var chip = e.target.closest('.cal-month-chip');
        if (!chip) return;
        var href = chip.getAttribute('href') || '';
        if (href.charAt(0) === '#') {
            setActiveChip(chip, true);
        }
    });

    // Sync active pill when clicking Today badge button
    var todayBtns = document.querySelectorAll('.btn-today-badge');
    for (var j = 0; j < todayBtns.length; j++) {
        todayBtns[j].addEventListener('click', function () {
            var href = this.getAttribute('href') || '';
            if (href.charAt(0) === '#') {
                var ty = strip.getAttribute('data-today-year');
                var tm = strip.getAttribute('data-today-month');
                var todayChip = strip.querySelector('.cal-month-chip[data-cal-year="' + ty + '"][data-cal-month="' + tm + '"]');
                if (todayChip) {
                    setActiveChip(todayChip, true);
                }
            }
        });
    }

    // Desktop mouse wheel vertical -> horizontal scroll
    strip.addEventListener('wheel', function (e) {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            strip.scrollLeft += e.deltaY;
        }
    }, { passive: false });
});

// Auto-Scroll to Today / Nearest Agenda on Initial Load
document.addEventListener('DOMContentLoaded', function () {
    if (window.location.hash) return;
    var params = new URLSearchParams(window.location.search);
    var page = parseInt(params.get('page') || '1', 10);
    if (page > 1 || params.get('q') || params.get('search')) return;

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var behavior = reducedMotion ? 'auto' : 'smooth';

    // 1. Calendar Grid Mode (/calendar)
    var calToday = document.querySelector('.cal-day.is-today') || document.querySelector('.cal-day.is-selected');
    if (calToday && !document.querySelector('.agenda-list')) {
        requestAnimationFrame(function () {
            var rect = calToday.getBoundingClientRect();
            var headerOffset = window.innerWidth <= 960 ? 110 : 80;
            if (rect.top < headerOffset || rect.bottom > window.innerHeight) {
                var topY = Math.max(0, window.scrollY + rect.top - headerOffset - 24);
                window.scrollTo({ top: topY, behavior: behavior });
            }
        });
        return;
    }

    // 2. Agenda List Mode (/trainings & /calendar?tab=list)
    var rows = document.querySelectorAll('.agenda-row, .cal-agenda-card');
    if (!rows.length) return;

    var months = {
        januari: 0, februari: 1, maret: 2, april: 3, mei: 4, juni: 5,
        juli: 6, agustus: 7, september: 8, oktober: 9, november: 10, desember: 11
    };

    var now = new Date();
    var todayMidnight = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
    var bestRow = null;
    var bestDiff = Infinity;

    for (var i = 0; i < rows.length; i++) {
        var row = rows[i];
        var rowDate = null;
        var iso = row.getAttribute('data-date');
        if (iso && /^\d{4}-\d{2}-\d{2}$/.test(iso)) {
            var parts = iso.split('-');
            rowDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        } else {
            var group = row.closest('.agenda-group');
            var headEl = group ? group.querySelector('.agenda-month-head') : null;
            var dayEl = row.querySelector('.agenda-day-num, .cal-agenda-dd');
            if (headEl && dayEl) {
                var hText = headEl.textContent.trim().toLowerCase().split(/\s+/);
                var mIdx = months[hText[0]];
                var yr = parseInt(hText[1], 10);
                var dy = parseInt(dayEl.textContent.trim(), 10);
                if (mIdx !== undefined && !isNaN(yr) && !isNaN(dy)) {
                    rowDate = new Date(yr, mIdx, dy);
                }
            }
        }
        if (rowDate) {
            var diff = Math.abs(rowDate.getTime() - todayMidnight);
            if (diff < bestDiff) {
                bestDiff = diff;
                bestRow = row;
            }
        }
    }

    if (bestRow) {
        requestAnimationFrame(function () {
            var monthHead = document.querySelector('.agenda-month-head');
            var stickyOffset = monthHead ? monthHead.getBoundingClientRect().height + 16 : 64;
            var rect = bestRow.getBoundingClientRect();
            var targetY = Math.max(0, window.scrollY + rect.top - stickyOffset);
            if (targetY > 20) {
                window.scrollTo({ top: targetY, behavior: behavior });
            }
        });
    }
});

// Center active pill in .cal-month-pills & scroll .cal-carousel to initial today slide
(function () {
    function syncCalendarInitialSlide() {
        var params = new URLSearchParams(window.location.search);
        if (!window.location.hash && !params.get('month')) {
            var carousel = document.querySelector('.cal-carousel[data-initial-slide]');
            if (carousel) {
                var sel = carousel.getAttribute('data-initial-slide');
                var target = sel ? document.querySelector(sel) : null;
                if (target) {
                    requestAnimationFrame(function () {
                        carousel.scrollTo({ left: target.offsetLeft, behavior: 'instant' });
                    });
                    if (!target.querySelector('.cal-day.is-selected')) {
                        var todayCell = target.querySelector('.cal-day.is-today');
                        if (todayCell) todayCell.classList.add('is-selected');
                    }
                }
            }
        }
        var pillContainers = document.querySelectorAll('.cal-month-pills');
        for (var i = 0; i < pillContainers.length; i++) {
            var container = pillContainers[i];
            var active = container.querySelector('.cal-month-pill.is-active');
            if (active) {
                var targetLeft = active.offsetLeft - (container.clientWidth / 2) + (active.offsetWidth / 2);
                container.scrollLeft = Math.max(0, targetLeft);
            }
        }
    }
    document.addEventListener('DOMContentLoaded', syncCalendarInitialSlide);
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) syncCalendarInitialSlide();
    });

    document.addEventListener('click', function (e) {
        var pill = e.target.closest('.cal-month-pill[data-slide-index], .cal-today-btn');
        if (!pill) return;
        var idx = pill.getAttribute('data-slide-index');
        if (!idx) {
            var href = pill.getAttribute('href') || '';
            var m = href.match(/#cal-month-(\d+)/);
            if (m) idx = m[1];
        }
        if (!idx) return;
        var slide = document.getElementById('cal-month-' + idx);
        var titleEl = document.getElementById('cal-active-title');
        if (slide && titleEl) {
            var t = slide.getAttribute('data-month-title');
            if (t) titleEl.textContent = t;
        }
        var pills = document.querySelectorAll('.cal-month-pill[data-slide-index]');
        for (var i = 0; i < pills.length; i++) {
            var isMatch = pills[i].getAttribute('data-slide-index') === idx;
            pills[i].classList.toggle('is-active', isMatch);
            pills[i].setAttribute('aria-pressed', isMatch ? 'true' : 'false');
        }
    });

    // Smooth AJAX date selection without full page reload / UI jump
    document.addEventListener('click', function (e) {
        var dayLink = e.target.closest('a.cal-day');
        if (!dayLink) return;
        var href = dayLink.getAttribute('href');
        if (!href) return;
        e.preventDefault();

        var allDays = document.querySelectorAll('.cal-day.is-selected');
        for (var i = 0; i < allDays.length; i++) {
            allDays[i].classList.remove('is-selected');
        }
        dayLink.classList.add('is-selected');

        if (window.history && window.history.pushState) {
            window.history.pushState(null, '', href);
        }

        fetch(href)
            .then(function (res) { return res.text(); })
            .then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var nextPanel = doc.querySelector('.cal-selected-panel');
                var curPanel = document.querySelector('.cal-selected-panel');
                if (nextPanel && curPanel) {
                    curPanel.innerHTML = nextPanel.innerHTML;
                    var cards = curPanel.querySelectorAll('.cal-agenda-card');
                    for (var c = 0; c < cards.length; c++) {
                        cards[c].classList.add('is-glowing');
                    }
                    setTimeout(function () {
                        var glowing = curPanel.querySelectorAll('.cal-agenda-card.is-glowing');
                        for (var g = 0; g < glowing.length; g++) {
                            glowing[g].classList.remove('is-glowing');
                        }
                    }, 1000);
                }
            })
            .catch(function () {
                window.location.href = href;
            });
    });

    // Trainings Month Header -> Direct link to /calendar on that month (/trainings only)
    if (window.location.pathname.indexOf('/trainings') === 0) {
        var monthMap = {
            januari: 1, februari: 2, maret: 3, april: 4, mei: 5, juni: 6,
            juli: 7, agustus: 8, september: 9, oktober: 10, november: 11, desember: 12
        };

        document.addEventListener('DOMContentLoaded', function () {
            var heads = document.querySelectorAll('.agenda-list .agenda-month-head');
            for (var i = 0; i < heads.length; i++) {
                var h = heads[i];
                h.classList.add('agenda-month-toggle');
                h.setAttribute('role', 'link');
                h.setAttribute('tabindex', '0');
                h.setAttribute('title', 'Buka di Kalender Pelatihan');
                var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('class', 'agenda-month-chevron');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('width', '16');
                svg.setAttribute('height', '16');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('stroke-width', '2.2');
                svg.setAttribute('stroke-linecap', 'round');
                svg.setAttribute('stroke-linejoin', 'round');
                svg.setAttribute('aria-hidden', 'true');
                var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('d', 'm9 18 6-6-6-6');
                svg.appendChild(path);
                h.appendChild(svg);
            }
        });

        document.addEventListener('click', function (e) {
            var toggle = e.target.closest('.agenda-month-toggle');
            if (!toggle) return;
            var parts = (toggle.textContent || '').trim().toLowerCase().split(/\s+/);
            var mNum = monthMap[parts[0]];
            var yr = parseInt(parts[1], 10);
            if (mNum && !isNaN(yr)) {
                window.location.href = '/calendar?year=' + yr + '&month=' + mNum + '&tab=calendar#cal-month-' + mNum;
            } else {
                window.location.href = '/calendar';
            }
        });
    }

    // Remember last /calendar URL and restore it when clicking "← Kalender" from detail page
    if (window.location.pathname.indexOf('/calendar') === 0) {
        try {
            sessionStorage.setItem('simapel_last_cal_url', window.location.href);
        } catch (err) {}
    } else if (window.location.pathname.indexOf('/trainings/') === 0) {
        document.addEventListener('click', function (e) {
            var backCal = e.target.closest('a[href*="/calendar"]');
            if (!backCal) return;
            try {
                var saved = sessionStorage.getItem('simapel_last_cal_url');
                if (saved) {
                    e.preventDefault();
                    window.location.href = saved;
                }
            } catch (err) {}
        });

        // Preserve scroll position & button width on form submit (e.g. Delegasikan) in /trainings/{id}
        document.addEventListener('submit', function (e) {
            try {
                sessionStorage.setItem('simapel_detail_scrollY', String(window.scrollY));
                var submitter = e.submitter || (e.target && e.target.querySelector('button[type="submit"], button:not([type])'));
                if (submitter && submitter.offsetWidth) {
                    submitter.style.width = submitter.offsetWidth + 'px';
                    submitter.style.whiteSpace = 'nowrap';
                    submitter.style.overflow = 'hidden';
                    submitter.style.textOverflow = 'ellipsis';
                }
            } catch (err) {}
        });
        document.addEventListener('DOMContentLoaded', function () {
            try {
                var sy = sessionStorage.getItem('simapel_detail_scrollY');
                if (sy !== null) {
                    sessionStorage.removeItem('simapel_detail_scrollY');
                    window.scrollTo({ top: parseInt(sy, 10) || 0, behavior: 'instant' });
                }
            } catch (err) {}
        });
    }
})();

(() => {
    const initTeamPatternAutoFill = () => {
        const teamSelect = document.querySelector('select#work_team_id[data-team-patterns]');
        if (!teamSelect) return;

        let patterns = {};
        try {
            patterns = JSON.parse(teamSelect.dataset.teamPatterns || '{}');
        } catch (e) {
            return;
        }

        const form = teamSelect.closest('form');
        if (!form) return;

        const targetFields = [
            'partner_location',
            'method',
            'lesson_hours',
            'participant_target',
            'registration_quota',
            'level',
            'certification',
            'execution',
            'participant_category',
            'zonation',
            'work_region',
        ];

        const statusEl = document.getElementById('team-pattern-status');
        const applyBtn = document.getElementById('apply-team-pattern-btn');

        targetFields.forEach((name) => {
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return;
            if (el.value !== '' && el.value !== null) {
                el.dataset.userEdited = '1';
            }
            const markEdited = (e) => {
                if (e.isTrusted) {
                    el.dataset.userEdited = '1';
                }
            };
            el.addEventListener('input', markEdited);
            el.addEventListener('change', markEdited);
        });

        const applyPattern = (forceOverwrite = false) => {
            const teamId = teamSelect.value;
            const pattern = patterns[teamId];
            if (!pattern) {
                if (statusEl) {
                    statusEl.textContent = 'Belum ada riwayat pola untuk tim ini.';
                }
                return;
            }

            let appliedCount = 0;
            Object.entries(pattern).forEach(([field, value]) => {
                const el = form.querySelector(`[name="${field}"]`);
                if (!el) return;
                if (!forceOverwrite && el.dataset.userEdited === '1') {
                    return;
                }
                if (el.value !== String(value)) {
                    el.value = String(value);
                    appliedCount += 1;
                }
            });

            if (statusEl) {
                statusEl.textContent = appliedCount > 0
                    ? `Pola tim diterapkan (${appliedCount} kolom).`
                    : 'Pola tim sudah sesuai atau kolom telah diisi manual.';
            }
        };

        teamSelect.addEventListener('change', () => applyPattern(false));
        if (applyBtn) {
            applyBtn.addEventListener('click', () => applyPattern(true));
        }

        if (teamSelect.value) {
            applyPattern(false);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTeamPatternAutoFill);
    } else {
        initTeamPatternAutoFill();
    }
})();

(() => {
    const initAiAssistantWidget = () => {
        const widget = document.getElementById('ai-assistant-widget');
        if (!widget) return;

        const toggleBtn = document.getElementById('ai-assistant-toggle');
        const refreshBtn = document.getElementById('ai-assistant-refresh');
        const closeBtn = document.getElementById('ai-assistant-close');
        const expandBtn = document.getElementById('ai-assistant-expand');
        const panel = document.getElementById('ai-assistant-panel');
        const form = document.getElementById('ai-assistant-form');
        const input = document.getElementById('ai-assistant-input');
        const sendBtn = document.getElementById('ai-assistant-send');
        const messagesEl = document.getElementById('ai-assistant-messages');
        const summaryEl = document.getElementById('ai-assistant-summary');
        const suggestEl = document.getElementById('ai-assistant-suggest');

        if (!toggleBtn || !panel || !form || !input || !messagesEl) return;

        const endpoint = widget.dataset.endpoint || '/ai-assistant/ask';
        const csrf = widget.dataset.csrf || '';
        const userId = widget.dataset.userId || 'auth';
        const summaryCacheKey = `simapel_ai_summary:${userId}`;
        const history = [];
        let lastAskedQuestion = '';
        let lastUserEl = null;
        let lastBotEl = null;
        let isSending = false;
        let summaryLoadedAt = 0;
        let summaryInFlight = false;
        const greetingEl = messagesEl.firstElementChild;
        const defaultRefreshTitle = refreshBtn ? (refreshBtn.getAttribute('title') || 'Muat ulang percakapan') : 'Muat ulang percakapan';

        const resetControlsState = () => {
            isSending = false;
            if (sendBtn) {
                sendBtn.disabled = false;
                sendBtn.removeAttribute('aria-busy');
                sendBtn.classList.remove('is-loading');
            }
            if (refreshBtn) refreshBtn.disabled = false;
            input.disabled = false;
            widget.querySelectorAll('[data-ai-question]').forEach((c) => { c.disabled = false; });
        };

        const markRefreshNeeded = (needed) => {
            if (!refreshBtn) return;
            refreshBtn.classList.toggle('is-needs-refresh', needed);
            const label = needed ? 'Jawaban belum tuntas/gagal? Klik untuk coba lagi' : defaultRefreshTitle;
            refreshBtn.setAttribute('title', label);
            refreshBtn.setAttribute('aria-label', label);
        };

        const isLikelyTruncated = (text, serverFlag) => {
            if (serverFlag === true) return true;
            const t = String(text || '').trim();
            if (!t) return true;
            if (/(?:\b(?:sebagai|dengan|untuk|yang|di|ke|dari|pada|dan|atau|adalah|yaitu|oleh|akan|sedang)|[,;:\-])$/i.test(t)) {
                return true;
            }
            return false;
        };

        const scrollToBottom = () => {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        };

        const scrollToMessageStart = (msgEl) => {
            if (!msgEl) return;
            const msgRect = msgEl.getBoundingClientRect();
            const containerRect = messagesEl.getBoundingClientRect();
            const targetTop = messagesEl.scrollTop + (msgRect.top - containerRect.top) - 8;
            messagesEl.scrollTop = Math.max(0, Math.round(targetTop));
        };

        const timeLabel = () => {
            const d = new Date();
            return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
        };

        const SVG_NS = 'http://www.w3.org/2000/svg';
        const makeBotIcon = () => {
            const svg = document.createElementNS(SVG_NS, 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('fill', 'none');
            svg.setAttribute('stroke', 'currentColor');
            svg.setAttribute('stroke-width', '2');
            svg.setAttribute('stroke-linecap', 'round');
            svg.setAttribute('stroke-linejoin', 'round');
            svg.setAttribute('aria-hidden', 'true');
            const rect = document.createElementNS(SVG_NS, 'rect');
            rect.setAttribute('x', '4');
            rect.setAttribute('y', '8');
            rect.setAttribute('width', '16');
            rect.setAttribute('height', '11');
            rect.setAttribute('rx', '3');
            const stem = document.createElementNS(SVG_NS, 'path');
            stem.setAttribute('d', 'M12 8V5M9 13h.01M15 13h.01');
            svg.appendChild(rect);
            svg.appendChild(stem);
            return svg;
        };

        // Render teks penekanan dan daftar secara aman menggunakan DOM API murni.
        const appendFormattedSegment = (parent, segment) => {
            const clean = String(segment || '').replace(/\*+/g, '').replace(/__+/g, '');
            if (!clean) return;
            parent.appendChild(document.createTextNode(clean));
        };

        const appendInline = (parent, raw, emphasizeLeadKey) => {
            let text = String(raw || '').replace(/`/g, '');
            if (emphasizeLeadKey && !text.includes('**')) {
                const keyMatch = text.match(/^(\[[A-Z0-9_-]{2,14}\]\s+|[^:]{2,36}:\s+)(.+)$/);
                if (keyMatch) {
                    const strong = document.createElement('strong');
                    strong.textContent = keyMatch[1].replace(/\*+/g, '');
                    parent.appendChild(strong);
                    text = keyMatch[2];
                }
            }
            const parts = text.split(/\*\*(.+?)\*\*/g);
            parts.forEach((part, idx) => {
                if (!part) return;
                if (idx % 2 === 1) {
                    const cleanBold = part.replace(/\*+/g, '').replace(/__+/g, '');
                    if (cleanBold) {
                        const strong = document.createElement('strong');
                        strong.textContent = cleanBold;
                        parent.appendChild(strong);
                    }
                } else {
                    appendFormattedSegment(parent, part);
                }
            });
        };

        const renderRichText = (container, text) => {
            const lines = String(text || '').replace(/\r/g, '').split('\n');
            let list = null;
            let listType = '';
            const flushList = () => { list = null; listType = ''; };
            lines.forEach((lineRaw) => {
                const line = lineRaw.replace(/^\s*#{1,6}\s+/, '').trimEnd();
                if (line.trim() === '') {
                    flushList();
                    return;
                }
                const bullet = line.match(/^\s*(?:[-*\u2022])\s+(.*)$/);
                const numbered = line.match(/^\s*\d+[.)]\s+(.*)$/);
                if (bullet || numbered) {
                    const type = bullet ? 'ul' : 'ol';
                    if (!list || listType !== type) {
                        list = document.createElement(type);
                        list.className = 'ai-list';
                        listType = type;
                        container.appendChild(list);
                    }
                    const li = document.createElement('li');
                    appendInline(li, (bullet || numbered)[1], true);
                    list.appendChild(li);
                    return;
                }
                flushList();
                const p = document.createElement('p');
                p.className = 'ai-para';
                appendInline(p, line.trim(), false);
                container.appendChild(p);
            });
            if (!container.firstChild) {
                container.textContent = String(text || '').replace(/\*+/g, '');
            }
        };

        const applySummary = (summary, persistCache) => {
            if (!summary || typeof summary !== 'object') return;
            ['trainings', 'conflicts', 'documents'].forEach((key) => {
                const n = Number(summary[key]);
                if (!Number.isFinite(n)) return;
                widget.querySelectorAll(`[data-ai-count="${key}"]`).forEach((el) => {
                    el.textContent = ` (${n})`;
                });
            });
            if (persistCache) {
                try {
                    sessionStorage.setItem(summaryCacheKey, JSON.stringify({ ts: Date.now(), summary }));
                } catch (e) {
                    // Abaikan bila storage dibatasi browser.
                }
            }
        };

        let hasFreshCachedSummary = false;
        try {
            const cachedRaw = sessionStorage.getItem(summaryCacheKey);
            if (cachedRaw) {
                const parsed = JSON.parse(cachedRaw);
                if (parsed && parsed.summary) {
                    applySummary(parsed.summary, false);
                    if (typeof parsed.ts === 'number' && (Date.now() - parsed.ts) < 90000) {
                        hasFreshCachedSummary = true;
                        summaryLoadedAt = parsed.ts;
                    }
                }
            }
        } catch (e) {
            hasFreshCachedSummary = false;
        }

        async function refreshSummary(force) {
            if (summaryInFlight) return;
            if (!force && summaryLoadedAt && (Date.now() - summaryLoadedAt) < 60000) return;
            summaryInFlight = true;
            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ summary_only: true }),
                });
                const data = await res.json();
                if (data && data.ok && data.summary) {
                    summaryLoadedAt = Date.now();
                    applySummary(data.summary, true);
                }
            } catch (err) {
                // Biarkan chip tetap berfungsi tanpa angka bila jaringan tertunda.
            } finally {
                summaryInFlight = false;
            }
        }

        if (!hasFreshCachedSummary) {
            window.setTimeout(() => { refreshSummary(false); }, 300);
        }

        const setOpen = (open) => {
            panel.hidden = !open;
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                input.focus();
                refreshSummary(false);
            }
        };

        [summaryEl, suggestEl].forEach((bar) => {
            if (!bar) return;
            bar.addEventListener('wheel', (e) => {
                if (Math.abs(e.deltaY) > Math.abs(e.deltaX) && bar.scrollWidth > bar.clientWidth) {
                    e.preventDefault();
                    bar.scrollLeft += e.deltaY;
                }
            }, { passive: false });
        });

        toggleBtn.addEventListener('click', () => setOpen(panel.hidden));
        if (expandBtn) {
            expandBtn.addEventListener('click', () => {
                const expanded = panel.classList.toggle('is-expanded');
                expandBtn.setAttribute('aria-pressed', expanded ? 'true' : 'false');
                const label = expanded ? 'Kecilkan panel' : 'Perluas panel';
                expandBtn.setAttribute('aria-label', label);
                expandBtn.setAttribute('title', label);
            });
        }
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                if (isSending) return;
                if (refreshBtn.classList.contains('is-needs-refresh') && lastAskedQuestion) {
                    const retryQ = lastAskedQuestion;
                    if (lastUserEl && lastUserEl.parentNode) lastUserEl.remove();
                    if (lastBotEl && lastBotEl.parentNode) lastBotEl.remove();
                    if (history.length >= 2 && history[history.length - 2].text === retryQ) {
                        history.splice(history.length - 2, 2);
                    }
                    submitQuestion(retryQ);
                    return;
                }
                Array.from(messagesEl.children).forEach((child) => {
                    if (child !== greetingEl) child.remove();
                });
                history.length = 0;
                lastAskedQuestion = '';
                lastUserEl = null;
                lastBotEl = null;
                markRefreshNeeded(false);
                input.value = '';
                input.focus();
                refreshSummary(true);
            });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', () => setOpen(false));
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                toggleBtn.focus();
            }
        });

        document.addEventListener('click', (e) => {
            const target = e.target instanceof Element ? e.target : null;
            if (target && target.closest('[data-drawer-toggle="mobile-nav-drawer"]') && !panel.hidden) {
                setOpen(false);
            }
        });

        window.addEventListener('pageshow', (e) => {
            if (e.persisted) {
                resetControlsState();
            }
        });

        const appendMsg = (text, isUser) => {
            const row = document.createElement('div');
            row.className = `ai-row ${isUser ? 'ai-row-user' : 'ai-row-bot'}`;
            if (!isUser) {
                const av = document.createElement('span');
                av.className = 'ai-mini-avatar';
                av.appendChild(makeBotIcon());
                row.appendChild(av);
            }
            const col = document.createElement('div');
            col.className = 'ai-col';
            const meta = document.createElement('span');
            meta.className = 'ai-meta';
            meta.textContent = isUser ? timeLabel() : 'Asisten AI \u2022 Baru saja';
            const bubble = document.createElement('div');
            bubble.className = `ai-msg ${isUser ? 'ai-msg-user' : 'ai-msg-bot'}`;
            if (text) bubble.textContent = text;
            if (isUser) {
                col.appendChild(bubble);
                col.appendChild(meta);
            } else {
                col.appendChild(meta);
                col.appendChild(bubble);
            }
            row.appendChild(col);
            messagesEl.appendChild(row);
            scrollToBottom();
            return { row, bubble };
        };

        const buildSafeHistoryPayload = () => {
            const clean = [];
            const recent = history.slice(-6);
            for (let i = 0; i < recent.length; i++) {
                const item = recent[i];
                if (!item || typeof item !== 'object') continue;
                const role = item.role === 'user' ? 'user' : (item.role === 'model' ? 'model' : '');
                if (!role) continue;
                const maxLen = role === 'user' ? 300 : 500;
                const text = String(item.text || '').trim().slice(0, maxLen);
                if (!text) continue;
                clean.push({ role: role, text: text });
            }
            return clean;
        };

        const submitQuestion = async (question) => {
            const q = String(question || '').trim().slice(0, 300);
            if (!q || isSending) return;

            isSending = true;
            lastAskedQuestion = q;
            markRefreshNeeded(false);
            lastUserEl = appendMsg(q, true).row;
            input.value = '';
            if (sendBtn) {
                sendBtn.disabled = true;
                sendBtn.setAttribute('aria-busy', 'true');
                sendBtn.classList.add('is-loading');
            }
            if (refreshBtn) refreshBtn.disabled = true;
            widget.querySelectorAll('[data-ai-question]').forEach((c) => { c.disabled = true; });

            const loading = appendMsg('', false);
            const loadingMsg = loading.bubble;
            lastBotEl = loading.row;
            const statusTextEl = document.createElement('div');
            statusTextEl.className = 'ai-loading-status';
            const statuses = [
                'Membaca jadwal pelatihan aktif...',
                'Mengecek berkas administrasi & penugasan...',
                'Menyusun ringkasan untuk Anda...',
                'Sebentar lagi siap...',
            ];
            let statusIdx = 0;
            statusTextEl.textContent = statuses[0];
            const skel = document.createElement('div');
            skel.className = 'simapel-skeleton';
            for (let i = 0; i < 3; i++) {
                const line = document.createElement('div');
                line.className = i === 2 ? 'simapel-skeleton-line simapel-skeleton-line--short' : 'simapel-skeleton-line';
                skel.appendChild(line);
            }
            loadingMsg.appendChild(statusTextEl);
            loadingMsg.appendChild(skel);
            scrollToBottom();

            const statusTimer = setInterval(() => {
                statusIdx = (statusIdx + 1) % statuses.length;
                statusTextEl.textContent = statuses[statusIdx];
            }, 1800);

            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 28000);

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ question: q, history: buildSafeHistoryPayload() }),
                    signal: controller.signal,
                });

                const rawBody = await res.text();
                let data = null;
                try {
                    data = rawBody ? JSON.parse(rawBody) : null;
                } catch (parseErr) {
                    data = null;
                }

                let answerText = '';
                let isSuccess = false;

                if (res.status === 401 || res.status === 419) {
                    answerText = 'Sesi masuk Anda telah berakhir. Silakan muat ulang halaman ini lalu masuk kembali.';
                } else if (data && typeof data.answer === 'string' && data.answer.trim() !== '') {
                    answerText = data.answer.trim();
                    isSuccess = res.ok && data.ok !== false;
                } else if (res.status === 429 || res.status === 503) {
                    answerText = 'Layanan Asisten AI sedang padat saat ini. Silakan coba kirim ulang beberapa detik lagi.';
                } else if (res.status === 408 || res.status === 504) {
                    answerText = 'Waktu tunggu layanan Asisten AI habis. Silakan coba kirim ulang pertanyaan Anda.';
                } else if (res.status === 422) {
                    answerText = 'Pertanyaan tidak valid atau terlalu panjang (maksimal 300 karakter).';
                } else {
                    answerText = 'Maaf, layanan Asisten AI sedang mengalami gangguan sementara. Silakan coba lagi beberapa saat lagi.';
                }

                loadingMsg.textContent = '';
                renderRichText(loadingMsg, answerText);

                if (isSuccess) {
                    if (data && data.summary) {
                        summaryLoadedAt = Date.now();
                        applySummary(data.summary, true);
                    }
                    history.push({ role: 'user', text: q });
                    history.push({ role: 'model', text: answerText.slice(0, 500) });
                    if (history.length > 8) {
                        history.splice(0, history.length - 8);
                    }
                    if (isLikelyTruncated(answerText, Boolean(data && data.truncated))) {
                        markRefreshNeeded(true);
                    }
                } else {
                    markRefreshNeeded(true);
                }
            } catch (err) {
                loadingMsg.textContent = '';
                if (err && err.name === 'AbortError') {
                    loadingMsg.textContent = 'Waktu tunggu koneksi habis. Silakan periksa jaringan Anda atau coba kirim ulang.';
                } else {
                    loadingMsg.textContent = 'Gagal menghubungi Asisten Jadwal SIMAPEL. Silakan coba lagi beberapa saat lagi.';
                }
                markRefreshNeeded(true);
            } finally {
                clearTimeout(timeoutId);
                clearInterval(statusTimer);
                resetControlsState();
                scrollToMessageStart(loading.row);
            }
        };

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            submitQuestion(input.value);
        });

        widget.addEventListener('click', (e) => {
            const target = e.target instanceof Element ? e.target.closest('[data-ai-question]') : null;
            if (target && widget.contains(target) && !target.disabled) {
                submitQuestion(target.getAttribute('data-ai-question') || '');
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAiAssistantWidget);
    } else {
        initAiAssistantWidget();
    }
})();

(() => {
    const initAssignmentAiRecommend = () => {
        const box = document.getElementById('ai-assign-rec');
        if (!box) return;

        const btn = document.getElementById('ai-assign-rec-btn');
        const metaEl = document.getElementById('ai-assign-rec-meta');
        const listEl = document.getElementById('ai-assign-rec-list');
        if (!btn || !metaEl || !listEl) return;

        const endpoint = box.dataset.endpoint || '';
        const csrf = box.dataset.csrf || '';

        btn.addEventListener('click', async () => {
            btn.disabled = true;
            btn.textContent = 'Menganalisis...';
            metaEl.textContent = 'Membaca pola 10 pelatihan terakhir lintas tim kerja...';
            listEl.hidden = true;
            listEl.innerHTML = '';

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({}),
                });
                const data = await res.json();
                const recs = Array.isArray(data.recommendations) ? data.recommendations : [];
                const sampleSize = data.sample_size ?? 0;
                const sourceLabel = data.source === 'ai' ? 'Gemini AI' : 'Pola Historis (Fallback)';

                metaEl.textContent = `Acuan: ${sampleSize} pelatihan terakhir · Lintas tim · Sumber: ${sourceLabel}`;

                if (recs.length === 0) {
                    metaEl.textContent += ' · Tidak ada kandidat tambahan.';
                    return;
                }

                recs.forEach((rec) => {
                    const card = document.createElement('div');
                    card.className = 'ai-rec-card';

                    const info = document.createElement('div');
                    info.className = 'ai-rec-info';

                    const titleRow = document.createElement('div');
                    titleRow.className = 'row';
                    const nameEl = document.createElement('strong');
                    nameEl.textContent = rec.name || 'Pegawai';
                    titleRow.appendChild(nameEl);

                    const roleBadge = document.createElement('span');
                    roleBadge.className = 'badge blue';
                    roleBadge.textContent = rec.role_label || 'Panitia';
                    titleRow.appendChild(roleBadge);

                    const statusBadge = document.createElement('span');
                    statusBadge.className = rec.has_conflict ? 'badge warning' : 'badge success';
                    statusBadge.textContent = rec.has_conflict ? '⚠ Beririsan' : 'Bebas bentrok';
                    titleRow.appendChild(statusBadge);

                    const reasonEl = document.createElement('p');
                    reasonEl.className = 'muted mb-0';
                    reasonEl.textContent = `${rec.reason || ''} (${rec.history_count_last_10 || 0}x di ${sampleSize} pelatihan terakhir)`;

                    info.appendChild(titleRow);
                    info.appendChild(reasonEl);

                    const actions = document.createElement('div');
                    actions.className = 'ai-rec-actions';
                    const pickBtn = document.createElement('button');
                    pickBtn.type = 'button';
                    pickBtn.className = 'btn btn-outline';
                    pickBtn.textContent = 'Pilih';
                    pickBtn.addEventListener('click', () => {
                        const fieldName = rec.suggested_role === 'admin' ? 'admins[]' : 'panitia[]';
                        const checkbox = document.querySelector(`input[name="${fieldName}"][value="${rec.user_id}"]`);
                        if (checkbox) {
                            checkbox.checked = true;
                            pickBtn.textContent = 'Dipilih ✓';
                            pickBtn.disabled = true;
                        }
                    });
                    actions.appendChild(pickBtn);

                    card.appendChild(info);
                    card.appendChild(actions);
                    listEl.appendChild(card);
                });

                listEl.hidden = false;
            } catch (err) {
                metaEl.textContent = 'Gagal memuat rekomendasi AI.';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Rekomendasi AI';
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAssignmentAiRecommend);
    } else {
        initAssignmentAiRecommend();
    }
})();

(() => {
    const initWaGeminiPill = () => {
        const pillBtn = document.getElementById('wa-gemini-pill-btn');
        const handoff = document.getElementById('wa-gemini-handoff');
        const statusEl = document.getElementById('wa-gemini-status');
        const recopyBtn = document.getElementById('wa-gemini-recopy-btn');
        const togglePreviewBtn = document.getElementById('wa-gemini-toggle-preview');
        const previewEl = document.getElementById('wa-gemini-prompt-preview');
        const bodyEl = document.getElementById('body');

        if (!pillBtn || !handoff || !statusEl || !bodyEl) return;

        const copyText = async (text) => {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                try {
                    await navigator.clipboard.writeText(text);
                    return true;
                } catch (e) {
                    // fallback below
                }
            }
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.className = 'sr-only';
            document.body.appendChild(ta);
            ta.select();
            let ok = false;
            try {
                ok = document.execCommand('copy');
            } catch (e) {
                ok = false;
            }
            document.body.removeChild(ta);
            return ok;
        };

        const buildPrompt = () => {
            const trainingName = pillBtn.dataset.trainingName || 'Pelatihan SIMAPEL';
            const closingLines = pillBtn.dataset.closingLines || '5';
            const draft = bodyEl.value || '';

            const placeholderLines = [];
            document.querySelectorAll('.table-wrap table tbody tr').forEach((tr) => {
                const cells = tr.querySelectorAll('td');
                if (cells.length >= 2) {
                    const token = cells[0].textContent.trim();
                    const desc = cells[1].textContent.trim();
                    if (token) {
                        placeholderLines.push(`- ${token} : ${desc}`);
                    }
                }
            });

            return [
                `Bantu saya membuat atau memodifikasi draf template pesan WhatsApp pelatihan SIMAPEL BLSDM Komdigi Yogyakarta untuk pelatihan: "${trainingName}".`,
                '',
                'ATURAN WAJIB VALIDASI SIMAPEL (JANGAN DIUBAH):',
                '1. Wajib memuat 4 placeholder wajib: {{link_pendaftaran}}, {{tanggal_pendaftaran}}, {{tanggal_pelatihan}}, {{link_panduan_pelatihan}}.',
                `2. Kata "gratis" wajib muncul di ${closingLines} baris terakhir.`,
                '3. Hanya gunakan placeholder yang ada di daftar di bawah (jangan membuat placeholder baru), jangan mengubah ejaan/huruf kecil/{{...}}, dan jangan mengganti placeholder dengan link/tanggal karangan. Placeholder selain 4 wajib bersifat opsional—pakai seperlunya sesuai konteks (misalnya jangan paksa pakai {{learning_path}} jika tidak ada di draf awal).',
                '4. Keluarkan hasil akhir dalam 1 blok teks siap salin tanpa kalimat pengantar/penutup di dalam blok.',
                '',
                'DAFTAR PLACEHOLDER YANG TERSEDIA:',
                placeholderLines.join('\n'),
                '',
                'DRAF TEMPLATE SAAT INI:',
                draft,
                '',
                'Permintaan tambahan saya (ubah sesuai kebutuhan sebelum kirim): Buat versi yang [lebih ringkas / lebih formal seperti surat resmi / lebih ramah dan santai].',
            ].join('\n');
        };

        let lastPrompt = '';

        pillBtn.addEventListener('click', async () => {
            if (!handoff.hidden) {
                handoff.hidden = true;
                pillBtn.setAttribute('aria-expanded', 'false');
                return;
            }
            lastPrompt = buildPrompt();
            if (previewEl) {
                previewEl.value = lastPrompt;
            }
            const copied = await copyText(lastPrompt);
            handoff.hidden = false;
            pillBtn.setAttribute('aria-expanded', 'true');
            statusEl.textContent = copied
                ? 'Prompt & aturan placeholder SIMAPEL sudah disalin! Buka Gemini lalu tempel (Ctrl+V / Tempel), tambahkan gaya bahasa yang diinginkan, lalu tempel hasilnya ke kolom template di bawah.'
                : 'Salin manual dari kotak di bawah, lalu buka Gemini dan tempel (Ctrl+V / Tempel).';
            if (!copied && previewEl && togglePreviewBtn) {
                previewEl.hidden = false;
                togglePreviewBtn.setAttribute('aria-expanded', 'true');
            }
        });

        if (recopyBtn) {
            recopyBtn.addEventListener('click', async () => {
                const text = lastPrompt || buildPrompt();
                const copied = await copyText(text);
                recopyBtn.textContent = copied ? 'Tersalin ✓' : 'Gagal salin';
                setTimeout(() => {
                    recopyBtn.textContent = 'Salin ulang';
                }, 1800);
            });
        }

        if (togglePreviewBtn && previewEl) {
            togglePreviewBtn.addEventListener('click', () => {
                const willShow = previewEl.hidden;
                previewEl.hidden = !willShow;
                togglePreviewBtn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWaGeminiPill);
    } else {
        initWaGeminiPill();
    }
})();

(() => {
    const initFormAutoSave = () => {
        const path = window.location.pathname || '';
        if (!path.includes('/trainings') && !path.includes('/messages')) return;

        const widget = document.getElementById('ai-assistant-widget');
        const userId = widget?.dataset?.userId || 'guest';
        const storageKey = `simapel_draft:${userId}:${path}`;

        const form = Array.from(document.querySelectorAll('form[method="POST"], form[method="post"]')).find((f) => {
            const action = (f.getAttribute('action') || '').toLowerCase();
            if (action.includes('logout') || action.includes('login') || action.includes('delete')) return false;
            return Boolean(f.querySelector('textarea[name="body"], input[name="name"]'));
        });
        if (!form) return;

        const isExcluded = (el) => {
            const name = el.getAttribute('name') || '';
            const type = (el.getAttribute('type') || '').toLowerCase();
            return !name || name === '_token' || name === '_method' || type === 'hidden' || type === 'file' || type === 'password';
        };

        try {
            const raw = localStorage.getItem(storageKey);
            if (raw) {
                const saved = JSON.parse(raw);
                if (saved && typeof saved === 'object') {
                    Object.entries(saved).forEach(([name, val]) => {
                        const el = form.querySelector(`[name="${name}"]`);
                        if (el && !isExcluded(el) && typeof val === 'string') {
                            el.value = val;
                        }
                    });
                    const banner = document.createElement('div');
                    banner.className = 'draft-banner';
                    const msg = document.createElement('span');
                    msg.textContent = 'Draft belum tersimpan dipulihkan';
                    const clearBtn = document.createElement('button');
                    clearBtn.type = 'button';
                    clearBtn.className = 'btn btn-outline btn-sm';
                    clearBtn.textContent = 'Hapus Draft';
                    clearBtn.addEventListener('click', () => {
                        localStorage.removeItem(storageKey);
                        banner.remove();
                    });
                    banner.appendChild(msg);
                    banner.appendChild(clearBtn);
                    form.prepend(banner);
                }
            }
        } catch (e) {
            // ignore storage errors
        }

        let timer = null;
        const saveDraft = () => {
            const data = {};
            form.querySelectorAll('input, textarea, select').forEach((el) => {
                if (!isExcluded(el)) {
                    data[el.getAttribute('name')] = el.value;
                }
            });
            try {
                localStorage.setItem(storageKey, JSON.stringify(data));
            } catch (e) {
                // ignore quota errors
            }
        };

        const scheduleSave = () => {
            clearTimeout(timer);
            timer = setTimeout(saveDraft, 400);
        };

        form.addEventListener('input', scheduleSave);
        form.addEventListener('change', scheduleSave);
        form.addEventListener('submit', () => {
            try {
                localStorage.removeItem(storageKey);
            } catch (e) {
                // ignore
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFormAutoSave);
    } else {
        initFormAutoSave();
    }
})();
