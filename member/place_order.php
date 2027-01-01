<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('POST request required.');
}
require __DIR__ . '/require_member.php';
require __DIR__ . '/cart-common.php';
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
    $total = cartDecimal($cart['member_total_cents']);
    $name = $user['Full_Name'];
    $email = $user['Email'];
    $stmt = $conn->prepare("INSERT INTO orders (customer_id,customer_name,total_amount,order_status,payment_method,payment_status) VALUES (?,?,?,'Pending','Pay at Counter','Unpaid')");
    $stmt->bind_param('iss', $current_member_id, $name, $total);
    $stmt->execute();
    $orderId = $conn->insert_id;
    $stmt->close();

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
    unset($_SESSION['checkout_signature']);
    header('Location: receipt.php?id=' . $orderId, true, 303);
    exit;
} catch (mysqli_sql_exception | RuntimeException $error) {
    if ($inTransaction) $conn->rollback();
    error_log('Order creation failed: ' . $error->getMessage());
    $_SESSION['cart_message'] = 'We could not place your order. Your cart is still available; please try again.';
    header('Location: checkout.php', true, 303);
    exit;
}
