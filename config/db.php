<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "roast_and_run_db";

$conn = new mysqli(
    $servername,
    $username,
    $password,
    $dbname
);

if ($conn->connect_error) {
    error_log("Database connection failed.");
    http_response_code(500);
    exit("Database connection unavailable.");
}

$conn->set_charset("utf8mb4");
?>
