<?php
require "require_member.php";

// Prices stay on the server. Never trust prices sent by the browser.
$products = [
    1 => ["Kopi Cloud", 10.00], 2 => ["Gula Apong Latte", 11.50], 3 => ["Cocoa Oat Bliss", 11.00],
    4 => ["Long Black", 7.50], 5 => ["Pandan Matcha", 12.50], 6 => ["Orange Cold Brew", 12.00],
    7 => ["Hot Caramel Latte", 11.00]
];

$method = $_POST["method"] ?? "";
$cart   = json_decode($_POST["cart"] ?? "", true);

if (!is_array($cart) || !$cart
    || !in_array($method, ["Pay at Counter", "Demo online payment"], true)) {
    exit("Invalid order. Please go back and check your details.");
}

$items = [];
$total = 0;
foreach ($cart as $id => $qty) {
    if (!isset($products[$id]) || !is_int($qty) || $qty < 1 || $qty > 50) {
        exit("Invalid item in cart.");
    }
    $items[] = [(int)$id, $products[$id][0], $products[$id][1], $qty];
    $total += $products[$id][1] * $qty;
}
$status = $method === "Pay at Counter" ? "Unpaid" : "Paid";
$member = $current_member_id;
$name = $user["Full_Name"];
$email = $user["Email"];

mysqli_begin_transaction($conn);
$stmt = mysqli_prepare($conn, "INSERT INTO orders (customer_id, order_status, payment_method, payment_status, total_amount) VALUES (?, 'Pending', ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "issd", $member, $method, $status, $total);
mysqli_stmt_execute($stmt);
$orderId = mysqli_insert_id($conn);

$stmt = mysqli_prepare($conn, "INSERT INTO order_items (order_id, product_name, quantity, unit_price, subtotal) VALUES (?,?,?,?,?)");
foreach ($items as [$pid, $pname, $price, $qty]) {
    $subtotal = $price * $qty;
    mysqli_stmt_bind_param($stmt, "isidd", $orderId, $pname, $qty, $price, $subtotal);
    mysqli_stmt_execute($stmt);
}
mysqli_commit($conn);

// Does not send on a default XAMPP setup.
@mail($email, "Roast & Run order #$orderId", "Thank you, $name. Your total is RM " . number_format($total, 2));

header("Location: receipt.php?id=$orderId&new=1");
exit;
