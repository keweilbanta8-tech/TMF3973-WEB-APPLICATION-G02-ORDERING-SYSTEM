<?php
require __DIR__ . '/order-common.php';

// The URL and the displayed order number both use Kahou's numeric order_id.
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);
$order = null;
$items = [];
$loadError = false;

if (!$orderId) {
    http_response_code(400);
} else {
    try {
        // Check ownership in the query, before reading any item details.
        $stmt = $conn->prepare(
            'SELECT order_id, created_at, order_status,
                    payment_method, payment_status, total_amount
             FROM orders WHERE order_id = ? AND customer_id = ?'
        );
        $stmt->bind_param('ii', $orderId, $userId);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            // Use the same response for an unknown order and another user's order.
            http_response_code(404);
        } else {
            $stmt = $conn->prepare(
                'SELECT product_name, quantity, unit_price, subtotal
                 FROM order_items WHERE order_id = ? ORDER BY order_item_id'
            );
            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
        }
    } catch (mysqli_sql_exception $error) {
        error_log('UI-06 order detail query failed: ' . $error->getMessage());
        http_response_code(503);
        $loadError = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roast &amp; Run | <?= $order && !$loadError ? 'Order #' . (int) $order['order_id'] : 'Order Details' ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/orders.css">
    <script src="../js/orders.js" defer></script>
</head>
<body class="orders-page">

    <!-- Shared Sticky Header (reuses style.css) -->
    <header class="navbar" id="site-header">
        <div class="nav-container">
            <a href="../index.html" class="logo" aria-label="Roast and Run home">
                <span class="logo-circle">R&amp;R</span>
                <span class="logo-text">
                    <span class="logo-title">Roast &amp; Run</span>
                    <span class="logo-sub">Kuching</span>
                </span>
            </a>

            <nav class="nav-links" aria-label="Main navigation">
                <a href="../index.html">Home</a>
                <a href="../index.html#menu">Menu</a>
                <a href="../index.html#promotions">Promotions</a>
                <a href="orders.php" class="active" aria-current="page">My Orders</a>
                <a href="../account.html?tab=rewards">Rewards</a>
            </nav>

            <div class="nav-actions">
                <a href="#" class="cart-btn" aria-label="Cart with 2 items">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 7H6" />
                        <circle cx="10" cy="20" r="1" />
                        <circle cx="18" cy="20" r="1" />
                    </svg>
                    <span class="cart-badge" aria-hidden="true">2</span>
                </a>
                <a href="../account.html?tab=overview" class="account-btn desktop-only-btn">My Account</a>
                <button
                    type="button"
                    id="mobile-menu-toggle"
                    class="mobile-menu-btn"
                    aria-label="Toggle menu"
                    aria-controls="mobile-navigation"
                    aria-expanded="false"
                >
                    <svg id="menu-icon-bars" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <svg id="menu-icon-close" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                        <path d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Collapsible Navigation -->
        <nav id="mobile-navigation" class="mobile-nav" aria-label="Mobile navigation" hidden>
            <a href="../index.html">Home</a>
            <a href="../index.html#menu">Menu</a>
            <a href="../index.html#promotions">Promotions</a>
            <a href="orders.php" class="active" aria-current="page">My Orders</a>
            <a href="../account.html?tab=rewards">Rewards</a>
            <a href="../account.html?tab=overview" class="mobile-account-btn">My Account</a>
        </nav>
    </header>

    <main class="orders-main" aria-labelledby="order-detail-title">
        <div class="orders-container">
            <a href="orders.php" class="back-link-btn">← Back to all orders</a>
            <?php if ($order && !$loadError): ?>
                <a href="receipt.php?id=<?= (int)$orderId ?>" class="back-link-btn">View receipt &amp; points →</a>
            <?php endif; ?>
            <header class="orders-heading">
                <p class="section-eyebrow">Your order</p>
                <h1 class="section-heading" id="order-detail-title">Order Details</h1>
                <p class="section-sub">View the items, payment information and pickup status for your selected order.</p>
            </header>

            <?php if ($loadError): ?>
            <section class="dash-card empty-state mt-6" id="order-error" role="alert">
                <h2>Unable to load order</h2>
                <p>Please try again later.</p>
            </section>
            <?php elseif ($order): ?>
            <section class="dash-card detail-card mt-6" id="order-detail-view" aria-labelledby="detail-order-id">
                <div class="detail-top">
                    <div>
                        <h2 class="detail-order-heading" id="detail-order-id">Order #<?= (int) $order['order_id'] ?></h2>
                        <p class="section-sub" id="detail-placed-at">Placed on <?= escapeHtml(date('d M Y, g:i A', strtotime($order['created_at']))) ?></p>
                    </div>
                    <div id="detail-status"><span class="status-badge <?= $statusClasses[$order['order_status']] ?? '' ?>"><?= escapeHtml($order['order_status']) ?></span></div>
                </div>

                <div role="region" aria-label="Order items table, scroll horizontally if needed" tabindex="0" class="scroll-table mt-8">
                    <table class="detail-items-table">
                        <caption class="sr-only">Items in this order</caption>
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col" class="text-center">Quantity</th>
                                <th scope="col" class="text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="detail-items-body">
                            <?php foreach ($items as $item): ?>
                            <tr>
                                <th scope="row" class="item-name-cell"><?= escapeHtml($item['product_name']) ?></th>
                                <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                <td class="text-right"><?= formatMoney($item['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <dl class="detail-summary-box">
                    <div>
                        <dt class="detail-label">Total amount</dt>
                        <dd class="detail-value" id="detail-total"><?= formatMoney($order['total_amount']) ?></dd>
                    </div>
                    <div>
                        <dt class="detail-label">Payment method</dt>
                        <dd class="detail-value" id="detail-method"><?= escapeHtml($order['payment_method']) ?></dd>
                    </div>
                    <div>
                        <dt class="detail-label">Payment status</dt>
                        <dd class="detail-value" id="detail-payment-status"><?= escapeHtml($order['payment_status']) ?></dd>
                    </div>
                </dl>
                <?php if ($order['payment_method'] === 'Pay at Counter'): ?>
                    <p class="pickup-pay-note">Payment is collected at the counter during pickup.</p>
                <?php endif; ?>
            </section>

            <?php else: ?>
            <section class="dash-card empty-state mt-6" id="order-not-found" aria-labelledby="not-found-title">
                <h2 id="not-found-title">Order not found</h2>
                <p>Please return to your order list and select an order to view its details.</p>
            </section>
            <?php endif; ?>
        </div>
    </main>

    <!-- Shared Footer (reuses style.css) -->
    <footer class="footer">
        <div class="container footer-grid">
            <div>
                <a href="../index.html" class="logo footer-logo" aria-label="Roast and Run home">
                    <span class="logo-circle">R&amp;R</span>
                    <span class="logo-text">
                        <span class="logo-title">Roast &amp; Run</span>
                        <span class="logo-sub">Kuching</span>
                    </span>
                </a>
                <p class="footer-desc">
                    Small-batch brews made for Kuching days. Grab a cup, get moving, and make every commute a little warmer.
                </p>
            </div>

            <div id="kiosk-hours" class="kiosk-hours-anchor">
                <h3>Kiosk hours</h3>
                <p class="footer-hours">
                    <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7v5l3 2" />
                    </svg>
                    <span>
                        Mon–Fri · 7:00 AM–8:00 PM<br>
                        Sat–Sun · 8:00 AM–9:00 PM
                    </span>
                </p>
                <p class="footer-address">Jalan Song, Kuching, Sarawak</p>
            </div>

            <div>
                <h3>Quick links</h3>
                <ul class="footer-links">
                    <li><a href="../index.html#menu">Our menu</a></li>
                    <li><a href="../account.html?tab=rewards">Member rewards</a></li>
                    <li><a href="#kiosk-hours">Pickup information</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            © 2026 Roast &amp; Run. Proudly brewed in Kuching.
        </div>
    </footer>

</body>
</html>
