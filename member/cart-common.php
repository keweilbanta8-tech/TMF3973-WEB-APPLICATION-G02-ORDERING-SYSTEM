<?php
// The cart stores product IDs and quantities in the server session.
// Product names, prices and images are always read from menu_items.
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . '/../config/db.php';

function cartToken(): string {
    if (empty($_SESSION['cart_csrf']) || !is_string($_SESSION['cart_csrf'])) {
        $_SESSION['cart_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['cart_csrf'];
}

function cartCheckToken(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($token) || empty($_SESSION['cart_csrf']) || !hash_equals($_SESSION['cart_csrf'], $token)) {
        http_response_code(403);
        exit('This request has expired. Reload the page and try again.');
    }
}

function cartEscape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cartPriceCents($price): int {
    if (!preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/', (string)$price, $parts)) {
        throw new RuntimeException('An item cannot be ordered right now.');
    }
    return (int)$parts[1] * 100 + (int)str_pad($parts[2] ?? '', 2, '0');
}

function cartDecimal(int $cents): string {
    return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
}

function cartMoney(int $cents): string {
    return 'RM ' . number_format($cents / 100, 2);
}

function cartRead(mysqli $conn, bool $lock = false, bool $prune = true): array {
    $stored = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
    $quantities = [];
    foreach ($stored as $id => $quantity) {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
        if ($id && $quantity) $quantities[$id] = $quantity;
    }

    $products = [];
    if ($quantities) {
        $ids = array_keys($quantities);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare(
            'SELECT item_id, item_name, category, price, mem_price, img_url, is_available
             FROM menu_items WHERE item_id IN (' . $placeholders . ')' . ($lock ? ' FOR UPDATE' : '')
        );
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $products[(int)$row['item_id']] = $row;
        $stmt->close();
    }

    $items = [];
    $validCart = [];
    $count = $normalTotal = $memberTotal = 0;
    foreach ($quantities as $id => $quantity) {
        $product = $products[$id] ?? null;
        if (!$product || (int)$product['is_available'] !== 1) continue;
        $normal = cartPriceCents($product['price']);
        $member = cartPriceCents($product['mem_price']);
        $items[] = [
            'id' => $id, 'name' => $product['item_name'], 'category' => $product['category'],
            'img_url' => $product['img_url'] ?? '', 'quantity' => $quantity,
            'normal_cents' => $normal, 'member_cents' => $member
        ];
        $validCart[$id] = $quantity;
        $count += $quantity;
        $normalTotal += $normal * $quantity;
        $memberTotal += $member * $quantity;
    }
    $changed = $validCart != $stored;
    if ($prune) $_SESSION['cart'] = $validCart;
    return [
        'items' => $items, 'count' => $count, 'normal_total_cents' => $normalTotal,
        'member_total_cents' => $memberTotal, 'cart_changed' => $changed,
        'is_member' => !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'member'
    ];
}

function cartSignature(array $cart): string {
    $items = [];
    foreach ($cart['items'] as $item) $items[] = [$item['id'], $item['quantity'], $item['name'], $item['member_cents']];
    return hash('sha256', json_encode($items, JSON_UNESCAPED_UNICODE));
}
