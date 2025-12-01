<?php
// Endpoint for users to CONFIRM that they requested a password reset
// This is the "YES, I requested this" step before any admin can reset the password.

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/email_functions.php';
require_once __DIR__ . '/../includes/notification_functions.php';

// Security headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");

// Only handle GET with token (support both query string and /token path style)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $token = $_GET['token'] ?? '';

    // Fallback: if token is not in query string, try to read from PATH_INFO like /confirm_password_reset.php/{token}
    if (empty($token) && !empty($_SERVER['PATH_INFO'])) {
        $token = ltrim($_SERVER['PATH_INFO'], '/');
    }

    if (empty($token)) {
        http_response_code(400);
        $errorMessage = 'Invalid request. Missing confirmation token.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }

    // Decode token: request_id|hash
    $decoded = base64_decode($token, true);
    if ($decoded === false) {
        http_response_code(400);
        $errorMessage = 'Invalid confirmation token format.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }

    $parts = explode('|', $decoded);
    if (count($parts) !== 2) {
        http_response_code(400);
        $errorMessage = 'Invalid confirmation token.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }

    $request_id = (int)$parts[0];
    $expected_hash = $parts[1];

    if ($request_id <= 0) {
        http_response_code(400);
        $errorMessage = 'Invalid request ID in confirmation token.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }

    // Look up reset request (must still be pending and not older than 24h)
    $stmt = $conn->prepare("
        SELECT prr.*, u.fname, u.mname, u.lname, u.email 
        FROM password_reset_requests prr
        INNER JOIN users u ON prr.user_id = u.id
        WHERE prr.id = ? 
          AND prr.status = 'pending'
          AND prr.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        LIMIT 1
    ");
    $stmt->bind_param('i', $request_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        http_response_code(410); // gone / already processed/expired
        $errorMessage = 'This password reset request is no longer valid or has already been processed.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }

    $request = $result->fetch_assoc();
    $stmt->close();

    // Verify token hash using same secret/inputs used when generating
    $calculated_hash = hash('sha256', $request['email'] . $request_id . 'EFMS_RESET_CONFIRM_2025');
    if (!hash_equals($calculated_hash, $expected_hash)) {
        error_log("SECURITY WARNING: Invalid confirm token hash attempted for password reset request #{$request_id}");
        http_response_code(400);
        $errorMessage = 'Security verification failed for this confirmation link.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }

    // Use transaction + SELECT ... FOR UPDATE to avoid race conditions
    $conn->begin_transaction();
    try {
        // Lock row and re-check state
        $checkStmt = $conn->prepare("SELECT id, status, user_confirmed FROM password_reset_requests WHERE id = ? FOR UPDATE");
        $checkStmt->bind_param('i', $request_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows === 0) {
            $checkStmt->close();
            $conn->rollback();
            http_response_code(410);
            $errorMessage = 'This password reset request is no longer available.';
            include __DIR__ . '/../templates/confirm_reset_error.php';
            exit();
        }

        $row = $checkResult->fetch_assoc();
        $checkStmt->close();

        if ($row['status'] !== 'pending') {
            $conn->rollback();
            http_response_code(410);
            $errorMessage = 'This password reset request has already been processed.';
            include __DIR__ . '/../templates/confirm_reset_error.php';
            exit();
        }

        if (!empty($row['user_confirmed'])) {
            // Already confirmed earlier – just show success page
            $conn->rollback();
            $alreadyConfirmed = true;
            include __DIR__ . '/../templates/confirm_reset_success.php';
            exit();
        }

        // Mark as confirmed by user
        $updateStmt = $conn->prepare("
            UPDATE password_reset_requests 
            SET user_confirmed = 1, user_confirmed_at = NOW()
            WHERE id = ? AND status = 'pending'
        ");
        $updateStmt->bind_param('i', $request_id);
        $updateStmt->execute();
        $affected = $updateStmt->affected_rows;
        $updateStmt->close();

        if ($affected === 0) {
            $conn->rollback();
            http_response_code(409);
            $errorMessage = 'Unable to confirm this request. It may have been processed already.';
            include __DIR__ . '/../templates/confirm_reset_error.php';
            exit();
        }

        // Now that the user has confirmed, notify all admins
        $fullName = trim($request['fname'] . ' ' . ($request['mname'] ?? '') . ' ' . $request['lname']);

        // Send admin email
        $adminEmailBody = getForgotPasswordAdminEmailBody(
            $fullName,
            $request['username'],
            $request['email'],
            $request['reason'] ?? ''
        );
        sendEmailToAdmins($conn, "Password Reset Request Confirmed - {$fullName}", $adminEmailBody);

        // Create in-app notifications for all admins
        $adminStmt = $conn->prepare("SELECT id FROM users WHERE role = 'admin'");
        $adminStmt->execute();
        $adminResult = $adminStmt->get_result();
        while ($admin = $adminResult->fetch_assoc()) {
            $title = "Password Reset Request Confirmed";
            $message = "User {$fullName} ({$request['username']}) confirmed a password reset request. Please review it in the Password Reset Requests page.";
            createUserNotification($conn, $admin['id'], 'incident_created', $title, $message, $request['user_id'], 'user');
        }
        $adminStmt->close();

        $conn->commit();

        $alreadyConfirmed = false;
        include __DIR__ . '/../templates/confirm_reset_success.php';
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error confirming password reset request #{$request_id}: " . $e->getMessage());
        http_response_code(500);
        $errorMessage = 'An error occurred while confirming your request. Please try again later or contact the administrator.';
        include __DIR__ . '/../templates/confirm_reset_error.php';
        exit();
    }
}

// Fallback for invalid access (no token / wrong method)
http_response_code(400);
$errorMessage = 'This confirmation link is invalid or incomplete.';
include __DIR__ . '/../templates/confirm_reset_error.php';
exit();


