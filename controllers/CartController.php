<?php

require_once __DIR__ . '/../classes/CartClass.php';

class CartController
{
    private $cartModel;

    public function __construct()
    {
        $this->cartModel = new CartClass();
    }


    /**
     * Return the current visitor's IP address.
     */
    public function getUserIp()
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }


    public function addToCart($product_id, $ip)
    {
        return $this->cartModel->addToCart(
            $product_id,
            $ip
        );
    }


    public function getCartItems($ip)
    {
        return $this->cartModel->getCartItems($ip);
    }


    public function removeFromCart($product_id, $ip)
    {
        return $this->cartModel->removeFromCart(
            $product_id,
            $ip
        );
    }


    public function updateQty($product_id, $new_qty, $ip)
    {
        return $this->cartModel->updateQty(
            $product_id,
            $new_qty,
            $ip
        );
    }


    public function getCartCount($ip)
    {
        return $this->cartModel->getCartCount($ip);
    }


    // ==========================================
    // TASK 13: PAYMENT INTEGRATION
    // ==========================================


    /**
     * Capture the cart before payment.
     */
    public function snapshot($ip)
    {
        return $this->cartModel->snapshot($ip);
    }


    /**
     * Record a verified payment.
     */
    public function processPayment(
        $customer_id,
        $ip,
        $reference,
        $amount,
        $items
    ) {
        return $this->cartModel->processPayment(
            $customer_id,
            $ip,
            $reference,
            $amount,
            $items
        );
    }


    /**
     * Retrieve an order belonging to a customer.
     */
    public function getOrderById($order_id, $customer_id)
    {
        return $this->cartModel->getOrderById(
            $order_id,
            $customer_id
        );
    }


    /**
     * Retrieve products belonging to an order.
     */
    public function getOrderItems($order_id, $customer_id)
    {
        return $this->cartModel->getOrderItems(
            $order_id,
            $customer_id
        );
    }
}