/* ==========================================================================
   AMSVA Marketplace — Storefront behaviour
   Pure vanilla JavaScript (no dependencies beyond Bootstrap 5.3)
   Every variable follows the "amsva_" prefix convention.
   ========================================================================== */
(function () {
    'use strict';

    /* ------------------------------------------------------------ helpers */
    var amsva_meta = document.querySelector('meta[name="amsva-csrf-token"]');
    var amsva_csrf = amsva_meta ? amsva_meta.getAttribute('content') : '';
    var amsva_base = (document.querySelector('meta[name="amsva-base-url"]') || {}).content || '';

    function amsva_url(path) {
        if (/^https?:\/\//i.test(path)) { return path; }
        return amsva_base.replace(/\/$/, '') + '/' + String(path).replace(/^\//, '');
    }

    function amsva_post(path, data) {
        var amsva_body = new URLSearchParams();
        Object.keys(data || {}).forEach(function (key) {
            var value = data[key];
            if (value === undefined || value === null) { return; }
            if (Array.isArray(value)) { value.forEach(function (item) { amsva_body.append(key + '[]', item); }); }
            else { amsva_body.append(key, value); }
        });
        amsva_body.append('_token', amsva_csrf);

        return fetch(amsva_url(path), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': amsva_csrf,
                'Accept': 'application/json'
            },
            body: amsva_body.toString(),
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () { return { ok: false, message: 'Unexpected server response.' }; });
        });
    }

    /* Keep the category bar within its allocated width without hiding categories. */
    var amsva_priority_nav = document.querySelector('[data-amsva-priority-nav]');
    if (amsva_priority_nav) {
        var amsva_nav_items = Array.from(amsva_priority_nav.querySelectorAll('[data-amsva-nav-item]'));
        var amsva_nav_groups = Array.from(amsva_priority_nav.querySelectorAll('[data-amsva-nav-overflow]'));
        var amsva_nav_more = amsva_priority_nav.querySelector('[data-amsva-nav-more]');
        var amsva_more_button = amsva_nav_more && amsva_nav_more.querySelector('button');
        var amsva_nav_frame = null;

        function amsva_closeNavDropdown(toggle) {
            if (!toggle) { return; }
            if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                var instance = bootstrap.Dropdown.getInstance(toggle);
                if (instance) { instance.hide(); return; }
            }
            toggle.setAttribute('aria-expanded', 'false');
            var menu = toggle.parentElement.querySelector('.dropdown-menu');
            if (menu) { menu.classList.remove('show'); }
        }
        function amsva_fitNav() {
            amsva_nav_frame = null;
            if (!amsva_nav_more || !amsva_more_button) { return; }
            var available = amsva_priority_nav.getBoundingClientRect().width;
            // The existing mobile drawer takes over below the desktop breakpoint.
            if (available <= 0) { return; }
            var previous = amsva_nav_items.map(function (item) { return item.hidden; });
            var wasMoreHidden = amsva_nav_more.hidden;
            // Temporarily expose all items to measure their natural, non-wrapping widths.
            amsva_nav_items.forEach(function (item) { item.hidden = false; });
            amsva_nav_more.hidden = false;
            var widths = amsva_nav_items.map(function (item) { return item.getBoundingClientRect().width; });
            var moreWidth = amsva_nav_more.getBoundingClientRect().width;
            var style = window.getComputedStyle(amsva_priority_nav);
            var gap = parseFloat(style.columnGap || style.gap) || 0;
            var allWidth = widths.reduce(function (sum, width) { return sum + width; }, 0) + Math.max(0, widths.length - 1) * gap;
            var count = widths.length;
            if (allWidth > available - 1) {
                count = 0;
                var used = moreWidth;
                while (count < widths.length && used + gap + widths[count] <= available - 1) {
                    used += gap + widths[count];
                    count++;
                }
            }
            var hasMore = count < widths.length;
            var movedFocus = false;
            var changed = wasMoreHidden === hasMore;
            amsva_nav_items.forEach(function (item, index) {
                var hide = index >= count;
                if (previous[index] !== hide) { changed = true; }
                if (hide && item.contains(document.activeElement)) { movedFocus = true; }
                if (hide && !previous[index]) { amsva_closeNavDropdown(item.querySelector('[data-bs-toggle="dropdown"]')); }
                item.hidden = hide;
                if (amsva_nav_groups[index]) {
                    if (!hide && amsva_nav_groups[index].contains(document.activeElement)) { movedFocus = true; }
                    amsva_nav_groups[index].hidden = !hide;
                }
            });
            if (changed) { amsva_closeNavDropdown(amsva_more_button); }
            if (!hasMore && amsva_nav_more.contains(document.activeElement)) { movedFocus = true; }
            amsva_nav_more.hidden = !hasMore;
            amsva_more_button.classList.toggle('is-active', amsva_nav_items.some(function (item, index) { return index >= count && !!item.querySelector('.is-active'); }));
            if (movedFocus) {
                var focusTarget = hasMore ? amsva_more_button : (amsva_nav_items[0] && amsva_nav_items[0].querySelector('a'));
                if (focusTarget) { focusTarget.focus(); }
            }
        }
        function amsva_scheduleNavFit() {
            if (amsva_nav_frame !== null) { return; }
            amsva_nav_frame = window.requestAnimationFrame(amsva_fitNav);
        }
        window.addEventListener('resize', amsva_scheduleNavFit);
        if (typeof ResizeObserver !== 'undefined') {
            var amsva_nav_observer = new ResizeObserver(amsva_scheduleNavFit);
            amsva_nav_observer.observe(amsva_priority_nav);
            amsva_nav_observer.observe(amsva_priority_nav.parentElement);
        }
        if (document.fonts) {
            document.fonts.ready.then(amsva_scheduleNavFit);
            if (document.fonts.addEventListener) { document.fonts.addEventListener('loadingdone', amsva_scheduleNavFit); }
        }
        amsva_scheduleNavFit();
    }

    /* Search suggestions: one independent combobox per desktop/mobile form. */
    document.querySelectorAll('[data-amsva-search-suggest]').forEach(function (form) {
        var input = form.querySelector('input[type="search"]');
        var list = form.querySelector('[role="listbox"]');
        var status = form.querySelector('[data-amsva-search-status]');
        if (!input || !list || !status) { return; }
        var timer, controller, sequence = 0, active = -1;

        function close() {
            clearTimeout(timer);
            sequence++;
            if (controller) { controller.abort(); controller = null; }
            list.hidden = true;
            list.replaceChildren();
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            status.textContent = '';
            active = -1;
        }
        function setActive(index) {
            var options = list.querySelectorAll('[role="option"]');
            if (!options.length) { return; }
            active = (index + options.length) % options.length;
            options.forEach(function (option, i) { option.setAttribute('aria-selected', i === active ? 'true' : 'false'); });
            input.setAttribute('aria-activedescendant', options[active].id);
            options[active].scrollIntoView({ block: 'nearest' });
        }
        function show(items) {
            list.replaceChildren();
            active = -1;
            input.removeAttribute('aria-activedescendant');
            items.forEach(function (item, index) {
                if (!item || typeof item.name !== 'string' || typeof item.url !== 'string') { return; }
                var target;
                try { target = new URL(item.url, window.location.href); } catch (error) { return; }
                if (target.origin !== window.location.origin) { return; }
                var option = document.createElement('li');
                option.id = list.id + '-option-' + index;
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                var link = document.createElement('a');
                link.href = target.href;
                link.tabIndex = -1;
                var details = document.createElement('span');
                var name = document.createElement('strong');
                name.textContent = item.name;
                var sku = document.createElement('small');
                sku.textContent = item.sku ? 'SKU: ' + item.sku : '';
                details.append(name, sku);
                var price = document.createElement('span');
                price.className = 'amsva-suggestion-price';
                price.textContent = item.price || '';
                link.append(details, price);
                option.appendChild(link);
                list.appendChild(option);
            });
            var count = list.querySelectorAll('[role="option"]').length;
            if (!count) {
                var message = document.createElement('li');
                message.className = 'amsva-search-message';
                message.setAttribute('role', 'presentation');
                message.textContent = 'No products found. Try a different search.';
                list.appendChild(message);
            }
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            status.textContent = count ? count + ' product suggestions available. Use arrow keys to navigate.' : 'No products found.';
        }
        function search() {
            close();
            var query = input.value.trim();
            if (Array.from(query).length < 3 || Array.from(query).length > 100) { return; }
            var current = sequence;
            timer = setTimeout(function () {
                controller = new AbortController();
                fetch(amsva_url('/search/suggestions') + '?query=' + encodeURIComponent(query), { credentials: 'same-origin', signal: controller.signal, headers: { 'Accept': 'application/json' } })
                    .then(function (response) { if (!response.ok) { throw new Error('Search failed'); } return response.json(); })
                    .then(function (data) { if (current === sequence && document.activeElement === input) { show(Array.isArray(data.results) ? data.results : []); } })
                    .catch(function (error) { if (error.name !== 'AbortError' && current === sequence) { status.textContent = 'Suggestions unavailable. Press Enter to search.'; } });
            }, 250);
        }
        input.addEventListener('input', search);
        input.addEventListener('focus', function () { if (Array.from(input.value.trim()).length >= 3) { search(); } });
        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { close(); return; }
            if (list.hidden) { return; }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(event.key === 'ArrowDown' ? active + 1 : (active < 0 ? -1 : active - 1));
            } else if (event.key === 'Enter' && active >= 0) {
                var option = list.querySelectorAll('[role="option"]')[active];
                var link = option && option.querySelector('a');
                if (link) { event.preventDefault(); window.location.assign(link.href); }
            }
        });
        form.addEventListener('focusout', function () { setTimeout(function () { if (!form.contains(document.activeElement)) { close(); } }, 0); });
        document.addEventListener('pointerdown', function (event) { if (!form.contains(event.target)) { close(); } });
    });

    /* -------------------------------------------------------------- toasts */
    function amsva_toast(message, type) {
        var amsva_kind = type || 'success';
        var amsva_icons = { success: 'bi-check-circle', error: 'bi-x-circle', warning: 'bi-exclamation-triangle', info: 'bi-info-circle' };
        var amsva_el = document.createElement('div');
        amsva_el.className = 'amsva-toast is-' + amsva_kind;
        amsva_el.innerHTML = '<i class="bi ' + (amsva_icons[amsva_kind] || amsva_icons.info) + '"></i><span></span>';
        amsva_el.querySelector('span').textContent = message;
        document.body.appendChild(amsva_el);

        setTimeout(function () {
            amsva_el.style.transition = 'opacity .3s ease, transform .3s ease';
            amsva_el.style.opacity = '0';
            amsva_el.style.transform = 'translateY(10px)';
            setTimeout(function () { if (amsva_el.parentNode) { amsva_el.parentNode.removeChild(amsva_el); } }, 320);
        }, 3200);
    }

    function amsva_refreshCartBadge(count, total) {
        document.querySelectorAll('[data-amsva-cart-count]').forEach(function (node) {
            node.textContent = count;
            node.hidden = Number(count) <= 0;
        });
        document.querySelectorAll('[data-amsva-cart-total]').forEach(function (node) { node.textContent = total; });
        document.querySelectorAll('[data-amsva-cart-hide-empty]').forEach(function (node) {
            node.style.display = count > 0 ? '' : 'none';
        });
    }

    /* ------------------------------------------------------- add to cart */
    document.addEventListener('submit', function (event) {
        var amsva_form = event.target.closest('[data-amsva-add-to-cart]');
        if (!amsva_form) { return; }
        event.preventDefault();

        var amsva_data = { product_id: amsva_form.getAttribute('data-amsva-product-id'), qty: 1 };
        var amsva_qty_input = amsva_form.querySelector('[data-amsva-qty]');
        if (amsva_qty_input) { amsva_data.qty = amsva_qty_input.value; }

        amsva_form.querySelectorAll('[data-amsva-option]').forEach(function (select) {
            if (select.value) { amsva_data['amsva_option_' + select.getAttribute('data-amsva-option')] = select.value; }
        });

        var amsva_button = amsva_form.querySelector('[type="submit"]');
        if (amsva_button) { amsva_button.disabled = true; amsva_button.dataset.original = amsva_button.innerHTML; amsva_button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding…'; }

        amsva_post('/cart/add', amsva_data).then(function (result) {
            if (amsva_button) { amsva_button.disabled = false; amsva_button.innerHTML = amsva_button.dataset.original; }
            amsva_toast(result.message, result.ok ? 'success' : 'error');
            if (result.ok) {
                amsva_refreshCartBadge(result.cart_count, result.cart_total);
                var amsva_redirect = amsva_form.getAttribute('data-amsva-redirect');
                if (amsva_redirect) { setTimeout(function () { window.location.href = amsva_url(amsva_redirect); }, 500); }
            }
        }).catch(function () {
            if (amsva_button) { amsva_button.disabled = false; amsva_button.innerHTML = amsva_button.dataset.original; }
            amsva_toast('Something went wrong. Please try again.', 'error');
        });
    });

    /* ------------------------------------------------------ quantity steps */
    document.addEventListener('click', function (event) {
        var amsva_button = event.target.closest('[data-amsva-step]');
        if (!amsva_button) { return; }

        var amsva_input = amsva_button.parentNode.querySelector('[data-amsva-qty]');
        if (!amsva_input) { return; }

        var amsva_max = parseInt(amsva_input.getAttribute('max') || '9999', 10);
        var amsva_value = parseInt(amsva_input.value || '1', 10);
        amsva_value += amsva_button.getAttribute('data-amsva-step') === 'up' ? 1 : -1;
        amsva_value = Math.max(parseInt(amsva_input.getAttribute('min') || '1', 10), Math.min(amsva_max, amsva_value));
        amsva_input.value = amsva_value;
        amsva_input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    /* --------------------------------------------- cart row update / remove */
    document.addEventListener('click', function (event) {
        var amsva_remove = event.target.closest('[data-amsva-remove-item]');
        if (amsva_remove) {
            event.preventDefault();
            if (!window.confirm('Remove this item from your cart?')) { return; }
            var amsva_row = amsva_remove.closest('tr');
            amsva_post('/cart/remove', { item_id: amsva_remove.getAttribute('data-amsva-remove-item') }).then(function (result) {
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                if (result.ok) {
                    amsva_refreshCartBadge(result.cart_count, result.cart_total);
                    if (amsva_row) { amsva_row.style.transition = 'opacity .25s ease'; amsva_row.style.opacity = '0'; }
                }
                setTimeout(function () { window.location.reload(); }, 520);
            });
            return;
        }

        var amsva_update = event.target.closest('[data-amsva-update-item]');
        if (amsva_update) {
            event.preventDefault();
            var amsva_input = amsva_update.closest('td').querySelector('[data-amsva-qty]');
            amsva_post('/cart/update', { item_id: amsva_update.getAttribute('data-amsva-update-item'), qty: amsva_input.value }).then(function (result) {
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                if (result.ok) {
                    amsva_refreshCartBadge(result.cart_count, result.cart_total);
                    setTimeout(function () { window.location.reload(); }, 420);
                }
            });
            return;
        }

        var amsva_coupon_remove = event.target.closest('[data-amsva-remove-coupon]');
        if (amsva_coupon_remove) {
            event.preventDefault();
            amsva_post('/cart/coupon/remove', {}).then(function (result) {
                amsva_toast(result.message, 'success');
                setTimeout(function () { window.location.reload(); }, 380);
            });
            return;
        }

        /* wishlist + compare */
        var amsva_wish = event.target.closest('[data-amsva-wishlist]');
        if (amsva_wish) {
            event.preventDefault();
            amsva_post('/wishlist/add', { product_id: amsva_wish.getAttribute('data-amsva-wishlist') }).then(function (result) {
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                if (result.ok) {
                    amsva_wish.classList.toggle('is-active');
                    var amsva_icon = amsva_wish.querySelector('i');
                    if (amsva_icon) { amsva_icon.className = amsva_wish.classList.contains('is-active') ? 'bi bi-heart-fill' : 'bi bi-heart'; }
                    amsva_wish.classList.toggle('text-danger', amsva_wish.classList.contains('is-active'));
                }
            });
            return;
        }

        var amsva_compare = event.target.closest('[data-amsva-compare]');
        if (amsva_compare) {
            event.preventDefault();
            amsva_post('/compare/add', { product_id: amsva_compare.getAttribute('data-amsva-compare') }).then(function (result) {
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                amsva_compare.classList.toggle('is-active', result.ok);
            });
        }
    });

    /* ------------------------------------------------------- coupon + forms */
    document.addEventListener('submit', function (event) {
        var amsva_coupon_form = event.target.closest('[data-amsva-coupon-form]');
        if (amsva_coupon_form) {
            event.preventDefault();
            var amsva_code_input = amsva_coupon_form.querySelector('[name="coupon_code"]');
            amsva_post('/cart/coupon', { coupon_code: amsva_code_input.value }).then(function (result) {
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                if (result.ok) { setTimeout(function () { window.location.reload(); }, 500); }
            });
            return;
        }

        var amsva_newsletter = event.target.closest('[data-amsva-newsletter]');
        if (amsva_newsletter) {
            event.preventDefault();
            var amsva_email = amsva_newsletter.querySelector('[name="email"]');
            amsva_post('/newsletter/subscribe', { email: amsva_email.value }).then(function (result) {
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                if (result.ok) { amsva_email.value = ''; }
            });
            return;
        }

        var amsva_confirm = event.target.closest('[data-amsva-confirm]');
        if (amsva_confirm) {
            if (!window.confirm(amsva_confirm.getAttribute('data-amsva-confirm') || 'Are you sure?')) {
                event.preventDefault();
            }
        }
    });

    /* ------------------------------------------------- product option logic */
    var amsva_option_selects = Array.prototype.slice.call(document.querySelectorAll('[data-amsva-option]'));

    if (amsva_option_selects.length > 0) {
        var amsva_variants = [];
        var amsva_variants_node = document.getElementById('amsva-variants');

        if (amsva_variants_node) {
            try { amsva_variants = JSON.parse(amsva_variants_node.textContent || '[]'); } catch (error) { amsva_variants = []; }
        }

        var amsva_price_node = document.querySelector('[data-amsva-price]');
        var amsva_regular_node = document.querySelector('[data-amsva-regular-price]');
        var amsva_badge_node = document.querySelector('[data-amsva-discount-badge]');
        var amsva_stock_node = document.querySelector('[data-amsva-stock]');
        var amsva_submit = document.querySelector('[data-amsva-add-to-cart] button[type="submit"]');
        var amsva_missing_node = document.querySelector('[data-amsva-missing-options]');

        function amsva_currentSelection() {
            var amsva_selection = {};
            amsva_option_selects.forEach(function (select) {
                if (select.value) { amsva_selection[select.getAttribute('data-amsva-option')] = select.value; }
            });
            return amsva_selection;
        }

        function amsva_findVariant(selection) {
            var amsva_keys = Object.keys(selection);
            for (var amsva_i = 0; amsva_i < amsva_variants.length; amsva_i++) {
                var amsva_variant = amsva_variants[amsva_i];
                var amsva_match = true;
                for (var amsva_j = 0; amsva_j < amsva_keys.length; amsva_j++) {
                    if (String(amsva_variant.values[amsva_keys[amsva_j]]) !== String(selection[amsva_keys[amsva_j]])) { amsva_match = false; break; }
                }
                if (amsva_match && amsva_keys.length === Object.keys(amsva_variant.values || {}).length) { return amsva_variant; }
            }
            return null;
        }

        function amsva_refresh() {
            var amsva_selection = amsva_currentSelection();
            var amsva_selected_count = Object.keys(amsva_selection).length;
            var amsva_total = amsva_option_selects.length;

            if (amsva_missing_node) { amsva_missing_node.textContent = Math.max(0, amsva_total - amsva_selected_count); }

            var amsva_variant = amsva_selected_count === amsva_total ? amsva_findVariant(amsva_selection) : null;

            if (amsva_variant) {
                if (amsva_price_node) { amsva_price_node.textContent = amsva_variant.formatted_price; }
                if (amsva_regular_node && amsva_variant.formatted_regular) { amsva_regular_node.textContent = amsva_variant.formatted_regular; amsva_regular_node.style.display = ''; }
                if (amsva_badge_node && amsva_variant.discount_percent) { amsva_badge_node.textContent = '-' + amsva_variant.discount_percent + '%'; amsva_badge_node.style.display = ''; }
                if (amsva_stock_node) {
                    amsva_stock_node.innerHTML = amsva_variant.in_stock
                        ? '<i class="bi bi-check-circle-fill"></i> In stock — ' + amsva_variant.qty + ' available'
                        : '<i class="bi bi-x-circle-fill"></i> Out of stock';
                    amsva_stock_node.classList.toggle('is-out', !amsva_variant.in_stock);
                }
                if (amsva_submit) { amsva_submit.disabled = !amsva_variant.in_stock; }
                var amsva_qty = document.querySelector('[data-amsva-qty]');
                if (amsva_qty) { amsva_qty.setAttribute('max', String(Math.max(1, amsva_variant.qty))); }

                /* Swap the gallery to the variant artwork when it differs. */
                if (amsva_variant.image) {
                    var amsva_main = document.querySelector('[data-amsva-gallery-main]');
                    if (amsva_main) { amsva_main.src = amsva_url('/storage/uploads/' + amsva_variant.image); }
                }
            } else if (amsva_total > 0) {
                if (amsva_stock_node) { amsva_stock_node.innerHTML = '<i class="bi bi-info-circle"></i> Select all options to see availability'; amsva_stock_node.classList.remove('is-out'); }
                if (amsva_submit) { amsva_submit.disabled = true; }
            }
        }

        amsva_option_selects.forEach(function (select) {
            select.addEventListener('change', function () {
                document.querySelectorAll('[data-amsva-swatch="' + select.getAttribute('data-amsva-option') + '"]').forEach(function (button) {
                    button.classList.toggle('is-active', button.getAttribute('data-amsva-value') === select.value);
                });
                amsva_refresh();
            });
        });

        document.querySelectorAll('[data-amsva-swatch]').forEach(function (button) {
            button.addEventListener('click', function () {
                var amsva_code = button.getAttribute('data-amsva-swatch');
                var amsva_select = document.querySelector('[data-amsva-option="' + amsva_code + '"]');
                if (amsva_select) { amsva_select.value = button.getAttribute('data-amsva-value'); amsva_select.dispatchEvent(new Event('change', { bubbles: true })); }
            });
        });

        amsva_refresh();
    }

    /* --------------------------------------------------------- gallery swap */
    document.querySelectorAll('[data-amsva-gallery-thumb]').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            var amsva_main = document.querySelector('[data-amsva-gallery-main]');
            if (!amsva_main) { return; }
            amsva_main.src = thumb.getAttribute('data-amsva-gallery-thumb');
            document.querySelectorAll('[data-amsva-gallery-thumb]').forEach(function (node) { node.classList.remove('is-active'); });
            thumb.classList.add('is-active');
        });
    });

    /* -------------------------------------------------------- shipping quote */
    document.addEventListener('submit', function (event) {
        var amsva_estimate = event.target.closest('[data-amsva-shipping-estimate]');
        if (!amsva_estimate) { return; }
        event.preventDefault();

        var amsva_country = amsva_estimate.querySelector('[name="country"]');
        var amsva_target = document.querySelector('[data-amsva-shipping-estimate-target]');

        amsva_post('/cart/estimate-shipping', { country: amsva_country ? amsva_country.value : '' }).then(function (result) {
            if (result.ok && amsva_target) { amsva_target.innerHTML = result.html; amsva_toast('Shipping rates updated.', 'success'); }
            else { amsva_toast(result.message || 'Could not load shipping rates.', 'error'); }
        });
    });

    /* ------------------------------------------------------ checkout helpers */
    var amsva_same_billing = document.querySelector('[data-amsva-same-as-billing]');
    var amsva_shipping_block = document.querySelector('[data-amsva-shipping-address]');

    function amsva_toggleShippingBlock() {
        if (!amsva_shipping_block) { return; }
        amsva_shipping_block.style.display = amsva_same_billing && amsva_same_billing.checked ? 'none' : '';
    }
    if (amsva_same_billing) { amsva_same_billing.addEventListener('change', amsva_toggleShippingBlock); amsva_toggleShippingBlock(); }

    /* Pick a saved address: copy it into the form fields. */
    document.querySelectorAll('[data-amsva-pick-address]').forEach(function (card) {
        card.addEventListener('click', function () {
            var amsva_payload = {};
            try { amsva_payload = JSON.parse(card.getAttribute('data-amsva-pick-address') || '{}'); } catch (error) { amsva_payload = {}; }

            Object.keys(amsva_payload).forEach(function (key) {
                var amsva_field = document.querySelector('[name="' + key + '"]');
                if (amsva_field && amsva_payload[key] !== null && amsva_payload[key] !== undefined) { amsva_field.value = amsva_payload[key]; }
            });

            document.querySelectorAll('[data-amsva-pick-address]').forEach(function (node) { node.classList.remove('is-active'); });
            card.classList.add('is-active');
        });
    });

    /* Highlight the selected radio card in shipping / payment lists. */
    document.querySelectorAll('[data-amsva-radio-card] input[type="radio"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var amsva_group_name = radio.getAttribute('name');
            document.querySelectorAll('[data-amsva-radio-card]').forEach(function (card) {
                var amsva_card_radio = card.querySelector('input[name="' + amsva_group_name + '"]');
                card.classList.toggle('is-active', amsva_card_radio && amsva_card_radio.checked);
            });
        });
        if (radio.checked) { radio.dispatchEvent(new Event('change', { bubbles: true })); }
    });

    /* Submit the checkout step forms via AJAX so the page never reloads. */
    document.querySelectorAll('[data-amsva-checkout-step]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var amsva_data = {};
            new FormData(form).forEach(function (value, key) {
                if (key === '_token') { return; }
                if (amsva_data[key] === undefined) { amsva_data[key] = value; }
                else if (Array.isArray(amsva_data[key])) { amsva_data[key].push(value); }
                else { amsva_data[key] = [amsva_data[key], value]; }
            });

            var amsva_button = form.querySelector('[type="submit"]');
            if (amsva_button) { amsva_button.disabled = true; }

            amsva_post(form.getAttribute('action'), amsva_data).then(function (result) {
                if (amsva_button) { amsva_button.disabled = false; }
                amsva_toast(result.message, result.ok ? 'success' : 'error');
                if (result.ok && result.redirect) { setTimeout(function () { window.location.href = result.redirect; }, 420); }
                else if (result.ok) { setTimeout(function () { window.location.reload(); }, 520); }
            }).catch(function () {
                if (amsva_button) { amsva_button.disabled = false; }
                amsva_toast('Something went wrong. Please try again.', 'error');
            });
        });
    });

    /* Live validation highlight for required fields. */
    document.querySelectorAll('form[data-amsva-validate]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var amsva_first_invalid = null;

            form.querySelectorAll('[required]').forEach(function (field) {
                var amsva_is_empty = !String(field.value || '').trim();
                var amsva_is_email = field.getAttribute('type') === 'email' && field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value);

                field.classList.toggle('is-invalid', amsva_is_empty || amsva_is_email);

                if ((amsva_is_empty || amsva_is_email) && !amsva_first_invalid) { amsva_first_invalid = field; }
            });

            if (amsva_first_invalid) {
                event.preventDefault();
                amsva_first_invalid.focus();
                amsva_toast('Please complete the highlighted fields.', 'error');
            }
        });
    });

    /* Auto-format the price inputs on the product page. */
    window.amsva_formatMoney = function (amount) {
        var amsva_symbol = (document.querySelector('meta[name="amsva-currency-symbol"]') || {}).content || '$';
        return amsva_symbol + Number(amount || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    };

    /* Review star picker. */
    document.querySelectorAll('[data-amsva-star-picker]').forEach(function (picker) {
        var amsva_input = picker.querySelector('input[name="rating"]');
        var amsva_stars = picker.querySelectorAll('[data-amsva-star]');

        amsva_stars.forEach(function (star) {
            star.addEventListener('click', function () {
                var amsva_value = parseInt(star.getAttribute('data-amsva-star'), 10);
                if (amsva_input) { amsva_input.value = amsva_value; }
                amsva_stars.forEach(function (node) {
                    node.className = parseInt(node.getAttribute('data-amsva-star'), 10) <= amsva_value ? 'bi bi-star-fill text-warning' : 'bi bi-star text-secondary';
                });
            });
        });
    });
})();

/* ------------------------------------------------- horizontal carousels */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var amsva_button = event.target.closest('[data-amsva-scroll]');
        if (!amsva_button) { return; }

        var amsva_wrapper = document.getElementById(amsva_button.getAttribute('data-amsva-target'));
        var amsva_track = amsva_wrapper ? amsva_wrapper.querySelector('.amsva-carousel-track') : null;
        if (!amsva_track) { return; }

        var amsva_card = amsva_track.firstElementChild;
        var amsva_gap = parseFloat(window.getComputedStyle(amsva_track).columnGap) || 0;
        var amsva_step = amsva_card ? amsva_card.getBoundingClientRect().width + amsva_gap : amsva_track.clientWidth * 0.8;
        var amsva_direction = amsva_button.getAttribute('data-amsva-scroll') === 'next' ? 1 : -1;

        amsva_track.scrollBy({ left: amsva_step * amsva_direction, behavior: 'smooth' });
    });
})();

/* --------------------------------------------------- product detail tabs */
(function () {
    'use strict';

    var amsva_tabs = document.querySelectorAll('[data-amsva-shop-tab]');
    if (amsva_tabs.length === 0) { return; }

    amsva_tabs.forEach(function (button) {
        button.addEventListener('click', function () {
            var amsva_target = button.getAttribute('data-amsva-shop-pane');

            amsva_tabs.forEach(function (node) { node.classList.toggle('is-active', node === button); });
            document.querySelectorAll('[data-amsva-shop-content]').forEach(function (pane) {
                pane.hidden = pane.getAttribute('data-amsva-shop-content') !== amsva_target;
            });
        });
    });

    /* Deep link: /product/slug#reviews opens the review tab. */
    if (window.location.hash === '#reviews' || window.location.hash === '#amsva-tab-reviews') {
        var amsva_review_tab = document.querySelector('[data-amsva-shop-tab="reviews"]');
        if (amsva_review_tab) { amsva_review_tab.click(); }
    }

    /* Show the chosen option label next to each selector. */
    document.querySelectorAll('[data-amsva-option]').forEach(function (select) {
        select.addEventListener('change', function () {
            var amsva_label = document.querySelector('[data-amsva-chosen="' + select.getAttribute('data-amsva-option') + '"]');
            if (amsva_label) { amsva_label.textContent = select.value ? ': ' + select.value : ''; }
        });
    });
})();

/* ------------------------------------------------ checkout step controls */
(function () {
    'use strict';

    document.querySelectorAll('[data-amsva-collapse]').forEach(function (button) {
        button.addEventListener('click', function () {
            var amsva_panel = document.getElementById(button.getAttribute('data-amsva-collapse'));
            if (!amsva_panel) { return; }

            var amsva_hidden = amsva_panel.style.display === 'none';
            amsva_panel.style.display = amsva_hidden ? '' : 'none';
            button.setAttribute('aria-expanded', amsva_hidden ? 'true' : 'false');
            button.innerHTML = '<i class="bi bi-chevron-' + (amsva_hidden ? 'up' : 'down') + '"></i>';
        });
    });

    document.querySelectorAll('[data-amsva-toggle]').forEach(function (input) {
        var amsva_target = document.querySelector(input.getAttribute('data-amsva-toggle') || '');
        if (!amsva_target) { return; }

        var amsva_sync = function () { amsva_target.classList.toggle('d-none', !input.checked); };
        input.addEventListener('change', amsva_sync);
        amsva_sync();
    });

    var amsva_gift = document.querySelector('input[name="is_gift"]');
    var amsva_gift_fields = document.querySelector('[data-amsva-gift-fields]');

    if (amsva_gift && amsva_gift_fields) {
        amsva_gift.addEventListener('change', function () { amsva_gift_fields.classList.toggle('d-none', !amsva_gift.checked); });
    }
})();

/* ------------------------------------------------------ password toggle */
(function () {
    'use strict';

    document.querySelectorAll('[data-amsva-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var amsva_input = button.parentNode.querySelector('input');
            if (!amsva_input) { return; }

            var amsva_show = amsva_input.type === 'password';
            amsva_input.type = amsva_show ? 'text' : 'password';
            button.innerHTML = '<i class="bi bi-eye' + (amsva_show ? '-slash' : '') + '"></i>';
        });
    });
})();
