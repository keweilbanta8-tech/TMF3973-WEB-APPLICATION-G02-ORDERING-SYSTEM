<?php
session_start();

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Administrator access only
if (
    !isset($_SESSION['role'], $_SESSION['user_id']) ||
    $_SESSION['role'] !== 'admin'
) {
    respond(403, [
        "success" => false,
        "message" => "Administrator access required."
    ]);
}

$method = $_SERVER['REQUEST_METHOD'];

if (!in_array($method, ['GET', 'POST'], true)) {
    header("Allow: GET, POST");
    respond(405, [
        "success" => false,
        "message" => "Method not allowed."
    ]);
}

// Validate CSRF for changes
if ($method === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        respond(403, [
            "success" => false,
            "message" => "Invalid security token."
        ]);
    }
}

require_once '../config/db.php';

$conn->set_charset("utf8mb4");

try {
    // List rewards
    if ($method === 'GET') {
        $result = $conn->query("
            SELECT reward_id, reward_name, description,
                   points_required, discount_value, is_active
            FROM loyalty_rewards
            ORDER BY reward_id DESC
        ");

        if (!$result) {
            throw new RuntimeException("Unable to retrieve rewards.");
        }

        respond(200, [
            "success" => true,
            "rewards" => $result->fetch_all(MYSQLI_ASSOC)
        ]);
    }

    // Process changes
    $input = json_decode(file_get_contents("php://input"), true);

    if (!is_array($input)) {
        respond(400, [
            "success" => false,
            "message" => "Invalid JSON data."
        ]);
    }

    $action = $input['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $name = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');

        $points = filter_var(
            $input['points'] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        $discount = filter_var($input['discount_value'] ?? null, FILTER_VALIDATE_INT,
            ['options'=>['min_range'=>1,'max_range'=>100]]);

        if (
            $name === '' ||
            mb_strlen($name) > 150 ||
            mb_strlen($description) > 2000 ||
            $points === false ||
            $points > 1000000 ||
            $discount === false
        ) {
            respond(400, [
                "success" => false,
                "message" => "Invalid reward details."
            ]);
        }

        if ($action === 'add') {
            $stmt = $conn->prepare("
                INSERT INTO loyalty_rewards
                    (reward_name, description, points_required, discount_value)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param("ssii", $name, $description, $points, $discount);
        } else {
            $rewardId = filter_var(
                $input['rewardId'] ?? null,
                FILTER_VALIDATE_INT,
                ["options" => ["min_range" => 1]]
            );

            if ($rewardId === false) {
                respond(400, [
                    "success" => false,
                    "message" => "Invalid reward ID."
                ]);
            }

            $stmt = $conn->prepare("
                UPDATE loyalty_rewards
                SET reward_name = ?,
                    description = ?,
                    points_required = ?,
                    discount_value = ?
                WHERE reward_id = ?
            ");

            $stmt->bind_param(
                "ssiii",
                $name,
                $description,
                $points,
                $discount,
                $rewardId
            );
        }

        $stmt->execute();
        $stmt->close();

        respond(200, [
            "success" => true,
            "message" => "Reward saved successfully."
        ]);
    }

    if ($action === 'deactivate') {
        $rewardId = filter_var(
            $input['rewardId'] ?? null,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        if ($rewardId === false) {
            respond(400, [
                "success" => false,
                "message" => "Invalid reward ID."
            ]);
        }

        $stmt = $conn->prepare("
            UPDATE loyalty_rewards
            SET is_active = 0
            WHERE reward_id = ?
        ");

        $stmt->bind_param("i", $rewardId);
        $stmt->execute();
        $stmt->close();

        respond(200, [
            "success" => true,
            "message" => "Reward deactivated successfully."
        ]);
    }

    respond(400, [
        "success" => false,
        "message" => "Unknown action."
    ]);

} catch (Throwable $e) {
    error_log("Rewards management error: " . $e->getMessage());

    respond(500, [
        "success" => false,
        "message" => "Unable to process rewards request."
    ]);
}
?>
