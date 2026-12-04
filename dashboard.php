<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

try {
    // All summary figures in a single query.
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)                              AS total_products,
                COALESCE(SUM(quantity), 0)            AS total_stock,
                COALESCE(SUM(quantity <= ?), 0)       AS low_stock,
                COALESCE(SUM(quantity * price), 0)    AS inventory_value
         FROM products'
    );
    $stmt->execute([LOW_STOCK_THRESHOLD]);
    $stats = $stmt->fetch();

    // Products that need re-ordering.
    $stmt = $pdo->prepare(
        'SELECT id, product_name, brand, quantity
         FROM products
         WHERE quantity <= ?
         ORDER BY quantity ASC, product_name ASC
         LIMIT 5'
    );
    $stmt->execute([LOW_STOCK_THRESHOLD]);
    $low_stock_products = $stmt->fetchAll();

    // Number of products and units in each category.
    $category_totals = $pdo->query(
        'SELECT category, COUNT(*) AS products, COALESCE(SUM(quantity), 0) AS units
         FROM products
         GROUP BY category
         ORDER BY products DESC, category ASC'
    )->fetchAll();

    // Latest additions.
    $recent_products = $pdo->query(
        'SELECT id, product_name, brand, category, quantity, price
         FROM products
         ORDER BY id DESC
         LIMIT 5'
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    render('error.twig', ['message' => 'The dashboard could not be loaded. Please try again later.']);
    exit;
}

render('dashboard.twig', [
    'stats'              => $stats,
    'low_stock_products' => $low_stock_products,
    'category_totals'    => $category_totals,
    'recent_products'    => $recent_products,
]);
