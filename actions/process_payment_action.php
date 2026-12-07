<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/paystack_client.php';
require_once __DIR__ . '/../controllers/CartController.php';

require_login();

$reference = $_GET['reference'] ?? '';

if (
    !is_string($reference) ||
    !preg_match('/^shoppn-[a-f0-9]{32}$/', $reference)
) {

    $_SESSION['error'] =
        'Invalid or missing payment reference.';

    redirect('views/payment_failed.php');
}

$customer_id = (int) $_SESSION['customer_id'];

$cartController = new CartController();

$pending = $_SESSION['pending_payments'][$reference]
    ?? null;

/*
 * Confirm that this payment belongs to
 * the currently logged-in customer.
 */

if (
    !is_array($pending) ||
    (int) $pending['customer'] !== $customer_id
) {

    $_SESSION['error'] =
        'This payment could not be matched to your account.';

    redirect('views/payment_failed.php');
}

$email = $pending['email'];

$ip = $pending['ip'];

$amount = (int) $pending['amount'];

$items = $pending['items'];

try {

    /*
     * Verify directly with Paystack.
     */

    $payment = paystack_request(
        'transaction/verify/'
        . rawurlencode($reference)
    );

    /*
     * Check the payment status.
     */

    if (
        ($payment['status'] ?? '') !== 'success'
    ) {

        throw new RuntimeException(
            'The payment was not successful.'
        );
    }

    /*
     * Check the transaction reference.
     */

    if (
        ($payment['reference'] ?? '') !== $reference
    ) {

        throw new RuntimeException(
            'Payment reference mismatch.'
        );
    }

    /*
     * Check the currency.
     */

    if (
        ($payment['currency'] ?? '') !== 'GHS'
    ) {

        throw new RuntimeException(
            'Payment currency mismatch.'
        );
    }

    /*
     * Check the exact amount paid.
     */

    $paidAmount = $payment['amount'] ?? null;

    if (
        !is_int($paidAmount) ||
        $paidAmount !== $amount
    ) {

        throw new RuntimeException(
            'Payment amount mismatch.'
        );
    }

    /*
     * Check the customer's email.
     */

    $paidEmail = $payment['customer']['email'] ?? '';

    if (
        !is_string($paidEmail) ||
        strcasecmp($paidEmail, $email) !== 0
    ) {

        throw new RuntimeException(
            'Payment customer mismatch.'
        );
    }

    /*
     * Record the verified order.
     */

    $result = $cartController->processPayment(
        $customer_id,
        $ip,
        $reference,
        $amount,
        $items
    );

    $order_id = (int) $result['id'];

    /*
     * Only send an email for a newly created order.
     */

    if (
        $result['new'] === true &&
        filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $subject = 'SHOPPN Order Confirmation';

        $message =
            "Thank you for your purchase.\n\n"
            . "Order ID: " . $order_id . "\n"
            . "Payment Reference: " . $reference . "\n"
            . "Total: GHS "
            . number_format($amount / 100, 2)
            . "\n\n"
            . "Your payment was successful.";

        $headers =
            "From: no-reply@shoppn.local\r\n";

        try {

            $sent = @mail(
                $email,
                $subject,
                $message,
                $headers
            );

            if (!$sent) {

                error_log(
                    'Order confirmation email failed: '
                    . $order_id
                );
            }

        } catch (Throwable $mailException) {

            error_log(
                $mailException->getMessage()
            );
        }
    }

    /*
     * Display the customer's invoice.
     */

    redirect(
        'views/payment_success.php?order_id='
        . $order_id
    );

} catch (Throwable $exception) {

    error_log(
        'Payment verification: '
        . $reference
        . ' - '
        . $exception->getMessage()
    );

    $_SESSION['error'] =
        'Your payment could not be confirmed or recorded. '
        . 'If you have already paid, do not pay again. '
        . 'Contact support with reference: '
        . $reference;

    redirect('views/payment_failed.php');
}