<?php
// Use to check whether a user is login and is a member role

// Start the session if it has not already been started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether the user is logged in as an administrator.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'member'
) {
    // Prevent unauthorised access to the member related page.
    http_response_code(403);
    header('Location: auth.html');
    exit(
        "Access denied. Please log in with a member account."
    );
}

// Store the authenticated member ID for use by other files.
$current_member_id = (int) $_SESSION['user_id'];
?>