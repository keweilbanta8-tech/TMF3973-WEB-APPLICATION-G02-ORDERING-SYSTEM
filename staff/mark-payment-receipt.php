<?php
/**
 * UI-08: Order Management
 * Records counter payment received by staff.
 */

require_once '../auth/staff_auth.php';
require_once '../config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Only a payment form opened by the signed-in staff member may record payment.
$token = $_POST['csrf'] ?? '';
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Please reload the order details page and try again.');
}

// Validate the submitted order ID.
$orderId = $_POST['order_id'] ?? '';

if (!ctype_digit((string) $orderId) || (int) $orderId <= 0) {
    http_response_code(400);
    exit('Invalid order ID.');
}

$orderId = (int) $orderId;

// Get the authenticated staff member's ID.
$staffId = $current_staff_id;

// Start database transaction.
$conn->begin_transaction();

try {

    // Retrieve and lock the selected order.
    $selectSql = "
        SELECT
            customer_id,
            total_amount,
            order_status,
            payment_method,
            payment_status

        FROM orders

        WHERE order_id = ?

        FOR UPDATE
    ";

    $selectStmt = $conn->prepare($selectSql);

    if (!$selectStmt) {
        throw new Exception('Unable to prepare order query.');
    }

    $selectStmt->bind_param('i', $orderId);
    $selectStmt->execute();

    $result = $selectStmt->get_result();
    $order = $result->fetch_assoc();

    $selectStmt->close();

    // Check whether the order exists.
    if (!$order) {
        throw new Exception('Order not found.');
    }

    // Only counter payments are supported by this project.
    if ($order['payment_method'] !== 'Pay at Counter') {
        throw new Exception('This order does not use counter payment.');
    }

    // Prevent payment recording for cancelled orders.
    if ($order['order_status'] === 'Cancelled') {
        throw new Exception(
            'Payment cannot be recorded for a cancelled order.'
        );
    }

    // Prevent duplicate payment recording.
    if ($order['payment_status'] === 'Paid') {
        throw new Exception('Payment has already been recorded.');
    }

    // Record payment information.
    $updateSql = "
        UPDATE orders

        SET
            payment_status = 'Paid',
            payment_received_at = CURRENT_TIMESTAMP,
            payment_received_by = ?

        WHERE order_id = ?
    ";

    $updateStmt = $conn->prepare($updateSql);

    if (!$updateStmt) {
        throw new Exception('Unable to prepare payment update.');
    }

    $updateStmt->bind_param(
        'ii',
        $staffId,
        $orderId
    );

    if (!$updateStmt->execute()) {
        throw new Exception('Unable to update payment information.');
    }

    $updateStmt->close();

    // Whole ringgit only: the exact decimal string 17.90 becomes 17 points.
    $points = (int)explode('.', (string)$order['total_amount'])[0];
    if ($points > 0) {
        $customerId = (int)$order['customer_id'];
        $stmt = $conn->prepare('INSERT INTO loyalty_accounts (userId) VALUES (?) ON DUPLICATE KEY UPDATE userId = userId');
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('SELECT loyalty_id FROM loyalty_accounts WHERE userId = ? FOR UPDATE');
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $loyaltyId = (int)$stmt->get_result()->fetch_assoc()['loyalty_id'];
        $stmt->close();

        $reason = 'Paid order #' . $orderId . ' (RM1 = 1 point)';
        $stmt = $conn->prepare("INSERT INTO loyalty_transactions (loyalty_id, points_change, reason, adjusted_by, order_id, entry_type) VALUES (?, ?, ?, ?, ?, 'earn')");
        $stmt->bind_param('iisii', $loyaltyId, $points, $reason, $staffId, $orderId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare('UPDATE loyalty_accounts SET points_balance = points_balance + ? WHERE loyalty_id = ?');
        $stmt->bind_param('ii', $points, $loyaltyId);
        $stmt->execute();
        $stmt->close();
    }

    // Save the database changes.
    $conn->commit();

    // Return to the order details page.
    header(
        'Location: order-details.php?order_id=' .
        $orderId .
        '&success=payment_received'
    );

    exit;

} catch (Throwable $e) {

    // Undo changes if an error occurs.
    $conn->rollback();

    error_log('UI-08 payment update failed: ' . $e->getMessage());

    http_response_code(400);

    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
