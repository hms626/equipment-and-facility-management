<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username']);
    $password   = trim($_POST['password']);
    $role       = trim($_POST['role']);
    $fname      = trim($_POST['fname']);
    $mname      = trim($_POST['mname']); // optional
    $lname      = trim($_POST['lname']);
    $department = trim($_POST['department'] ?? '');
    $gradeLevel = trim($_POST['grade_level'] ?? '');

    $valid_roles = ['student', 'faculty', 'admin'];
    if (!in_array($role, $valid_roles)) {
        $_SESSION['user_error'] = "Invalid role selected.";
        header("Location: ../users.php");
        exit();
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user (include department and grade_level if column exists)
    $hasGrade = $conn->query("SHOW COLUMNS FROM users LIKE 'grade_level'");
    if ($hasGrade && $hasGrade->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO users (username, password, fname, mname, lname, department, grade_level, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $username, $hashed_password, $fname, $mname, $lname, $department, $gradeLevel, $role);
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, fname, mname, lname, department, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $username, $hashed_password, $fname, $mname, $lname, $department, $role);
    }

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
