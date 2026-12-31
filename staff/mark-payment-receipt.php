
<?php
/**
 * UI-08: Order Management
 * Records counter payment received by staff.
 */

require_once '../auth/staff_auth.php';
require_once '../config/db.php';

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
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

    // Save the database changes.
    $conn->commit();

    // Return to the order details page.
    header(
        'Location: order-details.php?order_id=' .
        $orderId .
        '&success=payment_received'
    );

    exit;

} catch (Exception $e) {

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
