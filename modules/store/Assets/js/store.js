'use strict';

(function () {
    var root = document.querySelector('.store-panel');
    if (!root || !window.fetch) {
        return;
    }

    var cart = [];
    var lines = root.querySelector('.js-store-lines');
    var empty = root.querySelector('.js-store-empty');
    var checkout = root.querySelector('.js-store-checkout');
    var panel = root.querySelector('.js-store-checkout-panel');
    var cartCount = root.querySelector('.js-store-cart-count');
    var totalVp = root.querySelector('.js-store-total-vp');
    var totalDp = root.querySelector('.js-store-total-dp');
    var balanceVp = root.querySelector('.js-store-balance-vp');
    var balanceDp = root.querySelector('.js-store-balance-dp');
    var realmFilter = root.querySelector('.js-store-realm-filter');
    var groupFilter = root.querySelector('.js-store-group-filter');
    var search = root.querySelector('.js-store-search');
    var noResults = root.querySelector('.js-store-no-results');
    var items = Array.from(root.querySelectorAll('[data-store-item]'));
    var collections = Array.from(root.querySelectorAll('[data-store-collection]'));
    var categoryLinks = Array.from(root.querySelectorAll('[data-store-category]'));

    function replaceHtml(target, html) {
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        target.replaceChildren.apply(target, Array.from(parsed.body.childNodes));
    }

    function responseMessage(html, fallback) {
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var message = parsed.body.textContent.trim();

        return message || fallback;
    }

    function showResult(type, message) {
        if (typeof window.FusionGenAlerts?.show === 'function') {
            return window.FusionGenAlerts.show(type, message);
        }
        window.alert(message);

        return Promise.resolve();
    }

    function totals() {
        return cart.reduce(function (result, entry) {
            if (entry.currency === 'vp' || entry.currency === 'dp') {
                result[entry.currency] += entry.price;
            }

            return result;
        }, { vp: 0, dp: 0 });
    }

    function renderCart() {
        var amount = totals();
        lines.replaceChildren();
        cart.forEach(function (entry, index) {
            var line = document.createElement('li');
            var name = document.createElement('span');
            var price = document.createElement('span');
            var remove = document.createElement('button');
            name.className = 'store-cart__line-name';
            name.textContent = entry.name;
            price.className = 'store-cart__line-price';
            price.textContent = entry.currency === 'free'
                ? root.dataset.free
                : entry.price + ' ' + entry.currency.toUpperCase();
            remove.type = 'button';
            remove.className = 'store-cart__remove';
            remove.textContent = root.dataset.remove;
            remove.addEventListener('click', function () {
                cart.splice(index, 1);
                renderCart();
            });
            line.append(name, price, remove);
            lines.append(line);
        });
        cartCount.textContent = String(cart.length);
        cartCount.setAttribute(
            'aria-label',
            root.dataset.itemsCount.replace('{count}', String(cart.length))
        );
        totalVp.textContent = String(amount.vp);
        totalDp.textContent = String(amount.dp);
        empty.hidden = cart.length > 0;
        checkout.disabled = cart.length === 0;
    }

    root.querySelectorAll('[data-store-add]').forEach(function (button) {
        button.addEventListener('click', function () {
            cart.push({
                id: Number(button.dataset.id),
                currency: button.dataset.currency,
                name: button.dataset.name,
                price: Number(button.dataset.price)
            });
            renderCart();
        });
    });

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            body: data,
            headers: {
                'Accept': 'text/html',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        }).then(function (response) {
            var csrf = response.headers.get('X-CSRF-Token');
            if (csrf) {
                root.dataset.csrfHash = csrf;
            }

            return response.text().then(function (body) {
                return {
                    ok: response.ok,
                    body: body,
                    charged: response.headers.get('X-Store-Order-Charged') === '1'
                };
            });
        });
    }

    function applyCharge(amount) {
        balanceVp.textContent = String(Math.max(0, Number(balanceVp.textContent) - amount.vp));
        balanceDp.textContent = String(Math.max(0, Number(balanceDp.textContent) - amount.dp));
        cart = [];
        renderCart();
    }

    checkout.addEventListener('click', function () {
        var data = new FormData();
        data.append(root.dataset.csrfName, root.dataset.csrfHash);
        data.append('cart', JSON.stringify(cart.map(function (entry) {
            return { id: entry.id, currency: entry.currency };
        })));
        checkout.disabled = true;
        panel.textContent = root.dataset.loading;
        post(root.dataset.checkoutUrl, data).then(function (result) {
            if (!result.ok) {
                panel.replaceChildren();
                checkout.disabled = false;
                showResult('error', responseMessage(result.body, root.dataset.requestFailed));

                return;
            }
            replaceHtml(panel, result.body);
            bindCheckout();
        }).catch(function () {
            panel.replaceChildren();
            checkout.disabled = false;
            showResult('error', root.dataset.requestFailed);
        });
    });

    function bindCheckout() {
        var form = panel.querySelector('.js-store-pay');
        var cancel = panel.querySelector('.js-store-cancel');
        if (cancel) {
            cancel.addEventListener('click', function () {
                panel.replaceChildren();
                checkout.disabled = cart.length === 0;
            });
        }
        if (!form) {
            return;
        }
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var submit = form.querySelector('button[type="submit"]');
            var chargedAmount = totals();
            submit.disabled = true;
            post(form.action, new FormData(form)).then(function (result) {
                if (result.ok || result.charged) {
                    panel.replaceChildren();
                    showResult('success', responseMessage(result.body, '')).then(function () {
                        applyCharge(chargedAmount);
                    });

                    return;
                }
                panel.replaceChildren();
                showResult('error', responseMessage(result.body, root.dataset.requestFailed));
                checkout.disabled = false;
            }).catch(function () {
                panel.replaceChildren();
                checkout.disabled = false;
                showResult('error', root.dataset.requestFailed);
            });
        });
    }

    function updateGroupOptions() {
        var realm = realmFilter.value;
        Array.from(groupFilter.options).forEach(function (option) {
            if (option.value === '') {
                option.disabled = false;

                return;
            }
            var parts = option.value.split(':');
            option.disabled = !items.some(function (item) {
                return (realm === '' || item.dataset.realmId === realm)
                    && (
                        (parts[0] === 'category' && item.dataset.categoryId === parts[1])
                        || (parts[0] === 'group' && item.dataset.groupId === parts[1])
                    );
            });
        });
        if (groupFilter.selectedOptions[0] && groupFilter.selectedOptions[0].disabled) {
            groupFilter.value = '';
        }
    }

    function applyFilters() {
        var realm = realmFilter.value;
        var selected = groupFilter.value.split(':');
        var category = selected[0] === 'category' ? selected[1] : '';
        var group = selected[0] === 'group' ? selected[1] : '';
        var term = search.value.trim().toLocaleLowerCase();
        var visible = 0;
        items.forEach(function (item) {
            var show = (realm === '' || item.dataset.realmId === realm)
                && (category === '' || item.dataset.categoryId === category)
                && (group === '' || item.dataset.groupId === group)
                && (term === '' || item.dataset.name.toLocaleLowerCase().includes(term));
            item.hidden = !show;
            if (show) {
                visible += 1;
            }
        });
        collections.forEach(function (collection) {
            var hasItems = collection.querySelector('[data-store-item]:not([hidden])') !== null;
            collection.hidden = !hasItems;
        });
        categoryLinks.forEach(function (link) {
            var active = link.dataset.realmId === realm
                && link.dataset.categoryId === category
                && link.dataset.groupId === group
                && term === '';
            link.classList.toggle('is-active', active);
            link.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        if (noResults) {
            noResults.hidden = visible > 0;
        }
    }

    realmFilter.addEventListener('change', function () {
        updateGroupOptions();
        applyFilters();
    });
    groupFilter.addEventListener('change', applyFilters);
    search.addEventListener('input', applyFilters);
    categoryLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            realmFilter.value = link.dataset.realmId;
            updateGroupOptions();
            groupFilter.value = link.dataset.categoryId === ''
                ? ''
                : (link.dataset.groupId === ''
                    ? 'category:' + link.dataset.categoryId
                    : 'group:' + link.dataset.groupId);
            search.value = '';
            applyFilters();
        });
    });

    updateGroupOptions();
    applyFilters();
    renderCart();
}());
