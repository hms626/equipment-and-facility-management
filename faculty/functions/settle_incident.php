<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/system_functions.php';
efms_require_login(['faculty']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$user_id = $_SESSION['user_id'];
$incident_id = isset($_POST['incident_id']) ? (int)$_POST['incident_id'] : 0;

if ($incident_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid incident ID']);
    exit;
}

// Verify incident belongs to user
$stmt = $conn->prepare("SELECT id, status FROM borrowing_incidents WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $incident_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$incident = $result->fetch_assoc();
$stmt->close();

if (!$incident) {
    echo json_encode(['success' => false, 'message' => 'Incident not found or access denied']);
    exit;
}

if ($incident['status'] === 'settled') {
    echo json_encode(['success' => false, 'message' => 'Incident is already settled']);
    exit;
}

// Handle file upload
$settlement_receipt = null;
if (isset($_FILES['settlement_receipt']) && $_FILES['settlement_receipt']['error'] === UPLOAD_ERR_OK) {
    // Use upload helper for consistent path handling
    require_once __DIR__ . '/../../includes/upload_helper.php';
    
    // Ensure upload directory exists and is writable
    $dirCheck = ensureUploadDirectory('settlement_receipts');
    if (!$dirCheck['success']) {
        error_log($dirCheck['message']);
        echo json_encode(['success' => false, 'message' => 'Server error: ' . $dirCheck['message']]);
        exit;
    }
    
    $uploadDir = $dirCheck['path'];
    
    $file = $_FILES['settlement_receipt'];
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'application/pdf'];
    $maxSize = 5 * 1024 * 1024; // 5MB
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes) && !in_array($file['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only images and PDFs are allowed.']);
        exit;
    }
    
    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
        exit;
    }
    
    // Sanitize filename
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    if (!in_array($extension, $allowedExtensions)) {
        echo json_encode(['success' => false, 'message' => 'Invalid file extension.']);
        exit;
    }
    
    $fileName = 'receipt_' . $incident_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        // Store relative path from document root for database
        $settlement_receipt = getRelativeUploadPath($filePath);
    } else {
        error_log("Failed to move uploaded file. Source: " . $file['tmp_name'] . ", Destination: " . $filePath);
        echo json_encode(['success' => false, 'message' => 'Failed to upload receipt. Please try again.']);
        exit;
    }
} else {
    $errorMsg = 'Settlement receipt is required.';
    if (isset($_FILES['settlement_receipt']['error'])) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize directive.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE directive.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension.'
        ];
        $errorMsg = $uploadErrors[$_FILES['settlement_receipt']['error']] ?? 'Unknown upload error.';
    }
    echo json_encode(['success' => false, 'message' => $errorMsg]);
    exit;
}

// Get settlement notes
$settlement_notes = isset($_POST['settlement_notes']) ? trim($_POST['settlement_notes']) : '';

// Update incident status to pending_settlement (admin will review)
$stmt = $conn->prepare("UPDATE borrowing_incidents SET status = 'pending_settlement', settlement_receipt = ?, notes = CONCAT(COALESCE(notes, ''), IF(notes IS NULL OR notes = '', '', '\n\n'), 'Settlement Notes: ', ?), updated_at = NOW() WHERE id = ?");
$stmt->bind_param("ssi", $settlement_receipt, $settlement_notes, $incident_id);
$stmt->execute();
$stmt->close();

// Create notification for admins
$adminsQuery = $conn->query("SELECT id FROM users WHERE role = 'admin'");
if ($adminsQuery) {
    $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
    $title = "Incident Settlement Request";
    $message = "{$userName} has requested to mark incident #{$incident_id} as settled. Please review.";
    
    // Get equipment name for email
    $equipStmt = $conn->prepare("SELECT e.name FROM borrowing_incidents bi LEFT JOIN equipment e ON e.id = bi.item_id WHERE bi.id = ? LIMIT 1");
    $equipStmt->bind_param('i', $incident_id);
    $equipStmt->execute();
    $equipRes = $equipStmt->get_result();
    $equipRow = $equipRes->fetch_assoc();
    $equipment_name = $equipRow['name'] ?? 'Equipment';
    $equipStmt->close();
    
    // Check if admin_notifications table exists
    $checkTable = $conn->query("SHOW TABLES LIKE 'admin_notifications'");
    if ($checkTable && $checkTable->num_rows > 0) {
        $notifStmt = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (0, ?, 'incident', ?, ?, 0, NOW())");
        while ($admin = $adminsQuery->fetch_assoc()) {
            $notifStmt->bind_param("iss", $admin['id'], $title, $message);
            $notifStmt->execute();
        }
        $notifStmt->close();
    }
    
    // Send email to admins
    require_once __DIR__ . '/../../includes/email_functions.php';
    $emailBody = getSettlementRequestEmailBody($userName, $incident_id, $equipment_name, true);
    sendEmailToAdmins($conn, "Incident Settlement Request - #{$incident_id}", $emailBody);
}

// Create notification for user
require_once __DIR__ . '/../../includes/notification_functions.php';
if (function_exists('createUserNotification')) {
    createUserNotification(
        $conn,
        $user_id,
        'incident_updated',
        'Settlement Request Submitted',
        "Your request to settle incident #{$incident_id} has been submitted. Admin will review and confirm.",
        $incident_id,
        'incident'
    );
}

echo json_encode(['success' => true, 'message' => 'Settlement request submitted. Admin will review.']);

