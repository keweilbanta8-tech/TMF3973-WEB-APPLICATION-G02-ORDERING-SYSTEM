<?php
require "require_member.php";

$id = (int)($_GET["id"] ?? 0);
$member = $current_member_id;

// Members can only open their own receipts.
$stmt = mysqli_prepare($conn, "SELECT * FROM orders WHERE order_id = ? AND customer_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $id, $member);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$order) {
    http_response_code(404);
    exit("Receipt not found.");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM order_items WHERE order_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8"); }
