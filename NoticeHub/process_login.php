<?php
session_start();
require_once 'config_database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        // Check if user exists by username or email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['is_active']) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                $_SESSION['success'] = "Welcome back, " . $user['username'] . "!";
                header('Location: dashboard.php');
                exit;
            } else {
                $_SESSION['error'] = "Account is deactivated!";
                header('Location: login.php');
                exit;
            }
        } else {
            $_SESSION['error'] = "Invalid credentials!";
            header('Location: login.php');
            exit;
        }

    } catch(PDOException $e) {
        $_SESSION['error'] = "Login failed: " . $e->getMessage();
        header('Location: login.php');
        exit;
    }
}
?>