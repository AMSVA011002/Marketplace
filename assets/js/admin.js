/* ==========================================================================
   AMSVA Marketplace — Admin panel behaviour
   Pure vanilla JavaScript (no dependencies beyond Bootstrap 5.3)
   Every variable follows the "amsva_" prefix convention.
   ========================================================================== */
(function () {
    'use strict';

    /* ------------------------------------------------------------ toasts */
    var amsva_toast_stack = document.querySelector('[data-amsva-toast-stack]');

    function amsva_toast(message, type) {
        var amsva_kind = type || 'info';
        var amsva_icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };

        if (!amsva_toast_stack) {
            amsva_toast_stack = document.createElement('div');
            amsva_toast_stack.className = 'amsva-toast-stack';
            document.body.appendChild(amsva_toast_stack);
        }

        var amsva_el = document.createElement('div');
        amsva_el.className = 'amsva-toast-item is-' + amsva_kind;
        amsva_el.innerHTML = '<i class="bi ' + (amsva_icons[amsva_kind] || amsva_icons.info) + '"></i><span></span>';
        amsva_el.querySelector('span').textContent = message;
        amsva_toast_stack.appendChild(amsva_el);

        setTimeout(function () {
            amsva_el.style.transition = 'opacity .28s ease, transform .28s ease';
            amsva_el.style.opacity = '0';
            amsva_el.style.transform = 'translateX(14px)';
            setTimeout(function () { if (amsva_el.parentNode) { amsva_el.parentNode.removeChild(amsva_el); } }, 300);
        }, 3600);
    }

    window.amsva_toast = amsva_toast;

    /* Flash messages rendered by PHP are re-shown as toasts. */
    document.querySelectorAll('[data-amsva-flash]').forEach(function (node) {
        amsva_toast(node.getAttribute('data-amsva-message') || '', node.getAttribute('data-amsva-flash') || 'info');
    });

    /* ---------------------------------------------------------- sidebar */
    var amsva_sidebar = document.querySelector('[data-amsva-sidebar]');
    var amsva_backdrop = document.querySelector('[data-amsva-backdrop]');

    document.querySelectorAll('[data-amsva-sidebar-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (amsva_sidebar) { amsva_sidebar.classList.toggle('is-open'); }
            if (amsva_backdrop) { amsva_backdrop.classList.toggle('is-open'); }
        });
    });

    if (amsva_backdrop) {
        amsva_backdrop.addEventListener('click', function () {
            if (amsva_sidebar) { amsva_sidebar.classList.remove('is-open'); }
            amsva_backdrop.classList.remove('is-open');
        });
    }

    /* Expand the sidebar group that contains the active link. */
    var amsva_active_link = document.querySelector('.amsva-sidebar .amsva-nav-link.is-active, .amsva-sidebar .amsva-nav-sub a.is-active');
    if (amsva_active_link) {
        var amsva_sub = amsva_active_link.closest('.amsva-nav-sub');
        if (amsva_sub) {
            var amsva_trigger = document.querySelector('[data-bs-target="#' + amsva_sub.id + '"]');
            if (amsva_trigger) { amsva_trigger.setAttribute('aria-expanded', 'true'); }
            if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) { new bootstrap.Collapse(amsva_sub, { toggle: false }).show(); }
            else { amsva_sub.classList.add('show'); }
        }
        amsva_active_link.scrollIntoView({ block: 'nearest' });
    }

    /* ---------------------------------------------------------- datagrid */
    document.addEventListener('change', function (event) {
        var checkbox = event.target.closest('[data-amsva-select-all]');
        if (!checkbox) { return; }
        var grid = checkbox.closest('[data-amsva-live-grid]') || document;
        grid.querySelectorAll('[data-amsva-row-check], [data-amsva-select-all]').forEach(function (item) { item.checked = checkbox.checked; });
    });

    /* Server-filtered grids, including records on pages other than the first. */
    var amsva_live_grid = document.querySelector('[data-amsva-live-grid]');
    var amsva_live_form = amsva_live_grid && amsva_live_grid.querySelector('[data-amsva-live-form]');
    var amsva_grid_input = amsva_live_form && amsva_live_form.querySelector('input[type="search"]');
    var amsva_top_form = document.querySelector('[data-amsva-top-search]');
    var amsva_top_input = amsva_top_form && amsva_top_form.querySelector('input[type="search"]');
    var amsva_product_grid = amsva_live_form && amsva_top_form && new URL(amsva_live_form.action).pathname === new URL(amsva_top_form.action).pathname;

    function amsva_searchLength(value) { return Array.from(value.trim()).length; }
    function amsva_gridUrl(form, value) {
        var url = new URL(form.action, window.location.href);
        url.search = '';
        new FormData(form).forEach(function (fieldValue, key) {
            if (key !== 'search' && key !== 'page' && typeof fieldValue === 'string' && fieldValue !== '') { url.searchParams.append(key, fieldValue); }
        });
        if (amsva_searchLength(value) >= 3) { url.searchParams.set('search', value.trim()); }
        return url;
    }
    function amsva_parseGrid(html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var grid = doc.querySelector('[data-amsva-live-grid]');
        if (!grid || !grid.querySelector('[data-amsva-live-results]')) { throw new Error('Grid unavailable'); }
        return { document: doc, grid: grid };
    }
    if (amsva_grid_input) {
        var amsva_grid_timer, amsva_grid_request, amsva_grid_version = 0;
        var amsva_grid_rendered = amsva_searchLength(amsva_grid_input.value) > 0 && amsva_searchLength(amsva_grid_input.value) < 3 ? '' : amsva_gridUrl(amsva_live_form, amsva_grid_input.value).href;
        var amsva_grid_status = amsva_live_grid.querySelector('[data-amsva-live-status]');
        var amsva_grid_results = amsva_live_grid.querySelector('[data-amsva-live-results]');
        function amsva_refreshGrid() {
            clearTimeout(amsva_grid_timer);
            var version = ++amsva_grid_version;
            if (amsva_grid_request) { amsva_grid_request.abort(); amsva_grid_request = null; }
            var url = amsva_gridUrl(amsva_live_form, amsva_grid_input.value);
            if (amsva_product_grid && amsva_top_input && document.activeElement !== amsva_top_input) { amsva_top_input.value = amsva_grid_input.value; }
            if (url.href === amsva_grid_rendered) { amsva_grid_results.removeAttribute('aria-busy'); amsva_grid_status.textContent = ''; return; }
            amsva_grid_timer = setTimeout(function () {
                amsva_grid_request = new AbortController();
                amsva_grid_results.setAttribute('aria-busy', 'true');
                amsva_grid_status.textContent = 'Updating results…';
                fetch(url.href, { credentials: 'same-origin', signal: amsva_grid_request.signal, headers: { 'Accept': 'text/html' } })
                    .then(function (response) { if (!response.ok || response.redirected) { throw new Error('Grid unavailable'); } return response.text(); })
                    .then(function (html) {
                        if (version !== amsva_grid_version) { return; }
                        var parsed = amsva_parseGrid(html);
                        var replacement = parsed.grid.querySelector('[data-amsva-live-results]');
                        amsva_grid_results.replaceChildren.apply(amsva_grid_results, Array.from(replacement.childNodes));
                        var oldClear = amsva_live_form.querySelector('[data-amsva-live-clear]');
                        var newClear = parsed.grid.querySelector('[data-amsva-live-clear]');
                        if (oldClear) { oldClear.remove(); }
                        if (newClear) { amsva_live_form.appendChild(newClear); }
                        amsva_live_grid.querySelectorAll('[data-amsva-select-all]').forEach(function (item) { item.checked = false; });
                        var newSub = parsed.document.querySelector('.amsva-page-head .amsva-page-sub');
                        var oldSub = document.querySelector('.amsva-page-head .amsva-page-sub');
                        if (oldSub && newSub) { oldSub.textContent = newSub.textContent; }
                        amsva_grid_rendered = url.href;
                        window.history.replaceState(window.history.state, '', url.href);
                        amsva_grid_results.removeAttribute('aria-busy');
                        amsva_grid_status.textContent = newSub ? newSub.textContent : 'Results updated.';
                    })
                    .catch(function (error) {
                        if (error.name !== 'AbortError' && version === amsva_grid_version) {
                            amsva_grid_results.removeAttribute('aria-busy');
                            amsva_grid_status.textContent = 'Could not update results. Use Filter to retry.';
                        }
                    });
            }, 300);
        }
        amsva_grid_input.addEventListener('input', amsva_refreshGrid);
        amsva_live_form.querySelectorAll('select').forEach(function (select) { select.addEventListener('change', amsva_refreshGrid); });
    }

    /* The global admin product search displays a table in the page, not a dropdown. */
    if (amsva_top_input) {
        var amsva_top_timer, amsva_top_request, amsva_top_version = 0, amsva_top_panel;
        amsva_top_input.addEventListener('input', function () {
            if (amsva_product_grid && amsva_grid_input) {
                amsva_grid_input.value = amsva_top_input.value;
                amsva_grid_input.dispatchEvent(new Event('input', { bubbles: true }));
                return;
            }
            clearTimeout(amsva_top_timer);
            var version = ++amsva_top_version;
            if (amsva_top_request) { amsva_top_request.abort(); amsva_top_request = null; }
            var value = amsva_top_input.value.trim();
            if (amsva_searchLength(value) < 3) { if (amsva_top_panel) { amsva_top_panel.remove(); amsva_top_panel = null; } return; }
            if (!amsva_top_panel) {
                amsva_top_panel = document.createElement('section');
                amsva_top_panel.className = 'amsva-card mb-4';
                amsva_top_panel.setAttribute('data-amsva-live-grid', '');
                amsva_top_panel.setAttribute('aria-label', 'Product search results');
                var heading = document.createElement('h2');
                heading.className = 'h5 px-3 pt-3';
                heading.textContent = 'Product search results';
                var status = document.createElement('div');
                status.className = 'px-3 pb-2';
                status.setAttribute('role', 'status');
                status.setAttribute('aria-live', 'polite');
                var results = document.createElement('div');
                results.setAttribute('data-amsva-top-results', '');
                amsva_top_panel.append(heading, status, results);
                document.querySelector('.amsva-content').prepend(amsva_top_panel);
            }
            var status = amsva_top_panel.querySelector('[role="status"]');
            var results = amsva_top_panel.querySelector('[data-amsva-top-results]');
            amsva_top_timer = setTimeout(function () {
                amsva_top_request = new AbortController();
                results.setAttribute('aria-busy', 'true');
                status.textContent = 'Searching products…';
                var url = new URL(amsva_top_form.action, window.location.href);
                url.searchParams.set('search', value);
                fetch(url.href, { credentials: 'same-origin', signal: amsva_top_request.signal, headers: { 'Accept': 'text/html' } })
                    .then(function (response) { if (!response.ok || response.redirected) { throw new Error('Grid unavailable'); } return response.text(); })
                    .then(function (html) {
                        if (version !== amsva_top_version || !amsva_top_panel) { return; }
                        var parsed = amsva_parseGrid(html);
                        var replacement = parsed.grid.querySelector('[data-amsva-live-results]');
                        results.replaceChildren.apply(results, Array.from(replacement.childNodes));
                        var sub = parsed.document.querySelector('.amsva-page-head .amsva-page-sub');
                        status.textContent = sub ? sub.textContent : 'Results updated.';
                        results.removeAttribute('aria-busy');
                    })
                    .catch(function (error) {
                        if (error.name !== 'AbortError' && version === amsva_top_version && amsva_top_panel) { results.removeAttribute('aria-busy'); status.textContent = 'Could not update results. Press Enter to search.'; }
                    });
            }, 300);
        });
    }

    /* Delete confirmations. */
    document.addEventListener('submit', function (event) {
        var amsva_form = event.target.closest('[data-amsva-confirm]');
        if (!amsva_form) { return; }

        var amsva_message = amsva_form.getAttribute('data-amsva-confirm');
        if (!window.confirm(amsva_message || 'Are you sure you want to delete this record?')) { event.preventDefault(); }
    });

    document.addEventListener('click', function (event) {
        var amsva_link = event.target.closest('a[data-amsva-confirm]');
        if (amsva_link) {
            if (!window.confirm(amsva_link.getAttribute('data-amsva-confirm') || 'Are you sure?')) { event.preventDefault(); }
        }

        /* Generic [data-amsva-submit] buttons submit the closest form. */
        var amsva_submitter = event.target.closest('[data-amsva-submit]');
        if (amsva_submitter) {
            var amsva_target_form = document.querySelector(amsva_submitter.getAttribute('data-amsva-submit'));
            if (amsva_target_form) { event.preventDefault(); amsva_target_form.submit(); }
        }

        /* Copy to clipboard. */
        var amsva_copy = event.target.closest('[data-amsva-copy]');
        if (amsva_copy) {
            var amsva_text = amsva_copy.getAttribute('data-amsva-copy');
            if (navigator.clipboard && amsva_text) {
                navigator.clipboard.writeText(amsva_text).then(function () { amsva_toast('Copied to clipboard.', 'success'); });
            }
        }
    });

    /* ---------------------------------------------------------- form tools */
    /* Auto-generate a slug from a title field. */
    document.querySelectorAll('[data-amsva-slug-from]').forEach(function (target) {
        var amsva_source = document.querySelector(target.getAttribute('data-amsva-slug-from'));
        if (!amsva_source) { return; }

        amsva_source.addEventListener('input', function () {
            if (target.dataset.userEdited === '1') { return; }
            target.value = amsva_source.value
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
        });

        target.addEventListener('input', function () { target.dataset.userEdited = '1'; });
    });

    /* Image dropzone: click opens the file input and lists chosen names. */
    document.querySelectorAll('[data-amsva-dropzone]').forEach(function (zone) {
        var amsva_input = zone.querySelector('input[type="file"]');
        var amsva_label = zone.querySelector('[data-amsva-dropzone-label]');

        zone.addEventListener('click', function (amsva_event) { if (amsva_input && amsva_event.target !== amsva_input && zone.tagName !== 'LABEL') { amsva_input.click(); } });

        if (amsva_input) {
            amsva_input.addEventListener('change', function () {
                var amsva_count = amsva_input.files.length;
                if (amsva_label) {
                    amsva_label.textContent = amsva_count === 0
                        ? amsva_label.getAttribute('data-amsva-default') || 'Drop images here or click to browse'
                        : amsva_count + ' file(s) selected';
                }
            });
        }
    });

    /* Advisory file checks; the server enforces the same limits. */
    document.querySelectorAll('input[type="file"][data-amsva-image-limit]').forEach(function (amsva_input) {
        amsva_input.addEventListener('change', function () {
            var amsva_limit = Number(amsva_input.getAttribute('data-amsva-image-limit'));
            var amsva_invalid = amsva_input.files.length > amsva_limit || Array.from(amsva_input.files).some(function (amsva_file) { return amsva_file.size >= 2097152; });
            if (amsva_invalid) {
                amsva_input.value = '';
                var amsva_zone = amsva_input.closest('[data-amsva-dropzone]');
                var amsva_label = amsva_zone && amsva_zone.querySelector('[data-amsva-dropzone-label]');
                if (amsva_label) { amsva_label.textContent = amsva_label.getAttribute('data-amsva-default') || 'Choose an image'; }
                amsva_toast('Too many images or an image is 2 MB or larger.', 'error');
            }
        });
    });

    /* ------------------------------------------------------- tabs (admin) */
    document.querySelectorAll('[data-amsva-tab]').forEach(function (button) {
        button.addEventListener('click', function () {
            var amsva_group = button.getAttribute('data-amsva-tab-group');
            var amsva_target_id = button.getAttribute('data-amsva-tab');

            document.querySelectorAll('[data-amsva-tab-group="' + amsva_group + '"]').forEach(function (node) { node.classList.remove('is-active'); });
            document.querySelectorAll('[data-amsva-tab-pane="' + amsva_group + '"]').forEach(function (pane) { pane.classList.remove('is-active'); });

            button.classList.add('is-active');
            var amsva_pane = document.querySelector('[data-amsva-tab-pane="' + amsva_group + '"][data-amsva-tab-id="' + amsva_target_id + '"]');
            if (amsva_pane) { amsva_pane.classList.add('is-active'); }

            if (history.replaceState) {
                var amsva_url = new URL(window.location.href);
                amsva_url.searchParams.set('tab', amsva_target_id);
                history.replaceState({}, '', amsva_url.toString());
            }
        });
    });

    var amsva_url_tab = new URLSearchParams(window.location.search).get('tab');
    if (amsva_url_tab) {
        var amsva_preset = document.querySelector('[data-amsva-tab="' + amsva_url_tab + '"]');
        if (amsva_preset) { amsva_preset.click(); }
    } else {
        var amsva_first_tab = document.querySelector('[data-amsva-tab]');
        if (amsva_first_tab) { amsva_first_tab.click(); }
    }

    /* --------------------------------------------------------- charts */
    function amsva_setupCanvas(canvas) {
        var amsva_ratio = window.devicePixelRatio || 1;
        var amsva_width = canvas.clientWidth || canvas.parentNode.clientWidth || 600;
        var amsva_height = canvas.clientHeight || 260;

        canvas.width = Math.max(1, Math.floor(amsva_width * amsva_ratio));
        canvas.height = Math.max(1, Math.floor(amsva_height * amsva_ratio));

        var amsva_ctx = canvas.getContext('2d');
        amsva_ctx.setTransform(amsva_ratio, 0, 0, amsva_ratio, 0, 0);

        return { context: amsva_ctx, width: amsva_width, height: amsva_height };
    }

    function amsva_niceMax(value) {
        if (value <= 0) { return 10; }
        var amsva_magnitude = Math.pow(10, Math.floor(Math.log(value) / Math.LN10));
        var amsva_normalized = value / amsva_magnitude;
        var amsva_step = amsva_normalized <= 1 ? 1 : amsva_normalized <= 2 ? 2 : amsva_normalized <= 5 ? 5 : 10;
        return amsva_step * amsva_magnitude;
    }

    function amsva_formatAxis(value) {
        if (Math.abs(value) >= 1000) { return (value / 1000).toFixed(value % 1000 === 0 ? 0 : 1) + 'k'; }
        return String(Math.round(value * 100) / 100);
    }

    /* Combined bar (revenue) + line (orders) chart. */
    function amsva_drawSalesChart(canvas, data) {
        var amsva_setup = amsva_setupCanvas(canvas);
        var amsva_ctx = amsva_setup.context;
        var amsva_width = amsva_setup.width;
        var amsva_height = amsva_setup.height;

        var amsva_padding = { top: 16, right: 16, bottom: 30, left: 52 };
        var amsva_plot_width = amsva_width - amsva_padding.left - amsva_padding.right;
        var amsva_plot_height = amsva_height - amsva_padding.top - amsva_padding.bottom;

        var amsva_max_total = 0;
        var amsva_max_orders = 0;
        data.forEach(function (point) {
            amsva_max_total = Math.max(amsva_max_total, Number(point.total) || 0);
            amsva_max_orders = Math.max(amsva_max_orders, Number(point.orders) || 0);
        });

        var amsva_scale_total = amsva_niceMax(amsva_max_total);
        var amsva_scale_orders = Math.max(4, Math.ceil(amsva_max_orders / 2) * 2);

        amsva_ctx.clearRect(0, 0, amsva_width, amsva_height);

        /* grid + y labels */
        var amsva_rows = 4;
        amsva_ctx.font = '11px Inter, sans-serif';
        amsva_ctx.textAlign = 'right';
        amsva_ctx.textBaseline = 'middle';

        for (var amsva_i = 0; amsva_i <= amsva_rows; amsva_i++) {
            var amsva_y = amsva_padding.top + (amsva_plot_height / amsva_rows) * amsva_i;
            amsva_ctx.strokeStyle = amsva_i === amsva_rows ? '#D8DCE4' : '#EEF0F4';
            amsva_ctx.lineWidth = 1;
            amsva_ctx.beginPath();
            amsva_ctx.moveTo(amsva_padding.left, Math.round(amsva_y) + 0.5);
            amsva_ctx.lineTo(amsva_width - amsva_padding.right, Math.round(amsva_y) + 0.5);
            amsva_ctx.stroke();

            amsva_ctx.fillStyle = '#8A93A6';
            amsva_ctx.fillText(amsva_formatAxis(amsva_scale_total - (amsva_scale_total / amsva_rows) * amsva_i), amsva_padding.left - 9, amsva_y);
        }

        if (data.length === 0) { return; }

        var amsva_slot = amsva_plot_width / data.length;
        var amsva_bar_width = Math.max(6, Math.min(34, amsva_slot * 0.52));

        /* bars */
        var amsva_gradient = amsva_ctx.createLinearGradient(0, amsva_padding.top, 0, amsva_height - amsva_padding.bottom);
        amsva_gradient.addColorStop(0, '#060C3B');
        amsva_gradient.addColorStop(1, '#3A4494');

        data.forEach(function (point, index) {
            var amsva_value = Number(point.total) || 0;
            var amsva_bar_height = amsva_scale_total > 0 ? (amsva_value / amsva_scale_total) * amsva_plot_height : 0;
            var amsva_x = amsva_padding.left + amsva_slot * index + (amsva_slot - amsva_bar_width) / 2;
            var amsva_y_base = amsva_height - amsva_padding.bottom;

            amsva_ctx.fillStyle = amsva_gradient;
            amsva_roundRect = amsva_ctx.roundRect || function (x, y, w, h, r) {
                this.beginPath();
                this.moveTo(x + r, y);
                this.lineTo(x + w - r, y);
                this.quadraticCurveTo(x + w, y, x + w, y + r);
                this.lineTo(x + w, y + h);
                this.lineTo(x, y + h);
                this.lineTo(x, y + r);
                this.quadraticCurveTo(x, y, x + r, y);
                this.closePath();
            };
            amsva_ctx.beginPath();
            amsva_ctx.roundRect(amsva_x, amsva_y_base - amsva_bar_height, amsva_bar_width, Math.max(1, amsva_bar_height), 4);
            amsva_ctx.fill();
        });

        /* orders line */
        amsva_ctx.strokeStyle = '#40994A';
        amsva_ctx.lineWidth = 2;
        amsva_ctx.beginPath();

        data.forEach(function (point, index) {
            var amsva_value = Number(point.orders) || 0;
            var amsva_y = amsva_padding.top + amsva_plot_height - (amsva_value / amsva_scale_orders) * amsva_plot_height;
            var amsva_x = amsva_padding.left + amsva_slot * index + amsva_slot / 2;

            if (index === 0) { amsva_ctx.moveTo(amsva_x, amsva_y); }
            else { amsva_ctx.lineTo(amsva_x, amsva_y); }
        });
        amsva_ctx.stroke();

        data.forEach(function (point, index) {
            var amsva_value = Number(point.orders) || 0;
            var amsva_y = amsva_padding.top + amsva_plot_height - (amsva_value / amsva_scale_orders) * amsva_plot_height;
            var amsva_x = amsva_padding.left + amsva_slot * index + amsva_slot / 2;

            amsva_ctx.beginPath();
            amsva_ctx.arc(amsva_x, amsva_y, 3.2, 0, Math.PI * 2);
            amsva_ctx.fillStyle = '#40994A';
            amsva_ctx.fill();
            amsva_ctx.strokeStyle = '#FFFFFF';
            amsva_ctx.lineWidth = 1.4;
            amsva_ctx.stroke();
        });

        /* x labels */
        amsva_ctx.fillStyle = '#8A93A6';
        amsva_ctx.textAlign = 'center';
        amsva_ctx.textBaseline = 'top';
        var amsva_label_step = Math.ceil(data.length / 8);
        data.forEach(function (point, index) {
            if (index % amsva_label_step !== 0 && index !== data.length - 1) { return; }
            var amsva_x = amsva_padding.left + amsva_slot * index + amsva_slot / 2;
            amsva_ctx.fillText(point.label, amsva_x, amsva_height - amsva_padding.bottom + 9);
        });
    }

    /* Horizontal bar chart for order status breakdown. */
    function amsva_drawStatusChart(canvas, data) {
        var amsva_setup = amsva_setupCanvas(canvas);
        var amsva_ctx = amsva_setup.context;
        var amsva_width = amsva_setup.width;
        var amsva_height = amsva_setup.height;

        amsva_ctx.clearRect(0, 0, amsva_width, amsva_height);

        if (data.length === 0) { return; }

        var amsva_max = 0;
        data.forEach(function (row) { amsva_max = Math.max(amsva_max, Number(row.count) || 0); });
        amsva_max = Math.max(1, amsva_max);

        var amsva_colors = ['#060C3B', '#0044F2', '#40994A', '#D97706', '#F85156', '#7E57C2', '#6B7280'];
        var amsva_row_height = Math.min(38, (amsva_height - 12) / data.length);
        var amsva_label_width = 108;
        var amsva_bar_space = amsva_width - amsva_label_width - 52;

        amsva_ctx.font = '12px Inter, sans-serif';
        amsva_ctx.textBaseline = 'middle';

        data.forEach(function (row, index) {
            var amsva_y = 8 + amsva_row_height * index + amsva_row_height / 2;
            var amsva_value = Number(row.count) || 0;
            var amsva_bar_length = Math.max(3, (amsva_value / amsva_max) * amsva_bar_space);

            amsva_ctx.textAlign = 'right';
            amsva_ctx.fillStyle = '#4B5563';
            amsva_ctx.fillText(String(row.label).charAt(0).toUpperCase() + String(row.label).slice(1), amsva_label_width - 12, amsva_y);

            amsva_ctx.fillStyle = '#EEF0F4';
            amsva_ctx.beginPath();
            if (amsva_ctx.roundRect) { amsva_ctx.roundRect(amsva_label_width, amsva_y - 7, amsva_bar_space, 14, 7); } else { amsva_ctx.rect(amsva_label_width, amsva_y - 7, amsva_bar_space, 14); }
            amsva_ctx.fill();

            amsva_ctx.fillStyle = amsva_colors[index % amsva_colors.length];
            amsva_ctx.beginPath();
            if (amsva_ctx.roundRect) { amsva_ctx.roundRect(amsva_label_width, amsva_y - 7, amsva_bar_length, 14, 7); } else { amsva_ctx.rect(amsva_label_width, amsva_y - 7, amsva_bar_length, 14); }
            amsva_ctx.fill();

            amsva_ctx.textAlign = 'left';
            amsva_ctx.fillStyle = '#060C3B';
            amsva_ctx.font = '600 12px Inter, sans-serif';
            amsva_ctx.fillText(String(amsva_value), amsva_label_width + amsva_bar_space + 10, amsva_y);
            amsva_ctx.font = '12px Inter, sans-serif';
        });
    }

    /* Doughnut chart for customer group share. */
    function amsva_drawDoughnut(canvas, data) {
        var amsva_setup = amsva_setupCanvas(canvas);
        var amsva_ctx = amsva_setup.context;
        var amsva_width = amsva_setup.width;
        var amsva_height = amsva_setup.height;

        amsva_ctx.clearRect(0, 0, amsva_width, amsva_height);

        var amsva_total = 0;
        data.forEach(function (slice) { amsva_total += Number(slice.value) || 0; });

        var amsva_center_x = amsva_width / 2;
        var amsva_center_y = amsva_height / 2;
        var amsva_radius = Math.min(amsva_width, amsva_height) / 2 - 8;
        var amsva_inner = amsva_radius * 0.62;
        var amsva_colors = ['#060C3B', '#0044F2', '#40994A', '#F85156', '#D97706', '#7E57C2'];
        var amsva_start = -Math.PI / 2;

        if (amsva_total <= 0) {
            amsva_ctx.strokeStyle = '#EEF0F4';
            amsva_ctx.lineWidth = amsva_radius - amsva_inner;
            amsva_ctx.beginPath();
            amsva_ctx.arc(amsva_center_x, amsva_center_y, (amsva_radius + amsva_inner) / 2, 0, Math.PI * 2);
            amsva_ctx.stroke();
            return;
        }

        data.forEach(function (slice, index) {
            var amsva_value = Number(slice.value) || 0;
            var amsva_angle = (amsva_value / amsva_total) * Math.PI * 2;
            var amsva_end = amsva_start + amsva_angle;

            amsva_ctx.strokeStyle = amsva_colors[index % amsva_colors.length];
            amsva_ctx.lineWidth = amsva_radius - amsva_inner;
            amsva_ctx.beginPath();
            amsva_ctx.arc(amsva_center_x, amsva_center_y, (amsva_radius + amsva_inner) / 2, amsva_start, amsva_end);
            amsva_ctx.stroke();

            amsva_start = amsva_end;
        });

        amsva_ctx.fillStyle = '#060C3B';
        amsva_ctx.font = '600 22px Inter, sans-serif';
        amsva_ctx.textAlign = 'center';
        amsva_ctx.textBaseline = 'middle';
        amsva_ctx.fillText(String(amsva_total), amsva_center_x, amsva_center_y - 6);
        amsva_ctx.fillStyle = '#8A93A6';
        amsva_ctx.font = '11px Inter, sans-serif';
        amsva_ctx.fillText('total', amsva_center_x, amsva_center_y + 14);
    }

    /* Boot every chart on the page. */
    function amsva_bootCharts() {
        document.querySelectorAll('canvas[data-amsva-chart="sales"]').forEach(function (canvas) {
            var amsva_data = [];
            try { amsva_data = JSON.parse(canvas.getAttribute('data-amsva-chart-data') || '[]'); } catch (error) { amsva_data = []; }
            amsva_drawSalesChart(canvas, amsva_data);
        });

        document.querySelectorAll('canvas[data-amsva-chart="status"]').forEach(function (canvas) {
            var amsva_data = [];
            try { amsva_data = JSON.parse(canvas.getAttribute('data-amsva-chart-data') || '[]'); } catch (error) { amsva_data = []; }
            amsva_drawStatusChart(canvas, amsva_data);
        });

        document.querySelectorAll('canvas[data-amsva-chart="doughnut"]').forEach(function (canvas) {
            var amsva_data = [];
            try { amsva_data = JSON.parse(canvas.getAttribute('data-amsva-chart-data') || '[]'); } catch (error) { amsva_data = []; }
            amsva_drawDoughnut(canvas, amsva_data);
        });
    }

    amsva_bootCharts();

    var amsva_resize_timer = null;
    window.addEventListener('resize', function () {
        clearTimeout(amsva_resize_timer);
        amsva_resize_timer = setTimeout(amsva_bootCharts, 180);
    });

    /* ------------------------------------------------------- bulk actions */
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-amsva-bulk]');
        if (!button) { return; }
        var grid = button.closest('[data-amsva-live-grid]') || document;
        var checked = grid.querySelectorAll('[data-amsva-row-check]:checked');
        if (checked.length === 0) { amsva_toast('Select at least one record first.', 'warning'); return; }
        amsva_toast(checked.length + ' record(s) selected. Bulk actions are available from the row menus.', 'info');
    });
})();
