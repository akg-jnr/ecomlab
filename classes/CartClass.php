<?php

require_once __DIR__ . '/../core/db_class.php';

class CartClass extends Database
{
    /**
     * Add a product to the guest cart.
     *
     * The cart belongs to an IP address rather than a customer account.
     */
    public function addToCart($product_id, $ip)
    {
        $product_id = (int) $product_id;

        /*
         * First check whether this product is already in this IP's cart.
         */
        $sql = "SELECT *
                FROM cart
                WHERE p_id = ?
                  AND ip_add = ?";

        $existing = $this->fetchOne($sql, [$product_id, $ip]);

        /*
         * If it is already there, increase the quantity by 1.
         */
        if ($existing) {
            $sql = "UPDATE cart
                    SET qty = qty + 1
                    WHERE p_id = ?
                      AND ip_add = ?";

            return $this->execute($sql, [$product_id, $ip]);
        }

        /*
         * Otherwise create a new cart row.
         */
        $sql = "INSERT INTO cart (p_id, ip_add, qty)
                VALUES (?, ?, 1)";

        return $this->execute($sql, [$product_id, $ip]);
    }


    /**
     * Get every item belonging to one guest cart.
     *
     * JOIN is used so that we can display the product information
     * instead of only the product ID.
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

        return $this->execute($sql, [$product_id, $ip]);
    }


    /**
     * Change the quantity of one cart product.
     */
    public function updateQty($product_id, $new_qty, $ip)
    {
        $product_id = (int) $product_id;
        $new_qty = (int) $new_qty;

        /*
         * Task 12 specifically requires quantity >= 1.
         */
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
}