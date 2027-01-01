
<?php
/**
 * UI-08: Order Management
 * Displays order details and provides staff order actions.
 */

require_once '../auth/staff_auth.php';
require_once '../config/db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function escapeHTML($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$orderId = $_GET['order_id'] ?? '';

if (!ctype_digit((string) $orderId) || (int) $orderId <= 0) {
    http_response_code(400);
    exit('Invalid order ID.');
}

$orderId = (int) $orderId;

$allowedStatuses = [
    'Pending',
    'Preparing',
    'Ready for Pickup',
    'Completed',
    'Cancelled'
];

// Retrieve order information.
$orderSql = "
    SELECT
        o.order_id,
        o.customer_id,
        o.customer_name,
        o.total_amount,
        o.order_status,
        o.payment_method,
        o.payment_status,
        o.cancellation_reason,
        o.created_at,
        o.updated_at,
        o.payment_received_at,
        o.payment_received_by,
        payment_staff.Full_Name AS payment_staff_name

    FROM orders o

    LEFT JOIN user_information payment_staff
        ON o.payment_received_by = payment_staff.userId

    WHERE o.order_id = ?
";

$orderStmt = $conn->prepare($orderSql);

if (!$orderStmt) {
    error_log('UI-08 order detail query failed: ' . $conn->error);
    http_response_code(500);
    exit('Unable to retrieve order details.');
}

$orderStmt->bind_param('i', $orderId);
$orderStmt->execute();

$orderResult = $orderStmt->get_result();
$order = $orderResult->fetch_assoc();

$orderStmt->close();

if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}

// Retrieve order items.
$items = [];

$itemSql = "
    SELECT
        product_name,
        quantity,
        unit_price,
        subtotal

    FROM order_items

    WHERE order_id = ?

    ORDER BY order_item_id ASC
";

$itemStmt = $conn->prepare($itemSql);

if (!$itemStmt) {
    error_log('UI-08 item query failed: ' . $conn->error);
    http_response_code(500);
    exit('Unable to retrieve order items.');
}

$itemStmt->bind_param('i', $orderId);
$itemStmt->execute();

$itemResult = $itemStmt->get_result();

while ($item = $itemResult->fetch_assoc()) {
    $items[] = $item;
}

$itemStmt->close();

// Retrieve status history.
$history = [];

$historySql = "
    SELECT
        h.previous_status,
        h.new_status,
        h.change_reason,
        h.changed_at,
        staff.Full_Name AS staff_name

    FROM order_status_history h

    INNER JOIN user_information staff
        ON h.changed_by = staff.userId

    WHERE h.order_id = ?

    ORDER BY h.changed_at DESC, h.history_id DESC
";

$historyStmt = $conn->prepare($historySql);

if (!$historyStmt) {
    error_log('UI-08 history query failed: ' . $conn->error);
    http_response_code(500);
    exit('Unable to retrieve order history.');
}

$historyStmt->bind_param('i', $orderId);
$historyStmt->execute();

$historyResult = $historyStmt->get_result();

while ($record = $historyResult->fetch_assoc()) {
    $history[] = $record;
}

$historyStmt->close();

// Status styling.
function getStatusClass($status)
{
    switch ($status) {
        case 'Pending':
            return 'pending';

        case 'Preparing':
            return 'preparing';

        case 'Ready for Pickup':
            return 'ready';

        case 'Completed':
            return 'completed';

        case 'Cancelled':
            return 'cancelled';

        default:
            return 'unknown';
    }
}

// Display success messages.
$successMessage = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'status_updated':
            $successMessage = 'Order status updated successfully.';
            break;

        case 'payment_received':
            $successMessage = 'Counter payment recorded successfully.';
            break;
    }
}

// Determine whether the order can still be updated.
$canUpdateStatus = !in_array(
    $order['order_status'],
    ['Completed', 'Cancelled'],
    true
);

$canReceivePayment = (
    $order['payment_method'] === 'Pay at Counter' &&
    $order['payment_status'] === 'Unpaid' &&
    $order['order_status'] !== 'Cancelled'
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Order #<?= escapeHTML($order['order_id']) ?> | Roast & Run
    </title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f6f2ed;
            color: #34251f;
        }

        .header {
            background: #4b3027;
            color: #fff;
            padding: 20px 35px;
        }

        .header h1 {
            font-size: 23px;
        }

        .header p {
            color: #e6d8ce;
            font-size: 13px;
            margin-top: 5px;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 25px;
        }

        .back-link {
            display: inline-block;
            color: #79513d;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 22px;
        }

        .page-heading h2 {
            font-size: 25px;
            margin-bottom: 6px;
        }

        .page-heading p {
            color: #76665e;
            font-size: 14px;
        }

        .section {
            background: #fff;
            padding: 23px;
            border-radius: 10px;
            margin-bottom: 22px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .section h3 {
            font-size: 17px;
            margin-bottom: 18px;
            color: #4b3027;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .detail-item label {
            display: block;
            color: #76665e;
            font-size: 12px;
            margin-bottom: 6px;
        }

        .detail-item p {
            font-size: 14px;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .pending {
            background: #fff0d2;
            color: #8a5700;
        }

        .preparing {
            background: #e4e9ff;
            color: #354a9b;
        }

        .ready {
            background: #dff2f0;
            color: #17685e;
        }

        .completed {
            background: #e2f2df;
            color: #326b2e;
        }

        .cancelled {
            background: #f8e1df;
            color: #9b3932;
        }

        .unknown {
            background: #eee;
            color: #555;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 550px;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 13px 10px;
            border-bottom: 1px solid #eee7e1;
            font-size: 13px;
        }

        th {
            background: #f8f5f2;
            color: #594238;
        }

        .total-row td {
            font-weight: bold;
            border-bottom: none;
            padding-top: 18px;
        }

        .payment-paid {
            color: #28733b;
        }

        .payment-unpaid {
            color: #a15c00;
        }

        .reason {
            background: #fcf6f4;
            border-left: 3px solid #9b3932;
            padding: 12px;
            border-radius: 4px;
            font-size: 13px;
            line-height: 1.5;
        }

        .history-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .history-entry {
            border-left: 3px solid #b69a85;
            padding: 5px 0 5px 15px;
        }

        .history-entry strong {
            display: block;
            font-size: 14px;
            margin-bottom: 6px;
        }

        .history-entry p {
            font-size: 13px;
            color: #76665e;
            line-height: 1.5;
            margin-top: 4px;
        }

        .empty-message {
            color: #76665e;
            font-size: 13px;
        }

        .success-message {
            background: #e2f2df;
            color: #326b2e;
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .action-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-width: 500px;
        }

        .action-form label {
            font-size: 13px;
            font-weight: bold;
        }

        .action-form select,
        .action-form textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #d8cec7;
            border-radius: 6px;
            font-family: Arial, sans-serif;
            font-size: 13px;
        }

        .action-form textarea {
            min-height: 85px;
            resize: vertical;
        }

        .button {
            display: inline-block;
            width: fit-content;
            padding: 11px 17px;
            border: none;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .button-primary {
            background: #79513d;
            color: #fff;
        }

        .button-payment {
            background: #28733b;
            color: #fff;
        }

        .disabled-message {
            color: #76665e;
            font-size: 13px;
            line-height: 1.5;
        }

        @media (max-width: 600px) {
            .header {
                padding: 17px 20px;
            }

            .container {
                padding: 0 15px;
                margin-top: 22px;
            }

            .details-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .section {
                padding: 17px;
            }
        }
    </style>
</head>

<body>

<header class="header">
    <h1>Roast & Run</h1>
    <p>Staff Order Management</p>
</header>

<main class="container">

    <a href="order-management.php" class="back-link">
        &larr; Back to Order Dashboard
    </a>

    <?php if ($successMessage !== ''): ?>
        <div class="success-message">
            <?= escapeHTML($successMessage) ?>
        </div>
    <?php endif; ?>

    <div class="page-heading">

        <div>
            <h2>Order #<?= escapeHTML($order['order_id']) ?></h2>
            <p>Full customer order information</p>
        </div>

        <span class="status <?= escapeHTML(
            getStatusClass($order['order_status'])
        ) ?>">
            <?= escapeHTML($order['order_status']) ?>
        </span>

    </div>

    <!-- Order information -->
    <section class="section">

        <h3>Order Information</h3>

        <div class="details-grid">

            <div class="detail-item">
                <label>Customer Name</label>
                <p><?= escapeHTML($order['customer_name']) ?></p>
            </div>

            <div class="detail-item">
                <label>Customer ID</label>
                <p><?= escapeHTML($order['customer_id']) ?></p>
            </div>

            <div class="detail-item">
                <label>Order Date</label>
                <p>
                    <?= escapeHTML(
                        date('d M Y, h:i A', strtotime($order['created_at']))
                    ) ?>
                </p>
            </div>

            <div class="detail-item">
                <label>Last Updated</label>
                <p>
                    <?= escapeHTML(
                        date('d M Y, h:i A', strtotime($order['updated_at']))
                    ) ?>
                </p>
            </div>

        </div>

    </section>

    <!-- Order items -->
    <section class="section">

        <h3>Order Items</h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($items)): ?>

                        <tr>
                            <td colspan="4" class="empty-message">
                                No order items found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($items as $item): ?>

                            <tr>
                                <td><?= escapeHTML($item['product_name']) ?></td>
                                <td><?= escapeHTML($item['quantity']) ?></td>

                                <td>
                                    RM <?= number_format(
                                        (float) $item['unit_price'],
                                        2
                                    ) ?>
                                </td>

                                <td>
                                    RM <?= number_format(
                                        (float) $item['subtotal'],
                                        2
                                    ) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    <tr class="total-row">
                        <td colspan="3">Order Total</td>
                        <td>
                            RM <?= number_format(
                                (float) $order['total_amount'],
                                2
                            ) ?>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </section>

    <!-- Payment information -->
    <section class="section">

        <h3>Payment Information</h3>

        <div class="details-grid">

            <div class="detail-item">
                <label>Payment Method</label>
                <p><?= escapeHTML($order['payment_method']) ?></p>
            </div>

            <div class="detail-item">
                <label>Payment Status</label>

                <p class="<?= $order['payment_status'] === 'Paid'
                    ? 'payment-paid'
                    : 'payment-unpaid' ?>">
                    <?= escapeHTML($order['payment_status']) ?>
                </p>
            </div>

            <div class="detail-item">
                <label>Payment Received At</label>

                <p>
                    <?= $order['payment_received_at']
                        ? escapeHTML(
                            date(
                                'd M Y, h:i A',
                                strtotime($order['payment_received_at'])
                            )
                        )
                        : 'Not yet received' ?>
                </p>
            </div>

            <div class="detail-item">
                <label>Payment Received By</label>

                <p>
                    <?= escapeHTML(
                        $order['payment_staff_name'] ?? 'Not recorded'
                    ) ?>
                </p>
            </div>

        </div>

    </section>

    <!-- Staff order status management -->
    <section class="section">

        <h3>Manage Order Status</h3>

        <?php if ($canUpdateStatus): ?>

            <form
                action="update-order-status.php"
                method="POST"
                class="action-form status-update-form"
            >
                <input type="hidden" name="csrf" value="<?= escapeHTML($_SESSION['csrf_token']) ?>">

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= escapeHTML($order['order_id']) ?>"
                >

                <label for="new_status">
                    Select New Status
                </label>

                <select
                    id="new_status"
                    name="new_status"
                    required
                >

                    <?php foreach ($allowedStatuses as $status): ?>

                        <?php if ($status !== $order['order_status']): ?>

                            <option value="<?= escapeHTML($status) ?>">
                                <?= escapeHTML($status) ?>
                            </option>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </select>

                <label for="change_reason">
                    Reason (required for cancellation)
                </label>

                <textarea
                    id="change_reason"
                    name="change_reason"
                    maxlength="1000"
                    placeholder="Enter the reason if cancelling this order."
                ></textarea>

                <button
                    type="submit"
                    class="button button-primary"
                >
                    Update Order Status
                </button>

            </form>

        <?php else: ?>

            <p class="disabled-message">
                This order is already <?= escapeHTML(
                    strtolower($order['order_status'])
                ) ?>. Its status can no longer be changed.
            </p>

        <?php endif; ?>

    </section>

    <!-- Counter payment management -->
    <section class="section">

        <h3>Counter Payment Management</h3>

        <?php if ($canReceivePayment): ?>

            <form
                action="mark-payment-receipt.php"
                method="POST"
                class="action-form payment-received-form"
            >
                <input type="hidden" name="csrf" value="<?= escapeHTML($_SESSION['csrf_token']) ?>">

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= escapeHTML($order['order_id']) ?>"
                >

                <p class="disabled-message">
                    Confirm that the customer has paid RM
                    <?= number_format(
                        (float) $order['total_amount'],
                        2
                    ) ?>
                    at the counter.
                </p>

                <button
                    type="submit"
                    class="button button-payment"
                >
                    Mark Payment as Received
                </button>

            </form>

        <?php elseif ($order['payment_status'] === 'Paid'): ?>

            <p class="disabled-message">
                Payment has already been recorded.
            </p>

        <?php else: ?>

            <p class="disabled-message">
                Payment cannot be recorded for a cancelled order.
            </p>

        <?php endif; ?>

    </section>

    <!-- Cancellation information -->
    <?php if ($order['order_status'] === 'Cancelled'): ?>

        <section class="section">

            <h3>Cancellation Information</h3>

            <div class="reason">
                <?= $order['cancellation_reason']
                    ? nl2br(escapeHTML($order['cancellation_reason']))
                    : 'No cancellation reason was recorded.' ?>
            </div>

        </section>

    <?php endif; ?>

    <!-- Status history -->
    <section class="section">

        <h3>Order Status History</h3>

        <?php if (empty($history)): ?>

            <p class="empty-message">
                No staff status changes have been recorded.
            </p>

        <?php else: ?>

            <div class="history-list">

                <?php foreach ($history as $record): ?>

                    <div class="history-entry">

                        <strong>
                            <?= escapeHTML(
                                $record['previous_status'] ?? 'Initial'
                            ) ?>

                            &rarr;

                            <?= escapeHTML($record['new_status']) ?>
                        </strong>

                        <p>
                            Updated by:
                            <?= escapeHTML($record['staff_name']) ?>
                        </p>

                        <p>
                            Date:
                            <?= escapeHTML(
                                date(
                                    'd M Y, h:i A',
                                    strtotime($record['changed_at'])
                                )
                            ) ?>
                        </p>

                        <?php if (!empty($record['change_reason'])): ?>

                            <p>
                                Reason:
                                <?= nl2br(
                                    escapeHTML($record['change_reason'])
                                ) ?>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</main>

<script src="js/order-actions.js"></script>

</body>
</html>
