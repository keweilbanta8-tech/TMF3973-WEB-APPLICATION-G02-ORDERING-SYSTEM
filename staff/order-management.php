
<?php
/**
 * UI-08: Order Management
 * Staff dashboard with order search, filters and quick status updates.
 */

require_once '../auth/staff_auth.php';
require_once '../config/db.php';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

function escapeHTML($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$allowedStatuses = [
    'Pending',
    'Preparing',
    'Ready for Pickup',
    'Completed',
    'Cancelled'
];

// Retrieve filter inputs.
$orderSearch = trim($_GET['order_id'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$filterError = '';

// Validate Order ID.
if ($orderSearch !== '' && !ctype_digit($orderSearch)) {
    $filterError = 'Order ID must contain numbers only.';
    $orderSearch = '';
}

// Validate order status.
if (
    $statusFilter !== '' &&
    !in_array($statusFilter, $allowedStatuses, true)
) {
    $statusFilter = '';
}

// Validate dates.
$datePattern = '/^\d{4}-\d{2}-\d{2}$/';

foreach (['dateFrom', 'dateTo'] as $dateVariable) {

    if ($$dateVariable === '') {
        continue;
    }

    $dateValue = $$dateVariable;

    if (
        !preg_match($datePattern, $dateValue) ||
        !checkdate(
            (int) substr($dateValue, 5, 2),
            (int) substr($dateValue, 8, 2),
            (int) substr($dateValue, 0, 4)
        )
    ) {
        $filterError = 'Please enter valid dates.';
        $$dateVariable = '';
    }
}

if (
    $dateFrom !== '' &&
    $dateTo !== '' &&
    $dateFrom > $dateTo
) {
    $filterError = 'The starting date cannot be later than the ending date.';
    $dateFrom = '';
    $dateTo = '';
}

// Retrieve orders.
$orders = [];

$sql = "
    SELECT
        o.order_id,
        o.customer_name,
        o.total_amount,
        o.order_status,
        o.payment_status,
        o.created_at,

        COALESCE(SUM(oi.quantity), 0) AS total_quantity,

        GROUP_CONCAT(
            CONCAT(oi.product_name, ' x ', oi.quantity)
            ORDER BY oi.order_item_id
            SEPARATOR ', '
        ) AS item_summary

    FROM orders o

    LEFT JOIN order_items oi
        ON o.order_id = oi.order_id

    WHERE
        (? = '' OR o.order_id = CAST(? AS UNSIGNED))
        AND
        (? = '' OR o.order_status = ?)
        AND
        (? = '' OR DATE(o.created_at) >= ?)
        AND
        (? = '' OR DATE(o.created_at) <= ?)

    GROUP BY
        o.order_id,
        o.customer_name,
        o.total_amount,
        o.order_status,
        o.payment_status,
        o.created_at

    ORDER BY
        o.created_at DESC,
        o.order_id DESC
";

$stmt = $conn->prepare($sql);

if ($stmt) {

    $stmt->bind_param(
        'ssssssss',
        $orderSearch,
        $orderSearch,
        $statusFilter,
        $statusFilter,
        $dateFrom,
        $dateFrom,
        $dateTo,
        $dateTo
    );

    if ($stmt->execute()) {

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }

    } else {

        error_log('UI-08 order retrieval failed: ' . $stmt->error);
        $filterError = 'Unable to retrieve orders. Please try again.';

    }

    $stmt->close();

} else {

    error_log('UI-08 query preparation failed: ' . $conn->error);
    $filterError = 'Unable to retrieve orders. Please try again.';

}

// Get status CSS class.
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

// Success messages.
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
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Management | Roast & Run</title>
    <link rel="stylesheet" href="css/staff-navigation.css">
    <script src="js/staff-navigation.js" defer></script>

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
    background: #38271f;
    color: #ffffff;
    padding: 20px;
}

.header h1 {
    margin: 0;
    font-size: 24px;
}

.staff-nav {
    background: #5b4030;
    padding: 12px 20px;
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.staff-nav a {
    color: #ffffff;
    text-decoration: none;
    font-size: 14px;
}

.staff-nav a:hover {
    text-decoration: underline;
}

        .header p {
            color: #e6d8ce;
            font-size: 13px;
            margin-top: 5px;
        }

        .dashboard {
            max-width: 1450px;
            margin: 30px auto;
            padding: 0 25px;
        }

        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h2 {
            font-size: 26px;
            margin-bottom: 7px;
        }

        .page-heading p {
            color: #76665e;
            font-size: 14px;
        }

        .panel {
            background: #ffffff;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .panel h3 {
            font-size: 17px;
            margin-bottom: 16px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(4, minmax(140px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #d8cec7;
            border-radius: 6px;
            font-size: 13px;
            background: #ffffff;
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .button {
            display: inline-block;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }

        .button-primary {
            background: #79513d;
            color: #ffffff;
        }

        .button-secondary {
            background: #eee7e1;
            color: #4b3027;
        }

        .button-small {
            padding: 8px 11px;
        }

        .success-message {
            background: #e2f2df;
            color: #326b2e;
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .error-message {
            background: #f8e1df;
            color: #923b34;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 17px;
        }

        .order-count {
            color: #76665e;
            font-size: 13px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1150px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 13px 11px;
            text-align: left;
            border-bottom: 1px solid #eee7e1;
            font-size: 12px;
            vertical-align: middle;
        }

        th {
            background: #f8f5f2;
            color: #594238;
        }

        tbody tr:hover {
            background: #fcfaf8;
        }

        .order-id {
            font-weight: bold;
            color: #704832;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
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
            background: #eeeeee;
            color: #555555;
        }

        .payment-paid {
            color: #28733b;
            font-weight: bold;
        }

        .payment-unpaid {
            color: #a15c00;
            font-weight: bold;
        }

        .view-link {
            color: #79513d;
            font-weight: bold;
            text-decoration: none;
        }

        .view-link:hover {
            text-decoration: underline;
        }

        .quick-status-form {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 145px;
        }

        .quick-status-form select {
            padding: 8px;
            border: 1px solid #d8cec7;
            border-radius: 5px;
            font-size: 11px;
        }

        .empty-message {
            text-align: center;
            padding: 35px 15px;
            color: #76665e;
        }

        @media (max-width: 850px) {

            .filter-form {
                grid-template-columns: repeat(2, minmax(140px, 1fr));
            }

        }

        @media (max-width: 550px) {

            .header {
                padding: 17px 20px;
            }

            .dashboard {
                padding: 0 15px;
                margin-top: 22px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .panel {
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<header class="header">
    <h1>Roast & Run | Staff Dashboard</h1>
</header>

<nav class="staff-nav">
    <a href="order-management.php">Order Dashboard</a>
    <a href="staff-menu-promotion.html">Menu &amp; Promotions</a>
    <a href="staff-loyalty.html">Customer Record &amp; Rewards Management</a>
    <button type="button" class="staff-logout-button">Logout</button>
</nav>

<main class="dashboard">

    <section class="page-heading">

        <h2>Order Dashboard</h2>

        <p>
            View incoming orders and manage their status.
        </p>

    </section>

    <?php if ($successMessage !== ''): ?>

        <div class="success-message">
            <?= escapeHTML($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($filterError !== ''): ?>

        <div class="error-message">
            <?= escapeHTML($filterError) ?>
        </div>

    <?php endif; ?>

    <!-- Search and filter -->
    <section class="panel">

        <h3>Search and Filter Orders</h3>

        <form
            method="GET"
            action="order-management.php"
            class="filter-form"
        >

            <div class="form-group">

                <label for="order_id">Order ID</label>

                <input
                    type="text"
                    id="order_id"
                    name="order_id"
                    placeholder="Enter Order ID"
                    value="<?= escapeHTML($orderSearch) ?>"
                >

            </div>

            <div class="form-group">

                <label for="status">Order Status</label>

                <select id="status" name="status">

                    <option value="">All Statuses</option>

                    <?php foreach ($allowedStatuses as $status): ?>

                        <option
                            value="<?= escapeHTML($status) ?>"
                            <?= $statusFilter === $status ? 'selected' : '' ?>
                        >
                            <?= escapeHTML($status) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-group">

                <label for="date_from">Date From</label>

                <input
                    type="date"
                    id="date_from"
                    name="date_from"
                    value="<?= escapeHTML($dateFrom) ?>"
                >

            </div>

            <div class="form-group">

                <label for="date_to">Date To</label>

                <input
                    type="date"
                    id="date_to"
                    name="date_to"
                    value="<?= escapeHTML($dateTo) ?>"
                >

            </div>

            <div class="filter-actions">

                <button
                    type="submit"
                    class="button button-primary"
                >
                    Apply Filters
                </button>

                <a
                    href="order-management.php"
                    class="button button-secondary"
                >
                    Clear Filters
                </a>

            </div>

        </form>

    </section>

    <!-- Order table -->
    <section class="panel">

        <div class="table-heading">

            <h3>Customer Orders</h3>

            <span class="order-count">
                <?= count($orders) ?> order(s) found
            </span>

        </div>

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Order Date</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Quick Update</th>
                        <th>Details</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (empty($orders)): ?>

                        <tr>

                            <td colspan="10" class="empty-message">
                                No orders found.
                            </td>

                        </tr>

                    <?php else: ?>

                        <?php foreach ($orders as $order): ?>

                            <tr>

                                <td class="order-id">
                                    #<?= escapeHTML($order['order_id']) ?>
                                </td>

                                <td>
                                    <?= escapeHTML($order['customer_name']) ?>
                                </td>

                                <td>
                                    <?= escapeHTML(
                                        $order['item_summary'] ?? 'No items'
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapeHTML($order['total_quantity']) ?>
                                </td>

                                <td>
                                    RM <?= number_format(
                                        (float) $order['total_amount'],
                                        2
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapeHTML(
                                        date(
                                            'd M Y, h:i A',
                                            strtotime($order['created_at'])
                                        )
                                    ) ?>
                                </td>

                                <td>

                                    <span class="status <?= escapeHTML(
                                        getStatusClass($order['order_status'])
                                    ) ?>">

                                        <?= escapeHTML($order['order_status']) ?>

                                    </span>

                                </td>

                                <td>

                                    <span class="<?= $order['payment_status'] === 'Paid'
                                        ? 'payment-paid'
                                        : 'payment-unpaid' ?>">

                                        <?= escapeHTML($order['payment_status']) ?>

                                    </span>

                                </td>

                                <td>

                                    <?php if (
                                        !in_array(
                                            $order['order_status'],
                                            ['Completed', 'Cancelled'],
                                            true
                                        )
                                    ): ?>

                                        <form
                                            action="update-order-status.php"
                                            method="POST"
                                            class="quick-status-form status-update-form"
                                        >
                                            <input type="hidden" name="csrf" value="<?= escapeHTML($_SESSION['csrf_token']) ?>">

                                            <input
                                                type="hidden"
                                                name="order_id"
                                                value="<?= escapeHTML(
                                                    $order['order_id']
                                                ) ?>"
                                            >

                                            <select
                                                name="new_status"
                                                required
                                            >

                                                <?php foreach (
                                                    $allowedStatuses as $status
                                                ): ?>

                                                    <?php if (
                                                        $status !== $order['order_status']
                                                    ): ?>

                                                        <option
                                                            value="<?= escapeHTML($status) ?>"
                                                        >
                                                            <?= escapeHTML($status) ?>
                                                        </option>

                                                    <?php endif; ?>

                                                <?php endforeach; ?>

                                            </select>

                                            <input
                                                type="hidden"
                                                name="change_reason"
                                                value=""
                                            >

                                            <button
                                                type="submit"
                                                class="button button-primary button-small"
                                            >
                                                Update
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <span class="order-count">
                                            Finalised
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <a
                                        href="order-details.php?order_id=<?= urlencode(
                                            (string) $order['order_id']
                                        ) ?>"
                                        class="view-link"
                                    >
                                        View
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script src="js/order-actions.js"></script>

</body>

</html>
