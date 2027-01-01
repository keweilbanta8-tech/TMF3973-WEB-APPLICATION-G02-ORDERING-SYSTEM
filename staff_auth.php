
<?php
/**
 * UI-08: Order Management
 * Staff authentication and access control.
 */

// Start the session if it has not already been started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether the user is logged in as an administrator.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    // Prevent unauthorised access to the staff order management page.
    http_response_code(403);

    exit(
        "Access denied. Please log in with an authorised staff account."
    );
}

// Store the authenticated staff ID for use by other UI-08 files.
$current_staff_id = (int) $_SESSION['user_id'];
?>
