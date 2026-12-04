<?php
/**
 * Ajax endpoint: form-filling assistance for the add/edit product form.
 *
 * GET ?product_name=...&brand=...&exclude_id=...
 * Returns JSON:
 *   duplicate          - an existing product with the same name and brand (or null)
 *   suggested_category - the category most often used for this brand (or null)
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$name       = mb_substr(input_string($_GET, 'product_name'), 0, 150);
$brand      = mb_substr(input_string($_GET, 'brand'), 0, 100);
$exclude_id = input_id($_GET, 'exclude_id') ?? 0;

$result = [
    'duplicate'          => null,
    'suggested_category' => null,
];

try {
    if ($name !== '' && $brand !== '') {
        $stmt = $pdo->prepare(
            'SELECT id, product_name, brand, quantity
             FROM products
             WHERE product_name = ? AND brand = ? AND id <> ?
             LIMIT 1'
        );
        $stmt->execute([$name, $brand, $exclude_id]);
        $result['duplicate'] = $stmt->fetch() ?: null;
    }

    if ($brand !== '') {
        $stmt = $pdo->prepare(
            'SELECT category, COUNT(*) AS uses
             FROM products
             WHERE brand = ?
             GROUP BY category
             ORDER BY uses DESC
             LIMIT 1'
        );
        $stmt->execute([$brand]);
        $row = $stmt->fetch();

        if ($row && in_array($row['category'], CATEGORIES, true)) {
            $result['suggested_category'] = $row['category'];
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Form assistance is unavailable.'], 500);
}

json_response($result);
