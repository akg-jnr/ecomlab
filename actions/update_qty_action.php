<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

post_only();

/*
 * Example submitted values:
 *
 * qty[]    = 2
 * update[] = 4
 *
 * qty[] contains quantities.
 * update[] contains product IDs.
 */
$quantities = $_POST['qty'] ?? [];
$productIds = $_POST['update'] ?? [];

if (
    !is_array($quantities)
    ||
    !is_array($productIds)
    ||
    count($quantities) !== count($productIds)
) {
    $_SESSION['error'] = 'Invalid cart update.';
    redirect('views/cart.php');
}

try {

    $controller = new CartController();

    $ip = $controller->getUserIp();

    foreach ($productIds as $index => $product_id) {

        $qty = $quantities[$index] ?? null;

        /*
         * Product ID must be a positive integer.
         */
        $validProductId = filter_var(
            $product_id,
            FILTER_VALIDATE_INT
        );

        /*
         * Quantity must also be a positive integer.
         */
        $validQty = filter_var(
            $qty,
            FILTER_VALIDATE_INT
        );

        if (
            $validProductId === false
            ||
            $validProductId < 1
            ||
            $validQty === false
            ||
            $validQty < 1
        ) {
            continue;
        }

        $controller->updateQty(
            $validProductId,
            $validQty,
            $ip
        );
    }

    $_SESSION['success'] =
        'Cart quantities updated.';

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $_SESSION['error'] =
        'Cart quantities could not be updated.';
}

redirect('views/cart.php');