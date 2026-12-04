/*
 * Live Ajax search on the Products page.
 * Sends every filter to search_products.php as the user types and swaps in the new table rows.
 * Without JavaScript the same form still works as a normal page reload.
 */
(function () {
    'use strict';

    const form = document.getElementById('search-form');
    if (!form) {
        return;
    }

    const rows = document.getElementById('product-rows');
    const count = document.getElementById('result-count');
    const empty = document.getElementById('empty-message');
    const errorBox = document.getElementById('search-error');
    const status = document.getElementById('search-status');

    let controller = null;

    /** The current filters as a query string, leaving out empty ones. */
    function currentQuery() {
        const params = new URLSearchParams();
        new FormData(form).forEach(function (value, key) {
            if (String(value).trim() !== '') {
                params.append(key, value);
            }
        });
        return params;
    }

    async function search() {
        const params = currentQuery();

        if (controller) {
            controller.abort();
        }
        controller = new AbortController();
        status.hidden = false;

        try {
            const data = await BeautyInventory.getJSON('search_products.php?' + params.toString(), controller.signal);

            // The HTML was produced by the Twig template on the server, which escapes every value.
            rows.innerHTML = data.html;
            count.textContent = data.count;
            empty.hidden = data.count !== 0;
            errorBox.hidden = true;

            // Keep the address bar in step so the search can be bookmarked or refreshed.
            const query = params.toString();
            window.history.replaceState(null, '', 'products.php' + (query ? '?' + query : ''));
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }
            errorBox.hidden = false;
            console.error(error);
        } finally {
            status.hidden = true;
        }
    }

    const searchSoon = BeautyInventory.debounce(search, 300);

    form.addEventListener('input', searchSoon);
    form.addEventListener('change', searchSoon);

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        search();
    });

    document.getElementById('clear-search').addEventListener('click', function (event) {
        event.preventDefault();
        form.querySelectorAll('input').forEach(function (input) { input.value = ''; });
        form.querySelectorAll('select').forEach(function (select) { select.selectedIndex = 0; });
        search();
    });
})();
