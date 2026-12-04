<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$id = input_id($_GET);

if ($id === null) {
    not_found();
}

$product = find_product($pdo, $id);

if (!$product) {
    not_found();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Keep what the user typed so the form can be shown again if something is wrong.
    [$product, $errors] = validate_product($_POST);

    if (!check_csrf()) {
        array_unshift($errors, 'Your form expired. Please try again.');
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE products
                 SET product_name = ?, brand = ?, category = ?, price = ?, quantity = ?, description = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $product['product_name'],
                $product['brand'],
                $product['category'],
                $product['price'],
                $product['quantity'],
                $product['description'],
                $id,
            ]);

            set_flash('success', '"' . $product['product_name'] . '" was updated.');
            redirect('view_product.php?id=' . $id);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'The product could not be updated. Please try again.';
        }
    }
}

render('product_form.twig', [
    'mode'       => 'edit',
    'product_id' => $id,
    'product'    => $product,
    'errors'     => $errors,
]);
