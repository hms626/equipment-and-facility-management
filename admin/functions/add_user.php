<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/email_functions.php';

// Set JSON response header
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Check admin authentication
if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Build username from Access ID only (no domain suffix)
$accessId = trim($_POST['access_id'] ?? '');
if (!preg_match('/^[A-Z][0-9A-Za-z]+$/', $accessId)) {
    echo json_encode(['success' => false, 'message' => 'Invalid Access ID format.']);
    exit();
}

// Username is now just the access ID (e.g., R2023029811, A2023029003, F2023029805)
$username   = $accessId;
$email      = trim($_POST['email'] ?? '');
$password   = trim($_POST['password'] ?? '');
$role       = trim($_POST['role'] ?? '');
$fname      = trim($_POST['fname'] ?? '');
$mname      = trim($_POST['mname'] ?? ''); // optional
$lname      = trim($_POST['lname'] ?? '');
$department = trim($_POST['department'] ?? '');
$program    = trim($_POST['program'] ?? '');
$gradeLevel = trim($_POST['grade_level'] ?? '');

// Validate email
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit();
}

// Validate role
$valid_roles = ['student', 'faculty', 'admin'];
if (!in_array($role, $valid_roles)) {
    echo json_encode(['success' => false, 'message' => 'Invalid role selected.']);
    exit();
}

// Validate grade level for students
if ($role === 'student' && empty($gradeLevel)) {
    echo json_encode(['success' => false, 'message' => 'Grade Level is required for student accounts.']);
    exit();
}

// Check if username or email already exists
$checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
$checkStmt->bind_param("ss", $username, $email);
$checkStmt->execute();
$result = $checkStmt->get_result();
if ($result->num_rows > 0) {
    $checkStmt->close();
    echo json_encode(['success' => false, 'message' => 'Username or email already exists.']);
    exit();
}
$checkStmt->close();

// Generate secure password if not provided
$passwordGenerated = false;
if (empty($password)) {
    // Generate secure temporary password
    $password = generateSecurePassword();
    $passwordGenerated = true;
} else {
    // Validate password complexity if provided
    if (!validatePasswordComplexity($password)) {
        echo json_encode(['success' => false, 'message' => 'Password does not meet complexity requirements.']);
        exit();
    }
}

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert new user (password_changed_at = NULL indicates must change password)
$stmt = $conn->prepare("INSERT INTO users (username, password, fname, mname, lname, email, department, program, grade_level, role, password_changed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)");
$stmt->bind_param("ssssssssss", $username, $hashed_password, $fname, $mname, $lname, $email, $department, $program, $gradeLevel, $role);

if ($stmt->execute()) {
    $userId = $conn->insert_id;
    
    // Log admin action
    $fullName = trim($fname . ' ' . ($mname ? $mname . ' ' : '') . $lname);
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
    
    // Send welcome email
    $emailSent = false;
    $emailError = '';
    try {
        $emailBody = getNewUserWelcomeEmailBody($accessId, $password, $fullName, $passwordGenerated);
        $emailSent = sendEmailNotification($email, $fullName, "Your New School Account - Action Required", $emailBody);
        
        if (!$emailSent) {
            $emailError = 'User created but email could not be sent.';
        }
    } catch (Exception $e) {
        error_log("Email send error: " . $e->getMessage());
        $emailError = 'User created but email could not be sent: ' . $e->getMessage();
    }
    
    $stmt->close();
    
    $message = "User created successfully.";
    if ($emailSent) {
        $message .= " Welcome email sent to {$email}.";
    } else {
        $message .= " " . $emailError;
    }
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'email' => $email,
        'password_generated' => $passwordGenerated
    ]);
    
} else {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Error adding user: ' . $conn->error]);
}

/**
 * Generate secure temporary password
 * Requirements: 12 characters, mix of uppercase, lowercase, numbers, and special characters
 */
function generateSecurePassword($length = 12) {
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $numbers = '0123456789';
    $special = '!@#$%^&*';
    $all = $uppercase . $lowercase . $numbers . $special;
    
    // Ensure at least one of each type
    $password = '';
    $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
    $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
    $password .= $numbers[random_int(0, strlen($numbers) - 1)];
    $password .= $special[random_int(0, strlen($special) - 1)];
    
    // Fill the rest randomly
    for ($i = strlen($password); $i < $length; $i++) {
        $password .= $all[random_int(0, strlen($all) - 1)];
    }
    
    // Shuffle to randomize position
    return str_shuffle($password);
}

/**
 * Validate password complexity
 */
function validatePasswordComplexity($password) {
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return false; // No uppercase
    }
    if (!preg_match('/[a-z]/', $password)) {
        return false; // No lowercase
    }
    if (!preg_match('/[0-9]/', $password)) {
        return false; // No number
    }
    if (!preg_match('/[!@#$%^&*]/', $password)) {
        return false; // No special character
    }
    return true;
}
?>
