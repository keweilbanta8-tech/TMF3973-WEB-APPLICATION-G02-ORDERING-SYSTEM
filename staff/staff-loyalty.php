<?php
session_start();

// Allow administrators only
if (
    !isset($_SESSION['role'], $_SESSION['user_id']) ||
    $_SESSION['role'] !== 'admin'
) {
    http_response_code(403);
    exit("Access denied. Administrator login required.");
}

// Database connection
require_once '../config/db.php';

$conn->set_charset("utf8mb4");

// Retrieve customer loyalty records
$sql = "
    SELECT
        u.userId,
        u.Full_Name,
        u.Email,
        u.Phone_Number,
        l.membership_status,
        l.points_balance
    FROM user_information u
    LEFT JOIN loyalty_accounts l
        ON u.userId = l.userId
    WHERE u.Role = 'member'
    ORDER BY u.Full_Name ASC
";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    exit("Unable to retrieve loyalty records.");
}

$customers = [];

while ($row = $result->fetch_assoc()) {
    $customers[] = [
        "userId" => (int) $row["userId"],
        "name" => $row["Full_Name"],
        "email" => $row["Email"],
        "phone" => $row["Phone_Number"],
        "membership" => $row["membership_status"] ?? "Member",
        "points" => (int) ($row["points_balance"] ?? 0)
    ];
}

// Return JSON data
header("Content-Type: application/json; charset=utf-8");

echo json_encode([
    "success" => true,
    "customers" => $customers
]);
?>
