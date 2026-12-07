<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

$cartController = new CartController();

$ip = $cartController->getUserIp();

$cartItems = [];

$total = 0;

try {

    $cartItems = $cartController->getCartItems($ip);

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $_SESSION['error'] =
        'Your cart could not be loaded.';

    redirect('views/cart.php');
}

if (empty($cartItems)) {

    $_SESSION['error'] =
        'Your cart is empty.';

    redirect('views/cart.php');
}

foreach ($cartItems as $item) {

    $price = (int) round(
        (float) $item['product_price'] * 100
    );

    $qty = (int) $item['qty'];

    $total += $price * $qty;
}

$pageTitle = 'Payment';

require_once __DIR__ . '/layout/header.php';

?>

<section class="payment-page">

    <h2>Payment</h2>

    <h3>Order Summary</h3>

    <table>

        <thead>

            <tr>
                <th>Product</th>
                <th>Unit Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
            </tr>

        </thead>

        <tbody>

        <?php foreach ($cartItems as $item): ?>

            <?php

            $price = (int) round(
                (float) $item['product_price'] * 100
            );

            $qty = (int) $item['qty'];

            $subtotal = $price * $qty;

            ?>

            <tr>

                <td>
                    <?= e($item['product_title']) ?>
                </td>

                <td>
                    GH₵<?= number_format($price / 100, 2) ?>
                </td>

                <td>
                    <?= $qty ?>
                </td>

                <td>
                    GH₵<?= number_format($subtotal / 100, 2) ?>
                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

        <tfoot>

            <tr>

                <th colspan="3">
                    Total
                </th>

                <th>
                    GH₵<?= number_format($total / 100, 2) ?>
                </th>

            </tr>

        </tfoot>

    </table>

    <p>
        Customer:
        <?= e($_SESSION['customer_name']) ?>
    </p>

    <p>
        Email:
        <?= e($_SESSION['customer_email']) ?>
    </p>

    <form
        action="<?= e(url(
            'actions/initialize_payment_action.php'
        )) ?>"
        method="post"
    >

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <button type="submit">

            Pay GH₵<?= number_format($total / 100, 2) ?>

        </button>

    </form>

    <p>
        Payments are processed through Paystack.
    </p>

    <a href="<?= e(url('views/cart.php')) ?>">
        Return to Cart
    </a>

</section>

<?php

require_once __DIR__ . '/layout/footer.php';

?>