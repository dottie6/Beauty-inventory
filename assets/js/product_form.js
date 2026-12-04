/*
 * Form-filling assistance on the Add / Edit product form (Ajax via form_assist.php):
 *  - warns if a product with the same name and brand already exists, with a link to edit it
 *  - suggests a category based on the brand's other products
 *  - live character counter for the description
 */
(function () {
    'use strict';

    const form = document.getElementById('product-form');
    if (!form) {
        return;
    }

    const nameInput = document.getElementById('product_name');
    const brandInput = document.getElementById('brand');
    const category = document.getElementById('category');
    const warning = document.getElementById('duplicate-warning');
    const hint = document.getElementById('category-hint');
    const description = document.getElementById('description');
    const descriptionCount = document.getElementById('description-count');
    const excludeId = form.dataset.excludeId || '0';

    let controller = null;
    let categoryWasSuggested = false;

    function showDuplicate(product) {
        if (!product) {
            warning.hidden = true;
            warning.replaceChildren();
            return;
        }

        // Built with textContent so product names are never treated as HTML.
        const text = document.createElement('span');
        text.textContent = '"' + product.product_name + '" by ' + product.brand +
            ' is already in the inventory (' + product.quantity + ' in stock). ';

        const link = document.createElement('a');
        link.href = 'edit_product.php?id=' + encodeURIComponent(product.id);
        link.textContent = 'Edit that product instead';

        warning.replaceChildren(text, link);
        warning.hidden = false;
    }

    function suggestCategory(suggested) {
        // Only fill the category if the user hasn't chosen one themselves.
        if (suggested && (category.value === '' || categoryWasSuggested)) {
            category.value = suggested;
            categoryWasSuggested = true;
            hint.textContent = 'Category suggested from other ' + brandInput.value.trim() + ' products. You can change it.';
            hint.hidden = false;
        } else if (!suggested && categoryWasSuggested) {
            hint.hidden = true;
        }
    }

    const check = BeautyInventory.debounce(async function () {
        const name = nameInput.value.trim();
        const brand = brandInput.value.trim();

        if (brand === '') {
            showDuplicate(null);
            return;
        }

        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        try {
            const params = new URLSearchParams({ product_name: name, brand: brand, exclude_id: excludeId });
            const data = await BeautyInventory.getJSON('form_assist.php?' + params.toString(), controller.signal);
            showDuplicate(data.duplicate);
            suggestCategory(data.suggested_category);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.warn('Form assistance unavailable:', error);
            }
        }
    }, 400);

    nameInput.addEventListener('input', check);
    brandInput.addEventListener('input', check);
    brandInput.addEventListener('change', check);

    category.addEventListener('change', function () {
        categoryWasSuggested = false;   // the user picked a category, so leave it alone
        hint.hidden = true;
    });

    description.addEventListener('input', function () {
        descriptionCount.textContent = description.value.length;
    });
})();
