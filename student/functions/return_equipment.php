<?php
// Suppress warnings/notices that might break JSON output
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

// Debug log candidates — try project uploads first, then system temp dir
$debugLogCandidates = [
    __DIR__ . '/../../uploads/return_debug.log',
    rtrim(sys_get_temp_dir(), '\\/') . '/return_debug.log'
];

function write_return_debug($entry) {
    global $debugLogCandidates;
    foreach ($debugLogCandidates as $p) {
        try {
            @file_put_contents($p, $entry, FILE_APPEND);
        } catch (Exception $_) {
            // ignore
        }
    }
}

function prepare_or_error($conn, $sql) {
    $stmt = prepare_or_error($conn, $sql);
    if ($stmt === false) {
        $dberr = $conn->error;
        write_return_debug("[" . date('Y-m-d H:i:s') . "] Prepare failed: " . $dberr . " | SQL: " . $sql . " | POST: " . json_encode(
            
            $_POST
        ) . "\n");
        json_exit(['success' => false, 'message' => 'Database prepare error: ' . $dberr]);
    }
    return $stmt;
}

// Function to safely output JSON and exit
function json_exit($data) {
    echo json_encode($data);
    exit();
}

// Allow student or faculty to return their own equipment
if (!isset($_SESSION['username']) || !in_array($_SESSION['role'], ['student', 'faculty'])) {
    json_exit(['success' => false, 'message' => 'Unauthorized']);
}

$username = $_SESSION['username'];
$booking_id = intval($_POST['booking_id'] ?? 0);
$return_qty = max(1, intval($_POST['return_qty'] ?? 0));
$return_time_raw = trim($_POST['return_time'] ?? '');
$mark_status = $_POST['mark_status'] ?? 'Returned'; // For students/faculty, always 'Returned'
$booking_source = $_POST['booking_source'] ?? 'regular'; // 'regular' or 'walkin'
$booking_source = strtolower(trim($booking_source));
$booking_source = str_replace('-', '', $booking_source); // accept 'walk-in' or 'walkin'

if ($booking_id <= 0) {
    json_exit(['success' => false, 'message' => 'Invalid booking ID']);
}

if ($return_qty <= 0) {
    json_exit(['success' => false, 'message' => 'Invalid return quantity']);
}

// Parse return time - for walkin_bookings, return_time is TIME type, not datetime
$return_time = null;
$return_time_for_walkin = null; // TIME format (HH:MM:SS)
if ($return_time_raw !== '') {
    $dt = date_create($return_time_raw);
    if ($dt) {
        $return_time = $dt->format('Y-m-d H:i:s'); // For regular bookings (datetime)
        $return_time_for_walkin = $dt->format('H:i:s'); // For walk-in bookings (time only)
    }
}
if (!$return_time) {
    $return_time = date('Y-m-d H:i:s');
    $return_time_for_walkin = date('H:i:s');
}

// Get current user info to verify walk-in bookings
$userInfoStmt = prepare_or_error($conn, "SELECT fname, mname, lname, role, department FROM users WHERE username = ?");
$userInfoStmt->bind_param("s", $username);
$userInfoStmt->execute();
$userInfoResult = $userInfoStmt->get_result();
$userInfo = $userInfoResult->fetch_assoc();
$userInfoStmt->close();

$userFname = $userInfo['fname'] ?? '';
$userLname = $userInfo['lname'] ?? '';
$userRole = $userInfo['role'] ?? '';

try {
    $conn->begin_transaction();
    
    $booking = null;
    $isWalkin = ($booking_source === 'walkin');
    
    if ($isWalkin) {
        // Verify walk-in booking belongs to this user
        // Use case-insensitive matching for names and flexible status matching
                $stmt = prepare_or_error($conn, "
            SELECT w.id, w.item_id, COALESCE(w.quantity, 1) AS quantity, w.status, w.equipment_status
            FROM walkin_bookings w
            WHERE w.id = ? 
              AND LOWER(TRIM(w.role)) = LOWER(TRIM(?))
              AND LOWER(TRIM(w.fname)) = LOWER(TRIM(?))
              AND LOWER(TRIM(w.lname)) = LOWER(TRIM(?))
            AND LOWER(TRIM(w.booking_type)) = 'equipment'
              AND (LOWER(TRIM(COALESCE(w.status, ''))) = 'walk-in' OR LOWER(TRIM(COALESCE(w.status, ''))) = 'walkin')
              AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')
            FOR UPDATE
        ");
        $stmt->bind_param('isss', $booking_id, $userRole, $userFname, $userLname);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            // Try without name matching as fallback (just check ID and status)
            $fallbackStmt = prepare_or_error($conn, "
                SELECT w.id, w.item_id, COALESCE(w.quantity, 1) AS quantity, w.status, w.equipment_status
                FROM walkin_bookings w
                                WHERE w.id = ? 
                                    AND LOWER(TRIM(w.booking_type)) = 'equipment'
                  AND (LOWER(TRIM(COALESCE(w.status, ''))) = 'walk-in' OR LOWER(TRIM(COALESCE(w.status, ''))) = 'walkin')
                  AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')
                FOR UPDATE
            ");
            $fallbackStmt->bind_param('i', $booking_id);
            $fallbackStmt->execute();
            $fallbackResult = $fallbackStmt->get_result();
            
            if ($fallbackResult->num_rows === 0) {
                $fallbackStmt->close();
                $conn->rollback();
                json_exit(['success' => false, 'message' => 'Walk-in booking not found or not returnable']);
            }
            
            $booking = $fallbackResult->fetch_assoc();
            $fallbackStmt->close();
        } else {
            $booking = $result->fetch_assoc();
            $stmt->close();
        }
    } else {
        // Verify regular booking belongs to this user and is returnable
                $stmt = prepare_or_error($conn, "
            SELECT b.id, b.user_id, b.equipment_id, b.quantity, b.status, b.equipment_status, u.username
            FROM equipment_bookings b
            JOIN users u ON b.user_id = u.id
            WHERE b.id = ? AND u.username = ? AND b.status = 'Approved' 
              AND (b.equipment_status = 'Borrowed' OR b.equipment_status = 'Pending Return' OR b.equipment_status IS NULL OR b.equipment_status = '')
              AND (b.returned_at IS NULL OR b.returned_at = '')
            FOR UPDATE
        ");
        $stmt->bind_param('is', $booking_id, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $stmt->close();
            // Fallback: try walk-in booking if regular booking not found
                        $walkinStmt = prepare_or_error($conn, "
                SELECT w.id, w.item_id, COALESCE(w.quantity, 1) AS quantity, w.status, w.equipment_status
                FROM walkin_bookings w
                                WHERE w.id = ? 
                                    AND LOWER(TRIM(w.booking_type)) = 'equipment'
                  AND (LOWER(TRIM(COALESCE(w.status, ''))) = 'walk-in' OR LOWER(TRIM(COALESCE(w.status, ''))) = 'walkin')
                  AND (w.equipment_status = 'Borrowed' OR w.equipment_status = 'Pending Return' OR w.equipment_status IS NULL OR w.equipment_status = '')
                FOR UPDATE
            ");
            $walkinStmt->bind_param('i', $booking_id);
            $walkinStmt->execute();
            $walkinResult = $walkinStmt->get_result();
            
            if ($walkinResult->num_rows > 0) {
                // Found as walk-in booking, switch to walk-in handling
                $isWalkin = true;
                $booking = $walkinResult->fetch_assoc();
                $walkinStmt->close();
            } else {
                $walkinStmt->close();
                $conn->rollback();
                json_exit(['success' => false, 'message' => 'Booking not found or not returnable']);
            }
        } else {
            $booking = $result->fetch_assoc();
            $stmt->close();
        }
    }
    
    $borrowed_qty = intval($booking['quantity']);
    
    if ($return_qty > $borrowed_qty) {
        $conn->rollback();
        json_exit(['success' => false, 'message' => "Cannot return more than borrowed quantity ({$borrowed_qty})"]);
    }
    
    // Get return request notes if provided
    $return_request_notes = isset($_POST['return_request_notes']) ? trim($_POST['return_request_notes']) : null;
    
    if ($isWalkin) {
        // Handle walk-in booking return
        // For walk-in bookings, we update the walkin_bookings table
        // Handle partial vs full return
        if ($return_qty < $borrowed_qty) {
            // Partial return: reduce quantity, set equipment_status to Pending Return
            $new_qty = $borrowed_qty - $return_qty;
            $updateStmt = prepare_or_error($conn, "
                UPDATE walkin_bookings 
                SET quantity = ?,
                    equipment_status = 'Pending Return',
                    return_time = ?
                WHERE id = ?
            ");
            $updateStmt->bind_param('isi', $new_qty, $return_time_for_walkin, $booking_id);
        } else {
            // Full return: set equipment_status to Pending Return, keep quantity
            $updateStmt = prepare_or_error($conn, "
                UPDATE walkin_bookings 
                SET equipment_status = 'Pending Return',
                    return_time = ?
                WHERE id = ?
            ");
            $updateStmt->bind_param('si', $return_time_for_walkin, $booking_id);
        }
    } else {
        // Handle regular booking return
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
        }
        
        // Handle partial vs full return
        if ($return_qty < $borrowed_qty) {
            // Partial return: reduce quantity, set status to Pending Return and returnStatus to requests
            $new_qty = $borrowed_qty - $return_qty;
            $updateStmt = prepare_or_error($conn, "
                UPDATE equipment_bookings 
                SET quantity = ?,
                    equipment_status = 'Pending Return',
                    returnStatus = 'requests',
                    return_time = ?,
                    return_requested_qty = ?,
                    return_request_notes = ?,
                    return_requested_at = NOW(),
                    original_quantity = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            // types: int(new_qty), string(return_time), int(return_qty), string(return_request_notes), int(original_quantity), int(id)
            $updateStmt->bind_param('isisii', $new_qty, $return_time, $return_qty, $return_request_notes, $borrowed_qty, $booking_id);
        } else {
            // Full return: set status to Pending Return and returnStatus to requests, keep quantity
            $updateStmt = prepare_or_error($conn, "
                UPDATE equipment_bookings 
                SET equipment_status = 'Pending Return',
                    returnStatus = 'requests',
                    return_time = ?,
                    return_requested_qty = ?,
                    return_request_notes = ?,
                    return_requested_at = NOW(),
                    original_quantity = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            // types: string(return_time), int(return_qty), string(return_request_notes), int(original_quantity), int(id)
            $updateStmt->bind_param('sisii', $return_time, $return_qty, $return_request_notes, $borrowed_qty, $booking_id);
        }
    }
    
    if (!$updateStmt->execute()) {
        $error = $updateStmt->error;
        $updateStmt->close();
        $conn->rollback();
        // Check if it's an ENUM error
        if (strpos($error, 'enum') !== false || strpos($error, 'ENUM') !== false) {
            json_exit([
                'success' => false, 
                'message' => 'Database schema needs update. Please contact administrator to run: admin/functions/update_equipment_status_enum.php'
            ]);
        } else {
            json_exit(['success' => false, 'message' => 'Failed to update booking: ' . $error]);
        }
    }

    // If this was a regular equipment update but no rows were affected, try walkin_bookings fallback
    $affected = 0;
    if (isset($updateStmt) && is_object($updateStmt)) {
        $affected = $updateStmt->affected_rows;
    }
    // Close the prepared statement
    if (isset($updateStmt) && is_object($updateStmt)) {
        $updateStmt->close();
    }

    if (!$isWalkin && $affected === 0) {
        // Try to apply the equivalent update to walkin_bookings (fallback)
        try {
            if ($return_qty < $borrowed_qty) {
                $new_qty = $borrowed_qty - $return_qty;
                $fb = prepare_or_error($conn, "UPDATE walkin_bookings SET quantity = ?, equipment_status = 'Pending Return', return_time = ? WHERE id = ?");
                $fb->bind_param('isi', $new_qty, $return_time, $booking_id);
            } else {
                $fb = prepare_or_error($conn, "UPDATE walkin_bookings SET equipment_status = 'Pending Return', return_time = ? WHERE id = ?");
                $fb->bind_param('si', $return_time, $booking_id);
            }
            if (!$fb) {
                $dberr = $conn->error;
                write_return_debug("[" . date('Y-m-d H:i:s') . "] Fallback prepare failed: " . $dberr . " | SQL: " . (isset($fb_sql) ? $fb_sql : 'n/a') . " | POST:" . json_encode($_POST) . "\n");
                if (isset($fb) && is_object($fb)) $fb->close();
                $conn->rollback();
                json_exit(['success' => false, 'message' => 'Database error on fallback prepare: ' . $dberr]);
            }
            if ($fb->execute()) {
                $fbAffected = $fb->affected_rows;
                $fb->close();
                if ($fbAffected > 0) {
                    $conn->commit();
                    json_exit(['success' => true, 'message' => ($return_qty < $borrowed_qty ? "Partial return request submitted ({$return_qty} of {$borrowed_qty} items). Waiting for admin verification." : 'Return request submitted. Waiting for admin verification.')]);
                }
            }
            if ($fb && is_object($fb)) $fb->close();
        } catch (Exception $ex) {
            // log and continue to error below
            write_return_debug("[" . date('Y-m-d H:i:s') . "] Fallback walkin update failed: " . $ex->getMessage() . " | POST:" . json_encode(
                
                
                
                
                $_POST
            ) . "\n");
        }
        // If we reached here, no fallback succeeded
        $conn->rollback();
        json_exit(['success' => false, 'message' => 'Failed to update booking in equipment_bookings and fallback to walkin_bookings also failed.']);
    }
    
    $updateStmt->close();
    $conn->commit();
    
    $message = $return_qty < $borrowed_qty 
        ? "Partial return request submitted ({$return_qty} of {$borrowed_qty} items). Waiting for admin verification."
        : 'Return request submitted. Waiting for admin verification.';
    
    json_exit([
        'success' => true, 
        'message' => $message
    ]);
    
} catch (Exception $e) {
    if (isset($conn) && $conn) {
        try {
            $conn->rollback();
        } catch (Exception $rollbackEx) {
            // Ignore rollback errors
        }
    }
    $errorMsg = $e->getMessage();
    if (strpos($errorMsg, 'enum') !== false || strpos($errorMsg, 'ENUM') !== false) {
        $errorMsg = 'Database schema needs update. Please contact administrator.';
    }
    // Log the actual error for debugging
    error_log("Return equipment error: " . $e->getMessage() . " | Trace: " . $e->getTraceAsString());
        // Also write to a debug file for hosted environments where php error log isn't accessible
        try {
            $logEntry = "[" . date('Y-m-d H:i:s') . "] Exception: " . $e->getMessage() . " | POST: " . json_encode($_POST) . " | Trace: " . $e->getTraceAsString() . "\n";
            write_return_debug($logEntry);
        } catch (Exception $_) {
            // ignore
        }
    json_exit(['success' => false, 'message' => $errorMsg]);
} catch (Error $e) {
    // Catch fatal errors
    if (isset($conn) && $conn) {
        try {
            $conn->rollback();
        } catch (Exception $rollbackEx) {
            // Ignore rollback errors
        }
    }
    $errorMsg = $e->getMessage();
    $trace = $e->getTraceAsString();
    error_log("Return equipment fatal error: " . $errorMsg . " | Trace: " . $trace);
    try {
        $logEntry = "[" . date('Y-m-d H:i:s') . "] Fatal Error: " . $errorMsg . " | POST: " . json_encode($_POST) . " | Trace: " . $trace . "\n";
        write_return_debug($logEntry);
    } catch (Exception $_) {
        // ignore
    }
    // Return detailed error for debugging (temporary)
    json_exit(['success' => false, 'message' => $errorMsg, 'trace' => $trace]);
}
?>
