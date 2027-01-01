<?php
// Created by Chan Ka hou
// Modified by Ling Han Lun
// Use to check whether a user is login and is an admin role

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
if ($_SESSION['role'] !== 'admin') {
    // Prevent unauthorised access to the admin related page.
    http_response_code(403);

    exit(
        "Access denied. Please log in with an authorised staff account."
    );
}

// Store the authenticated staff ID for use by other files.
$current_staff_id = (int) $_SESSION['user_id'];
?>
