<?php require __DIR__ . '/receipt_data.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Receipt <?= cartEscape($receipt['receipt_number']) ?> | Roast &amp; Run</title>
<link rel="stylesheet" href="../css/cart.css">
</head>
<body data-page="receipt">
<header><div class="wrap bar">
    <a class="logo" href="../index.php"><b>R&amp;R</b><span>Roast &amp; Run<small>Kuching</small></span></a>
    <nav id="nav"><a href="../index.php">Home</a><a href="../index.php#menu">Menu</a><a href="../index.php#promotions">Promotions</a><a href="orders.php">My Orders</a><a href="../account.html?tab=rewards">Rewards</a></nav>
    <div class="actions"><a class="icon" href="../cart.html" aria-label="Cart"><svg viewBox="0 0 24 24"><path d="M3 3h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 7H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg><i class="badge" id="badge" <?= $cartCount ? '' : 'hidden' ?>><?= $cartCount ?></i></a><a class="account" href="../account.html?tab=overview">My Account</a><button class="icon" id="toggle" aria-label="Toggle menu"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button></div>
</div></header>
<main><div class="card receipt">
    <h1>Receipt</h1>
    <?php foreach ([
        'Receipt' => $receipt['receipt_number'], 'Order' => '#' . $receipt['order_id'],
        'Date and time' => $receipt['issued_at'], 'Name' => $receipt['customer_name'],
        'Email' => $receipt['customer_email'], 'Payment' => $receipt['payment_method'],
        'Status' => $receipt['payment_status']
    ] as $label => $value): ?><div class="line"><span><?= cartEscape($label) ?></span><b><?= cartEscape($value) ?></b></div><?php endforeach; ?>
    <div class="table"><table><thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Subtotal</th></tr></thead><tbody>
        <?php foreach ($items as $item): ?><tr><td><?= cartEscape($item['product_name']) ?></td><td><?= cartMoney(cartPriceCents($item['unit_price'])) ?></td><td><?= (int)$item['quantity'] ?></td><td><?= cartMoney(cartPriceCents($item['subtotal'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="line"><span>Subtotal before reward</span><b><?= cartMoney(cartPriceCents($receipt['order_total']) + cartPriceCents($receipt['discount_amount'])) ?></b></div>
    <?php if ((int)$receipt['reward_points_spent'] > 0): ?>
        <div class="line"><span><?= cartEscape($receipt['reward_name']) ?> (<?= (int)$receipt['reward_percent'] ?>% off)</span><b>−<?= cartMoney(cartPriceCents($receipt['discount_amount'])) ?></b></div>
        <div class="line"><span>Points used for discount</span><b><?= (int)$receipt['reward_points_spent'] ?> pts</b></div>
        <?php if ($receipt['returned_points'] !== null): ?><p class="note"><?= (int)$receipt['returned_points'] ?> redeemed points returned after cancellation.</p><?php endif; ?>
    <?php endif; ?>
    <div class="total"><span>Total to pay<br>Tax included</span><strong><?= cartMoney(cartPriceCents($receipt['total_amount'])) ?></strong></div>
    <?php if ($receipt['earned_points'] !== null): ?>
        <div class="line"><span>Points earned on this order</span><b>+<?= (int)$receipt['earned_points'] ?> pts</b></div>
    <?php elseif ($receipt['order_status'] === 'Cancelled'): ?>
        <p class="note">Cancelled orders do not earn loyalty points.</p>
    <?php elseif ($receipt['payment_status'] === 'Unpaid'): ?>
        <div class="line"><span>Estimated points after payment</span><b><?= $estimatedPoints ?> pts</b></div>
        <p class="note">Points will be added when staff confirm your payment. RM1 spent earns 1 point; RM17.90 earns 17 points.</p>
    <?php elseif ($estimatedPoints === 0): ?>
        <div class="line"><span>Points earned on this order</span><b>0 pts</b></div>
    <?php else: ?>
        <p class="note">No loyalty points are recorded for this order.</p>
    <?php endif; ?>
    <div class="line"><span>Current loyalty balance</span><b><?= $pointsBalance ?> pts</b></div>
    <?php if ($receipt['payment_status'] === 'Unpaid'): ?><p class="note">Payment is collected at the counter during pickup.</p><?php endif; ?>
    <button class="primary no-print" type="button" onclick="window.print()">Print receipt</button>
    <a class="primary no-print" href="orders.php">View my orders</a>
</div></main>
<footer><div class="wrap foot"><div><a class="logo" href="../index.php"><b>R&amp;R</b><span>Roast &amp; Run<small>Kuching</small></span></a><p>Small-batch brews made for Kuching days. Grab a cup, get moving, and make every commute a little warmer.</p></div><div id="hours"><h3>Kiosk hours</h3><p>Mon–Fri · 7:00 AM–8:00 PM<br>Sat–Sun · 8:00 AM–9:00 PM<br>Jalan Song, Kuching, Sarawak</p></div><div><h3>Quick links</h3><a href="../index.php#menu">Our menu</a><a href="../account.html?tab=rewards">Member rewards</a><a href="#hours">Pickup information</a></div></div><div class="copy">© 2026 Roast &amp; Run. Proudly brewed in Kuching.</div></footer>
<script src="../js/cart.js"></script>
</body></html>
