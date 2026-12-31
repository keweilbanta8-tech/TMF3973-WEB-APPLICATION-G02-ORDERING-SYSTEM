<?php
require __DIR__ . '/order-common.php';

// Read only the orders owned by the customer identified by login session.
$orders = [];
$completedCount = 0;
$loadError = false;
try {
    $stmt = $conn->prepare(
        'SELECT order_id, created_at, order_status, total_amount
         FROM orders WHERE customer_id = ?
         ORDER BY created_at DESC, order_id DESC'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($orders as $order) {
        if ($order['order_status'] === 'Completed') $completedCount++;
    }
} catch (mysqli_sql_exception $error) {
    error_log('UI-06 order list query failed: ' . $error->getMessage());
    http_response_code(503);
    $loadError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roast &amp; Run | My Orders</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/orders.css">
    <script src="../js/orders.js" defer></script>
</head>
<body class="orders-page">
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

    <main class="orders-main" aria-labelledby="orders-title">
        <div class="orders-container">
            <header class="orders-heading">
                <p class="section-eyebrow">Order history</p>
                <h1 class="section-heading" id="orders-title">My Orders</h1>
                <p class="section-sub">View your current and past orders, including order details and pickup status.</p>
                <?php if (!$loadError): ?>
                    <p class="orders-count-note" id="orders-count-note" role="status"><?= count($orders) ?> total orders · <?= $completedCount ?> completed</p>
                <?php endif; ?>
            </header>

            <?php if ($loadError): ?>
            <section class="dash-card empty-state mt-6" id="orders-error" role="alert">
                <h2>Unable to load orders</h2>
                <p>Please try again later.</p>
            </section>
            <?php elseif ($orders): ?>
            <div class="dash-card mt-6" id="orders-table-card">
                <div role="region" aria-label="Order history table, scroll horizontally if needed" tabindex="0" class="scroll-table rounded-inherit">
                    <table class="data-table orders-table">
                        <caption class="sr-only">Your orders and their current pickup status</caption>
                        <thead>
                            <tr>
                                <th scope="col">Order ID</th>
                                <th scope="col">Date &amp; time</th>
                                <th scope="col">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col">Details</th>
                            </tr>
                        </thead>
                        <tbody id="orders-table-body">
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <th scope="row" class="order-id-cell" data-label="Order ID">Order #<?= (int) $order['order_id'] ?></th>
                                <td class="muted-cell" data-label="Date &amp; time"><?= escapeHtml(date('d M Y, g:i A', strtotime($order['created_at']))) ?></td>
                                <td class="order-total-cell" data-label="Total"><?= formatMoney($order['total_amount']) ?></td>
                                <td data-label="Status"><span class="status-badge <?= $statusClasses[$order['order_status']] ?? '' ?>"><?= escapeHtml($order['order_status']) ?></span></td>
                                <td><a class="text-link-btn" href="order-detail.php?id=<?= (int) $order['order_id'] ?>" aria-label="View order <?= (int) $order['order_id'] ?>">View details →</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php else: ?>
            <section class="dash-card empty-state mt-6" id="orders-empty" aria-labelledby="empty-title">
                <h2 id="empty-title">No orders yet</h2>
                <p>Your orders will appear here after you place an order.</p>
                <a href="../index.html#menu" class="text-link-btn">Explore the menu →</a>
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
