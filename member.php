<?php
session_start();
// Example page, delete after everything done
// Kick out anyone who is not logged in OR is not an member, so use this on the page that require login
require_once 'auth/member_auth.php'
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