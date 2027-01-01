<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function cartRespond(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
try {
    require __DIR__ . '/cart-common.php';
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
        header('Allow: GET, POST');
        cartRespond(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || empty($_SESSION['cart_csrf']) || !hash_equals($_SESSION['cart_csrf'], $token)) {
            cartRespond(['success' => false, 'message' => 'Reload the cart and try again.'], 403);
        }
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input) || ($input['action'] ?? '') !== 'update') {
            cartRespond(['success' => false, 'message' => 'Invalid cart request.'], 400);
        }
        $id = is_int($input['item_id'] ?? null) ? filter_var($input['item_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $quantity = is_int($input['quantity'] ?? null) ? filter_var($input['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 50]]) : false;
        if (!$id || $quantity === false || $quantity === null) {
            cartRespond(['success' => false, 'message' => 'Quantity must be between 0 and 50.'], 422);
        }
        if (!isset($_SESSION['cart'][$id])) cartRespond(['success' => false, 'message' => 'Item not found in your cart.'], 404);
        if ($quantity === 0) unset($_SESSION['cart'][$id]);
        else $_SESSION['cart'][$id] = $quantity;
        unset($_SESSION['checkout_signature']);
    }
    $cart = cartRead($conn);
    $message = $_SESSION['cart_message'] ?? '';
    unset($_SESSION['cart_message']);
    if ($cart['cart_changed']) $message = 'Some items are no longer available and were removed from your cart.';
    cartRespond(['success' => true, 'cart' => $cart, 'csrf_token' => cartToken(), 'message' => $message]);
} catch (mysqli_sql_exception | RuntimeException $error) {
    error_log('Cart request failed: ' . $error->getMessage());
    cartRespond(['success' => false, 'message' => 'Your cart is temporarily unavailable. Please try again.'], 503);
}
