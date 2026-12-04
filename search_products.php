<?php
/**
 * Ajax endpoint: live multi-criteria product search.
 * Returns JSON: { "count": n, "html": "<tr>...</tr>" }
 * The table rows are rendered by the same Twig partial as products.php, so they are auto-escaped.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$filters = read_search_filters($_GET);

try {
    $products = search_products($pdo, $filters);
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['error' => 'The search could not be completed.'], 500);
}

json_response([
    'count' => count($products),
    'html'  => view('partials/product_rows.twig', ['products' => $products]),
]);
