<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

post_only();

/*
 * Because the checkboxes use:
 *
 * name="remove[]"
 *
 * PHP receives an array.
 */
$removeItems = $_POST['remove'] ?? [];

if (!is_array($removeItems) || empty($removeItems)) {
    $_SESSION['error'] = 'Please select an item to remove.';
    redirect('views/cart.php');
}

try {

    $controller = new CartController();

    $ip = $controller->getUserIp();

    foreach ($removeItems as $product_id) {

        /*
         * Validate every submitted product ID.
         */
        if (
            filter_var(
                $product_id,
                FILTER_VALIDATE_INT
            ) === false
            ||
            (int) $product_id < 1
        ) {
            continue;
        }

        $controller->removeFromCart(
            (int) $product_id,
            $ip
        );
    }

    $_SESSION['success'] =
        'Selected item(s) removed from cart.';

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $_SESSION['error'] =
        'The selected item(s) could not be removed.';
}

redirect('views/cart.php');