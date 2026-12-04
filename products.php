<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// The same filters work with and without JavaScript: the form submits here normally,
// and products.js replaces that with live Ajax searching (search_products.php).
$filters = read_search_filters($_GET);

try {
    $products = search_products($pdo, $filters);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    render('error.twig', ['message' => 'Products could not be loaded. Please try again later.']);
    exit;
}

render('products.twig', [
    'products'      => $products,
    'filters'       => $filters,
    'sort_options'  => SORT_OPTIONS,
    'stock_filters' => STOCK_FILTERS,
]);
