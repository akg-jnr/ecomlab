<?php

require_once __DIR__ . '/../../core/core.php';

require_login();

$pageTitle = 'My Account';

$customer_name = $_SESSION['customer_name'];

$customer_email = $_SESSION['customer_email'];

$account_type = is_admin()
    ? 'Administrator'
    : 'Customer';

/*
 * Generate profile initials from the customer's name.
 */

$name_parts = preg_split(
    '/\s+/u',
    trim($customer_name),
    -1,
    PREG_SPLIT_NO_EMPTY
);

$initials = '';

if (!empty($name_parts)) {

    $first_name = $name_parts[0];

    $last_name = count($name_parts) > 1
        ? $name_parts[count($name_parts) - 1]
        : '';

    if (function_exists('mb_substr')) {

        $initials = mb_substr($first_name, 0, 1);

        if ($last_name !== '') {
            $initials .= mb_substr($last_name, 0, 1);
        }

        $initials = mb_strtoupper($initials);

    } else {

        $initials = strtoupper(
            substr($first_name, 0, 1)
            . substr($last_name, 0, 1)
        );
    }
}

if ($initials === '') {
    $initials = 'U';
}

require __DIR__ . '/../layout/header.php';

?>

<div class="account-page">

    <div class="breadcrumb">

        <a href="<?= e(url('index.php')) ?>">
            Home
        </a>

        <span>/</span>

        <span>My Account</span>

    </div>

    <div class="page-heading">

        <h2>My Account</h2>

        <p>
            View your personal information
            and account details.
        </p>

    </div>

    <section class="profile-card">

        <div class="profile-banner">

            <div
                class="profile-avatar"
                aria-hidden="true"
            >
                <?= e($initials) ?>
            </div>

            <div class="profile-identity">

                <h3>
                    <?= e($customer_name) ?>
                </h3>

                <p>
                    Welcome to your SHOPPN account.
                </p>

                <span class="account-badge <?= is_admin() ? 'admin' : '' ?>">

                    <?= e($account_type) ?>

                </span>

            </div>

        </div>

        <div class="profile-content">

            <h3>Personal Information</h3>

            <p class="profile-description">

                Your registered account information
                is displayed below.

            </p>

            <dl class="profile-details">

                <div class="profile-field">

                    <dt>Full Name</dt>

                    <dd>
                        <?= e($customer_name) ?>
                    </dd>

                </div>

                <div class="profile-field">

                    <dt>Account Type</dt>

                    <dd>
                        <?= e($account_type) ?>
                    </dd>

                </div>

                <div class="profile-field full-width">

                    <dt>Email Address</dt>

                    <dd>
                        <?= e($customer_email) ?>
                    </dd>

                </div>

            </dl>

            <div class="account-actions">

                <a
                    class="btn-primary"
                    href="<?= e(url('index.php')) ?>"
                >
                    Continue Shopping
                </a>

                <a
                    class="btn-secondary"
                    href="<?= e(url('views/cart.php')) ?>"
                >
                    View Shopping Cart
                </a>

                <?php if (is_admin()): ?>

                    <a
                        class="btn-secondary"
                        href="<?= e(url('views/admin/index.php')) ?>"
                    >
                        Admin Dashboard
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>

</div>

<?php

require __DIR__ . '/../layout/footer.php';

?>