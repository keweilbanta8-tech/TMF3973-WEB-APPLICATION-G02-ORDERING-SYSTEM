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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header("Allow: POST");
    echo json_encode([
        "success" => false,
        "message" => "POST request required."
    ]);
    exit;
}
// Verify CSRF token before changing loyalty points
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (
    !is_string($csrfToken) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Invalid security token."
    ]);

    exit;
}

require_once '../config/db.php';

$input = json_decode(file_get_contents("php://input"), true);

$userId = filter_var(
    $input['userId'] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$amount = filter_var(
    $input['amount'] ?? null,
    FILTER_VALIDATE_INT
);

$reason = trim($input['reason'] ?? '');

if (
    $userId === false ||
    $amount === false ||
    $amount === 0 ||
    abs($amount) > 10000 ||
    $reason === '' ||
    strlen($reason) > 255
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid adjustment details."
    ]);
    exit;
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("
        SELECT l.loyalty_id, l.points_balance
        FROM loyalty_accounts l
        INNER JOIN user_information u
            ON l.userId = u.userId
        WHERE l.userId = ?
          AND u.Role = 'member'
        FOR UPDATE
    ");

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $account = $result->fetch_assoc();
    $stmt->close();

    if (!$account) {
        throw new RuntimeException("Customer loyalty account not found.");
    }

    $newBalance = (int)$account['points_balance'] + $amount;

    if ($newBalance < 0) {
        throw new RuntimeException("Insufficient loyalty points.");
    }

    $loyaltyId = (int)$account['loyalty_id'];
    $staffId = (int)$_SESSION['user_id'];

    $stmt = $conn->prepare("
        UPDATE loyalty_accounts
        SET points_balance = ?
        WHERE loyalty_id = ?
    ");

    $stmt->bind_param("ii", $newBalance, $loyaltyId);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        INSERT INTO loyalty_transactions
            (loyalty_id, points_change, reason, adjusted_by)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iisi",
        $loyaltyId,
        $amount,
        $reason,
        $staffId
    );

    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Loyalty points updated successfully.",
        "newBalance" => $newBalance
    ]);

} catch (Throwable $e) {
    $conn->rollback();

    error_log("Loyalty adjustment failed: " . $e->getMessage());

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Unable to update loyalty points."
    ]);
}
?>
