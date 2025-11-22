<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

header('Content-Type: application/json');

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Try to update ENUM if 'Pending Return' doesn't exist (one-time fix)
try {
    $checkEnum = $conn->query("SHOW COLUMNS FROM equipment_bookings WHERE Field = 'equipment_status'");
    if ($checkEnum && $row = $checkEnum->fetch_assoc()) {
        if (strpos($row['Type'], 'Pending Return') === false) {
            $conn->query("ALTER TABLE `equipment_bookings` MODIFY COLUMN `equipment_status` ENUM('Borrowed','Returned','Lost','Damaged','Pending Return') NOT NULL");
        }
    }
} catch (Exception $e) {
    // Silently fail - ENUM might already be updated
    error_log("ENUM update check failed: " . $e->getMessage());
}

$booking_id = intval($_POST['booking_id'] ?? 0);
$return_qty = max(0, intval($_POST['return_qty'] ?? 0));
$mark_status = $_POST['mark_status'] ?? 'Returned'; // Returned | Lost | Damaged
$booking_source = $_POST['booking_source'] ?? 'regular'; // regular | walkin
$admin_force = isset($_POST['admin_force']) && ($_POST['admin_force'] === '1' || $_POST['admin_force'] === 'true');
$return_status_action = $_POST['return_status_action'] ?? ''; // 'completed' | 'rejected' - for admin processing return requests
// optional return_time provided by admin (client) in 'Y-m-d H:i' or 'Y-m-d H:i:s'
$return_time_raw = trim($_POST['return_time'] ?? '');
$return_time = null;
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

if ($booking_id <= 0 || $return_qty <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking or quantity']);
    exit();
}

try {
    $conn->begin_transaction();

    $equipment_id = 0;
    $qty = 0;
    $equip_status = '';
    $booking_type = '';

    $forced = false;
    if ($booking_source === 'walkin') {
        // Load walk-in booking (equipment or facility) and lock row
        $stmt = $conn->prepare("SELECT booking_type, item_id, COALESCE(quantity, 1) AS quantity, equipment_status FROM walkin_bookings WHERE id = ? FOR UPDATE");
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $stmt->bind_result($booking_type, $equipment_id, $qty, $equip_status);
        if (!$stmt->fetch()) {
            $stmt->close();
            throw new Exception('Return not allowed: walk-in booking not found.');
        }
        $stmt->close();

        // If booking is equipment, ensure it's in borrowable state unless admin_force
        if (strtolower($booking_type) === 'equipment') {
            $check = $conn->prepare("SELECT id FROM walkin_bookings WHERE id = ? AND (status='Walk-in' OR (status IN ('Borrowed') AND equipment_status='Borrowed')) LIMIT 1");
            $check->bind_param('i', $booking_id);
            $check->execute(); $cres = $check->get_result();
            if (!($cres && $cres->num_rows > 0)) {
                if (!$admin_force) {
                    $diagQ = $conn->prepare("SELECT id, status, equipment_status, COALESCE(quantity,1) AS quantity, item_id FROM walkin_bookings WHERE id = ? LIMIT 1");
                    $diagQ->bind_param('i', $booking_id);
                    $diagQ->execute(); $r = $diagQ->get_result(); $row = $r ? $r->fetch_assoc() : null;
                    $diag = $row ? json_encode(['table'=>'walkin_bookings','id'=>$row['id'],'status'=>$row['status'],'equipment_status'=>$row['equipment_status'],'quantity'=>$row['quantity'],'item_id'=>$row['item_id']]) : '';
                    throw new Exception('Return not allowed: walk-in booking current state: ' . $diag);
                }
            }
            $check->close();
        }
    } else {
        // Load regular booking that is in a borrowable state or pending return
        // Also check if the equipment itself is in Maintenance status
        $stmt = $conn->prepare("SELECT eb.equipment_id, eb.quantity, eb.equipment_status, e.status AS equip_status 
            FROM equipment_bookings eb 
            LEFT JOIN equipment e ON e.id = eb.equipment_id 
            WHERE eb.id=? AND eb.status='Approved' AND (eb.equipment_status='Borrowed' OR eb.equipment_status='Pending Return') FOR UPDATE");
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $equipment_maintenance_status = '';
        $stmt->bind_result($equipment_id, $qty, $equip_status, $equipment_maintenance_status);
        if (!$stmt->fetch()) {
            $stmt->close();
            // Fetch current booking state for diagnostics and consider forced return
            $info = $conn->prepare("SELECT id, status, equipment_status, quantity, equipment_id FROM equipment_bookings WHERE id = ? LIMIT 1");
            $info->bind_param('i', $booking_id);
            $info->execute(); $res = $info->get_result();
            if ($res && ($row = $res->fetch_assoc())) {
                if ($admin_force) {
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
                    $diag = json_encode(['table'=>'equipment_bookings','id'=>$row['id'],'status'=>$row['status'],'equipment_status'=>$row['equipment_status'],'quantity'=>$row['quantity'],'equipment_id'=>$row['equipment_id']]);
                    $info->close();
                    throw new Exception('Return not allowed: booking current state: ' . $diag);
                }
            }
            $info->close();
            if (!$forced) throw new Exception('Return not allowed: booking not found or not borrowable.');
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
        } else {
            // Full return/lost/damaged
            // Determine returnStatus based on action
            $new_return_status = 'completed';
            if ($return_status_action === 'rejected') {
                $new_return_status = 'rejected';
            } elseif ($return_status_action === 'completed') {
                $new_return_status = 'completed';
            } elseif ($mark_status === 'Returned') {
                // If admin is processing a return request, default to completed
                // Otherwise, if it's a user-initiated return, it should already be 'requests'
                $new_return_status = 'completed';
            }
            
            if ($return_time) {
                // mark both equipment_status and the booking status so it no longer appears under Approved
                $stmt3 = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Returned', status = 'Returned', returnStatus = ?, quantity = 0, returned_at = ?, updated_at = NOW() WHERE id = ?");
                $stmt3->bind_param('ssi', $new_return_status, $return_time, $booking_id);
            } else {
                $stmt3 = $conn->prepare("UPDATE equipment_bookings SET equipment_status = 'Returned', status = 'Returned', returnStatus = ?, quantity = 0, returned_at = NOW(), updated_at = NOW() WHERE id = ?");
                $stmt3->bind_param('si', $new_return_status, $booking_id);
            }
            $stmt3->execute();
            $stmt3->close();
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
    if ($newBookingStatus !== null) $logLines[] = "DB booking_status={$newBookingStatus}";
    if ($newEquipmentStatus !== null) $logLines[] = "DB equipment_status={$newEquipmentStatus}";
    $log = implode("\n", $logLines) . "\n\n";
    @file_put_contents(__DIR__ . '/debug_log.txt', $log, FILE_APPEND | LOCK_EX);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Processed', 'applied' => $apply_qty, 'forced' => ($forced ? true : false), 'booking_status' => $newBookingStatus, 'equipment_status' => $newEquipmentStatus]);
} catch (Throwable $t) {
    if ($conn) $conn->rollback();
    $errorMsg = $t->getMessage();
    error_log("process_return.php error: " . $errorMsg . " | Trace: " . $t->getTraceAsString());
    // Check if it's an ENUM error
    if (strpos($errorMsg, 'enum') !== false || strpos($errorMsg, 'ENUM') !== false || strpos($errorMsg, 'Invalid') !== false) {
        $errorMsg = "Database schema error: 'Pending Return' status not supported. Please run the migration script: admin/functions/update_equipment_status_enum.php";
    }
    echo json_encode(['success' => false, 'message' => $errorMsg, 'error_type' => 'database']);
}
?>


