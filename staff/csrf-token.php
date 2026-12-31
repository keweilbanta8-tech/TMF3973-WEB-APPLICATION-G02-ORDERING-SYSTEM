<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

if (
    !isset($_SESSION['role'], $_SESSION['user_id']) ||
    $_SESSION['role'] !== 'admin'
) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "message" => "Administrator access required."
    ]);
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

echo json_encode([
    "success" => true,
    "csrf_token" => $_SESSION['csrf_token']
]);
