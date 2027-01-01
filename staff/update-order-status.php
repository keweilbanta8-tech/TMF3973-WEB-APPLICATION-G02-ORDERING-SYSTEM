
<?php
/**
 * UI-08: Order Management
 * Handles staff order-status updates.
 */

require_once '../auth/staff_auth.php';
require_once '../config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$token = $_POST['csrf'] ?? '';
if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    http_response_code(403);
    exit('Please reload the order page and try again.');
}

// Validate the order ID.
$orderId = $_POST['order_id'] ?? '';

if (!ctype_digit((string) $orderId) || (int) $orderId <= 0) {
    http_response_code(400);
    exit('Invalid order ID.');
}

$orderId = (int) $orderId;

// Validate the requested status.
$newStatus = trim($_POST['new_status'] ?? '');

$allowedStatuses = [
    'Pending',
    'Preparing',
    'Ready for Pickup',
    'Completed',
    'Cancelled'
];

if (!in_array($newStatus, $allowedStatuses, true)) {
    http_response_code(400);
    exit('Invalid order status.');
}

// Retrieve an optional reason.
$changeReason = trim($_POST['change_reason'] ?? '');

// A reason is required when staff cancel an order.
if ($newStatus === 'Cancelled' && $changeReason === '') {
    http_response_code(400);
    exit('A cancellation reason is required.');
}

// Limit the reason length.
if (strlen($changeReason) > 1000) {
    http_response_code(400);
    exit('The reason must not exceed 1000 characters.');
}

// Identify the authenticated staff member.
$staffId = $current_staff_id;

// Begin the database transaction.
$conn->begin_transaction();

try {

    // Retrieve and lock the order.
    $selectSql = "
        SELECT order_status, payment_status, customer_id, reward_points_spent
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

    if (!$order) {
        throw new Exception('Order not found.');
    }

    $previousStatus = $order['order_status'];

    // Prevent unnecessary duplicate status changes.
    if ($previousStatus === $newStatus) {
        throw new Exception('The order already has this status.');
    }

    // Prevent changes to orders that are already finalised.
    if (
        $previousStatus === 'Completed' ||
        $previousStatus === 'Cancelled'
    ) {
        throw new Exception(
            'Completed or cancelled orders cannot be changed.'
        );
    }

    // Update the order status.
    $updateSql = "
        UPDATE orders
        SET
            order_status = ?,
            cancellation_reason = ?
        WHERE order_id = ?
    ";

    $updateStmt = $conn->prepare($updateSql);

    if (!$updateStmt) {
        throw new Exception('Unable to prepare status update.');
    }

    $reasonForOrder = $newStatus === 'Cancelled'
        ? $changeReason
        : null;

    $updateStmt->bind_param(
        'ssi',
        $newStatus,
        $reasonForOrder,
        $orderId
    );

    if (!$updateStmt->execute()) {
        throw new Exception('Unable to update order status.');
    }

    $updateStmt->close();

    // Return redeemed points only when an unpaid order is cancelled.
    if ($newStatus === 'Cancelled' && $order['payment_status'] === 'Unpaid' && (int)$order['reward_points_spent'] > 0) {
        $customerId = (int)$order['customer_id'];
        $points = (int)$order['reward_points_spent'];
        $stmt = $conn->prepare('SELECT loyalty_id FROM loyalty_accounts WHERE userId=? FOR UPDATE');
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$account) throw new RuntimeException('Loyalty account not found.');
        $loyaltyId = (int)$account['loyalty_id'];
        $reason = 'Returned discount points for cancelled order #' . $orderId;
        $stmt = $conn->prepare("INSERT INTO loyalty_transactions (loyalty_id,points_change,reason,adjusted_by,order_id,entry_type) VALUES (?,?,?,?,?,'return')");
        $stmt->bind_param('iisii', $loyaltyId, $points, $reason, $staffId, $orderId);
        $stmt->execute();
        $stmt->close();
        $stmt = $conn->prepare('UPDATE loyalty_accounts SET points_balance=points_balance+? WHERE loyalty_id=?');
        $stmt->bind_param('ii', $points, $loyaltyId);
        $stmt->execute();
        $stmt->close();
    }

    // Record the status change and responsible staff member.
    $historySql = "
        INSERT INTO order_status_history (
            order_id,
            previous_status,
            new_status,
            changed_by,
            change_reason
        )
        VALUES (?, ?, ?, ?, ?)
    ";

    $historyStmt = $conn->prepare($historySql);

    if (!$historyStmt) {
        throw new Exception('Unable to prepare status history record.');
    }

    $historyReason = $changeReason !== ''
        ? $changeReason
        : null;

    $historyStmt->bind_param(
        'issis',
        $orderId,
        $previousStatus,
        $newStatus,
        $staffId,
        $historyReason
    );

    if (!$historyStmt->execute()) {
        throw new Exception('Unable to record status history.');
    }

    $historyStmt->close();

    // Commit both database changes.
    $conn->commit();

    header(
        'Location: order-details.php?order_id=' .
        $orderId .
        '&success=status_updated'
    );

    exit;

} catch (Throwable $e) {

    // Undo all changes if any operation fails.
    $conn->rollback();

    error_log('UI-08 status update failed: ' . $e->getMessage());

    http_response_code(400);

    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
