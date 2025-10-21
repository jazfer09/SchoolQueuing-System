<?php
require_once 'config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in before logging out
$wasLoggedIn = isAdminLoggedIn();

// Destroy all session data
session_unset();
session_destroy();

// Clear any session cookies
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Clear any remember me cookies if they exist
if (isset($_COOKIE['admin_remember'])) {
    setcookie('admin_remember', '', time() - 3600, '/');
}

// Start a new session for the success message
session_start();

// Redirect based on whether user was actually logged in
if ($wasLoggedIn) {
    // User was logged in, show success message
    header('Location: login.php?logout=success');
} else {
    // User wasn't logged in, just redirect to login
    header('Location: login.php');
}

exit;
?>