<?php
session_start();

// Kick out anyone who is not logged in OR is not an member, so use this on the page that require login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member') {
    header("Location: auth.html");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
	<title>Main</title>
</head>
<body>
    <h1>member page</h1>
</body>
</html>