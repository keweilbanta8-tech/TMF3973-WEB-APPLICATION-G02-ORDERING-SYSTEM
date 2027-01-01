<?php
require __DIR__ . '/require_member.php';
require __DIR__ . '/cart-common.php';
header('Cache-Control: no-store');
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    http_response_code(400);
    exit('Invalid receipt request.');
}
$stmt = $conn->prepare(
    'SELECT o.order_id,o.created_at,o.payment_method,o.payment_status,o.order_status,
            o.total_amount AS order_total,l.points_balance,t.points_change AS earned_points,
            o.reward_name,o.reward_percent,o.reward_points_spent,o.discount_amount,returned.points_change AS returned_points,
            r.receipt_id,r.receipt_number,r.issued_at,r.customer_name,r.customer_email,r.total_amount
     FROM orders o JOIN receipts r ON r.order_id=o.order_id
     LEFT JOIN loyalty_accounts l ON l.userId=o.customer_id
     LEFT JOIN loyalty_transactions t ON t.order_id=o.order_id AND t.loyalty_id=l.loyalty_id AND t.entry_type=\'earn\'
     LEFT JOIN loyalty_transactions returned ON returned.order_id=o.order_id AND returned.loyalty_id=l.loyalty_id AND returned.entry_type=\'return\'
     WHERE o.order_id=? AND o.customer_id=?'
);
$stmt->bind_param('ii', $orderId, $current_member_id);
$stmt->execute();
$receipt = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$receipt) {
    http_response_code(404);
    exit('Receipt not found.');
}
$estimatedPoints = (int)explode('.', (string)$receipt['order_total'])[0];
$pointsBalance = (int)($receipt['points_balance'] ?? 0);
$stmt = $conn->prepare('SELECT product_name,quantity,unit_price,subtotal FROM order_items WHERE order_id=? ORDER BY order_item_id');
$stmt->bind_param('i', $orderId);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$cartCount = array_sum(array_map('intval', is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : []));
