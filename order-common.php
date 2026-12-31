<?php
// Shared setup for the two UI-06 pages.
// 1. Use the login module's session to identify the current customer.
session_start();
$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1]
]);

if (!$userId || ($_SESSION['role'] ?? '') !== 'member') {
    header('Location: ../login/login.php');
    exit;
}

// 2. Reuse the existing connection; do not create another database connection file.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/../login/db.php';
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $error) {
    error_log('UI-06 database connection failed: ' . $error->getMessage());
    http_response_code(503);
    exit('Orders are temporarily unavailable. Please try again later.');
}

// 3. Escape database text before putting it into HTML.
function escapeHtml($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatMoney($amount): string {
    return 'RM ' . number_format((float) $amount, 2, '.', ',');
}

// Only these known CSS classes are used for status colours.
$statusClasses = [
    'Pending' => 'badge-pending',
    'Preparing' => 'badge-preparing',
    'Ready for Pickup' => 'badge-ready',
    'Completed' => 'badge-completed',
    'Cancelled' => 'badge-cancelled'
];
