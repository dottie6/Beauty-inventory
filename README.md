# Beauty Inventory

A PHP/MySQL web application for managing a beauty product inventory. Users register, log in, and can add, view, edit, delete and search products.

## Setup on the student server

1. **Upload** the whole project folder to your web space.
2. **Create the tables:** import `database.sql` in phpMyAdmin. Existing tables are left alone; the sample products at the end are optional.
3. **Install Twig.** In an SSH session in the project folder:
   ```
   curl -sS https://getcomposer.org/installer | php
   php composer.phar install
   ```
   This creates the `vendor/` folder. If you cannot use SSH, run `composer install` on your own computer and upload the `vendor/` folder too.
4. Check the database details in `includes/database.php`.
5. Open the site, register an account and log in.

## Project structure

| Path | Purpose |
|---|---|
| `*.php` (root) | Page controllers: logic only, with no HTML |
| `templates/*.twig` | Twig templates: all HTML markup |
| `templates/partials/` | Reusable template pieces (product table rows, error list) |
| `includes/bootstrap.php` | Start-up: security headers, session, Twig |
| `includes/functions.php` | Shared helpers: validation, search, CSRF, flash messages |
| `includes/database.php` | PDO database connection |
| `assets/js/` | Ajax and other browser scripts |
| `assets/css/style.css` | Styles |

## How the requirements are met

**Create, read, update, delete**
- `add_product.php` adds products.
- `products.php`, `view_product.php` and `dashboard.php` display them.
- `edit_product.php` amends a product.
- `delete_product.php` deletes one.

**Search**
- `products.php` searches on several criteria, combined with AND: name, brand, category, minimum and maximum price, and stock level (low, out of stock, in stock), with a choice of sort order.
- Example: *all Skincare by The Ordinary under £10 that are low on stock*.
- The search works without JavaScript, and its URLs can be bookmarked.

**Security**
- *SQL injection:* every query uses PDO prepared statements, with emulation switched off. The sort order and autocomplete column are chosen from fixed whitelists, and `%` and `_` typed in searches are escaped.
- *XSS:* Twig escapes all output automatically. JavaScript builds content with `textContent`, never with raw HTML. A Content Security Policy blocks inline and third-party scripts.
- *CSRF:* every form that changes data, including logout and delete, carries a token checked with `hash_equals`. Delete and logout accept POST only.
- *Passwords:* stored with `password_hash` and upgraded automatically if the hashing method changes.
- *Login:* a CAPTCHA, and the same error message for a wrong email or a wrong password.
- *Sessions:* HttpOnly and SameSite cookies limited to the app's folder, strict mode, a new session ID after login, and logout after 30 minutes of inactivity.
- *Input:* all input is validated on the server, including the category whitelist and number formats.
- *Headers:* `X-Frame-Options`, `nosniff` and `Referrer-Policy`.
- *Protected folders:* `includes/` and `templates/` are blocked from direct access by `.htaccess`.

**Ajax**
- *Live search:* results update as you type (`search_products.php`, `assets/js/products.js`).
- *Autocomplete:* product names and brands are suggested from the database, both in the search form and in the add/edit form (`autocomplete.php`).
- *Form-filling help:* the add/edit form warns if the same product and brand already exists, links to that product, and suggests a category based on the brand's other products (`form_assist.php`, `assets/js/product_form.js`).

**Template engine**
- Every page is rendered with **Twig**. The PHP files contain only server-side logic.
- The Ajax search reuses the same Twig template as the page (`partials/product_rows.twig`).
