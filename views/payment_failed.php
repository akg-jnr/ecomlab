<?php

require_once __DIR__ . '/../core/core.php';

require_login();

$pageTitle = 'Payment Not Confirmed';

require_once __DIR__ . '/layout/header.php';

?>

<section class="payment-page">

    <h2>Payment Not Confirmed</h2>

    <p>
        We could not confirm or complete your payment.
    </p>

    <p>
        If Paystack indicated that your payment was
        successful, please do not pay again.
    </p>

    <p>
        Contact SHOPPN with your payment reference
        for assistance.
    </p>

    <p>
        If you cancelled your payment or no payment
        was made, you may return to your cart.
    </p>

    <p>

        <a href="<?= e(url('views/cart.php')) ?>">
            Return to Cart
        </a>

    </p>

    <p>

        <a href="<?= e(url('index.php')) ?>">
            Continue Shopping
        </a>

    </p>

</section>

<?php

require_once __DIR__ . '/layout/footer.php';

?>