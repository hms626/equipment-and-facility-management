<?php
// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set output buffering to catch any unexpected output
ob_start();

// Register error handler to catch fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Server error occurred: ' . $error['message'],
            'debug' => [
                'file' => $error['file'],
                'line' => $error['line'],
                'type' => $error['type']
            ]
        ]);
        exit;
    }
});

// Check HTTP method FIRST before doing anything else
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: Wrong HTTP method. Received: " . ($_SERVER['REQUEST_METHOD'] ?? 'NOT_SET') . ", Expected: POST. URI: " . ($_SERVER['REQUEST_URI'] ?? 'NOT_SET') . "\n", FILE_APPEND | LOCK_EX);
    echo json_encode([
        'success' => false, 
        'message' => 'Method not allowed. This endpoint only accepts POST requests.',
        'debug' => [
            'received_method' => $_SERVER['REQUEST_METHOD'] ?? 'NOT_SET',
            'expected_method' => 'POST',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'NOT_SET',
            'script_name' => $_SERVER['SCRIPT_NAME'] ?? 'NOT_SET'
        ]
    ]);
    exit();
}

try {
    session_start();
    require_once __DIR__ . '/../includes/db_connect.php';
    
    // Clear any output buffer before setting headers
    ob_clean();
    header('Content-Type: application/json');
} catch (Throwable $e) {
    ob_clean();
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Initialization error: ' . $e->getMessage()
    ]);
    exit;
}

// Log incoming POST data for debugging
// Note: FormData sends as multipart/form-data, so $_POST should be populated
$postData = [
    'POST' => $_POST,
    'raw_booking_id' => $_POST['booking_id'] ?? 'NOT_SET',
    'raw_booking_id_type' => gettype($_POST['booking_id'] ?? null),
    'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? 'NOT_SET',
    'CONTENT_TYPE' => $_SERVER['CONTENT_TYPE'] ?? 'NOT_SET',
    'POST_count' => count($_POST),
    'POST_keys' => array_keys($_POST),
    'booking_source' => $_POST['booking_source'] ?? 'NOT_SET',
    'session_username' => $_SESSION['username'] ?? 'NOT_SET',
    'session_role' => $_SESSION['role'] ?? 'NOT_SET'
];
@file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ===== RETURN REQUEST START =====\n", FILE_APPEND | LOCK_EX);
@file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Return POST: " . json_encode($postData) . "\n", FILE_APPEND | LOCK_EX);

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: Unauthorized access. Session: " . json_encode(['username' => $_SESSION['username'] ?? 'NOT_SET', 'role' => $_SESSION['role'] ?? 'NOT_SET']) . "\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Get booking_id - handle both string and integer inputs
// FormData should populate $_POST automatically
$raw_booking_id = $_POST['booking_id'] ?? null;

// Debug: Log what we received
if ($raw_booking_id === null) {
    // Try $_REQUEST as fallback (though it shouldn't be needed for POST)
    $raw_booking_id = $_REQUEST['booking_id'] ?? null;
    if ($raw_booking_id !== null) {
        @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] INFO: booking_id found in $_REQUEST instead of $_POST\n", FILE_APPEND | LOCK_EX);
    } else {
        // Try parsing raw input as multipart/form-data fallback
        $raw_input = @file_get_contents('php://input');
        if (!empty($raw_input)) {
            // Try to parse multipart/form-data manually
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] INFO: Trying to parse raw input. Length: " . strlen($raw_input) . "\n", FILE_APPEND | LOCK_EX);
            // Check if it contains booking_id
            if (preg_match('/name="booking_id"[\\r\\n]+([0-9]+)/', $raw_input, $matches)) {
                $raw_booking_id = $matches[1];
                @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] INFO: Found booking_id in raw input: {$raw_booking_id}\n", FILE_APPEND | LOCK_EX);
            }
        }
    }
}

// Final check - if still null, log everything for debugging
if ($raw_booking_id === null || $raw_booking_id === '' || $raw_booking_id === '0' || $raw_booking_id === 0) {
    $debug_info = [
        'POST' => $_POST,
        'REQUEST' => $_REQUEST,
        'SERVER_CONTENT_TYPE' => $_SERVER['CONTENT_TYPE'] ?? 'NOT_SET',
        'SERVER_REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? 'NOT_SET',
        'raw_booking_id' => $raw_booking_id,
        'POST_keys' => array_keys($_POST),
        'php_input' => @file_get_contents('php://input')
    ];
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: booking_id is null, empty, or zero. Debug info: " . json_encode($debug_info) . "\n", FILE_APPEND | LOCK_EX);
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ===== RETURN REQUEST END (ERROR - NO BOOKING ID) =====\n\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID.', 'debug' => $debug_info]);
    exit();
}

$booking_id = intval($raw_booking_id);
$return_qty = isset($_POST['return_qty']) ? intval($_POST['return_qty']) : (isset($_REQUEST['return_qty']) ? intval($_REQUEST['return_qty']) : 0);
// Accept 'mark_status' (from admin UI) or 'return_type' (from student/faculty UI).
$raw_mark_status = $_POST['mark_status'] ?? ($_POST['return_type'] ?? ($_REQUEST['mark_status'] ?? ($_REQUEST['return_type'] ?? ''))); // Returned | Lost | Damaged
$mark_status = ucfirst(strtolower($raw_mark_status)); // Normalize to "Returned", "Damaged", "Lost"
$booking_source = $_POST['booking_source'] ?? ($_REQUEST['booking_source'] ?? 'regular'); // regular | walkin
$admin_force = isset($_POST['admin_force']) && ($_POST['admin_force'] === '1' || $_POST['admin_force'] === 'true');
// optional return_time provided by admin (client) in 'Y-m-d H:i' or 'Y-m-d H:i:s'
$return_time_raw = trim($_POST['return_time'] ?? ($_REQUEST['return_time'] ?? ''));
$return_time = null;

@file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Parsed values: booking_id={$booking_id}, return_qty={$return_qty}, mark_status='{$mark_status}', booking_source='{$booking_source}'\n", FILE_APPEND | LOCK_EX);

// --- Conditional Validation ---
if ($booking_id <= 0) {
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: booking_id <= 0. raw='{$raw_booking_id}', intval={$booking_id}. POST: " . json_encode($_POST) . "\n", FILE_APPEND | LOCK_EX);
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ===== RETURN REQUEST END (ERROR - INVALID BOOKING ID) =====\n\n", FILE_APPEND | LOCK_EX);
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID.', 'debug' => ['raw_booking_id' => $raw_booking_id, 'intval_booking_id' => $booking_id, 'POST' => $_POST]]);
    exit();
}

// Determine booking type to apply correct validation rules
$booking_type_check = null;
$has_return_request = false;

// First, try to determine booking source if not explicitly set
if (empty($booking_source) || $booking_source === 'regular') {
    // Check both tables to determine booking source
    $stmt_check_walkin = $conn->prepare("SELECT id, booking_type FROM walkin_bookings WHERE id = ? LIMIT 1");
    $stmt_check_walkin->bind_param('i', $booking_id);
    $stmt_check_walkin->execute();
    $result_walkin = $stmt_check_walkin->get_result();
    
    if ($result_walkin && $result_walkin->num_rows > 0) {
        $booking_source = 'walkin';
        $row_check = $result_walkin->fetch_assoc();
        $booking_type_check = $row_check['booking_type'] ?? null;
        @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Auto-detected walk-in booking. booking_id={$booking_id}, booking_type={$booking_type_check}\n", FILE_APPEND | LOCK_EX);
    } else {
        // Check regular bookings
        $stmt_check_regular = $conn->prepare("SELECT id, returnStatus FROM equipment_bookings WHERE id = ? LIMIT 1");
        $stmt_check_regular->bind_param('i', $booking_id);
        $stmt_check_regular->execute();
        $result_regular = $stmt_check_regular->get_result();
        
        if ($result_regular && $result_regular->num_rows > 0) {
            $booking_source = 'regular';
            $check_row = $result_regular->fetch_assoc();
            $has_return_request = (isset($check_row['returnStatus']) && $check_row['returnStatus'] === 'requests');
            $booking_type_check = 'equipment';
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Auto-detected regular booking. booking_id={$booking_id}\n", FILE_APPEND | LOCK_EX);
        } else {
            $stmt_check_walkin->close();
            $stmt_check_regular->close();
            $error_msg = "Invalid booking ID: Booking {$booking_id} not found in walk-in or regular bookings.";
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: {$error_msg}\n", FILE_APPEND | LOCK_EX);
            echo json_encode(['success' => false, 'message' => $error_msg, 'debug' => ['booking_id' => $booking_id, 'booking_source' => $booking_source]]);
            exit();
        }
        $stmt_check_regular->close();
    }
    $stmt_check_walkin->close();
} else {
    // Booking source is explicitly set - but still check both tables as fallback
    if ($booking_source === 'walkin') {
        $stmt_check = $conn->prepare("SELECT id, booking_type FROM walkin_bookings WHERE id = ? LIMIT 1");
        $stmt_check->bind_param('i', $booking_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        if ($result_check && $result_check->num_rows > 0) {
            $row_check = $result_check->fetch_assoc();
            $booking_type_check = $row_check['booking_type'] ?? null;
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Walk-in booking found. booking_id={$booking_id}, booking_type={$booking_type_check}\n", FILE_APPEND | LOCK_EX);
        } else {
            $booking_type_check = null;
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: Walk-in booking not found. Trying regular bookings as fallback. booking_id={$booking_id}\n", FILE_APPEND | LOCK_EX);
            // Fallback: check regular bookings
            $stmt_check_regular = $conn->prepare("SELECT id, returnStatus FROM equipment_bookings WHERE id = ? LIMIT 1");
            $stmt_check_regular->bind_param('i', $booking_id);
            $stmt_check_regular->execute();
            $result_regular = $stmt_check_regular->get_result();
            if ($result_regular && $result_regular->num_rows > 0) {
                $booking_source = 'regular';
                $check_row = $result_regular->fetch_assoc();
                $has_return_request = (isset($check_row['returnStatus']) && $check_row['returnStatus'] === 'requests');
                $booking_type_check = 'equipment';
                @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Found in regular bookings instead. booking_id={$booking_id}\n", FILE_APPEND | LOCK_EX);
            } else {
                $stmt_check_regular->close();
                echo json_encode(['success' => false, 'message' => 'Invalid booking ID: Booking not found in walk-in or regular bookings.']);
                exit();
            }
            $stmt_check_regular->close();
        }
        $stmt_check->close();
        if ($booking_type_check === null && $booking_source === 'walkin') {
            echo json_encode(['success' => false, 'message' => 'Invalid booking ID: Walk-in booking not found.']);
            exit();
        }
    } else {
        // Regular bookings - check equipment_bookings first, then walk-in as fallback
        $stmt_check = $conn->prepare("SELECT id, returnStatus FROM equipment_bookings WHERE id = ? LIMIT 1");
        $stmt_check->bind_param('i', $booking_id);
        $stmt_check->execute();
        $check_result = $stmt_check->get_result();
        if ($check_result && $check_result->num_rows > 0) {
            $check_row = $check_result->fetch_assoc();
            $has_return_request = (isset($check_row['returnStatus']) && $check_row['returnStatus'] === 'requests');
            $booking_type_check = 'equipment';
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Regular booking found. booking_id={$booking_id}\n", FILE_APPEND | LOCK_EX);
        } else {
            // Fallback: check walk-in bookings
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Regular booking not found. Trying walk-in bookings as fallback. booking_id={$booking_id}\n", FILE_APPEND | LOCK_EX);
            $stmt_check_walkin = $conn->prepare("SELECT id, booking_type FROM walkin_bookings WHERE id = ? LIMIT 1");
            $stmt_check_walkin->bind_param('i', $booking_id);
            $stmt_check_walkin->execute();
            $result_walkin = $stmt_check_walkin->get_result();
            if ($result_walkin && $result_walkin->num_rows > 0) {
                $booking_source = 'walkin';
                $row_check = $result_walkin->fetch_assoc();
                $booking_type_check = $row_check['booking_type'] ?? null;
                @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Found in walk-in bookings instead. booking_id={$booking_id}, booking_type={$booking_type_check}\n", FILE_APPEND | LOCK_EX);
            } else {
                $stmt_check_walkin->close();
                $error_msg = "Invalid booking ID: Booking {$booking_id} not found in regular or walk-in bookings.";
                @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: {$error_msg}\n", FILE_APPEND | LOCK_EX);
                echo json_encode(['success' => false, 'message' => $error_msg, 'debug' => ['booking_id' => $booking_id, 'booking_source' => $booking_source]]);
                exit();
            }
            $stmt_check_walkin->close();
        }
        $stmt_check->close();
    }
}

// Add pre-validation logging as requested
@file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] PRE-VALIDATION: booking_id={$booking_id}, booking_type_check={$booking_type_check}, return_qty={$return_qty}, mark_status='{$mark_status}', raw_mark_status='{$raw_mark_status}'\n", FILE_APPEND | LOCK_EX);

// For facility walk-ins, status is not required. Set a default to pass validation.
if ($booking_type_check === 'facility') {
    $mark_status = 'Returned'; // Default for facilities (not used in logic, but prevents validation failure)
}

// Apply validation based on booking type
if ($booking_type_check === 'equipment') {
    // Equipment returns require quantity and a valid status
    if ($return_qty <= 0 || !in_array($mark_status, ['Returned', 'Damaged', 'Lost'])) {
        $log_message = "Invalid equipment return input: booking_id=$booking_id, return_qty=$return_qty, mark_status=$mark_status";
        @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] " . $log_message . "\n", FILE_APPEND | LOCK_EX);
        echo json_encode(['success' => false, 'message' => 'Invalid booking, quantity, or return type for equipment.']);
        exit;
    }
}
// For facilities, only a valid booking_id is needed, which is already checked. No further validation is required here.

if ($return_time_raw !== '') {
    // try to parse and normalize
    $dt = date_create($return_time_raw);
    if ($dt) {
        $return_time = $dt->format('Y-m-d H:i:s');
    } else {
        // leave as null; server will fallback to NOW()
        $return_time = null;
    }
}

try {
    $conn->begin_transaction();

    $equipment_id = 0;
    $qty = 0;
    $equip_status = '';
    $booking_type = null; // Initialize to null

    $forced = false;
    if ($booking_source === 'walkin') {
        // Load walk-in booking (equipment or facility) and lock row
        // Try to get equipment_status if column exists, otherwise use NULL
        $stmt = $conn->prepare("SELECT booking_type, item_id, COALESCE(quantity, 1) AS quantity, 
            COALESCE(equipment_status, '') AS equipment_status 
            FROM walkin_bookings WHERE id = ? FOR UPDATE");
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if (!$result || $result->num_rows === 0) {
            $stmt->close();
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ERROR: Walk-in booking not found in process_return. booking_id={$booking_id}\n", FILE_APPEND | LOCK_EX);
            throw new Exception('Return not allowed: walk-in booking not found.');
        }
        $row = $result->fetch_assoc();
        $booking_type = $row['booking_type'] ?? null;
        $equipment_id = $row['item_id'] ?? 0;
        $qty = $row['quantity'] ?? 1;
        $equip_status = $row['equipment_status'] ?? '';
        $stmt->close();

        // If booking is equipment, allow processing (we already verified it exists above)
        // The booking was found, so we can proceed with the return
        // Admin can process returns for any walk-in equipment booking that exists
    } else {
        // Load regular booking that is in a borrowable state or has a return request
        // Also check if the equipment itself is in Maintenance status
        // Allow bookings with returnStatus='requests' to be processed
        $stmt = $conn->prepare("SELECT eb.equipment_id, eb.quantity, eb.equipment_status, e.status AS equip_status 
            FROM equipment_bookings eb 
            LEFT JOIN equipment e ON e.id = eb.equipment_id 
            WHERE eb.id=? AND (eb.status='Approved' OR eb.status='Walk-in') 
            AND (eb.equipment_status='Borrowed' OR eb.equipment_status IS NULL OR eb.equipment_status='' OR eb.returnStatus='requests') FOR UPDATE");
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $equipment_maintenance_status = '';
        $stmt->bind_result($equipment_id, $qty, $equip_status, $equipment_maintenance_status);
        if (!$stmt->fetch()) {
            $stmt->close();
            // Fetch current booking state for diagnostics and consider forced return
            $info = $conn->prepare("SELECT id, status, equipment_status, quantity, equipment_id, returnStatus FROM equipment_bookings WHERE id = ? LIMIT 1");
            $info->bind_param('i', $booking_id);
            $info->execute(); $res = $info->get_result();
            if ($res && ($row = $res->fetch_assoc())) {
                // Check if booking has a return request - allow processing even if status doesn't match exactly
                if (isset($row['returnStatus']) && $row['returnStatus'] === 'requests') {
                    // Booking has a return request, allow processing
                    $info->close();
                    $stmt2 = $conn->prepare("SELECT eb.equipment_id, eb.quantity, eb.equipment_status 
                        FROM equipment_bookings eb 
                        WHERE eb.id = ? FOR UPDATE");
                    $stmt2->bind_param('i', $booking_id);
                    $stmt2->execute();
                    $stmt2->bind_result($equipment_id, $qty, $equip_status);
                    if (!$stmt2->fetch()) {
                        $stmt2->close();
                        throw new Exception('Return not allowed: unable to lock booking for return request processing.');
                    }
                    $stmt2->close();
                } elseif ($admin_force) {
                    $forced = true;
                    $info->close();
                    $stmt2 = $conn->prepare("SELECT eb.equipment_id, eb.quantity, eb.equipment_status 
                        FROM equipment_bookings eb 
                        WHERE eb.id = ? FOR UPDATE");
                    $stmt2->bind_param('i', $booking_id);
                    $stmt2->execute();
                    $stmt2->bind_result($equipment_id, $qty, $equip_status);
                    if (!$stmt2->fetch()) {
                        $stmt2->close();
                        throw new Exception('Return not allowed: unable to lock booking for forced return.');
                    }
                    $stmt2->close();
                } else {
                    $diag = json_encode(['table'=>'equipment_bookings','id'=>$row['id'],'status'=>$row['status'],'equipment_status'=>$row['equipment_status'],'quantity'=>$row['quantity'],'equipment_id'=>$row['equipment_id'],'returnStatus'=>$row['returnStatus']??'']);
                    $info->close();
                    throw new Exception('Return not allowed: booking current state: ' . $diag);
                }
            } else {
                // Booking not found
                $info->close();
                throw new Exception('Return not allowed: booking not found.');
            }
        }
        $stmt->close();
        
        // Allow returns even if equipment is in Maintenance status (admin can process returns for maintenance items)
        // No additional blocking needed here
    }

    $apply_qty = min($qty, $return_qty);

    // Adjust equipment counters if Lost/Damaged
    if (in_array($mark_status, ['Lost', 'Damaged'])) {
        $col = $mark_status === 'Lost' ? 'lost_count' : 'damaged_count';
        $conn->query("UPDATE equipment SET {$col} = {$col} + " . intval($apply_qty) . ", updated_at = NOW() WHERE id = " . intval($equipment_id));

        // Create borrowing incident record (for regular equipment bookings and walk-ins)
        try {
            $incident_type = strtolower($mark_status) === 'lost' ? 'lost' : 'damaged';
            // Get severity from POST data, default to 'minor' if not provided
            $severity = isset($_POST['severity']) ? trim(strtolower($_POST['severity'])) : 'minor';
            // Validate severity value
            if (!in_array($severity, ['minor', 'moderate', 'major', 'critical'])) {
                $severity = 'minor';
            }
            $dueDate       = (new DateTime('today'))->add(new DateInterval('P7D'))->format('Y-m-d');

            // Resolve user_id depending on booking source
            $incident_user_id = null;
            if ($booking_source === 'walkin') {
                $stmtUser = $conn->prepare("SELECT user_id FROM walkin_bookings WHERE id = ? LIMIT 1");
                $stmtUser->bind_param('i', $booking_id);
            } else {
                $stmtUser = $conn->prepare("SELECT user_id FROM equipment_bookings WHERE id = ? LIMIT 1");
                $stmtUser->bind_param('i', $booking_id);
            }
            if ($stmtUser) {
                $stmtUser->execute();
                $stmtUser->bind_result($incident_user_id);
                $stmtUser->fetch();
                $stmtUser->close();
            }

            if ($incident_user_id) {
                $booking_type_for_incident = 'equipment';
                $notes = isset($_POST['incident_notes']) ? trim((string)$_POST['incident_notes']) : '';
                $stmtInc = $conn->prepare("
                    INSERT INTO borrowing_incidents
                        (booking_id, booking_type, item_id, user_id, incident_type, severity, estimated_cost, status, due_date, escalated_to, restrictions_applied, notes)
                    VALUES (?, ?, ?, ?, ?, ?, NULL, 'pending', ?, 'none', 0, ?)
                ");
                $stmtInc->bind_param(
                    'isiissss',
                    $booking_id,
                    $booking_type_for_incident,
                    $equipment_id,
                    $incident_user_id,
                    $incident_type,
                    $severity,
                    $dueDate,
                    $notes
                );
                $stmtInc->execute();
                $incident_id = $conn->insert_id;
                $stmtInc->close();
                
                // Get equipment name for notification
                $equipStmt = $conn->prepare("SELECT name FROM equipment WHERE id = ? LIMIT 1");
                $equipStmt->bind_param('i', $equipment_id);
                $equipStmt->execute();
                $equipRes = $equipStmt->get_result();
                $equipRow = $equipRes->fetch_assoc();
                $equipment_name = $equipRow['name'] ?? 'Equipment';
                $equipStmt->close();
                
                // Create notification for user
                require_once __DIR__ . '/../includes/notification_functions.php';
                $incidentTitle = $incident_type === 'lost' ? 'Equipment Lost' : 'Equipment Damaged';
                $incidentMessage = "An incident has been recorded for {$equipment_name}";
                
                // Add severity information if damaged
                if ($incident_type === 'damaged' && $severity) {
                    $severityLabel = ucfirst($severity);
                    $incidentMessage .= " (Severity: {$severityLabel})";
                }
                
                $incidentMessage .= ". Please coordinate with the office regarding this matter.";
                
                if ($notes) {
                    $incidentMessage .= " Notes: {$notes}";
                }
                
                createUserNotification(
                    $conn,
                    $incident_user_id,
                    'incident_created',
                    $incidentTitle,
                    $incidentMessage,
                    $incident_id,
                    'incident'
                );
                
                // Send email notification to user
                require_once __DIR__ . '/../includes/email_functions.php';
                $userInfo = getUserEmailInfo($conn, $incident_user_id);
                if ($userInfo && !empty($userInfo['email'])) {
                    $emailBody = getIncidentCreatedEmailBody($equipment_name, $incident_type, $severity, $incident_id, $dueDate, $notes);
                    $emailSubject = $incidentTitle . " - Incident #{$incident_id}";
                    sendEmailNotification($userInfo['email'], $userInfo['name'], $emailSubject, $emailBody);
                }
                
                // Send email notification to admins
                $adminEmailBody = "
                <html>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                        <h2 style='color: #dc2626;'>New Incident Reported</h2>
                        <p>Dear Admin,</p>
                        <p>A new incident has been recorded:</p>
                        <div style='background: #fef2f2; padding: 15px; border-radius: 5px; margin: 15px 0; border-left: 4px solid #dc2626;'>
                            <p><strong>Incident ID:</strong> #{$incident_id}</p>
                            <p><strong>Equipment:</strong> " . htmlspecialchars($equipment_name) . "</p>
                            <p><strong>Type:</strong> " . ucfirst($incident_type) . "</p>
                            " . ($severity && $incident_type === 'damaged' ? "<p><strong>Severity:</strong> " . ucfirst($severity) . "</p>" : "") . "
                            <p><strong>Due Date:</strong> {$dueDate}</p>
                        </div>
                        <p>Please review this incident in the admin dashboard.</p>
                    </div>
                </body>
                </html>";
                sendEmailToAdmins($conn, "New Incident Reported - #{$incident_id}", $adminEmailBody);
            }
        } catch (Throwable $tInc) {
            // Do not block the main return flow if incident logging fails; just log it
            @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] INCIDENT LOG ERROR: " . $tInc->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        }
    }

    // Reduce booking quantity or mark returned
    if ($booking_source === 'walkin') {
        // Handle walk-in booking
        if (strtolower($booking_type) === 'facility') {
            // For facilities, mark as Done when fully finished or finished early
            // We don't track damaged/lost for facilities
            if ($return_time) {
                $sqlDesc = "UPDATE walkin_bookings SET status='Completed', return_time=? WHERE id=?";
                $stmt3 = $conn->prepare("UPDATE walkin_bookings SET status = 'Completed', return_time = ? WHERE id = ?");
                $stmt3->bind_param('si', $return_time, $booking_id);
            } else {
                $sqlDesc = "UPDATE walkin_bookings SET status='Completed', return_time=NOW() WHERE id=?";
                $stmt3 = $conn->prepare("UPDATE walkin_bookings SET status = 'Completed', return_time = NOW() WHERE id = ?");
                $stmt3->bind_param('i', $booking_id);
            }
            // Log pre-exec
            @file_put_contents(__DIR__ . '/debug_log.txt', "[".date('Y-m-d H:i:s')."] About to execute: {$sqlDesc}; params: booking_id={$booking_id}; return_time={$return_time}\n", FILE_APPEND | LOCK_EX);
            $execOk = $stmt3->execute();
            $affected = $stmt3->affected_rows;
            $stmterr = $stmt3->error;
            @file_put_contents(__DIR__ . '/debug_log.txt', "[".date('Y-m-d H:i:s')."] Exec result: execOk=".($execOk? '1':'0')."; affected_rows={$affected}; stmt_error={$stmterr}\n", FILE_APPEND | LOCK_EX);
            // Fetch the full row after update to see what DB now contains
            $s2 = $conn->prepare("SELECT * FROM walkin_bookings WHERE id = ? LIMIT 1");
            $s2->bind_param('i', $booking_id);
            $s2->execute(); $r2 = $s2->get_result(); $rowAfter = $r2 ? $r2->fetch_assoc() : null; $s2->close();
            @file_put_contents(__DIR__ . '/debug_log.txt', "[".date('Y-m-d H:i:s')."] Row after update: " . json_encode($rowAfter) . "\n", FILE_APPEND | LOCK_EX);
            $stmt3->close();
        } else {
            // equipment (existing behavior)
            if ($apply_qty < $qty) {
                // Partial return: reduce quantity; keep remaining borrowed
                $stmt2 = $conn->prepare("UPDATE walkin_bookings SET quantity = quantity - ? WHERE id = ?");
                $stmt2->bind_param('ii', $apply_qty, $booking_id);
                $stmt2->execute();
                $stmt2->close();
                if ($stmt2->affected_rows === 0 && !$admin_force) {
                    throw new Exception('No rows were updated for walk-in equipment booking (partial). The booking might already be completed or in an unreturnable state.');
                }
            } else {
                // Full return/lost/damaged
                $new_status = $mark_status === 'Returned' ? 'Returned' : $mark_status;
                if ($return_time) {
                    $stmt3 = $conn->prepare("UPDATE walkin_bookings SET equipment_status = ?, quantity = 0, status = 'Completed', return_time = ? WHERE id = ?");
                    $stmt3->bind_param('ssi', $new_status, $return_time, $booking_id);
                } else {
                    $stmt3 = $conn->prepare("UPDATE walkin_bookings SET equipment_status = ?, quantity = 0, status = 'Completed', return_time = NOW() WHERE id = ?");
                    $stmt3->bind_param('si', $new_status, $booking_id);
                }
                $stmt3->execute();
                $stmt3->close();
                if ($stmt3->affected_rows === 0 && !$admin_force) {
                    throw new Exception('No rows were updated for walk-in equipment booking (full). The booking might already be completed or in an unreturnable state.');
                }
            }
        }
    } else {
        // Handle regular booking
        if ($apply_qty < $qty) {
            // Partial return: reduce quantity; keep remaining borrowed
            $stmt2 = $conn->prepare("UPDATE equipment_bookings SET quantity = quantity - ?, updated_at = NOW() WHERE id = ?");
            $stmt2->bind_param('ii', $apply_qty, $booking_id);
            $stmt2->execute();
            $stmt2->close();
            if ($stmt2->affected_rows === 0 && !$admin_force) {
                throw new Exception('No rows were updated for partial return. The booking might already be fully returned or in an unreturnable state.');
            }

        } else {
            // Full return/lost/damaged
            $new_equip_status = $mark_status === 'Returned' ? 'Returned' : $mark_status;
            if ($return_time) {
                // mark both equipment_status and the booking status so it no longer appears under Approved
                $stmt3 = $conn->prepare("UPDATE equipment_bookings SET equipment_status = ?, status = 'Returned', quantity = 0, returned_at = ?, updated_at = NOW() WHERE id = ?");
                $stmt3->bind_param('ssi', $new_equip_status, $return_time, $booking_id);
            } else {
                $stmt3 = $conn->prepare("UPDATE equipment_bookings SET equipment_status = ?, status = 'Returned', quantity = 0, returned_at = NOW(), updated_at = NOW() WHERE id = ?");
                $stmt3->bind_param('si', $new_equip_status, $booking_id);
            }
            $stmt3->execute();
            $stmt3->close();
            if ($stmt3->affected_rows === 0 && !$admin_force) {
                throw new Exception('No rows were updated for full return. The booking might already be fully returned or in an unreturnable state.');
            }
        }
    }

    // After successful commit, fetch the updated status for confirmation
    $newBookingStatus = null;
    $newEquipmentStatus = null;
    if ($booking_source === 'walkin') {
        $s = $conn->prepare("SELECT status, equipment_status FROM walkin_bookings WHERE id = ? LIMIT 1");
        $s->bind_param('i', $booking_id);
        $s->execute(); $r = $s->get_result(); if ($r && ($rr = $r->fetch_assoc())) { $newBookingStatus = $rr['status'] ?? null; $newEquipmentStatus = $rr['equipment_status'] ?? null; } $s->close();
    } else {
        $s = $conn->prepare("SELECT status AS booking_status, equipment_status FROM equipment_bookings WHERE id = ? LIMIT 1");
        $s->bind_param('i', $booking_id);
        $s->execute(); $r = $s->get_result(); if ($r && ($rr = $r->fetch_assoc())) { $newBookingStatus = $rr['booking_status'] ?? null; $newEquipmentStatus = $rr['equipment_status'] ?? null; } $s->close();
    }

    // Debug: write a short trace to admin/debug_log.txt
    $logLines = [];
    $logLines[] = "[" . date('Y-m-d H:i:s') . "] process_return invoked by " . ($_SESSION['username'] ?? 'unknown') . "; booking_id={$booking_id}; booking_source={$booking_source}; booking_type=" . ($booking_type ?? 'n/a') . "; requested_return_qty={$return_qty}; applied={$apply_qty}; mark_status={$mark_status}; admin_force=" . ($admin_force?1:0);
    if (isset($stmt3) && is_object($stmt3)) {
        // Not all paths set stmt3; ignore otherwise
        $logLines[] = "stmt3 exists after updates";
    }
    $logLines[] = "About to fetch new_status from DB";
    if ($newBookingStatus !== null) $logLines[] = "DB booking_status=" . ($newBookingStatus ?: '');
    if ($newEquipmentStatus !== null) $logLines[] = "DB equipment_status={$newEquipmentStatus}";
    $log = implode("\n", $logLines) . "\n\n";
    @file_put_contents(__DIR__ . '/debug_log.txt', $log, FILE_APPEND | LOCK_EX);

    $conn->commit();
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] SUCCESS: Return processed. booking_id={$booking_id}, booking_source={$booking_source}, applied={$apply_qty}\n", FILE_APPEND | LOCK_EX);
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ===== RETURN REQUEST END (SUCCESS) =====\n\n", FILE_APPEND | LOCK_EX);
    
    // Ensure clean output
    if (ob_get_level() > 0) {
        ob_clean();
    }
    echo json_encode(['success' => true, 'message' => 'Processed', 'applied' => $apply_qty, 'forced' => ($forced ? true : false), 'booking_status' => $newBookingStatus, 'equipment_status' => $newEquipmentStatus]);
    exit;
} catch (Throwable $t) {
    if (isset($conn) && $conn) {
        try {
            $conn->rollback();
        } catch (Exception $e) {
            // Ignore rollback errors
        }
    }
    $error_msg = $t->getMessage();
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] EXCEPTION: {$error_msg}\n", FILE_APPEND | LOCK_EX);
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] Stack trace: " . $t->getTraceAsString() . "\n", FILE_APPEND | LOCK_EX);
    @file_put_contents(__DIR__ . '/debug_log.txt', "[" . date('Y-m-d H:i:s') . "] ===== RETURN REQUEST END (ERROR) =====\n\n", FILE_APPEND | LOCK_EX);
    
    // Ensure clean output
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error_msg, 'debug' => ['booking_id' => $booking_id ?? 'NOT_SET', 'booking_source' => $booking_source ?? 'NOT_SET']]);
    exit;
}
?>
