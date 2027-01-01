<?php
// Use to check whether a user is login and is a member role

// Start the session if it has not already been started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect guests relative to the requested page, not this included file.
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $folder = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $loginPage = in_array($folder, ['member', 'staff', 'auth'], true) ? '../auth.html' : 'auth.html';
    header('Location: ' . $loginPage, true, 302);
    exit;
}
if ($_SESSION['role'] !== 'member') {
    // Prevent unauthorised access to the member related page.
    http_response_code(403);

    exit(
        "Access denied. Please log in with a member account."
    );
}

// Store the authenticated member ID for use by other files.
$current_member_id = (int) $_SESSION['user_id'];
?>
