<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

$cartController = new CartController();

$customer_id = (int) $_SESSION['customer_id'];

$order_id = filter_input(
    INPUT_GET,
    'order_id',
    FILTER_VALIDATE_INT
);

if (!$order_id || $order_id < 1) {

    $_SESSION['error'] = 'Invalid order ID.';

    redirect('index.php');
}

try {

    $order = $cartController->getOrderById(
        $order_id,
        $customer_id
    );

    if (
        !$order ||
        empty($order['payment_reference'])
    ) {

        $_SESSION['error'] =
            'The requested payment record was not found.';

        redirect('index.php');
    }

    $orderItems = $cartController->getOrderItems(
        $order_id,
        $customer_id
    );

} catch (Throwable $exception) {

    error_log($exception->getMessage());

    $_SESSION['error'] =
        'Your invoice could not be loaded.';

    redirect('index.php');
}

$pageTitle = 'Payment Successful';

require_once __DIR__ . '/layout/header.php';

?>

<section class="payment-page">

    <h2>Payment Successful</h2>

    <p>
        Thank you,
        <?= e($_SESSION['customer_name']) ?>.
        Your payment has been confirmed.
    </p>

    <h3>Order Invoice</h3>

    <p>
        <strong>Order ID:</strong>
        <?= (int) $order['order_id'] ?>
    </p>

    <p>
        <strong>Invoice Number:</strong>
        <?= e($order['invoice_no']) ?>
    </p>

    <p>
        <strong>Payment Reference:</strong>
        <?= e($order['payment_reference']) ?>
    </p>

    <p>
        <strong>Order Date:</strong>
        <?= e($order['order_date']) ?>
    </p>

    <p>
        <strong>Order Status:</strong>
        <?= e($order['order_status']) ?>
    </p>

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

        <?php foreach ($orderItems as $item): ?>

            <?php

            $price = (int) $item['unit_price_pesewas'];

            $qty = (int) $item['qty'];

            $subtotal = $price * $qty;

            ?>

            <tr>

                <td>
                    <?= e(
                        $item['product_title']
                        ?? 'Product unavailable'
                    ) ?>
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
                    Total Paid
                </th>

                <th>

                    GH₵<?= number_format(
                        $order['amount_pesewas'] / 100,
                        2
                    ) ?>

                </th>

            </tr>

        </tfoot>

    </table>

    <p>
        <button
            type="button"
            onclick="window.print()"
        >
            Print Invoice
        </button>
    </p>

    <p>

        <a href="<?= e(url('index.php')) ?>">
            Continue Shopping
        </a>

    </p>

    <p>

        <a href="<?= e(url(
            'views/account/my_account.php'
        )) ?>">
            My Account
        </a>

    </p>

</section>

<?php

require_once __DIR__ . '/layout/footer.php';

?>