<?php
// Created by Chan Ka hou
// Modified by Ling Han Lun
// Use to check whether a user is login and is an admin role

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
    // Prevent unauthorised access to the admin related page.
    http_response_code(403);
    header('Location: auth.html');
    exit(
        "Access denied. Please log in with an authorised staff account."
    );
}

// Store the authenticated staff ID for use by other files.
$current_staff_id = (int) $_SESSION['user_id'];
?>