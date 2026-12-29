<?php
require "db.php";

if(isset($_POST['submit'])) {
    $fullName = $_POST['fullName'];
    $email = $_POST['email'];
    $tel = $_POST['telephone'];
    $userPassword = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $role = "member";

    if (specialCharacters($fullName)) {
        validationError("Invalid First Name");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        validationError("Invalid Email");
    }

    if (!preg_match('/^60-1[0-9]-[0-9]{7}$/', $tel)) {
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
        echo "<script>alert('Registered successful');window.location.href='./login.php';</script>";
    } else {
        die("Could not execute the insert query: " . $stmt->error);
    }

    $stmt->close();
}

function specialCharacters($string) {
    return preg_match('/[^a-zA-Z0-9 ]/', $string) > 0;
}

function validationError($message) {
    echo "<script>alert('$message');window.location.href='./signup.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
	<title>Sign Up</title>
	<script src="validation.js"></script>
	<link rel="stylesheet" href="login_register.css">
</head>
<body>
	<div>
		<image src="assets/coffee.png" class="background_img">
		<div class="form_style">
			<form method="post" action="signup.php" name="myForm" enctype="multipart/form-data" onsubmit="return(validate() && validateEmail() && validatePassword() && validateConfirmPassword());" novalidate>
				<p class="title">Create Your Account</p>
				<p class="subtitle">It's free, quick, and makes every cup more rewarding</p>
                <!-- <label style="color: red; font-weight: 1000;">*</label> -->
                <div class="form_group">
                    <label for="fullName">Full Name</label><br>
                    <input type="text" name="fullName" id="fullName" placeholder="e.g. Aina Rahman" autofocus required class="textfield"><br>
                    <span class="error-message"></span>
                </div>

                <div class="form_group">
                    <label for="email">Email Address</label><br>
				    <input type="email" name="email" id="email" placeholder="you@example.com" required class="textfield"><br>
                    <span class="error-message"></span>
                </div>

                <div class="form_group">
                    <label for="tel">Telephone</label><br>
                    <input type="tel" name="telephone" id="tel" placeholder="60-10-1234567" pattern="[6]{1}[0]{1}-[1]{1}[0-9]{1}-[0-9]{7}" required class="textfield"><br>
                    <span class="error-message"></span>
                </div>

                <div class="form_group">
                    <label for="password">Password</label><br>
                    <input type="password" name="password" id="password" placeholder="6 - 8 Characters" required class="textfield" minlength="6"><br>
                    <span class="error-message"></span>
                </div>

                <div class="form_group">
                    <label for="confirmPassword">Confirm Password</label><br>
                    <input type="password" name="confirmPassword" id="confirmPassword" placeholder="Re-enter your password" required class="textfield" minlength="6"><br>
                    <span class="error-message"></span>
                </div>

                <br>
				<input type="submit" name="submit" value="Create Account" class="submit_button">
			</form>
			<div class="direct">
				<p>Already a member? <a href="login.php">Log in</a></p>
			</div>				
		</div>

	</div>

</body>
</html>