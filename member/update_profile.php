<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('POST request required.');
}
require __DIR__ . '/require_member.php';
$token = $_POST['csrf'] ?? '';
if (!is_string($token) || empty($_SESSION['account_csrf']) || !hash_equals($_SESSION['account_csrf'], $token)) {
    http_response_code(403);
    exit('This form has expired. Reload your account page and try again.');
}
$name = is_string($_POST['full_name'] ?? null) ? trim($_POST['full_name']) : '';
$phone = is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '';
$password = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
$confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

function profileError(string $message): void {
    global $name, $phone;
    $_SESSION['profile_error'] = $message;
    $_SESSION['profile_old'] = ['full_name' => substr($name, 0, 255), 'phone' => substr($phone, 0, 30)];
    header('Location: ../account.php?tab=profile', true, 303);
    exit;
}
if ($name === '' || strlen($name) > 255 || preg_match('/[^a-zA-Z0-9 ]/', $name)) {
    profileError('Please enter your name using letters, numbers and spaces.');
}
if (!preg_match('/^60-1[0-9]-[0-9]{7,8}$/', $phone)) {
    profileError('Please enter a phone number such as 60-10-1234567 or 60-10-12345678.');
}
if ($password !== '') {
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])\S{6,8}$/', $password)) {
        profileError('Use 6–8 characters with an uppercase letter, lowercase letter, number and special character.');
    }
    if ($password !== $confirm) profileError('The new passwords do not match.');
} elseif ($confirm !== '') {
    profileError('Please enter the new password before confirming it.');
}
try {
    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE user_information SET Full_Name=?, Phone_Number=?, Password=? WHERE userId=?');
        $stmt->bind_param('sssi', $name, $phone, $passwordHash, $current_member_id);
    } else {
        $stmt = $conn->prepare('UPDATE user_information SET Full_Name=?, Phone_Number=? WHERE userId=?');
        $stmt->bind_param('ssi', $name, $phone, $current_member_id);
    }
    $stmt->execute();
    $stmt->close();
    if ($password !== '') session_regenerate_id(true);
    unset($_SESSION['profile_old'], $_SESSION['profile_error']);
    $_SESSION['profile_success'] = 'Your profile has been updated.';
    header('Location: ../account.php?tab=profile', true, 303);
    exit;
} catch (mysqli_sql_exception $error) {
    error_log('Profile update failed: ' . $error->getMessage());
    profileError('Unable to save your profile right now. Please try again.');
}
