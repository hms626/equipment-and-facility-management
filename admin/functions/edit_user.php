<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Get JSON data from AJAX
$data = json_decode(file_get_contents('php://input'), true);

// Debugging log
error_log("Edit User Data: " . print_r($data, true));

// Check required fields
if(isset($data['id'], $data['fname'], $data['lname'], $data['username'], $data['role'], $data['account_status'])) {
    $id = intval($data['id']);
    $fname = trim($data['fname']);
    $mname = trim($data['mname'] ?? '');
    $lname = trim($data['lname']);
    $username = trim($data['username']);
    $department = trim($data['department'] ?? '');
    $program = trim($data['program'] ?? '');
    $grade_level = trim($data['grade_level'] ?? '');
    $role = trim($data['role']);
    $account_status = trim($data['account_status']);

    // Debugging log for field mapping
    error_log("Edit User - Department: $department, Program: $program, Grade Level: $grade_level");

    // Validate role
    if(!in_array($role,['admin','student','faculty'])){
        echo json_encode(['success'=>false,'message'=>'Invalid role']);
        exit();
    }

    // Validate account status
    if(!in_array($account_status,['active','locked'])){
        echo json_encode(['success'=>false,'message'=>'Invalid account status']);
        exit();
    }

    // Prepare update statement including program and grade_level when columns exist
    $hasProgram = $conn->query("SHOW COLUMNS FROM users LIKE 'program'");
    $hasGrade = $conn->query("SHOW COLUMNS FROM users LIKE 'grade_level'");
    if ($hasProgram && $hasProgram->num_rows > 0 && $hasGrade && $hasGrade->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE users SET fname=?, mname=?, lname=?, username=?, department=?, grade_level=?, program=?, role=?, account_status=? WHERE id=?");
        $stmt->bind_param("sssssssssi", $fname, $mname, $lname, $username, $department, $grade_level, $program, $role, $account_status, $id);
    } elseif ($hasGrade && $hasGrade->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE users SET fname=?, mname=?, lname=?, username=?, department=?, grade_level=?, role=?, account_status=? WHERE id=?");
        $stmt->bind_param("ssssssssi", $fname, $mname, $lname, $username, $department, $grade_level, $role, $account_status, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET fname=?, mname=?, lname=?, username=?, department=?, role=?, account_status=? WHERE id=?");
        $stmt->bind_param("sssssssi", $fname, $mname, $lname, $username, $department, $role, $account_status, $id);
    }

    if(!$stmt){
        echo json_encode(['success'=>false,'message'=>$conn->error]);
        exit();
    }

    // Update user (ensure fields are updated in their correct columns)
    $stmt = $conn->prepare("UPDATE users SET fname=?, mname=?, lname=?, username=?, department=?, program=?, grade_level=?, role=?, account_status=? WHERE id=?");
    $stmt->bind_param("sssssssssi", $fname, $mname, $lname, $username, $department, $program, $grade_level, $role, $account_status, $id);

    if($stmt->execute()){
        // --- Add log for this action ---
        $fullName = trim("$fname $mname $lname");
        $action = "Updated user: $fullName ($username)";

        // Get user id from session
        $userId = 0;
        $stmtUser = $conn->prepare("SELECT id FROM users WHERE username=?");
        $stmtUser->bind_param("s", $_SESSION['username']);
        $stmtUser->execute();
        $stmtUser->bind_result($userId);
        $stmtUser->fetch();
        $stmtUser->close();

        $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");
        $logStmt->bind_param("iss", $userId, $_SESSION['username'], $action);
        $logStmt->execute();
        $logStmt->close();

        echo json_encode(['success'=>true,'message'=>'User updated successfully']);
    } else {
        echo json_encode(['success'=>false,'message'=>$stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['success'=>false,'message'=>'Missing parameters']);
}
?>
