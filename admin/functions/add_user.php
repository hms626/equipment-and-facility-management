<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Build username from Access ID + domain
    $accessId = trim($_POST['access_id'] ?? '');
    if (!preg_match('/^[A-Z][0-9A-Za-z]+$/', $accessId)) {
        $_SESSION['user_error'] = "Invalid Access ID format.";
        header("Location: ../users.php");
        exit();
    }
    $username   = $accessId . '@feuroosevelt.edu.ph';
    $email      = trim($_POST['email'] ?? '');
    $password   = trim($_POST['password']);
    $role       = trim($_POST['role']);
    $fname      = trim($_POST['fname']);
    $mname      = trim($_POST['mname']); // optional
    $lname      = trim($_POST['lname']);
    $department = trim($_POST['department'] ?? '');
    $program    = trim($_POST['program'] ?? '');
    $gradeLevel = trim($_POST['grade_level'] ?? '');

    // Validate email
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['user_error'] = "Invalid email address.";
        header("Location: ../users.php");
        exit();
    }

    $valid_roles = ['student', 'faculty', 'admin'];
    if (!in_array($role, $valid_roles)) {
        $_SESSION['user_error'] = "Invalid role selected.";
        header("Location: ../users.php");
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user (ensure fields are inserted into their correct columns)
    $stmt = $conn->prepare("INSERT INTO users (username, password, fname, mname, lname, email, department, program, grade_level, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssss", $username, $hashed_password, $fname, $mname, $lname, $email, $department, $program, $gradeLevel, $role);

    // Debugging log
    error_log("Add User POST Data: " . print_r($_POST, true));

    // Debugging log for field mapping
    error_log("Add User - Department: $department, Program: $program, Grade Level: $gradeLevel");

    if ($stmt->execute()) {
        $_SESSION['user_success'] = "User added successfully!";

        // --- Add log ---
        $fullName = $fname . ' ' . $mname . ' ' . $lname;
        $adminUsername = $_SESSION['username'];

        // Get admin ID
        $adminId = 0;
        $stmtAdmin = $conn->prepare("SELECT id FROM users WHERE username=?");
        $stmtAdmin->bind_param("s", $adminUsername);
        $stmtAdmin->execute();
        $stmtAdmin->bind_result($adminId);
        $stmtAdmin->fetch();
        $stmtAdmin->close();

        $action = "Added new user: $fullName ($username)";

        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");
        $logStmt->bind_param("iss", $adminId, $adminUsername, $action);
        $logStmt->execute();
        $logStmt->close();

    } else {
        $_SESSION['user_error'] = "Error adding user: " . $stmt->error;
    }

    $stmt->close();
    header("Location: ../users.php");
    exit();
}
?>
