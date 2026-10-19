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
     *
     * Guest carts are identified using the IP address.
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
}