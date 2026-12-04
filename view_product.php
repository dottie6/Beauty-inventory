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

render('view_product.twig', ['product' => $product]);
