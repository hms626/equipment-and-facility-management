<?php
session_start();
require 'db_connect.php';
require 'otp_service.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Fetch user info including email for OTP
    $stmt = $conn->prepare("
        SELECT id, password, role, fname, mname, lname, email, failed_attempts, account_status 
        FROM users 
        WHERE username = ?
    ");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($id, $hashed_password, $role, $fname, $mname, $lname, $email, $failed_attempts, $account_status);

    $action = '';

    if ($stmt->num_rows > 0) {
        $stmt->fetch();

        // Check if account is locked
        if ($account_status === 'locked' && in_array($role, ['student', 'faculty'])) {
            $_SESSION['login_error'] = "Account is locked. Please contact the admin.";
            $action = "Login attempt failed: account locked";
            
            // Log the failed attempt
            $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
            $logStmt->bind_param("isss", $id, $username, $role, $action);
            $logStmt->execute();
            $logStmt->close();
            
            header("Location: login.php");
            exit();
        }
        
        // Verify password
        if (password_verify($password, $hashed_password)) {
            
            // Check if user has email for OTP
            if (empty($email)) {
                // If no email, skip OTP and login directly (for backward compatibility)
                // You may want to force all users to have email instead
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $role;
                $_SESSION['fname'] = $fname;
                $_SESSION['user_id'] = $id;
                $_SESSION['fullname'] = trim($fname . ' ' . $mname . ' ' . $lname);
                $_SESSION['login_success'] = "Welcome back, $fname!";
                $_SESSION['logged_in'] = true;
                
                // Reset failed attempts
                $resetStmt = $conn->prepare("UPDATE users SET failed_attempts = 0 WHERE id = ?");
                $resetStmt->bind_param("i", $id);
                $resetStmt->execute();
                $resetStmt->close();
                
                // Log successful login without OTP
                $action = "Login successful (no email for OTP)";
                $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
                $logStmt->bind_param("isss", $id, $username, $role, $action);
                $logStmt->execute();
                $logStmt->close();
                
                // Redirect based on role
                if ($role === 'admin') {
                    header("Location: admin/dashboard.php");
                } elseif ($role === 'student') {
                    header("Location: student/dashboard.php");
                } elseif ($role === 'faculty') {
                    header("Location: faculty/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            }
            
            // Password is correct, now generate and send OTP
            
            // Check rate limiting for OTP
            if (!checkOTPRateLimit($conn, $email)) {
                $_SESSION['login_error'] = "Too many OTP requests. Please try again after 15 minutes.";
                header("Location: login.php");
                exit();
            }
            
            // Generate OTP
            $otp = generateOTP();
            
            // Save OTP to database
            if (saveOTP($conn, $email, $otp, $id)) {
                // Send OTP via email
                if (sendOTPEmail($email, $otp)) {
                    // Store user data in session temporarily for OTP verification
                    $_SESSION['otp_pending'] = true;
                    $_SESSION['otp_user_id'] = $id;
                    $_SESSION['otp_username'] = $username;
                    $_SESSION['otp_email'] = $email;
                    $_SESSION['otp_role'] = $role;
                    $_SESSION['otp_fname'] = $fname;
                    $_SESSION['otp_mname'] = $mname;
                    $_SESSION['otp_lname'] = $lname;
                    $_SESSION['otp_time'] = time();
                    
                    // Clear any existing login messages
                    unset($_SESSION['login_error']);
                    unset($_SESSION['login_success']);
                    
                    // Set a message for the OTP page
                    $_SESSION['login_message'] = "OTP has been sent to your email.";
                    
                    // Log OTP sent action
                    $action = "Login successful, OTP sent";
                    $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $logStmt->bind_param("isss", $id, $username, $role, $action);
                    $logStmt->execute();
                    $logStmt->close();
                    
                    // Redirect to OTP verification page
                    header("Location: verify_otp.php");
                    exit();
                    
                } else {
                    // Failed to send OTP email
                    $_SESSION['login_error'] = "Failed to send OTP. Please check your email configuration or contact support.";
                    
                    // Log the error
                    $action = "Login failed: OTP email not sent";
                    $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
                    $logStmt->bind_param("isss", $id, $username, $role, $action);
                    $logStmt->execute();
                    $logStmt->close();
                    
                    header("Location: login.php");
                    exit();
                }
            } else {
                // Failed to save OTP
                $_SESSION['login_error'] = "System error. Please try again later.";
                
                // Log the error
                $action = "Login failed: OTP generation error";
                $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
                $logStmt->bind_param("isss", $id, $username, $role, $action);
                $logStmt->execute();
                $logStmt->close();
                
                header("Location: login.php");
                exit();
            }
            
        } else {
            // Incorrect password - handle failed attempts
            $failed_attempts++;
            
            if ($failed_attempts >= 3 && in_array($role, ['student', 'faculty'])) {
                // Lock account after 3 failed attempts
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = ?, account_status = 'locked' WHERE id = ?");
                $stmt->bind_param("ii", $failed_attempts, $id);
                $stmt->execute();

                $_SESSION['login_error'] = "Too many failed attempts. Your account is now locked. Contact the admin.";
                $action = "Login attempt failed: account locked due to failed attempts";
            } else {
                // Update failed attempts count
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = ? WHERE id = ?");
                $stmt->bind_param("ii", $failed_attempts, $id);
                $stmt->execute();

                $remaining = 3 - $failed_attempts;
                if ($remaining > 0 && in_array($role, ['student', 'faculty'])) {
                    $_SESSION['login_error'] = "Incorrect password. You have $remaining attempt(s) remaining.";
                } else {
                    $_SESSION['login_error'] = "Incorrect username or password.";
                }
                $action = "Login attempt failed: incorrect password (attempt $failed_attempts)";
            }
            
            // Log failed attempt
            $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
            $logStmt->bind_param("isss", $id, $username, $role, $action);
            $logStmt->execute();
            $logStmt->close();
        }
        
    } else {
        // Username not found
        $_SESSION['login_error'] = "Invalid username or password";
        $action = "Login attempt failed: username not found";
        $id = 0;
        $role = '';
        
        // Log failed attempt
        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, ?, ?, NOW())");
        $logStmt->bind_param("isss", $id, $username, $role, $action);
        $logStmt->execute();
        $logStmt->close();
    }

    header("Location: login.php");
    exit();
}

// If not POST request, redirect to login
header("Location: login.php");
exit();
?>