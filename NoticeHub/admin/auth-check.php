<?php
// admin/auth-check.php
function requireAdminAuth() {
    session_start();
    
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        // Store the attempted URL for redirect after login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        
        header("Location: login.php");
        exit();
    }
}

function isAdminLoggedIn() {
    session_start();
    return isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin';
}
?>