/*
 * Shared JavaScript, loaded on every page.
 *  - BeautyInventory.getJSON(): small Ajax helper used by the other scripts
 *  - confirmation before deleting
 *  - Ajax autocomplete for any <input data-autocomplete="..." list="...">
 *
 * No inline JavaScript is used anywhere on the site, so the Content Security Policy can block it.
 */
(function () {
    'use strict';

    /** Fetch JSON from one of the site's Ajax endpoints. */
    async function getJSON(url, signal) {
        const response = await fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: signal
        });

        if (response.status === 401) {
            // Session expired: send the user back to the login page.
            window.location.href = 'login.php';
            throw new Error('Not logged in');
        }

        if (!response.ok) {
            throw new Error('Request failed with status ' + response.status);
        }

        return response.json();
    }

    /** Run fn only after the user has stopped typing for `wait` ms. */
    function debounce(fn, wait) {
        let timer;
        return function () {
            const args = arguments;
            clearTimeout(timer);
            timer = setTimeout(function () { fn.apply(null, args); }, wait);
        };
    }

    window.BeautyInventory = { getJSON: getJSON, debounce: debounce };

    // Ask before any form with a data-confirm attribute is submitted (e.g. Delete buttons).
    // Uses event delegation so it also works for table rows added by the Ajax search.
    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (form.matches('form[data-confirm]') && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    // Autocomplete: fill the input's <datalist> with matching values from the database.
    document.querySelectorAll('input[data-autocomplete]').forEach(function (input) {
        const list = document.getElementById(input.getAttribute('list'));
        if (!list) {
            return;
        }

        let controller = null;

        const update = debounce(async function () {
            const term = input.value.trim();

            if (term === '') {
                list.replaceChildren();
                return;
            }

            if (controller) {
                controller.abort();   // ignore any older, slower request
            }
            controller = new AbortController();

            try {
                const params = new URLSearchParams({ field: input.dataset.autocomplete, term: term });
                const values = await getJSON('autocomplete.php?' + params.toString(), controller.signal);

                // Build <option>s with .value (never innerHTML) so suggestions cannot inject HTML.
                list.replaceChildren.apply(list, values.map(function (value) {
                    const option = document.createElement('option');
                    option.value = value;
                    return option;
                }));
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.warn('Autocomplete unavailable:', error);
                }
            }
        }, 200);

        input.addEventListener('input', update);
    });
})();
