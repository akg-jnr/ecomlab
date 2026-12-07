<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

$controller = new CartController();

$cartItems = [];
$total = 0;

try {

    $ip = $controller->getUserIp();

    $cartItems = $controller->getCartItems($ip);

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $_SESSION['error'] =
        'The cart could not be loaded.';
}

$pageTitle = 'Shopping Cart';

require_once __DIR__ . '/layout/header.php';
?>

<section class="cart-page">

    <h2>Shopping Cart</h2>

    <?php if (empty($cartItems)): ?>

        <p>Your cart is currently empty.</p>

        <p>
            <a href="<?= e(url('index.php')) ?>">
                Continue Shopping
            </a>
        </p>

    <?php else: ?>

        <!--
            UPDATE FORM

            Each quantity input belongs to this form.
        -->
        <form
            id="update-cart-form"
            action="<?= e(url('actions/update_qty_action.php')) ?>"
            method="post"
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
>
        >

            <table>

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Image</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Remove</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($cartItems as $item): ?>

                    <?php
                    $price = (float) $item['product_price'];
                    $qty = (int) $item['qty'];

                    $subtotal = $price * $qty;

                    $total += $subtotal;
                    ?>

                    <tr>

                        <td>
                            <?= e($item['product_title']) ?>
                        </td>

                        <td>

                            <?php if (!empty($item['product_image'])): ?>

                                <img
                                    src="<?= e(
                                        url(
                                            'images/products/' .
                                            $item['product_image']
                                        )
                                    ) ?>"
                                    alt="<?= e($item['product_title']) ?>"
                                    width="80"
                                >

                            <?php else: ?>

                                No image

                            <?php endif; ?>

                        </td>

                        <td>
                            GH₵<?= number_format($price, 2) ?>
                        </td>

                        <td>

                            <!--
                                Task 12 requires qty[]
                            -->
                            <input
                                type="number"
                                name="qty[]"
                                value="<?= $qty ?>"
                                min="1"
                                required
                            >

                            <!--
                                Task 12 requires update[]
                                containing the product ID.
                            -->
                            <input
                                type="hidden"
                                name="update[]"
                                value="<?= (int) $item['product_id'] ?>"
                            >

                        </td>

                        <td>
                            GH₵<?= number_format($subtotal, 2) ?>
                        </td>

                        <td>

                            <!--
                                This checkbox belongs to the REMOVE
                                form below using the HTML form attribute.
                            -->
                            <input
                                type="checkbox"
                                name="remove[]"
                                value="<?= (int) $item['product_id'] ?>"
                                form="remove-cart-form"
                            >

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

                <tfoot>

                    <tr>

                        <th colspan="4">
                            Cart Total
                        </th>

                        <th>
                            GH₵<?= number_format($total, 2) ?>
                        </th>

                        <th></th>

                    </tr>

                </tfoot>

            </table>

            <p>
                <button type="submit">
                    Update Quantities
                </button>
            </p>

        </form>


        <!-- REMOVE FORM -->
        <form
            id="remove-cart-form"
            action="<?= e(url('actions/remove_from_cart_action.php')) ?>"
            method="post"
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e(csrf_token()) ?>"
            >   

            <button type="submit">
                Remove Selected
            </button>

        </form>


        <div class="cart-actions">

            <a href="<?= e(url('index.php')) ?>">
                Continue Shopping
            </a>

            <a href="<?= e(url('views/payment.php')) ?>">
                Checkout
            </a>

        </div>

    <?php endif; ?>

</section>

<?php

require_once __DIR__ . '/layout/footer.php';

?>