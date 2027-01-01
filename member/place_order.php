<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('POST request required.');
}
require __DIR__ . '/require_member.php';
require __DIR__ . '/cart-common.php';
require __DIR__ . '/reward-common.php';
cartCheckToken();
if (($_POST['method'] ?? '') !== 'Pay at Counter') {
    http_response_code(400);
    exit('Please select Pay at Counter.');
}

$inTransaction = false;
try {
    $conn->begin_transaction();
    $inTransaction = true;
    // Lock the selected menu rows while calculating and saving the final prices.
    $cart = cartRead($conn, true, false);
    if (!$cart['count'] || $cart['cart_changed']) {
        $conn->rollback();
        $inTransaction = false;
        $_SESSION['cart_message'] = 'Your cart has changed. Please review it before ordering.';
        header('Location: ../cart.html', true, 303);
        exit;
    }
    if (!isset($_SESSION['checkout_signature']) || !hash_equals($_SESSION['checkout_signature'], cartSignature($cart))) {
        $conn->rollback();
        $inTransaction = false;
        $_SESSION['cart_message'] = 'Your cart or its prices have changed. Please review your order and confirm again.';
        header('Location: checkout.php', true, 303);
        exit;
    }
    if ($cart['member_total_cents'] > 9999999999) throw new RuntimeException('Order total is too large.');
    $rewardId = filter_var($_POST['reward_id'] ?? 0, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
    if ($rewardId === false) throw new DomainException('Please choose a valid reward.');
    $rewardName = null;
    $rewardPercent = $rewardPoints = $discountCents = $loyaltyId = 0;
    if ($rewardId > 0) {
        $stmt = $conn->prepare('SELECT reward_name,points_required,discount_value FROM loyalty_rewards WHERE reward_id=? AND is_active=1 FOR UPDATE');
        $stmt->bind_param('i', $rewardId);
        $stmt->execute();
        $reward = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$reward || ($_SESSION['checkout_rewards'][$rewardId] ?? null) !== [$reward['reward_name'], (int)$reward['points_required'], (int)$reward['discount_value']]) {
            throw new DomainException('This reward has changed or is unavailable. Please review checkout again.');
        }
        $stmt = $conn->prepare('SELECT loyalty_id,points_balance FROM loyalty_accounts WHERE userId=? FOR UPDATE');
        $stmt->bind_param('i', $current_member_id);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $rewardName = $reward['reward_name'];
        $rewardPercent = (int)$reward['discount_value'];
        $rewardPoints = (int)$reward['points_required'];
        if (!$account || $rewardPoints < 1 || (int)$account['points_balance'] < $rewardPoints) {
            throw new DomainException('You do not have enough points for this reward.');
        }
        $loyaltyId = (int)$account['loyalty_id'];
        $discountCents = rewardDiscountCents($cart['member_total_cents'], $rewardPercent);
        if (!$discountCents) throw new DomainException('This reward does not reduce your order total.');
    } else {
        $rewardId = null;
    }
    $discountAmount = cartDecimal($discountCents);
    $total = cartDecimal($cart['member_total_cents'] - $discountCents);
    $name = $user['Full_Name'];
    $email = $user['Email'];
    $stmt = $conn->prepare("INSERT INTO orders (customer_id,customer_name,total_amount,order_status,payment_method,payment_status,reward_id,reward_name,reward_percent,reward_points_spent,discount_amount) VALUES (?,?,?,'Pending','Pay at Counter','Unpaid',?,?,?,?,?)");
    $stmt->bind_param('issisiis', $current_member_id, $name, $total, $rewardId, $rewardName, $rewardPercent, $rewardPoints, $discountAmount);
    $stmt->execute();
    $orderId = $conn->insert_id;
    $stmt->close();

    if ($rewardPoints > 0) {
        $stmt = $conn->prepare('UPDATE loyalty_accounts SET points_balance=points_balance-? WHERE loyalty_id=?');
        $stmt->bind_param('ii', $rewardPoints, $loyaltyId);
        $stmt->execute();
        $stmt->close();
        $pointsChange = -$rewardPoints;
        $reason = 'Redeemed ' . $rewardPercent . '% discount for order #' . $orderId;
        $stmt = $conn->prepare("INSERT INTO loyalty_transactions (loyalty_id,points_change,reason,order_id,entry_type) VALUES (?,?,?,?,'redeem')");
        $stmt->bind_param('iisi', $loyaltyId, $pointsChange, $reason, $orderId);
        $stmt->execute();
        $stmt->close();
    }

    $stmt = $conn->prepare('INSERT INTO order_items (order_id,product_name,quantity,unit_price,subtotal) VALUES (?,?,?,?,?)');
    foreach ($cart['items'] as $item) {
        $unitPrice = cartDecimal($item['member_cents']);
        $subtotal = cartDecimal($item['member_cents'] * $item['quantity']);
        $stmt->bind_param('isiss', $orderId, $item['name'], $item['quantity'], $unitPrice, $subtotal);
        $stmt->execute();
    }
    $stmt->close();

    $date = $conn->query("SELECT DATE_FORMAT(CURRENT_TIMESTAMP, '%Y%m%d')")->fetch_row()[0];
    $receiptNumber = 'RCP-' . $date . '-' . $orderId;
    $stmt = $conn->prepare('INSERT INTO receipts (order_id,receipt_number,customer_name,customer_email,total_amount) VALUES (?,?,?,?,?)');
    $stmt->bind_param('issss', $orderId, $receiptNumber, $name, $email, $total);
    $stmt->execute();
    $stmt->close();
    $conn->commit();
    $inTransaction = false;

    // Clear the cart only after all three tables have been saved successfully.
    $_SESSION['cart'] = [];
    unset($_SESSION['checkout_signature'], $_SESSION['checkout_rewards']);
    header('Location: receipt.php?id=' . $orderId, true, 303);
    exit;
} catch (Throwable $error) {
    if ($inTransaction) $conn->rollback();
    error_log('Order creation failed: ' . $error->getMessage());
    $_SESSION['cart_message'] = $error instanceof DomainException ? $error->getMessage() : 'We could not place your order. Your cart is still available; please try again.';
    header('Location: checkout.php', true, 303);
    exit;
}
