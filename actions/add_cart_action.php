<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

post_only();

$product_id = filter_input(
    INPUT_POST,
    'product_id',
    FILTER_VALIDATE_INT
);

if (!$product_id || $product_id < 1) {
    $_SESSION['error'] = 'Invalid product.';
    redirect('index.php');
}

try {
    $controller = new CartController();

    $ip = $controller->getUserIp();

    $controller->addToCart(
        $product_id,
        $ip
    );

    $_SESSION['success'] = 'Product added to cart.';
} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $_SESSION['error'] =
        'Product could not be added to the cart.';
}

redirect('views/cart.php');