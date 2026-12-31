<?php
session_start();
// Guests go to registration; other roles are blocked by member_auth.php.
if (!isset($_SESSION["user_id"])) {
    header("Location: auth.html?mode=signup");
    exit;
}
require_once __DIR__ . "/auth/member_auth.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . "/config/db.php";

$stmt = $conn->prepare("SELECT Full_Name, Email FROM user_information WHERE userId = ?");
$stmt->bind_param("i", $current_member_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
