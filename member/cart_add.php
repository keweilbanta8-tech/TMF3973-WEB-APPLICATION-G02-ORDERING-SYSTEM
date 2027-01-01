<?php
$wantsJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function finishCartAdd(bool $success, string $message, int $status = 200, int $count = 0): void {
    global $wantsJson;
    header('Cache-Control: no-store');
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode(['success' => $success, 'message' => $message, 'count' => $count], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    if (!$success) {
        http_response_code($status);
        exit($message);
    }
    // Without JavaScript, return to the menu instead of opening the cart.
    $_SESSION['cart_add_message'] = $message;
    header('Location: ../index.php#menu', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    finishCartAdd(false, 'POST request required.', 405);
}
try {
    require __DIR__ . '/cart-common.php';
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['cart_csrf']) || !hash_equals($_SESSION['cart_csrf'], $token)) {
        finishCartAdd(false, 'This request has expired. Reload the menu and try again.', 403);
    }
    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) finishCartAdd(false, 'Invalid product.', 400);
    $stmt = $conn->prepare('SELECT item_name FROM menu_items WHERE item_id = ? AND is_available = 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$product) finishCartAdd(false, 'That item is no longer available.', 409);
    if (!is_array($_SESSION['cart'] ?? null)) $_SESSION['cart'] = [];
    $quantity = (int)($_SESSION['cart'][$id] ?? 0);
    if ($quantity >= 50) finishCartAdd(false, 'You can add up to 50 of each item.', 422);
    $_SESSION['cart'][$id] = $quantity + 1;
    unset($_SESSION['checkout_signature']);
    $count = array_sum(array_map('intval', $_SESSION['cart']));
    finishCartAdd(true, $product['item_name'] . ' added to cart.', 200, $count);
} catch (mysqli_sql_exception | RuntimeException $error) {
    error_log('Add to cart failed: ' . $error->getMessage());
    finishCartAdd(false, 'Unable to add this item right now. Please try again.', 503);
}
