<?php
/**
 * Shared settings and helper functions.
 */

const CATEGORIES = ['Skincare', 'Makeup', 'Haircare', 'Bodycare', 'Fragrance', 'Nailcare', 'Other'];

const LOW_STOCK_THRESHOLD = 5;      // products with this many units or fewer count as "low stock"
const SESSION_TIMEOUT     = 1800;   // seconds of inactivity before automatic logout

// Allowed sort orders for search results. User input only ever selects a key;
// the SQL comes from this list, so ORDER BY can never be injected.
const SORT_OPTIONS = [
    'newest'     => ['label' => 'Newest first',        'sql' => 'id DESC'],
    'name'       => ['label' => 'Name (A–Z)',          'sql' => 'product_name ASC, id DESC'],
    'brand'      => ['label' => 'Brand (A–Z)',         'sql' => 'brand ASC, product_name ASC'],
    'price_asc'  => ['label' => 'Price (low to high)', 'sql' => 'price ASC, id DESC'],
    'price_desc' => ['label' => 'Price (high to low)', 'sql' => 'price DESC, id DESC'],
    'stock_asc'  => ['label' => 'Stock (low to high)', 'sql' => 'quantity ASC, id DESC'],
    'stock_desc' => ['label' => 'Stock (high to low)', 'sql' => 'quantity DESC, id DESC'],
];

const STOCK_FILTERS = [
    'low' => 'Low stock (' . LOW_STOCK_THRESHOLD . ' or fewer)',
    'out' => 'Out of stock',
    'in'  => 'In stock',
];

/* ---------------------------------------------------------------
 * Templates
 * ------------------------------------------------------------- */

/** Render a Twig template to a string, adding the values every template needs. */
function view(string $template, array $data = []): string
{
    global $twig;

    return $twig->render($template, $data + [
        'current_user' => current_user(),
        'csrf_token'   => csrf_token(),
        'current_page' => basename($_SERVER['SCRIPT_NAME'], '.php'),
        'low_stock'    => LOW_STOCK_THRESHOLD,
        'categories'   => CATEGORIES,
    ]);
}

/** Render a full page (including any flash messages) and send it to the browser. */
function render(string $template, array $data = []): void
{
    echo view($template, $data + ['flash' => take_flash()]);
}

/* ---------------------------------------------------------------
 * Requests and responses
 * ------------------------------------------------------------- */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

function not_found(string $message = 'Sorry, that product could not be found.'): void
{
    http_response_code(404);
    render('error.twig', ['message' => $message]);
    exit;
}

/**
 * Read a text value from $_GET / $_POST safely.
 * Anything that is not a plain string (e.g. ?brand[]=x) is treated as empty.
 */
function input_string(array $source, string $key, bool $trim = true): string
{
    $value = $source[$key] ?? '';

    if (!is_string($value)) {
        return '';
    }

    return $trim ? trim($value) : $value;
}

/** Read a positive whole-number ID, or return null. */
function input_id(array $source, string $key = 'id'): ?int
{
    $id = filter_var(input_string($source, $key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? null : $id;
}

/* ---------------------------------------------------------------
 * Authentication
 * ------------------------------------------------------------- */

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id'        => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'] ?? '',
        'email'     => $_SESSION['user_email'] ?? '',
    ];
}

/** Stop here unless the visitor is logged in. */
function require_login(): void
{
    if (current_user()) {
        return;
    }

    if (is_ajax()) {
        json_response(['error' => 'Your session has expired. Please log in again.'], 401);
    }

    redirect('login.php');
}

/* ---------------------------------------------------------------
 * CSRF protection
 * ------------------------------------------------------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** True if the submitted form carries this session's CSRF token. */
function check_csrf(): bool
{
    return hash_equals(csrf_token(), input_string($_POST, 'csrf_token'));
}

/* ---------------------------------------------------------------
 * Flash messages (shown once on the next page)
 * ------------------------------------------------------------- */

function set_flash(string $type, string $text): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}

/* ---------------------------------------------------------------
 * CAPTCHA (simple maths question used on the login page)
 * ------------------------------------------------------------- */

function new_captcha(): void
{
    $a = random_int(1, 9);
    $b = random_int(1, 9);

    $_SESSION['captcha_answer']   = $a + $b;
    $_SESSION['captcha_question'] = "$a + $b";
}

/* ---------------------------------------------------------------
 * Products
 * ------------------------------------------------------------- */

/**
 * Escape the LIKE wildcards % and _ so they are searched for literally.
 * Queries using this must add  ESCAPE '!'  after the LIKE.
 */
function like_escape(string $text): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text);
}

function find_product(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, product_name, brand, category, price, quantity, description
         FROM products WHERE id = ?'
    );
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    return $product ?: null;
}

/**
 * Validate submitted product details.
 *
 * @return array [$product, $errors]: the cleaned values (to refill the form) and any error messages
 */
function validate_product(array $input): array
{
    $product = [
        'product_name' => input_string($input, 'product_name'),
        'brand'        => input_string($input, 'brand'),
        'category'     => input_string($input, 'category'),
        'price'        => input_string($input, 'price'),
        'quantity'     => input_string($input, 'quantity'),
        'description'  => input_string($input, 'description'),
    ];

    $errors = [];

    if ($product['product_name'] === '' || mb_strlen($product['product_name']) > 150) {
        $errors[] = 'Please enter a product name (up to 150 characters).';
    }

    if ($product['brand'] === '' || mb_strlen($product['brand']) > 100) {
        $errors[] = 'Please enter a brand (up to 100 characters).';
    }

    if (!in_array($product['category'], CATEGORIES, true)) {
        $errors[] = 'Please choose a category from the list.';
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $product['price'])) {
        $errors[] = 'Please enter a valid price, e.g. 12.99.';
    }

    if (!preg_match('/^\d{1,7}$/', $product['quantity'])) {
        $errors[] = 'Please enter the stock quantity as a whole number of 0 or more.';
    }

    if (mb_strlen($product['description']) > 2000) {
        $errors[] = 'The description must be 2000 characters or fewer.';
    }

    return [$product, $errors];
}

/** Read and clean the search filters from the query string. Invalid values are ignored. */
function read_search_filters(array $source): array
{
    $price = function (string $key) use ($source): string {
        $value = input_string($source, $key);

        return preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) ? $value : '';
    };

    $filters = [
        'product_name' => mb_substr(input_string($source, 'product_name'), 0, 150),
        'brand'        => mb_substr(input_string($source, 'brand'), 0, 100),
        'category'     => input_string($source, 'category'),
        'min_price'    => $price('min_price'),
        'max_price'    => $price('max_price'),
        'stock'        => input_string($source, 'stock'),
        'sort'         => input_string($source, 'sort'),
    ];

    if (!in_array($filters['category'], CATEGORIES, true)) {
        $filters['category'] = '';
    }

    if (!array_key_exists($filters['stock'], STOCK_FILTERS)) {
        $filters['stock'] = '';
    }

    if (!array_key_exists($filters['sort'], SORT_OPTIONS)) {
        $filters['sort'] = 'newest';
    }

    // If the price range was entered the wrong way round, swap it.
    if ($filters['min_price'] !== '' && $filters['max_price'] !== ''
        && (float) $filters['min_price'] > (float) $filters['max_price']) {
        [$filters['min_price'], $filters['max_price']] = [$filters['max_price'], $filters['min_price']];
    }

    return $filters;
}

/**
 * Multi-criteria product search. Every filter is optional and they are combined with AND,
 * e.g. "all Skincare by The Ordinary between £5 and £15 that are low on stock".
 * All values are bound as parameters (no user input is ever placed in the SQL).
 */
function search_products(PDO $pdo, array $filters): array
{
    $where  = [];
    $params = [];

    if ($filters['product_name'] !== '') {
        $where[]  = "product_name LIKE ? ESCAPE '!'";
        $params[] = '%' . like_escape($filters['product_name']) . '%';
    }

    if ($filters['brand'] !== '') {
        $where[]  = "brand LIKE ? ESCAPE '!'";
        $params[] = '%' . like_escape($filters['brand']) . '%';
    }

    if ($filters['category'] !== '') {
        $where[]  = 'category = ?';
        $params[] = $filters['category'];
    }

    if ($filters['min_price'] !== '') {
        $where[]  = 'price >= ?';
        $params[] = $filters['min_price'];
    }

    if ($filters['max_price'] !== '') {
        $where[]  = 'price <= ?';
        $params[] = $filters['max_price'];
    }

    if ($filters['stock'] === 'low') {
        $where[]  = 'quantity <= ?';
        $params[] = LOW_STOCK_THRESHOLD;
    } elseif ($filters['stock'] === 'out') {
        $where[] = 'quantity = 0';
    } elseif ($filters['stock'] === 'in') {
        $where[] = 'quantity > 0';
    }

    $sql = 'SELECT id, product_name, brand, category, price, quantity, description FROM products';

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY ' . SORT_OPTIONS[$filters['sort']]['sql'];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}
