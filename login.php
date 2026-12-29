<?php
session_start();
require "db.php";

if(isset($_POST['login'])) {
    $email = $_POST['email'];
    $userPassword = $_POST['password'];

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

		if ($row['Role'] === "admin") {
			header("location:admin.php");
		}
		else if ($row["Role"] === "member") {
			header("location:member.php");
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
    echo "<script>alert('$message');window.location.href='./login.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
	<title>Login</title>
	<script src="validation.js"></script>
	<link rel="stylesheet" href="login_register.css">
</head>
<body>
	<image src="assets/coffee.png" class="background_img">
	<div class="form_style">
		<form method="post" action="login.php" name="myForm" enctype="multipart/form-data" onsubmit="return(validate() && validateEmail());">
			<p class="title">Log in to Roast & Run</p>
			<p class="subtitle">Pick up where you left off - and save on this order</p>

			<div class="form-group">
				<label for="email">Email Address</label><br>
				<input type="email" name="email" id="email" placeholder="you@example.com" required class="textfield"><br>
				<span class="error-message"></span>
			</div>

			<div class="form_group">
				<label for="password">Password</label><br>
				<input type="password" name="password" id="password" placeholder="At least 8 characters" required class="textfield"><br>
				<span class="error-message"></span>
			</div>

			<br>
			<input type="submit" name="login" value="Log In" class="submit_button">
		</form>	
		<div class="direct">
			<p>New to Roast & Run? <a href="signup.php">Register free</a></p>
		</div>			
	</div>
</body>
</html>