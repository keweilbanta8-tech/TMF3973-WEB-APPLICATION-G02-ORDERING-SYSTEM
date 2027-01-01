<?php
session_start();
require_once "../config/db.php";

if(isset($_POST['submit'])) {
    $id = $_SESSION['user_id'];
    $fullName = $_POST['full_name'];
    $tel = $_POST['phone'];
    $userPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    if (specialCharacters($fullName)) {
        validationError("Invalid First Name");
    }

    if (!preg_match('/^60-1[0-9]-[0-9]{7,8}$/', $tel)) {
        validationError("Invalid Telephone");
    }

	$passwordPattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])\S{6,8}$/';

    if (!empty($userPassword)) {
        if (!preg_match($passwordPattern, $userPassword)) {
            validationError("Passwords should contain at least 1 characters, 1 numeric, 1 special characters and no space");
        }

        if ($userPassword != $confirmPassword) {
            validationError("Passwords Does Not Match!");
        }

        $passwordHash = password_hash($userPassword, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE user_information SET Full_Name = ?, Phone_Number = ?, Password = ? WHERE userId = ?");

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("sssi", $fullName, $tel, $passwordHash, $id);        
    }
    else {
        $stmt = $conn->prepare("UPDATE user_information SET Full_Name = ?, Phone_Number = ? WHERE userId = ?");

        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }

        $stmt->bind_param("ssi", $fullName, $tel, $id);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Update Successfully');window.location.href='../account.php';</script>";
    } else {
        die("Could not execute the insert query: " . $stmt->error);
    }

    $stmt->close();
}

function specialCharacters($string) {
    return preg_match('/[^a-zA-Z0-9 ]/', $string) > 0;
}

function validationError($message) {
    echo "<script>alert('$message');window.location.href='../account.php';</script>";
    exit;
}
?>