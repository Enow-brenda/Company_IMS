<?php
require_once '../config/config.php';

// Redirect to appropriate dashboard if logged in
if (isLoggedIn()) {
    $role = getUserRole();
    switch ($role) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'supervisor':
            redirect('supervisor/dashboard.php');
            break;
        case 'intern':
            redirect('intern/dashboard.php');
            break;
        default:
            redirect('login.php');
    }
} else {
    redirect('login.php');
}
?>

