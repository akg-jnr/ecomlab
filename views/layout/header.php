<?php

require_once __DIR__ . '/../../core/core.php';

require_once __DIR__
    . '/../../controllers/CartController.php';

$cartCount = 0;

try {

    $cartController = new CartController();

    $cartIp = $cartController->getUserIp();

    $cartCount = $cartController->getCartCount(
        $cartIp
    );

} catch (PDOException $exception) {

    error_log($exception->getMessage());

    $cartCount = 0;
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= e($pageTitle ?? 'SHOPPN') ?>
    </title>

    <link
        rel="stylesheet"
        href="<?= e(url('css/style.css')) ?>"
    >

    <script
        src="<?= e(url('js/customer.js')) ?>"
        defer
    ></script>

    <script
        src="<?= e(url('js/validate.js')) ?>"
        defer
    ></script>

</head>

<body>

<header>

    <div class="header-container">

        <div class="header-top">

            <h1>

                <a
                    class="brand-logo"
                    href="<?= e(url('index.php')) ?>"
                >
                    SHOPP<span>N</span>
                </a>

            </h1>

            <nav aria-label="Main navigation">

                <a href="<?= e(url('index.php')) ?>">
                    Home
                </a>

                <a
                    class="nav-cart"
                    href="<?= e(url('views/cart.php')) ?>"
                >
                    Cart (<?= (int) $cartCount ?>)
                </a>

                <?php if (is_logged_in()): ?>

                    <span class="nav-welcome">

                        Welcome,
                        <?= e($_SESSION['customer_name']) ?>

                    </span>

                    <a
                        class="nav-account"
                        href="<?= e(url(
                            'views/account/my_account.php'
                        )) ?>"
                    >
                        My Account
                    </a>

                    <form
                        action="<?= e(url('logout.php')) ?>"
                        method="post"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrf_token()) ?>"
                        >

                        <button
                            type="submit"
                            class="logout-button"
                        >
                            Logout
                        </button>

                    </form>

                <?php else: ?>

                    <a href="<?= e(url('views/register.php')) ?>">
                        Register
                    </a>

                    <a
                        class="nav-account"
                        href="<?= e(url('views/login.php')) ?>"
                    >
                        Login
                    </a>

                <?php endif; ?>

            </nav>

        </div>

        <?php if (is_admin()): ?>

            <nav
                class="admin-navigation"
                aria-label="Administrator navigation"
            >

                <a href="<?= e(url('views/admin/index.php')) ?>">
                    Dashboard
                </a>

                <a href="<?= e(url('views/customers.php')) ?>">
                    Customers
                </a>

                <a href="<?= e(url('views/admin/brand.php')) ?>">
                    Brands
                </a>

                <a href="<?= e(url('views/admin/category.php')) ?>">
                    Categories
                </a>

                <a href="<?= e(url('views/admin/product.php')) ?>">
                    Products
                </a>

            </nav>

        <?php endif; ?>

        <form
            class="search-form"
            action="<?= e(url('index.php')) ?>"
            method="get"
        >

            <label for="search-products">
                Search products
            </label>

            <input
                id="search-products"
                type="search"
                name="q"
                placeholder="What are you looking for?"
                value="<?= e(
                    is_string($_GET['q'] ?? null)
                        ? $_GET['q']
                        : ''
                ) ?>"
            >

            <button type="submit">
                Search
            </button>

        </form>

    </div>

</header>

<?php foreach (['error', 'success'] as $messageType): ?>

    <?php if (isset($_SESSION[$messageType])): ?>

        <p
            class="<?= e($messageType) ?>"
            role="<?= $messageType === 'error'
                ? 'alert'
                : 'status' ?>"
        >

            <?= e($_SESSION[$messageType]) ?>

        </p>

        <?php unset($_SESSION[$messageType]); ?>

    <?php endif; ?>

<?php endforeach; ?>

<main>