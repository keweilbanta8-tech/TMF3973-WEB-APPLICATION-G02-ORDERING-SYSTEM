<?php
require_once "../config/db.php";

if(isset($_POST['submit'])) {
    $fullName = is_string($_POST['fullName'] ?? null) ? trim($_POST['fullName']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $tel = is_string($_POST['telephone'] ?? null) ? trim($_POST['telephone']) : '';
    $userPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmPassword = is_string($_POST['confirmPassword'] ?? null) ? $_POST['confirmPassword'] : '';
    $role = "member";

    if ($fullName === '' || strlen($fullName) > 255 || specialCharacters($fullName)) {
        validationError("Invalid First Name");
    }

    if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        validationError("Invalid Email");
    }

    if (!preg_match('/^60-1[0-9]-[0-9]{7,8}$/', $tel)) {
        validationError("Invalid Telephone");
    }

	$passwordPattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])\S{6,8}$/';

	if (!preg_match($passwordPattern, $userPassword)) {
		validationError("Passwords should contain at least 1 characters, 1 numeric, 1 special characters and no space");
	}

    if ($userPassword != $confirmPassword) {
        validationError("Passwords Does Not Match!");
    }

    $passwordHash = password_hash($userPassword, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("SELECT email, password FROM user_information WHERE email = ?");
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row) {
        validationError("This email had been registered. Please try another Email.");
    }

    $stmt = $conn->prepare("INSERT INTO user_information (Full_Name, Email, Phone_Number, Password, Role) VALUES (?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("sssss", $fullName, $email, $tel, $passwordHash, $role);

    if ($stmt->execute()) {
        echo "<script>alert('Registered successful');window.location.href='../auth.html';</script>";
    } else {
        die("Could not execute the insert query: " . $stmt->error);
    }

    $stmt->close();
}

function specialCharacters($string) {
    return preg_match('/[^a-zA-Z0-9 ]/', $string) > 0;
}

function validationError($message) {
    echo "<script>alert('$message');window.location.href='../auth.html?mode=signup';</script>";
    exit;
}
?>
