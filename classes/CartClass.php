<?php

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    /**
     * Add a product to the guest cart.
     */
    public function addToCart($product_id, $ip)
    {
        $product_id = (int) $product_id;

        $sql = "SELECT *
                FROM cart
                WHERE p_id = ?
                  AND ip_add = ?";

        $existing = $this->fetchOne(
            $sql,
            [$product_id, $ip]
        );

        if ($existing) {
            $sql = "UPDATE cart
                    SET qty = qty + 1
                    WHERE p_id = ?
                      AND ip_add = ?";

            return $this->execute(
                $sql,
                [$product_id, $ip]
            );
        }

        $sql = "INSERT INTO cart
                    (p_id, ip_add, qty)
                VALUES (?, ?, 1)";

        return $this->execute(
            $sql,
            [$product_id, $ip]
        );
    }


    /**
     * Get every item belonging to one guest cart.
     */
    public function getCartItems($ip)
    {
        $sql = "SELECT
                    cart.p_id,
                    cart.ip_add,
                    cart.qty,
                    products.product_id,
                    products.product_title,
                    products.product_price,
                    products.product_image
                FROM cart
                JOIN products
                    ON cart.p_id = products.product_id
                WHERE cart.ip_add = ?
                ORDER BY products.product_id DESC";

        return $this->fetchAll($sql, [$ip]);
    }


    /**
     * Remove one product from the cart.
     */
    public function removeFromCart($product_id, $ip)
    {
        $product_id = (int) $product_id;

        $sql = "DELETE FROM cart
                WHERE p_id = ?
                  AND ip_add = ?";

        return $this->execute(
            $sql,
            [$product_id, $ip]
        );
    }


    /**
     * Change the quantity of one cart product.
     */
    public function updateQty($product_id, $new_qty, $ip)
    {
        $product_id = (int) $product_id;
        $new_qty = (int) $new_qty;

        if ($new_qty < 1) {
            return false;
        }

        $sql = "UPDATE cart
                SET qty = ?
                WHERE p_id = ?
                  AND ip_add = ?";

        return $this->execute(
            $sql,
            [$new_qty, $product_id, $ip]
        );
    }


    /**
     * Count the total number of units in the cart.
     */
    public function getCartCount($ip)
    {
        $sql = "SELECT COALESCE(SUM(qty), 0) AS total_items
                FROM cart
                WHERE ip_add = ?";

        $result = $this->fetchOne($sql, [$ip]);

        return (int) ($result['total_items'] ?? 0);
    }


    // ==========================================
    // TASK 13: PAYMENT INTEGRATION
    // ==========================================


    /**
     * Capture the cart before payment begins.
     */
    public function snapshot($ip)
    {
        $items = [];

        foreach ($this->getCartItems($ip) as $row) {

            $items[] = [
                'id' => (int) $row['product_id'],

                'qty' => (int) $row['qty'],

                'unit' => (int) round(
                    (float) $row['product_price'] * 100
                )
            ];
        }

        return $items;
    }


    /**
     * Record a verified Paystack payment.
     *
     * The amount is measured in pesewas.
     */
    public function processPayment(
        $customer_id,
        $ip,
        $reference,
        $amount,
        $items
    ) {
        $customer_id = (int) $customer_id;
        $amount = (int) $amount;

        $pdo = $this->getConnection();

        try {

            $pdo->beginTransaction();


            /*
             * Check whether the payment has already
             * been recorded.
             */
            $sql = "SELECT order_id, customer_id
                    FROM orders
                    WHERE payment_reference = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([$reference]);

            $existing = $stmt->fetch(PDO::FETCH_ASSOC);


            if ($existing) {

                if (
                    (int) $existing['customer_id']
                    !== $customer_id
                ) {
                    throw new Exception(
                        'Invalid customer.'
                    );
                }

                $pdo->commit();

                return [
                    'id' => (int) $existing['order_id'],
                    'new' => false
                ];
            }


            /*
             * Check that the cart is not empty.
             */
            if (empty($items)) {
                throw new Exception('Cart is empty.');
            }


            /*
             * Calculate the expected amount.
             */
            $expected_amount = 0;

            foreach ($items as $item) {

                if (
                    $item['qty'] < 1 ||
                    $item['unit'] < 0
                ) {
                    throw new Exception(
                        'Invalid cart item.'
                    );
                }

                $expected_amount +=
                    $item['qty'] * $item['unit'];
            }


            /*
             * Confirm the verified payment amount.
             */
            if (
                $amount < 1 ||
                $expected_amount !== $amount
            ) {
                throw new Exception(
                    'Payment amount mismatch.'
                );
            }


            /*
             * Generate an invoice number.
             */
            $invoice_no = random_int(100000, 999999);


            /*
             * Insert the completed order.
             */
            $sql = "INSERT INTO orders
                        (
                            customer_id,
                            invoice_no,
                            order_date,
                            order_status,
                            created_at,
                            payment_reference,
                            amount_pesewas
                        )
                    VALUES
                        (
                            ?,
                            ?,
                            NOW(),
                            'paid',
                            NOW(),
                            ?,
                            ?
                        )";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $customer_id,
                $invoice_no,
                $reference,
                $amount
            ]);


            /*
             * Retrieve the new order ID.
             */
            $order_id = (int) $pdo->lastInsertId();


            /*
             * Save each purchased product.
             */
            $sql = "INSERT INTO orderdetails
                        (
                            order_id,
                            product_id,
                            qty,
                            unit_price_pesewas
                        )
                    VALUES (?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            foreach ($items as $item) {

                $stmt->execute([
                    $order_id,
                    $item['id'],
                    $item['qty'],
                    $item['unit']
                ]);
            }


            /*
             * Remove only the purchased quantities
             * from the cart.
             */
            foreach ($items as $item) {

                $sql = "DELETE FROM cart
                        WHERE ip_add = ?
                          AND p_id = ?
                          AND qty <= ?";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $ip,
                    $item['id'],
                    $item['qty']
                ]);


                $sql = "UPDATE cart
                        SET qty = qty - ?
                        WHERE ip_add = ?
                          AND p_id = ?";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $item['qty'],
                    $ip,
                    $item['id']
                ]);
            }


            /*
             * Save all database changes.
             */
            $pdo->commit();


            /*
             * Return the order ID and indicate
             * that a new order was created.
             */
            return [
                'id' => $order_id,
                'new' => true
            ];


        } catch (Throwable $exception) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }


            /*
             * Handle a duplicate payment request
             * that may have been processed already.
             */
            $sql = "SELECT order_id, customer_id
                    FROM orders
                    WHERE payment_reference = ?";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([$reference]);

            $existing = $stmt->fetch(PDO::FETCH_ASSOC);


            if (
                $existing &&
                (int) $existing['customer_id']
                    === $customer_id
            ) {
                return [
                    'id' => (int) $existing['order_id'],
                    'new' => false
                ];
            }

            throw $exception;
        }
    }


    /**
     * Retrieve an order belonging to a customer.
     */
    public function getOrderById(
        $order_id,
        $customer_id
    ) {
        $sql = "SELECT *
                FROM orders
                WHERE order_id = ?
                  AND customer_id = ?";

        return $this->fetchOne(
            $sql,
            [$order_id, $customer_id]
        );
    }


    /**
     * Retrieve all purchased products
     * belonging to an order.
     */
    public function getOrderItems(
        $order_id,
        $customer_id
    ) {
        $sql = "SELECT
                    orderdetails.*,
                    products.product_title
                FROM orderdetails
                JOIN orders
                    ON orders.order_id =
                       orderdetails.order_id
                LEFT JOIN products
                    ON products.product_id =
                       orderdetails.product_id
                WHERE orders.order_id = ?
                  AND orders.customer_id = ?";

        return $this->fetchAll(
            $sql,
            [$order_id, $customer_id]
        );
    }
}