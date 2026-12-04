<?php
/**
 * Ajax endpoint: autocomplete suggestions for product names and brands.
 * GET ?field=brand|product_name&term=...  →  JSON array of up to 10 matching values.
 */
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// Only these columns may be searched. The column name comes from this list,
// never from user input, so it is safe to place in the SQL.
$columns = [
    'brand'        => 'brand',
    'product_name' => 'product_name',
];

$field = input_string($_GET, 'field');
$term  = mb_substr(input_string($_GET, 'term'), 0, 100);

if (!isset($columns[$field])) {
    json_response(['error' => 'Unknown field.'], 400);
}

if ($term === '') {
    json_response([]);
}

$column = $columns[$field];

try {
    // Values that start with the term come first, then values that contain it.
    $stmt = $pdo->prepare(
        "SELECT $column AS value, MIN($column LIKE ? ESCAPE '!') AS starts_with
         FROM products
         WHERE $column LIKE ? ESCAPE '!'
         GROUP BY $column
         ORDER BY starts_with DESC, $column ASC
         LIMIT 10"
    );
    $stmt->execute([
        like_escape($term) . '%',
        '%' . like_escape($term) . '%',
    ]);

    json_response(array_column($stmt->fetchAll(), 'value'));
} catch (PDOException $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Suggestions are unavailable.'], 500);
}
