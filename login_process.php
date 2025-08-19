<?php
session_start();
require 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Fetch user info including failed attempts and account status
    $stmt = $conn->prepare("SELECT id, password, role, fname, failed_attempts, account_status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed_password, $role, $fname, $failed_attempts, $account_status);

    $action = '';

    if ($stmt->num_rows > 0) {
        $stmt->fetch();

        // Check if account is locked
        if ($account_status === 'locked' && in_array($role, ['student', 'faculty'])) {
            $_SESSION['login_error'] = "Account is locked. Please contact the admin.";
            $action = "Login attempt failed: account locked";
        }
        // Verify password
        elseif (password_verify($password, $hashed_password)) {
            // Reset failed attempts
            $stmt = $conn->prepare("UPDATE users SET failed_attempts = 0 WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
            $_SESSION['fname'] = $fname;
            $_SESSION['login_success'] = "Welcome back, $fname!";
            $action = "Login successful";

        } else {
            // Increment failed attempts
            $failed_attempts++;
            if ($failed_attempts >= 3 && in_array($role, ['student', 'faculty'])) {
                // Lock account
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = ?, account_status = 'locked' WHERE id = ?");
                $stmt->bind_param("ii", $failed_attempts, $id);
                $stmt->execute();

                $_SESSION['login_error'] = "Too many failed attempts. Your account is now locked. Contact the admin.";
                $action = "Login attempt failed: account locked due to failed attempts";
            } else {
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                $stmt->bind_param("ii", $failed_attempts, $id);
                $stmt->execute();

                $_SESSION['login_error'] = "Incorrect password. Attempt $failed_attempts of 3.";
                $action = "Login attempt failed: incorrect password (attempt $failed_attempts)";
            }
        }
    } else {
        $_SESSION['login_error'] = "Invalid username or password";
        $action = "Login attempt failed: username not found";
        $id = 0;
        $role = '';
    }

    // --- Add log for this action ---
    $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
    $logStmt->bind_param("isss", $id, $username, $role, $action);
    $logStmt->execute();
    $logStmt->close();

    header("Location: login.php");
    exit();
}
?>
