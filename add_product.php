<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$product = [
    'product_name' => '',
    'brand'        => '',
    'category'     => '',
    'price'        => '',
    'quantity'     => '',
    'description'  => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$product, $errors] = validate_product($_POST);

    if (!check_csrf()) {
        array_unshift($errors, 'Your form expired. Please try again.');
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO products (product_name, brand, category, price, quantity, description)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $product['product_name'],
                $product['brand'],
                $product['category'],
                $product['price'],
                $product['quantity'],
                $product['description'],
            ]);

            set_flash('success', '"' . $product['product_name'] . '" was added to the inventory.');
            redirect('view_product.php?id=' . (int) $pdo->lastInsertId());
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'The product could not be saved. Please try again.';
        }
    }
}

render('product_form.twig', [
    'mode'    => 'add',
    'product' => $product,
    'errors'  => $errors,
]);
