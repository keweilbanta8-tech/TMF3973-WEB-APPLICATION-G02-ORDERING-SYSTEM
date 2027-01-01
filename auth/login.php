<?php
session_start();
require_once "../config/db.php";

if(isset($_POST['login'])) {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $userPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        validationError("Invalid Email");
    }

    $stmt = $conn->prepare("SELECT userId, Email, Password, Role FROM user_information WHERE Email = ?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row && password_verify($userPassword, $row['Password'])) {
		session_regenerate_id(true);
		$_SESSION['role'] = $row['Role'];
		$_SESSION['user_id'] = $row["userId"];
        unset($_SESSION['account_csrf'], $_SESSION['profile_error'], $_SESSION['profile_success'], $_SESSION['profile_old']);

		if ($row['Role'] === "admin") {
			header("location:../staff/order-management.php");
		}
		else if ($row["Role"] === "member") {
    header("Location: ../index.php");
}
        
        exit();
    }
    else {
		validationError("Invalid Email or Password");
    }
}
?>

<?php
function validationError($message) {
    echo "<script>alert('$message');window.location.href='../auth.html';</script>";
    exit;
}
?>
