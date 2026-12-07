<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack_client.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

post_only();

check_csrf('views/payment.php');

$config = require __DIR__ . '/../core/paystack_config.php';

$cartController = new CartController();

$customer_id = (int) $_SESSION['customer_id'];

$email = $_SESSION['customer_email'];

$ip = $cartController->getUserIp();

try {

    if (
        $customer_id < 1 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        throw new RuntimeException(
            'Invalid customer account.'
        );
    }

    /*
     * Save the cart contents before payment.
     */

    $items = $cartController->snapshot($ip);

    if (empty($items)) {

        $_SESSION['error'] = 'Your cart is empty.';

        redirect('views/cart.php');
    }

    /*
     * Calculate the amount in pesewas.
     */

    $amount = 0;

    foreach ($items as $item) {

        if ($item['qty'] < 1 || $item['unit'] < 0) {
            throw new RuntimeException(
                'Invalid cart item.'
            );
        }

        $amount += $item['qty'] * $item['unit'];
    }

    if ($amount <= 0) {

        throw new RuntimeException(
            'Invalid payment amount.'
        );
    }

    /*
     * Generate a unique payment reference.
     */

    $reference = 'shoppn-'
        . bin2hex(random_bytes(16));

    /*
     * Initialize the transaction with Paystack.
     */

    $payment = paystack_request(
        'transaction/initialize',
        [
            'email' => $email,

            'amount' => $amount,

            'currency' => 'GHS',

            'reference' => $reference,

            'callback_url' => $config['callback_url']
        ]
    );

    if (
        ($payment['reference'] ?? '') !== $reference
    ) {
        throw new RuntimeException(
            'Invalid payment reference returned.'
        );
    }

    $authorization_url =
        $payment['authorization_url'] ?? '';

    /*
     * Only redirect to Paystack's checkout.
     */

    $url_parts = parse_url($authorization_url);

    if (
        ($url_parts['scheme'] ?? '') !== 'https' ||
        ($url_parts['host'] ?? '') !== 'checkout.paystack.com'
    ) {

        throw new RuntimeException(
            'Invalid Paystack checkout URL.'
        );
    }

    /*
     * Store the pending payment in the session.
     */

    $_SESSION['pending_payments'][$reference] = [

        'customer' => $customer_id,

        'email' => $email,

        'ip' => $ip,

        'amount' => $amount,

        'items' => $items
    ];

    /*
     * Save the session before leaving SHOPPN.
     */

    session_write_close();

    header(
        'Location: ' . $authorization_url,
        true,
        303
    );

    exit;

} catch (Throwable $exception) {

    error_log(
        'Payment initialization: '
        . $exception->getMessage()
    );

    $_SESSION['error'] =
        'Your payment could not be started. Please try again.';

    redirect('views/payment_failed.php');
}