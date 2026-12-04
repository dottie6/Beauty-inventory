<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

// Deleting changes data, so it is only allowed via POST with a valid CSRF token.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('products.php');
}

if (!check_csrf()) {
    set_flash('error', 'Your form expired. Please try again.');
    redirect('products.php');
}

$id = input_id($_POST);

if ($id === null) {
    set_flash('error', 'That product could not be found.');
    redirect('products.php');
}

try {
    $product = find_product($pdo, $id);

    if (!$product) {
        set_flash('error', 'That product could not be found. It may already have been deleted.');
        redirect('products.php');
    }

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    set_flash('success', '"' . $product['product_name'] . '" was deleted.');
} catch (PDOException $e) {
    error_log($e->getMessage());
    set_flash('error', 'The product could not be deleted. Please try again.');
}

redirect('products.php');
