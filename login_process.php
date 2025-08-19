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

    if ($stmt->num_rows > 0) {
        $stmt->fetch();

        // Check if account is locked for student/faculty
        if ($account_status === 'locked' && in_array($role, ['student', 'faculty'])) {
            $_SESSION['login_error'] = "Account is locked. Please contact the admin.";
            header("Location: login.php");
            exit();
        }

        // Verify password
        if (password_verify($password, $hashed_password)) {
            // Reset failed attempts
            $stmt = $conn->prepare("UPDATE users SET failed_attempts = 0 WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $_SESSION['username'] = $username;
            $_SESSION['role'] = $role;
            $_SESSION['fname'] = $fname;
            $_SESSION['login_success'] = "Welcome back, $fname!";
            header("Location: login.php");
            exit();
        } else {
            // Increment failed attempts
            $failed_attempts++;
            if ($failed_attempts >= 3 && in_array($role, ['student', 'faculty'])) {
                // Lock account
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = ?, account_status = 'locked' WHERE id = ?");
                $stmt->bind_param("ii", $failed_attempts, $id);
                $stmt->execute();

                $_SESSION['login_error'] = "Too many failed attempts. Your account is now locked. Contact the admin.";
            } else {
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                $stmt->bind_param("ii", $failed_attempts, $id);
                $stmt->execute();

                $_SESSION['login_error'] = "Incorrect password. Attempt $failed_attempts of 3.";
            }

            header("Location: login.php");
            exit();
        }
    } else {
        $_SESSION['login_error'] = "Invalid username or password";
        header("Location: login.php");
        exit();
    }
}
?>
