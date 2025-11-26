<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/system_functions.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Shuchkin\SimpleXLSX;

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo "Unauthorized";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../users.php");
    exit();
}

if (!isset($_FILES['user_file']) || ($_FILES['user_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $_SESSION['user_error'] = "Please upload an Excel (.xlsx) or CSV file.";
    header("Location: ../users.php");
    exit();
}

$file = $_FILES['user_file'];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowedExtensions = ['xlsx', 'csv'];

if (!in_array($ext, $allowedExtensions, true)) {
    $_SESSION['user_error'] = "Unsupported file type. Please upload an .xlsx or .csv file.";
    header("Location: ../users.php");
    exit();
}

$rows = [];

try {
    if ($ext === 'xlsx') {
        $xlsx = SimpleXLSX::parse($file['tmp_name']);
        if (!$xlsx) {
            throw new RuntimeException(SimpleXLSX::parseError());
        }
        $rows = $xlsx->rows();
    } else {
        // CSV parsing
        $handle = fopen($file['tmp_name'], 'r');
        if (!$handle) {
            throw new RuntimeException("Unable to read uploaded CSV file.");
        }
        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            $rows[] = $data;
        }
        fclose($handle);
    }
} catch (Throwable $e) {
    $_SESSION['user_error'] = "Failed to read the uploaded file: " . $e->getMessage();
    header("Location: ../users.php");
    exit();
}

if (count($rows) < 2) {
    $_SESSION['user_error'] = "The uploaded file does not contain any data rows.";
    header("Location: ../users.php");
    exit();
}

$expectedHeaders = [
    'access id'   => 'access_id',
    'email'       => 'email',
    'first name'  => 'fname',
    'middle name' => 'mname',
    'last name'   => 'lname',
    'role'        => 'role',
    'department'  => 'department',
    'program'     => 'program',
    'grade level' => 'grade_level',
    'password'    => 'password'
];

$headerRow = array_shift($rows);
$headerMap = [];

foreach ($headerRow as $index => $headerValue) {
    $normalized = strtolower(trim($headerValue));
    if (isset($expectedHeaders[$normalized])) {
        $headerMap[$index] = $expectedHeaders[$normalized];
    }
}

if (count($headerMap) !== count($expectedHeaders)) {
    $_SESSION['user_error'] = "Invalid template. Please download the latest template and ensure all required columns are present.";
    header("Location: ../users.php");
    exit();
}

$maxRows = 500;
if (count($rows) > $maxRows) {
    $_SESSION['user_error'] = "Import limited to {$maxRows} rows at a time. Please split your file.";
    header("Location: ../users.php");
    exit();
}

$validRoles = ['student', 'faculty', 'admin'];
$issues = [];
$createdCount = 0;

$checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
$insertStmt = $conn->prepare("INSERT INTO users (username, password, fname, mname, lname, email, department, program, grade_level, role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if (!$checkStmt || !$insertStmt) {
    $_SESSION['user_error'] = "Failed to prepare database statements.";
    header("Location: ../users.php");
    exit();
}

$conn->begin_transaction();

foreach ($rows as $lineNumber => $rawRow) {
    // Build associative row using header map
    $rowData = [
        'access_id'  => '',
        'email'      => '',
        'fname'      => '',
        'mname'      => '',
        'lname'      => '',
        'role'       => '',
        'department' => '',
        'program'    => '',
        'grade_level'=> '',
        'password'   => ''
    ];

    foreach ($headerMap as $index => $field) {
        $rowData[$field] = isset($rawRow[$index]) ? trim((string)$rawRow[$index]) : '';
    }

    $rowNumber = $lineNumber + 2; // account for header row

    $accessId = strtoupper($rowData['access_id']);
    if ($accessId === '') {
        $issues[] = htmlspecialchars("Row {$rowNumber}: Access ID is required.", ENT_QUOTES, 'UTF-8');
        continue;
    }
    if (!preg_match('/^[A-Z][0-9A-Za-z]+$/', $accessId)) {
        $issues[] = htmlspecialchars("Row {$rowNumber}: Invalid Access ID format.", ENT_QUOTES, 'UTF-8');
        continue;
    }

    $email = strtolower($rowData['email']);
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $issues[] = htmlspecialchars("Row {$rowNumber}: Invalid email address.", ENT_QUOTES, 'UTF-8');
        continue;
    }

    $role = strtolower($rowData['role']);
    if (!in_array($role, $validRoles, true)) {
        $issues[] = htmlspecialchars("Row {$rowNumber}: Invalid role '{$rowData['role']}'.", ENT_QUOTES, 'UTF-8');
        continue;
    }

    $fname = $rowData['fname'];
    $lname = $rowData['lname'];
    if ($fname === '' || $lname === '') {
        $issues[] = htmlspecialchars("Row {$rowNumber}: First and last name are required.", ENT_QUOTES, 'UTF-8');
        continue;
    }

    // Username is now just the access ID (no @feuroosevelt.edu.ph suffix)
    $username = $accessId;

    $checkStmt->bind_param("ss", $username, $email);
    $checkStmt->execute();
    $checkStmt->store_result();
    if ($checkStmt->num_rows > 0) {
        $issues[] = htmlspecialchars("Row {$rowNumber}: User with Access ID {$accessId} or email {$email} already exists.", ENT_QUOTES, 'UTF-8');
        continue;
    }

    $plainPassword = $rowData['password'] !== '' ? $rowData['password'] : $accessId;
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

    $mname      = $rowData['mname'];
    $department = $rowData['department'];
    $program    = $rowData['program'];
    $gradeLevel = $rowData['grade_level'];

    $insertStmt->bind_param(
        "ssssssssss",
        $username,
        $hashedPassword,
        $fname,
        $mname,
        $lname,
        $email,
        $department,
        $program,
        $gradeLevel,
        $role
    );

    if ($insertStmt->execute()) {
        $createdCount++;
    } else {
        $issues[] = htmlspecialchars("Row {$rowNumber}: Database error - " . $insertStmt->error, ENT_QUOTES, 'UTF-8');
    }
}

try {
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    $_SESSION['user_error'] = "Import failed and changes were rolled back: " . $e->getMessage();
    header("Location: ../users.php");
    exit();
}

$checkStmt->close();
$insertStmt->close();

if ($createdCount > 0) {
    // Log action
    $adminUsername = $_SESSION['username'];
    $adminId = 0;
    $adminStmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    if ($adminStmt) {
        $adminStmt->bind_param("s", $adminUsername);
        $adminStmt->execute();
        $adminStmt->bind_result($adminId);
        $adminStmt->fetch();
        $adminStmt->close();
    }
    $action = "Bulk imported {$createdCount} user(s)";
    $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");
    if ($logStmt) {
        $logStmt->bind_param("iss", $adminId, $adminUsername, $action);
        $logStmt->execute();
        $logStmt->close();
    }
}

if ($createdCount > 0) {
    $_SESSION['user_success'] = "Imported {$createdCount} user(s) successfully.";
} else {
    $_SESSION['user_error'] = "No users were imported.";
}

if (!empty($issues)) {
    $_SESSION['user_import_issues'] = $issues;
}

header("Location: ../users.php");
exit();

