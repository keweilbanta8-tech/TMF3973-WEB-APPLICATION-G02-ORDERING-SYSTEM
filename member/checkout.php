<?php
require __DIR__ . '/require_member.php';
require __DIR__ . '/cart-common.php';
require __DIR__ . '/reward-common.php';
header('Cache-Control: no-store');
$cart = cartRead($conn);
if (!$cart['count']) {
    $_SESSION['cart_message'] = 'Add an item before checking out.';
    header('Location: ../cart.html', true, 303);
    exit;
}
$_SESSION['checkout_signature'] = cartSignature($cart);
$message = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);
if ($cart['cart_changed']) $message = 'Some items are no longer available. Please review your updated order.';
$stmt = $conn->prepare('SELECT points_balance FROM loyalty_accounts WHERE userId=?');
$stmt->bind_param('i', $current_member_id);
$stmt->execute();
$pointsBalance = (int)($stmt->get_result()->fetch_assoc()['points_balance'] ?? 0);
$stmt->close();
$rewards = rewardReadAvailable($conn);
$selectedReward = filter_input(INPUT_GET, 'reward_id', FILTER_VALIDATE_INT) ?: 0;
$selectedDiscount = $selectedPoints = 0;
$_SESSION['checkout_rewards'] = [];
foreach ($rewards as $reward) {
    $id = (int)$reward['reward_id'];
    $_SESSION['checkout_rewards'][$id] = [$reward['reward_name'], (int)$reward['points_required'], (int)$reward['discount_value']];
    if ($id === $selectedReward && (int)$reward['points_required'] <= $pointsBalance) {
        $selectedDiscount = rewardDiscountCents($cart['member_total_cents'], (int)$reward['discount_value']);
        $selectedPoints = (int)$reward['points_required'];
    }
}
if (!$selectedDiscount) $selectedReward = $selectedPoints = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Checkout | Roast &amp; Run</title>
<link rel="stylesheet" href="../css/cart.css">
</head>
<body data-page="checkout">
<header><div class="wrap bar">
    <a class="logo" href="../index.php"><b>R&amp;R</b><span>Roast &amp; Run<small>Kuching</small></span></a>
    <nav id="nav"><a href="../index.php">Home</a><a href="../index.php#menu">Menu</a><a href="../index.php#promotions">Promotions</a><a href="orders.php">My Orders</a><a href="../account.html?tab=rewards">Rewards</a></nav>
    <div class="actions"><a class="icon" href="../cart.html" aria-label="Cart"><svg viewBox="0 0 24 24"><path d="M3 3h2l2.4 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 1.9-1.4L21 7H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg><i class="badge" id="badge"><?= $cart['count'] ?></i></a><a class="account" href="../account.html?tab=overview">My Account</a><button class="icon" id="toggle" aria-label="Toggle menu"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button></div>
</div></header>
<main>
    <p class="eyebrow">Your pickup order</p><h1>Checkout</h1>
    <?php if ($message): ?><p class="cart-message" role="status"><?= cartEscape($message) ?></p><?php endif; ?>
    <form class="layout" id="content" method="post" action="place_order.php">
        <input type="hidden" name="csrf" value="<?= cartEscape(cartToken()) ?>">
        <div class="card">
            <h2>Pickup details</h2>
            <label class="field">Full name<input name="customer" value="<?= cartEscape($user['Full_Name']) ?>" readonly></label>
            <label class="field">Email<input name="email" type="email" value="<?= cartEscape($user['Email']) ?>" readonly></label>
            <h2 style="margin-top:24px">Use points for a discount</h2>
            <p>Your balance: <strong><?= $pointsBalance ?> pts</strong>. Choose one reward per order. Points are deducted only when you confirm the order.</p>
            <label class="field">Discount reward
                <select name="reward_id" id="checkout-reward" data-subtotal="<?= $cart['member_total_cents'] ?>" data-balance="<?= $pointsBalance ?>">
                    <option value="0" data-percent="0" data-points="0">No reward</option>
                    <?php foreach ($rewards as $reward): ?>
                        <option value="<?= (int)$reward['reward_id'] ?>" data-percent="<?= (int)$reward['discount_value'] ?>" data-points="<?= (int)$reward['points_required'] ?>" <?= (int)$reward['reward_id'] === $selectedReward ? 'selected' : '' ?> <?= (int)$reward['points_required'] > $pointsBalance || rewardDiscountCents($cart['member_total_cents'], (int)$reward['discount_value']) === 0 ? 'disabled' : '' ?>><?= cartEscape($reward['reward_name']) ?> — <?= (int)$reward['discount_value'] ?>% off / <?= (int)$reward['points_required'] ?> pts<?= (int)$reward['points_required'] > $pointsBalance ? ' (not enough points)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <h2 style="margin-top:24px">Payment method</h2>
            <label class="pay"><input type="radio" name="method" value="Pay at Counter" checked><span><strong>Pay at Counter</strong><small>Pay when you collect your order.</small></span></label>
        </div>
        <aside class="card summary"><h2>Order summary</h2><div id="lines">
            <?php foreach ($cart['items'] as $item): ?><div class="line"><span><?= cartEscape($item['name']) ?> × <?= $item['quantity'] ?></span><b><?= cartMoney($item['member_cents'] * $item['quantity']) ?></b></div><?php endforeach; ?>
        </div>
        <div class="line"><span>Subtotal (Member Price)</span><b><?= cartMoney($cart['member_total_cents']) ?></b></div>
        <div class="line"><span>Reward discount</span><b id="reward-discount">−<?= cartMoney($selectedDiscount) ?></b></div>
        <div class="line"><span>Points to use</span><b id="reward-points"><?= $selectedPoints ?> pts</b></div>
        <div class="total"><span>Total to pay<br>Tax included</span><strong id="total" aria-live="polite"><?= cartMoney($cart['member_total_cents'] - $selectedDiscount) ?></strong></div>
        <p class="note" id="reward-estimate">After payment: <?= intdiv($cart['member_total_cents'] - $selectedDiscount, 100) ?> points earned.</p>
        <button class="primary" type="submit">Confirm Order</button></aside>
    </form>
</main>
<footer><div class="wrap foot"><div><a class="logo" href="../index.php"><b>R&amp;R</b><span>Roast &amp; Run<small>Kuching</small></span></a><p>Small-batch brews made for Kuching days. Grab a cup, get moving, and make every commute a little warmer.</p></div><div id="hours"><h3>Kiosk hours</h3><p>Mon–Fri · 7:00 AM–8:00 PM<br>Sat–Sun · 8:00 AM–9:00 PM<br>Jalan Song, Kuching, Sarawak</p></div><div><h3>Quick links</h3><a href="../index.php#menu">Our menu</a><a href="../account.html?tab=rewards">Member rewards</a><a href="#hours">Pickup information</a></div></div><div class="copy">© 2026 Roast &amp; Run. Proudly brewed in Kuching.</div></footer>
<script src="../js/cart.js"></script>
<script src="../js/checkout-rewards.js"></script>
</body></html>
