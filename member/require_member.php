<?php
if (session_status() === PHP_SESSION_NONE) session_start();
// Keep the server cart when guests go to the login page.
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth.html");
    exit;
}
require_once __DIR__ . "/../auth/member_auth.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once __DIR__ . "/../config/db.php";

$stmt = $conn->prepare("SELECT Full_Name, Email FROM user_information WHERE userId = ?");
$stmt->bind_param("i", $current_member_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    unset($_SESSION['user_id'], $_SESSION['role']);
    header('Location: ../auth.html');
    exit;
}
