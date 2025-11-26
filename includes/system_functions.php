<?php
// Centralized security helpers for EFMS
if (session_status() === PHP_SESSION_NONE) session_start();

// Config
if (!defined('EFMS_DOMAIN')) define('EFMS_DOMAIN', 'feuroosevelt.edu.ph');
if (!defined('EFMS_BASE_URL')) define('EFMS_BASE_URL', dirname($_SERVER['SCRIPT_NAME'] ?? '/') . '/');

function efms_require_login(array $roles = []){
    if (!isset($_SESSION['username']) || empty($_SESSION['username'])){
        header('Location: ' . EFMS_BASE_URL . 'login.php');
        exit();
    }
    if (!empty($roles)){
        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, $roles, true)){
            http_response_code(403);
            echo 'Forbidden';
            exit();
        }
    }
}

function efms_csrf_token(){
    if (empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function efms_validate_csrf($token){
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

function efms_input($key, $method = 'POST', $default = null){
    $src = strtoupper($method) === 'GET' ? $_GET : $_POST;
    if (!isset($src[$key])) return $default;
    return trim(filter_var($src[$key], FILTER_SANITIZE_STRING));
}

function efms_escape($value){
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function efms_expect_id_only($id){
    return (bool)preg_match('/^[A-Z][0-9A-Za-z]+$/', $id);
}

function efms_username_from_id($id){
    // Username is now just the access ID (no @feuroosevelt.edu.ph suffix)
    return $id;
}

function efms_post_only(){
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'){
        http_response_code(405);
        exit('Method Not Allowed');
    }
}

?>
<?php
// Extended helpers for sanitization and status computation

/**
 * Sanitize a generic input string for safe storage/display
 */
function sanitizeInput($input){
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

/**
 * Determine physical status based on damaged and total quantities
 */
function efms_physical_status(int $totalQty, int $damagedQty, int $lostQty = 0, string $statusFlag = ''): array {
    $availableQty = max(0, $totalQty - $damagedQty - $lostQty);
    if (strcasecmp($statusFlag, 'Maintenance') === 0) {
        return ['label' => 'Under Maintenance', 'class' => 'bg-yellow-100 text-yellow-700'];
    }
    if ($damagedQty === 0) {
        return ['label' => 'Available', 'class' => 'bg-green-100 text-green-700'];
    }
    if ($damagedQty < $totalQty) {
        return ['label' => 'Mixed Condition', 'class' => 'bg-amber-100 text-amber-700'];
    }
    return ['label' => 'Fully Damaged', 'class' => 'bg-red-100 text-red-700'];
}

/**
 * Compute booking alerts for an equipment item
 * Returns: ['label' => string, 'class' => string, 'meta' => array]
 */
function efms_booking_alert(mysqli $conn, int $equipmentId): array {
    $overdue = 0; $pendingNear = 0; $conflict = 0;

    // Overdue: approved & borrowed past end boundary
    if ($stmt = $conn->prepare("SELECT COUNT(*) FROM equipment_bookings b WHERE b.equipment_id = ? AND b.status='Approved' AND b.equipment_status='Borrowed' AND ( (b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date < CURDATE()) OR ( (b.to_date IS NULL OR b.to_date='0000-00-00') AND b.from_date < CURDATE() AND b.end_time < TIME(NOW()) ) )")){
        $stmt->bind_param('i', $equipmentId);
        $stmt->execute();
        $stmt->bind_result($overdue);
        $stmt->fetch();
        $stmt->close();
    }

    // Pending return: to_date (end of booking) within next 1 day
    if ($stmt2 = $conn->prepare("SELECT COUNT(*) FROM equipment_bookings b WHERE b.equipment_id = ? AND b.status='Approved' AND b.equipment_status='Borrowed' AND b.to_date IS NOT NULL AND b.to_date <> '0000-00-00' AND b.to_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 DAY)")){
        $stmt2->bind_param('i', $equipmentId);
        $stmt2->execute();
        $stmt2->bind_result($pendingNear);
        $stmt2->fetch();
        $stmt2->close();
    }

    // Conflict: overlapping approved & borrowed bookings on same date with overlapping times
    $sqlConflict = "SELECT EXISTS( 
        SELECT 1 FROM equipment_bookings b1 
        JOIN equipment_bookings b2 ON b1.equipment_id=b2.equipment_id 
            AND b1.id < b2.id 
            AND b1.status='Approved' AND b1.equipment_status='Borrowed'
            AND b2.status='Approved' AND b2.equipment_status='Borrowed'
            AND NOT ( 
                COALESCE(NULLIF(b1.to_date,'0000-00-00'), b1.from_date) < b2.from_date 
                OR COALESCE(NULLIF(b2.to_date,'0000-00-00'), b2.from_date) < b1.from_date 
            )
            AND NOT (b1.end_time <= b2.start_time OR b1.start_time >= b2.end_time)
        WHERE b1.equipment_id = ? 
    )";
    if ($stmt3 = $conn->prepare($sqlConflict)){
        $stmt3->bind_param('i', $equipmentId);
        $stmt3->execute();
        $stmt3->bind_result($conflict);
        $stmt3->fetch();
        $stmt3->close();
    }

    if ($overdue > 0) {
        return ['label' => "Overdue Bookings ({$overdue})", 'class' => 'bg-red-100 text-red-700', 'meta' => ['overdue' => $overdue, 'pending' => $pendingNear, 'conflict' => (int)$conflict]];
    }
    if ((int)$conflict === 1) {
        return ['label' => 'Booking Conflict', 'class' => 'bg-red-100 text-red-700', 'meta' => ['overdue' => $overdue, 'pending' => $pendingNear, 'conflict' => 1]];
    }
    if ($pendingNear > 0) {
        return ['label' => 'Pending Return', 'class' => 'bg-amber-100 text-amber-700', 'meta' => ['overdue' => $overdue, 'pending' => $pendingNear, 'conflict' => (int)$conflict]];
    }
    return ['label' => 'No Issues', 'class' => 'bg-green-100 text-green-700', 'meta' => ['overdue' => 0, 'pending' => $pendingNear, 'conflict' => (int)$conflict]];
}

?>


