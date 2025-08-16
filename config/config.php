<?php
/**
 * Main Configuration File
 * Internship Management System
 */




if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define constants
define('BASE_URL', 'http://localhost/internship-management-system/public/');
define('UPLOAD_PATH', '../uploads/');
define('REPORTS_PATH', '../uploads/reports/');
define('DOCUMENTS_PATH', '../uploads/documents/');

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Africa/Douala');

// Include database configuration
require_once 'database.php';

// Helper functions
function redirect($url) {
    header("Location: " . $url);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function requireLogin() {
    $currentFile = basename($_SERVER['PHP_SELF']);
    if (!isLoggedIn() && $currentFile !== 'login.php') {
        redirect('login.php');
    }
}


function requireRole($role) {
    requireLogin();
    if (getUserRole() !== $role) {
        redirect('unauthorized.php');
    }
}

function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('M d, Y g:i A', strtotime($datetime));
}

// CSRF Protection
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>

