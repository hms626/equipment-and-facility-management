<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// --- Generate CSRF token for secure form submissions ---
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Helper function for date formatting ---
function formatDate($date) {
    return ($date && $date !== '0000-00-00') ? date("F j, Y", strtotime($date)) : '-';
}

// --- Pagination & Tab Handling ---
$limit  = 10;
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$requestedPage = $page;

$validTabs = ['pending', 'approved', 'rejected', 'history'];
$statusLabels = [
    'pending'  => 'Pending',
    'approved' => 'Approved',
    'rejected' => 'Rejected',
];

$currentTab = isset($_GET['tab']) ? strtolower($_GET['tab']) : 'pending';
if (!in_array($currentTab, $validTabs, true)) {
    $currentTab = 'pending';
}

// Order direction: history should show newest first, request lists show earliest first
$orderDirection = ($currentTab === 'history') ? 'DESC' : 'ASC';

// --- DELETE BOOKING (POST with CSRF token) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'], $_POST['csrf_token'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Invalid request. CSRF validation failed.";
        header("Location: facility_bookings.php");
        exit();
    }

    // Only allow admin or authorized roles to delete
    if ($_SESSION['role'] !== 'admin') {
        $_SESSION['error'] = "You do not have permission to delete this booking.";
        header("Location: facility_bookings.php");
        exit();
    }

    $delete_id = intval($_POST['delete_id']);
    
    // Get booking details first
    $checkStmt = $conn->prepare("SELECT id, status FROM facility_bookings WHERE id = ?");
    $checkStmt->bind_param("i", $delete_id);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    
    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        $bookingStatus = strtolower(trim($booking['status'] ?? ''));
        
        // Soft delete: Move to history with 'Deleted' status instead of hard delete
        $updateStmt = $conn->prepare("UPDATE facility_bookings SET status = 'Deleted', updated_at = NOW() WHERE id = ?");
        $updateStmt->bind_param("i", $delete_id);
        if ($updateStmt->execute()) {
            $_SESSION['success'] = "Booking moved to history with 'Deleted' status.";
        } else {
            $_SESSION['error'] = "Failed to delete booking: " . $conn->error;
        }
        $updateStmt->close();
    } else {
        $_SESSION['error'] = "Booking not found.";
    }
    
    $checkStmt->close();
  // Determine where to redirect: use posted values but ensure the page exists after deletion
  $redirectTab = isset($_POST['current_tab']) ? strtolower($_POST['current_tab']) : $currentTab;
  if (!in_array($redirectTab, $validTabs, true)) {
    $redirectTab = 'pending';
  }
  $redirectPage = isset($_POST['current_page']) && is_numeric($_POST['current_page']) ? max(1, intval($_POST['current_page'])) : 1;

  // Recount rows for this tab after deletion to avoid redirecting to an empty page
  $countWhere = '';
  if ($redirectTab === 'history') {
    $countWhere = "WHERE status <> 'Pending'";
  } elseif ($redirectTab === 'pending') {
    $countWhere = "WHERE (status = 'Pending' OR status = '' OR status IS NULL)";
  } else {
    $label = $statusLabels[$redirectTab] ?? ucfirst($redirectTab);
    // Safe binding via simple query since labels are controlled
    $countWhere = "WHERE status = '" . $conn->real_escape_string($label) . "'";
  }

  $countSqlAfter = "SELECT COUNT(*) AS total FROM facility_bookings {$countWhere}";
  $afterRes = $conn->query($countSqlAfter);
  $afterTotal = 0;
  if ($afterRes) {
    $r = $afterRes->fetch_assoc();
    $afterTotal = (int) ($r['total'] ?? 0);
  }
  $afterTotalPages = max(1, (int) ceil($afterTotal / $limit));
  if ($redirectPage > $afterTotalPages) { $redirectPage = $afterTotalPages; }

  $redirectUrl = 'facility_bookings.php?tab=' . urlencode($redirectTab) . '&page=' . $redirectPage;
  header("Location: {$redirectUrl}");
  exit();
}

// --- BULK STATUS UPDATE (APPROVE/REJECT/CANCEL) ---
// Log ALL POST requests to this page for debugging (before CSRF check)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debugLogFile = __DIR__ . '/bulk_update_facility.log';
    $debugEntry = "[".date('Y-m-d H:i:s')."] POST REQUEST: " . json_encode([
        'has_bulk_action' => isset($_POST['bulk_action']),
        'has_selected_ids' => isset($_POST['selected_ids']),
        'has_csrf_token' => isset($_POST['csrf_token']),
        'bulk_action' => $_POST['bulk_action'] ?? 'NOT SET',
        'selected_ids_count' => isset($_POST['selected_ids']) ? (is_array($_POST['selected_ids']) ? count($_POST['selected_ids']) : 'NOT ARRAY') : 'NOT SET',
        'all_post_keys' => array_keys($_POST)
    ]) . PHP_EOL;
    @file_put_contents($debugLogFile, $debugEntry, FILE_APPEND | LOCK_EX);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action']) && isset($_POST['selected_ids'])) {
    // Custom log file for bulk updates
    $logFile = __DIR__ . '/bulk_update_facility.log';
    $logMessage = function($message) use ($logFile) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
        $result = @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
        if ($result === false) {
            // If file write fails, log the error
            $error = error_get_last();
            error_log("FACILITY BULK UPDATE LOG ERROR: Cannot write to {$logFile}. Error: " . ($error['message'] ?? 'Unknown error'));
        }
        error_log($message); // Also log to default error log
    };
    
    // CSRF validation
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $logMessage("CSRF VALIDATION FAILED");
        $_SESSION['error'] = "Invalid request. CSRF validation failed.";
        header("Location: facility_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    if ($_SESSION['role'] !== 'admin') {
        $logMessage("PERMISSION DENIED - Not admin");
        $_SESSION['error'] = "You do not have permission to update bookings.";
        header("Location: facility_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    $logMessage("=== FACILITY BULK ACTION STARTED ===");
    $logMessage("POST data: " . json_encode($_POST));
    
    $selected_ids = $_POST['selected_ids'];
    $bulk_action = $_POST['bulk_action'] ?? '';
    
    if (!is_array($selected_ids) || empty($selected_ids)) {
        $_SESSION['error'] = "No bookings selected.";
        header("Location: facility_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    if (!in_array($bulk_action, ['approve', 'reject', 'cancel'])) {
        $_SESSION['error'] = "Invalid action specified.";
        header("Location: facility_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    // Sanitize all IDs
    $ids = array_map('intval', $selected_ids);
    $ids = array_filter($ids, function($id) { return $id > 0; });
    
    if (empty($ids)) {
        $_SESSION['error'] = "Invalid booking IDs provided.";
        header("Location: facility_bookings.php?tab=" . urlencode($currentTab) . "&page=" . $requestedPage);
        exit();
    }
    
    $logMessage("Sanitized IDs: " . json_encode($ids));
    
    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
    $updatedCount = 0;
    $errorMsg = '';
    
    // === APPROVE ACTION ===
    if ($bulk_action === 'approve') {
        $logMessage("Processing APPROVE action for facilities");
        
        // Get current booking details including faculty approval and booking details for overlap check
        $checkSql = "SELECT fb.id, fb.status, fb.faculty_id, fb.faculty_approved,
                     fb.facility_id, fb.from_date, fb.to_date, fb.start_time, fb.end_time,
                     LOWER(TRIM(COALESCE(fb.status,''))) as status_normalized,
                     LOWER(TRIM(COALESCE(fb.faculty_approved,''))) as faculty_status
              FROM facility_bookings fb 
              WHERE fb.id IN ($placeholders)";
        
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        $eligibleIds = [];
        $skippedForStatus = [];
        $skippedForFaculty = [];
        $skippedForOverlap = [];
        
        while ($row = $checkResult->fetch_assoc()) {
            $bookingId = $row['id'];
            $statusNorm = $row['status_normalized'];
            $facultyStatus = $row['faculty_status'];
            $requiresFaculty = !empty($row['faculty_id']);
            
            // Check if pending
            $isPending = (empty($statusNorm) || 
                         $statusNorm === 'pending' || 
                         strpos($statusNorm, 'pending') !== false);
            
            if (!$isPending) {
                $skippedForStatus[] = $bookingId;
                $logMessage("Facility ID $bookingId skipped: status='$statusNorm' (not pending)");
                continue;
            }
            
            // Check faculty approval if required
            if ($requiresFaculty && $facultyStatus !== 'yes') {
                $skippedForFaculty[] = $bookingId;
                $logMessage("Facility ID $bookingId skipped: awaiting faculty approval");
                continue;
            }
            
            // Check for overlapping approved bookings before adding to eligible list
            $facility_id = $row['facility_id'];
            $from_date = $row['from_date'];
            $to_date = $row['to_date'] ?: $from_date;
            $start_time = $row['start_time'] ?: '00:00:00';
            $end_time = $row['end_time'] ?: '23:59:59';
            
            // Build datetime slots for overlap check
            $slot_start = $from_date . ' ' . $start_time;
            $slot_end = $to_date . ' ' . $end_time;
            
            // Check for overlapping approved bookings (exclude this booking and pending bookings)
            $overlap_check = $conn->prepare("
                SELECT id 
                FROM facility_bookings 
                WHERE facility_id = ? 
                AND id != ?
                AND status = 'Approved'
                AND NOT (
                    TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? 
                    OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?
                )
                LIMIT 1
            ");
            $overlap_check->bind_param("iiss", $facility_id, $bookingId, $slot_start, $slot_end);
            $overlap_check->execute();
            $overlap_result = $overlap_check->get_result();
            
            if ($overlap_result->num_rows > 0) {
                $overlap_booking = $overlap_result->fetch_assoc();
                $overlap_check->close();
                $skippedForOverlap[] = $bookingId;
                $logMessage("Facility ID $bookingId skipped: overlaps with approved booking ID {$overlap_booking['id']}");
                continue;
            }
            $overlap_check->close();
            
            // Also check for overlaps with other bookings already in the eligible list (same batch)
            $hasBatchOverlap = false;
            if (!empty($eligibleIds)) {
                // Get all eligible booking details for overlap check
                $batchCheckSql = "SELECT id, from_date, to_date, start_time, end_time 
                                 FROM facility_bookings 
                                 WHERE id IN (" . implode(',', array_map('intval', $eligibleIds)) . ")
                                 AND facility_id = ?";
                $batchCheckStmt = $conn->prepare($batchCheckSql);
                $batchCheckStmt->bind_param("i", $facility_id);
                $batchCheckStmt->execute();
                $batchResult = $batchCheckStmt->get_result();
                
                while ($batchRow = $batchResult->fetch_assoc()) {
                    $batch_from = $batchRow['from_date'];
                    $batch_to = $batchRow['to_date'] ?: $batch_from;
                    $batch_start = $batchRow['start_time'] ?: '00:00:00';
                    $batch_end = $batchRow['end_time'] ?: '23:59:59';
                    $batch_slot_start = $batch_from . ' ' . $batch_start;
                    $batch_slot_end = $batch_to . ' ' . $batch_end;
                    
                    // Check if time ranges overlap
                    if (!($slot_end <= $batch_slot_start || $slot_start >= $batch_slot_end)) {
                        $hasBatchOverlap = true;
                        $logMessage("Facility ID $bookingId skipped: overlaps with booking ID {$batchRow['id']} in same batch");
                        break;
                    }
                }
                $batchCheckStmt->close();
            }
            
            if ($hasBatchOverlap) {
                $skippedForOverlap[] = $bookingId;
                continue;
            }
            
            $eligibleIds[] = $bookingId;
            $logMessage("Facility ID $bookingId eligible for approval");
        }
        $checkStmt->close();
        
        $logMessage("Facility approval - Total: " . count($ids) . 
                 ", Eligible: " . count($eligibleIds) . 
                 ", Skipped (status): " . count($skippedForStatus) . 
                 ", Skipped (faculty): " . count($skippedForFaculty) .
                 ", Skipped (overlap): " . count($skippedForOverlap));
        
        if (empty($eligibleIds)) {
            $msg = "No facility bookings could be approved. ";
            if (!empty($skippedForStatus)) {
                $msg .= count($skippedForStatus) . " already have a final status. ";
            }
            if (!empty($skippedForFaculty)) {
                $msg .= count($skippedForFaculty) . " are awaiting faculty approval. ";
            }
            if (!empty($skippedForOverlap)) {
                $msg .= count($skippedForOverlap) . " overlap with existing approved bookings.";
            }
            $_SESSION['error'] = $msg;
            $logMessage("FACILITY APPROVE FAILED: " . $msg);
        } else {
            $eligiblePlaceholders = str_repeat('?,', count($eligibleIds) - 1) . '?';
            $updateSql = "UPDATE facility_bookings 
                         SET status = 'Approved', 
                             approved_at = NOW(), 
                             updated_at = NOW() 
                         WHERE id IN ($eligiblePlaceholders)";
            
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param(str_repeat('i', count($eligibleIds)), ...$eligibleIds);
            
            if ($updateStmt->execute()) {
                $updatedCount = $updateStmt->affected_rows;
                $logMessage("FACILITY APPROVE SUCCESS: Updated $updatedCount booking(s)");
                
                // After approving, automatically reject any overlapping pending bookings
                // Get details of all approved bookings to check for overlaps
                $approvedDetailsSql = "SELECT id, facility_id, from_date, to_date, start_time, end_time 
                                      FROM facility_bookings 
                                      WHERE id IN ($eligiblePlaceholders)";
                $approvedDetailsStmt = $conn->prepare($approvedDetailsSql);
                $approvedDetailsStmt->bind_param(str_repeat('i', count($eligibleIds)), ...$eligibleIds);
                $approvedDetailsStmt->execute();
                $approvedDetailsResult = $approvedDetailsStmt->get_result();
                
                $totalRejected = 0;
                $rejectedIds = [];
                
                while ($approvedRow = $approvedDetailsResult->fetch_assoc()) {
                    $approved_id = $approvedRow['id'];
                    $approved_facility_id = $approvedRow['facility_id'];
                    $approved_from = $approvedRow['from_date'];
                    $approved_to = $approvedRow['to_date'] ?: $approved_from;
                    $approved_start = $approvedRow['start_time'] ?: '00:00:00';
                    $approved_end = $approvedRow['end_time'] ?: '23:59:59';
                    $approved_slot_start = $approved_from . ' ' . $approved_start;
                    $approved_slot_end = $approved_to . ' ' . $approved_end;
                    
                    // Build NOT IN clause for eligible IDs (to exclude already approved ones)
                    $excludePlaceholders = str_repeat('?,', count($eligibleIds) - 1) . '?';
                    
                    // Reject overlapping pending bookings for this approved booking
                    $rejectOverlapping = $conn->prepare("
                        UPDATE facility_bookings 
                        SET status = 'Rejected', 
                            rejection_reason = CONCAT('Automatically rejected: overlaps with approved booking #', ?),
                            updated_at = NOW()
                        WHERE facility_id = ? 
                        AND id != ?
                        AND id NOT IN ($excludePlaceholders)
                        AND (status = 'Pending' OR LOWER(TRIM(COALESCE(status,''))) = 'pending')
                        AND NOT (
                            TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? 
                            OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?
                        )
                    ");
                    // Build parameters array: approved_id, facility_id, approved_id, ...eligibleIds..., slot_start, slot_end
                    $rejectParams = array_merge([$approved_id, $approved_facility_id, $approved_id], $eligibleIds, [$approved_slot_start, $approved_slot_end]);
                    $rejectTypes = "iii" . str_repeat('i', count($eligibleIds)) . "ss";
                    $rejectOverlapping->bind_param($rejectTypes, ...$rejectParams);
                    $rejectOverlapping->execute();
                    $rejectedCount = $rejectOverlapping->affected_rows;
                    $rejectOverlapping->close();
                    
                    if ($rejectedCount > 0) {
                        $totalRejected += $rejectedCount;
                        $logMessage("Rejected $rejectedCount overlapping pending booking(s) for approved booking ID $approved_id");
                    }
                }
                $approvedDetailsStmt->close();
                
                $successMsg = "Successfully approved $updatedCount facility booking(s).";
                if ($totalRejected > 0) {
                    $successMsg .= " {$totalRejected} overlapping pending booking(s) were automatically rejected.";
                }
                if (!empty($skippedForStatus)) {
                    $successMsg .= " " . count($skippedForStatus) . " skipped (already processed).";
                }
                if (!empty($skippedForFaculty)) {
                    $successMsg .= " " . count($skippedForFaculty) . " skipped (awaiting faculty approval).";
                }
                if (!empty($skippedForOverlap)) {
                    $successMsg .= " " . count($skippedForOverlap) . " skipped (overlap with existing approved bookings).";
                }
                $_SESSION['success'] = $successMsg;
            } else {
                $errorMsg = "Database error: " . $updateStmt->error;
                $_SESSION['error'] = $errorMsg;
                $logMessage("FACILITY APPROVE DB ERROR: " . $errorMsg);
            }
            $updateStmt->close();
        }
    }
    
    // === REJECT ACTION ===
    elseif ($bulk_action === 'reject') {
        $logMessage("Processing REJECT action for facilities");
        
        $rejection_reason = $_POST['rejection_reason'] ?? 'Bulk rejected by admin';
        
        $updateSql = "UPDATE facility_bookings 
                     SET status = 'Rejected', 
                         rejection_reason = ?, 
                         updated_at = NOW() 
                     WHERE id IN ($placeholders) 
                     AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('rejected', 'cancelled', 'completed', 'deleted')";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param('s' . str_repeat('i', count($ids)), $rejection_reason, ...$ids);
        
        if ($updateStmt->execute()) {
            $updatedCount = $updateStmt->affected_rows;
            $logMessage("FACILITY REJECT SUCCESS: Updated $updatedCount booking(s)");
            
            if ($updatedCount > 0) {
                $_SESSION['success'] = "Rejected $updatedCount facility booking(s).";
            } else {
                $_SESSION['error'] = "No bookings were rejected. They may already be in a final status.";
            }
        } else {
            $errorMsg = "Database error: " . $updateStmt->error;
            $_SESSION['error'] = $errorMsg;
            $logMessage("FACILITY REJECT DB ERROR: " . $errorMsg);
        }
        $updateStmt->close();
    }
    
    // === CANCEL ACTION ===
    elseif ($bulk_action === 'cancel') {
        $logMessage("Processing CANCEL action for facilities");
        
        $cancellation_reason = $_POST['cancellation_reason'] ?? 'Bulk cancelled by admin';
        
        $updateSql = "UPDATE facility_bookings 
                     SET status = 'Cancelled', 
                         cancellation_reason = ?, 
                         updated_at = NOW() 
                     WHERE id IN ($placeholders) 
                     AND LOWER(TRIM(COALESCE(status,''))) IN ('pending', 'approved')";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param('s' . str_repeat('i', count($ids)), $cancellation_reason, ...$ids);
        
        if ($updateStmt->execute()) {
            $updatedCount = $updateStmt->affected_rows;
            $logMessage("FACILITY CANCEL SUCCESS: Updated $updatedCount booking(s)");
            
            if ($updatedCount > 0) {
                $_SESSION['success'] = "Cancelled $updatedCount facility booking(s).";
            } else {
                $_SESSION['error'] = "No bookings were cancelled. They must be Pending or Approved to cancel.";
            }
        } else {
            $errorMsg = "Database error: " . $updateStmt->error;
            $_SESSION['error'] = $errorMsg;
            $logMessage("FACILITY CANCEL DB ERROR: " . $errorMsg);
        }
        $updateStmt->close();
    }
    
    // === DELETE ACTION (for rejected tab) ===
    elseif ($bulk_action === 'delete') {
        $logMessage("Processing DELETE action for facilities");
        
        // Move rejected bookings to history by changing status to 'Deleted'
        $updateSql = "UPDATE facility_bookings 
                     SET status = 'Deleted', 
                         updated_at = NOW() 
                     WHERE id IN ($placeholders) 
                     AND LOWER(TRIM(COALESCE(status,''))) = 'rejected'";
        
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        
        if ($updateStmt->execute()) {
            $updatedCount = $updateStmt->affected_rows;
            $logMessage("FACILITY DELETE SUCCESS: Moved $updatedCount booking(s) to history");
            
            if ($updatedCount > 0) {
                $_SESSION['success'] = "Deleted $updatedCount rejected facility booking(s). They have been moved to History.";
            } else {
                $_SESSION['error'] = "No bookings were deleted. They must be Rejected to delete.";
            }
        } else {
            $errorMsg = "Database error: " . $updateStmt->error;
            $_SESSION['error'] = $errorMsg;
            $logMessage("FACILITY DELETE DB ERROR: " . $errorMsg);
        }
        $updateStmt->close();
    }
    
    $logMessage("=== FACILITY BULK ACTION COMPLETED ===");
    
    $redirectTab = isset($_POST['current_tab']) ? strtolower($_POST['current_tab']) : $currentTab;
    if (!in_array($redirectTab, $validTabs, true)) {
        $redirectTab = 'pending';
    }
    $redirectPage = isset($_POST['current_page']) && is_numeric($_POST['current_page']) ? max(1, intval($_POST['current_page'])) : $requestedPage;
    
    $redirectUrl = 'facility_bookings.php?tab=' . urlencode($redirectTab) . '&page=' . $redirectPage;
    header("Location: {$redirectUrl}");
    exit();
}

// --- STATUS COUNTS FOR TABS ---
$statusCounts = [
    'pending'  => 0,
    'approved' => 0,
    'rejected' => 0,
];
$historyCount = 0;
// Move expired bookings into history
function autoMoveUnapprovedFacility($conn) {
  // Compute the booking end datetime (use to_date if present, otherwise from_date) and end_time (or 23:59:59 if missing)
  // Only move bookings whose computed end datetime is strictly in the past
  $conditions = "TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW()";

  // Move Pending bookings to 'Admin did not Approved'
  $pendingSql = "UPDATE facility_bookings SET status = 'Admin did not Approved', updated_at = NOW() WHERE (status = 'Pending' OR status = '' OR status IS NULL) AND " . $conditions;
  $pendingRes = $conn->query($pendingSql);
  $pendingMoved = ($pendingRes ? $conn->affected_rows : 0);

  // Move Approved bookings to 'Completed' when overdue
  $approvedSql = "UPDATE facility_bookings SET status = 'Completed', updated_at = NOW() WHERE LOWER(TRIM(COALESCE(status,''))) = 'approved' AND " . $conditions;
  $approvedRes = $conn->query($approvedSql);
  $approvedMoved = ($approvedRes ? $conn->affected_rows : 0);

  return $pendingMoved + $approvedMoved;
}

// run mover early so counts reflect moved rows
$movedCount = autoMoveUnapprovedFacility($conn);
if ($movedCount > 0) {
    error_log("Moved $movedCount overdue facility bookings to history (pending and approved)");
}

// Compute normalized counts explicitly to avoid GROUP BY anomalies and ensure badge counts
// use LOWER(TRIM(COALESCE(status,''))) to normalize whitespace/case issues
$totalSql = "SELECT COUNT(*) AS total FROM facility_bookings";
$totalRowsRes = $conn->query($totalSql);
$totalRowsAll = 0;
if ($totalRowsRes) { $tr = $totalRowsRes->fetch_assoc(); $totalRowsAll = (int) ($tr['total'] ?? 0); }

$pendingCountSql = "SELECT COUNT(*) AS total FROM facility_bookings WHERE (LOWER(TRIM(COALESCE(status,''))) REGEXP '(^|[^a-z0-9])pending([^a-z0-9]|$)' OR status = '' OR status IS NULL)";
$approvedCountSql = "SELECT COUNT(*) AS total FROM facility_bookings WHERE LOWER(TRIM(COALESCE(status,''))) = 'approved'";
$rejectedCountSql = "SELECT COUNT(*) AS total FROM facility_bookings WHERE LOWER(TRIM(COALESCE(status,''))) IN ('rejected','declined')";

$pendingRes = $conn->query($pendingCountSql);
$approvedRes = $conn->query($approvedCountSql);
$rejectedRes = $conn->query($rejectedCountSql);

$pendingCount = ($pendingRes ? (int) ($pendingRes->fetch_assoc()['total'] ?? 0) : 0);
$approvedCount = ($approvedRes ? (int) ($approvedRes->fetch_assoc()['total'] ?? 0) : 0);
$rejectedCount = ($rejectedRes ? (int) ($rejectedRes->fetch_assoc()['total'] ?? 0) : 0);

$statusCounts['pending'] = $pendingCount;
$statusCounts['approved'] = $approvedCount;
$statusCounts['rejected'] = $rejectedCount;

// History should be computed using the same final-status OR past-end-datetime rule used by the History tab
$historySql = "SELECT COUNT(*) AS total FROM facility_bookings WHERE (LOWER(TRIM(COALESCE(status,''))) IN ('completed','returned','deleted','cancelled','rejected','admin cleared','admin did not approved') OR TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(NULLIF(end_time,'00:00:00'), '23:59:59')) < NOW())";
$historyRes = $conn->query($historySql);
$historyCount = 0;
if ($historyRes) {
  $hr = $historyRes->fetch_assoc();
  $historyCount = (int) ($hr['total'] ?? 0);
}

// --- FILTERED FETCH ---
$whereClause      = '';
$whereClauseCount = '';
$bindTypes        = '';
$bindValues       = [];

if ($currentTab === 'history') {
  // History should only include bookings that are already finished (final statuses) OR whose computed end datetime is in the past
  $historyCondition = "(LOWER(TRIM(COALESCE(fb.status,''))) IN ('completed','returned','deleted','cancelled','rejected','admin cleared','admin did not approved') OR TIMESTAMP(COALESCE(NULLIF(fb.to_date,'0000-00-00'), fb.from_date), COALESCE(NULLIF(fb.end_time,'00:00:00'), '23:59:59')) < NOW())";
  $whereClause = "WHERE " . $historyCondition;
  // For the count query remove the fb. alias
  $whereClauseCount = "WHERE " . str_replace('fb.', '', $historyCondition);
} elseif (isset($statusLabels[$currentTab])) {
  // For pending tab, treat empty/NULL status as pending (legacy rows).
  // Use normalized REGEXP comparison to avoid mismatches due to whitespace/case or stray characters.
  if ($currentTab === 'pending') {
    $whereClause = "WHERE (LOWER(TRIM(COALESCE(fb.status,''))) REGEXP '(^|[^a-z0-9])pending([^a-z0-9]|$)' OR fb.status = '' OR fb.status IS NULL)";
    $whereClauseCount = "WHERE (LOWER(TRIM(COALESCE(status,''))) REGEXP '(^|[^a-z0-9])pending([^a-z0-9]|$)' OR status = '' OR status IS NULL)";
  } else {
    // Use exact match for other statuses (approved/rejected)
    $whereClause = "WHERE fb.status = ?";
    $whereClauseCount = "WHERE status = ?";
    $bindTypes .= 's';
    $bindValues[] = $statusLabels[$currentTab];
  }
}

// Count total rows for filter
$countSql = "SELECT COUNT(*) AS total FROM facility_bookings {$whereClauseCount}";
$countStmt = $conn->prepare($countSql);
if ($bindTypes !== '') {
    $countStmt->bind_param($bindTypes, ...$bindValues);
}
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();
$totalRows = $totalRows ? (int) $totalRows : 0;

$totalPages  = max(1, (int) ceil($totalRows / $limit));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $limit;

// Fetch bookings with user and facility data
$sql = "
    SELECT fb.*,
           CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester,
           u.role,
           u.department,
           f.name AS item_name,
           CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name
  FROM facility_bookings fb
  LEFT JOIN users u ON fb.user_id = u.id
  LEFT JOIN facilities f ON fb.facility_id = f.id
  LEFT JOIN users fu ON fb.faculty_id = fu.id
    {$whereClause}
  ORDER BY fb.created_at {$orderDirection}
    LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
$dataBindTypes = $bindTypes . 'ii';
$dataBindValues = array_merge($bindValues, [$limit, $offset]);
$stmt->bind_param($dataBindTypes, ...$dataBindValues);
$stmt->execute();
$result = $stmt->get_result();
if (!$result) die("Query failed: " . $conn->error);

// Fallback: if no rows returned for the selected tab, try a relaxed fetch (recent bookings)
$usedFallback = false;
// Diagnostic: if we have a pending badge but no fetched rows, log status distribution for troubleshooting
if ($currentTab === 'pending' && ($statusCounts['pending'] ?? 0) > 0 && $result && $result->num_rows === 0) {
  $ts = date('Y-m-d H:i:s');
  $sres = $conn->query("SELECT COALESCE(status,'') AS status, COUNT(*) AS c FROM facility_bookings GROUP BY status ORDER BY c DESC");
  $log = "[$ts] facility_bookings: pending badge={$statusCounts['pending']} but fetched_rows=0 for tab=pending. Status distribution:\n";
  if ($sres) {
    while ($r = $sres->fetch_assoc()) {
      $stat = $r['status']; if ($stat === null) $stat = 'NULL';
      $log .= "  '" . $stat . "' => " . $r['c'] . "\n";
    }
  }
  @file_put_contents(__DIR__ . '/../debug_log.txt', $log, FILE_APPEND);
}
if ($result && $result->num_rows === 0) {
  $usedFallback = true;
  // For pending tab, include empty/NULL statuses; otherwise show recent bookings
    if ($currentTab === 'pending') {
    $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id WHERE (fb.status = 'Pending' OR fb.status = '' OR fb.status IS NULL) ORDER BY fb.created_at {$orderDirection} LIMIT 50";
  } else {
    // For non-pending tabs, fall back to a status-appropriate query rather than returning unfiltered recent bookings
    if ($currentTab === 'approved') {
      $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id WHERE fb.status = 'Approved' ORDER BY fb.created_at {$orderDirection} LIMIT 50";
    } elseif ($currentTab === 'rejected') {
      $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id WHERE LOWER(TRIM(COALESCE(fb.status,''))) IN ('rejected','declined') ORDER BY fb.created_at {$orderDirection} LIMIT 50";
    } elseif ($currentTab === 'history') {
      $historyCond = "(LOWER(TRIM(COALESCE(fb.status,''))) IN ('completed','returned','deleted') OR TIMESTAMP(COALESCE(NULLIF(fb.to_date,'0000-00-00'), fb.from_date), COALESCE(NULLIF(fb.end_time,'00:00:00'), '23:59:59')) < NOW())";
      $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id WHERE " . $historyCond . " ORDER BY fb.created_at {$orderDirection} LIMIT 50";
    } else {
      $fbSql = "SELECT fb.*, CONCAT(u.fname, ' ', IF(u.mname IS NOT NULL AND u.mname != '', CONCAT(LEFT(u.mname,1),'. '), ''), u.lname) AS requester, u.role, u.department, f.name AS item_name, CONCAT(fu.fname, ' ', IF(fu.mname IS NOT NULL AND fu.mname != '', CONCAT(LEFT(fu.mname,1),'. '), ''), fu.lname) AS faculty_name FROM facility_bookings fb JOIN users u ON fb.user_id = u.id JOIN facilities f ON fb.facility_id = f.id LEFT JOIN users fu ON fb.faculty_id = fu.id ORDER BY fb.created_at {$orderDirection} LIMIT 50";
    }
  }
  $fbStmt = $conn->prepare($fbSql);
  if ($fbStmt) {
    $fbStmt->execute();
    $result = $fbStmt->get_result();
    // note: we deliberately do not bind pagination here for the fallback
  }
}

// Configuration for tab badges
$tabsConfig = [
    'pending' => [
        'label' => 'Pending',
        'count' => $statusCounts['pending'],
        'icon'  => 'clock'
    ],
    'approved' => [
        'label' => 'Approved',
        'count' => $statusCounts['approved'],
        'icon'  => 'check-circle'
    ],
    'rejected' => [
        'label' => 'Rejected',
        'count' => $statusCounts['rejected'],
        'icon'  => 'x-circle'
    ],
    'history' => [
        'label' => 'History',
        'count' => $historyCount,
        'icon'  => 'history'
    ],
];

// Status badge mapping
$statusClasses = [
    'walk-in'   => 'bg-blue-100 text-blue-700',
    'approved'  => 'bg-green-100 text-green-700',
    'pending'   => 'bg-yellow-100 text-yellow-800',
    'rejected'  => 'bg-red-100 text-red-700',
    'cancelled' => 'bg-red-100 text-red-700',
    'canceled'  => 'bg-red-100 text-red-700',
    'declined'  => 'bg-red-100 text-red-700',
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EFMS | Facility Bookings</title>
<link rel="icon" type="image/png" href="../../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
/* Ensure full height and width layout */
html, body {
  height: 100%;
  width: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
}

body { 
  font-family: 'Poppins', sans-serif;
  display: block;
}

/* Main content fills remaining space */
main {
  min-height: 100vh;
  box-sizing: border-box;
  margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen" data-current-tab="<?= htmlspecialchars($currentTab) ?>" data-current-page="<?= (int)$page ?>">

<?php include '../sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen p-6 w-full">

    <!-- Header Bar -->
  <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-green-700">Facility Bookings</h1>
        <p class="text-gray-600 text-sm mt-1">Manage facility reservations and approvals</p>
      </div>
      <div class="flex items-center gap-3">
        <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
          </svg>
          Refresh
        </button>
      </div>
    </div>
    <div class="mt-6">
      <div class="flex flex-wrap gap-3">
        <?php foreach ($tabsConfig as $slug => $tab): 
              $isActive = $slug === $currentTab;
              $baseClasses = 'flex items-center gap-2 px-4 py-2 rounded-xl border transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-green-400';
              $activeClasses = 'bg-green-600 text-white border-green-600 shadow-md';
              $inactiveClasses = 'bg-gray-50 text-gray-700 border-gray-200 hover:border-green-400 hover:bg-green-50';
        ?>
          <a href="?tab=<?= urlencode($slug) ?>&page=1" class="<?= $baseClasses ?> <?= $isActive ? $activeClasses : $inactiveClasses ?>">
            <i data-lucide="<?= htmlspecialchars($tab['icon']) ?>" class="w-4 h-4"></i>
            <span class="font-semibold text-sm"><?= htmlspecialchars($tab['label']) ?></span>
            <span class="inline-flex items-center justify-center text-xs font-bold rounded-full <?= $isActive ? 'bg-white text-green-600' : 'bg-green-100 text-green-700' ?> min-w-[1.75rem] h-6 px-2">
              <?= (int) $tab['count'] ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <!-- Quick recent bookings (last 30 minutes) so admins see newly-created student requests immediately -->
  <?php
  $adminRecent = [];
  $recentSql = "SELECT fb.id, fb.user_id, fb.facility_id, fb.status, fb.faculty_approved, fb.created_at, CONCAT(u.fname,' ',u.lname) AS requester FROM facility_bookings fb JOIN users u ON fb.user_id = u.id WHERE fb.created_at >= (NOW() - INTERVAL 30 MINUTE) ORDER BY fb.created_at DESC LIMIT 20";
  if ($rs = $conn->query($recentSql)) {
      while ($r = $rs->fetch_assoc()) { $adminRecent[] = $r; }
  }
  if (!empty($adminRecent)): ?>
  <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded mb-4">
    <strong class="text-yellow-700">Recent bookings</strong> — bookings created in the last 30 minutes:
    <ul class="mt-2 text-sm">
      <?php foreach ($adminRecent as $rb): ?>
        <li>#<?= htmlspecialchars($rb['id']) ?> — <?= htmlspecialchars($rb['requester']) ?> — <?= htmlspecialchars($rb['status'] ?: 'Pending') ?> — <?= htmlspecialchars($rb['created_at']) ?> </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <!-- Success & Error Alerts -->
  <?php if (isset($_SESSION['success'])): ?>
    <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4">
      <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </div>
  <?php endif; ?>
  <?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4">
      <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
    </div>
  <?php endif; ?>

  <!-- Bookings Table -->
  <div class="overflow-x-auto bg-white rounded-2xl shadow-lg h-[650px]">
    <!-- Bulk Actions Bar -->
    <div id="bulkActionsBar" class="hidden mb-4 bg-white rounded-xl shadow-sm border border-gray-200 p-4 flex items-center justify-between">
      <div class="flex items-center gap-4">
        <span id="selectedCount" class="text-sm font-semibold text-gray-700">0 selected</span>
        <!-- Pending tab: Approve and Reject only -->
        <div id="bulkActionsPending" class="hidden flex items-center gap-4">
          <button type="button" id="bulkApproveBtn" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 text-sm font-semibold">
            Approve Selected
          </button>
          <button type="button" id="bulkRejectBtn" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm font-semibold">
            Reject Selected
          </button>
        </div>
        <!-- Approved tab: Cancel only -->
        <div id="bulkActionsApproved" class="hidden flex items-center gap-4">
          <button type="button" id="bulkCancelBtn" class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 text-sm font-semibold">
            Cancel Selected
          </button>
        </div>
        <!-- Rejected tab: Delete only -->
        <div id="bulkActionsRejected" class="hidden flex items-center gap-4">
          <button type="button" id="bulkDeleteBtn" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 text-sm font-semibold">
            Delete Selected
          </button>
        </div>
      </div>
      <button onclick="clearSelection()" class="text-sm text-gray-600 hover:text-gray-800">Clear Selection</button>
    </div>

    <table class="w-full border-collapse text-sm">
      <thead class="bg-green-700 text-white sticky top-0">
        <tr>
          <?php if ($currentTab !== 'history'): ?>
          <th class="p-3 text-left w-12">
            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)" class="w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500">
          </th>
          <?php endif; ?>
          <th class="p-3 text-left">#</th>
          <th class="p-3 text-left">Requester</th>
          <th class="p-3 text-left">Item</th>
          <th class="p-3 text-left">Date</th>
          <th class="p-3 text-left">Time</th>
          <th class="p-3 text-left">Status</th>
          <th class="p-3 text-left">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php
        $counter = $offset + 1;
        if ($result->num_rows === 0):
        ?>
        <tr>
          <td colspan="<?= $currentTab === 'history' ? 7 : 8 ?>" class="p-6 text-center text-gray-500">No bookings found for this status.</td>
        </tr>
        <?php
        else:
        while ($row = $result->fetch_assoc()):
            $statusLower = strtolower(trim($row['status'] ?? ''));
            $statusClass = $statusClasses[$statusLower] ?? 'bg-gray-100 text-gray-700';
            // Check if status is pending (handles complex statuses like "Faculty approval required (Pending)")
            $isPending   = ($statusLower === 'pending' || preg_match('/(^|[^a-z0-9])pending([^a-z0-9]|$)/', $statusLower) || empty($statusLower));
            $facultyStatusRaw = strtolower(trim($row['faculty_approved'] ?? ''));
            $facultyStatus = $facultyStatusRaw;
            if ($statusLower === 'pending' && $facultyStatusRaw === 'no') {
                // booking is pending again after previous rejection; treat as awaiting confirmation
                $facultyStatus = 'pending';
            }
            $requiresFaculty = !empty($row['faculty_id']);
            $facultyBadgeClass = 'bg-gray-100 text-gray-600';
            $facultyLabel = 'Faculty approval not required';
            $cancelledStatuses = ['cancelled', 'canceled'];
            if ($requiresFaculty) {
                $facultyName = trim($row['faculty_name'] ?? '');
                $facultyDisplayName = $facultyName !== '' ? htmlspecialchars($facultyName) : 'Faculty';
                if (in_array($statusLower, $cancelledStatuses, true)) {
                    $facultyBadgeClass = '';
                    $facultyLabel = '';
                } elseif ($facultyStatus === 'yes') {
                    $facultyBadgeClass = 'bg-green-100 text-green-700';
                    $facultyLabel = 'Faculty approved (' . $facultyDisplayName . ')';
                } elseif ($facultyStatus === 'no') {
                    $facultyBadgeClass = 'bg-red-100 text-red-700';
                    $facultyLabel = 'Faculty rejected (' . $facultyDisplayName . ')';
                } else {
                    $facultyBadgeClass = 'bg-yellow-100 text-yellow-700';
                    $facultyLabel = 'Pending faculty approval' . ($facultyDisplayName !== 'Faculty' ? ' (' . $facultyDisplayName . ')' : '');
                }
            }
            $canAdminApprove = $isPending && (!$requiresFaculty || $facultyStatus === 'yes');
        ?>
        <tr class="hover:bg-gray-50">
          <?php if ($currentTab !== 'history'): ?>
          <td class="p-3">
            <input type="checkbox" name="selected_bookings[]" value="<?= (int)$row['id'] ?>" class="booking-checkbox w-4 h-4 text-green-600 bg-gray-100 border-gray-300 rounded focus:ring-green-500" onchange="updateBulkActions()">
          </td>
          <?php endif; ?>
          <td class="p-3 font-medium"><?= $counter ?></td>
          <td class="p-3" title="<?= htmlspecialchars($row['requester']) ?>"><?= strlen($row['requester']) > 12 ? htmlspecialchars(substr($row['requester'],0,10).'…') : htmlspecialchars($row['requester']) ?></td>
          <td class="p-3" title="<?= htmlspecialchars($row['item_name']) ?>"><?= strlen($row['item_name']) > 18 ? htmlspecialchars(substr($row['item_name'],0,16).'…') : htmlspecialchars($row['item_name']) ?></td>
          <td class="p-3">
            <?php
              $from = formatDate($row['from_date']);
              $to   = formatDate($row['to_date']);
              echo $from;
            ?>
          </td>
          <td class="p-3">
            <?php
              $st = ($row['start_time'] !== '00:00:00') ? date("h:i A", strtotime($row['start_time'])) : '-';
              $et = ($row['end_time']   !== '00:00:00') ? date("h:i A", strtotime($row['end_time']))   : '-';
              echo ($st !== '-' || $et !== '-') ? trim($st . ($et !== '-' ? ' - ' . $et : '')) : '-';
            ?>
          </td>
          <td class="p-3">
            <div class="flex flex-col gap-1">
              <span class="px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap <?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></span>
              <?php if (!empty($facultyLabel)): ?>
                <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?= $facultyBadgeClass ?>"><?= htmlspecialchars($facultyLabel) ?></span>
              <?php endif; ?>
            </div>
          </td>
          <td class="p-3">
            <div class="flex gap-2">
              <button
                onclick="viewFacilityBooking(<?= (int)$row['id'] ?>)"
                class="px-3 py-1 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 text-sm"
              >
                View
              </button>
              <?php if ($isPending): ?>
              <button
                onclick="handleFacilityAction(<?= (int)$row['id'] ?>, 'approve')"
                <?= $canAdminApprove ? '' : 'disabled title="Awaiting faculty approval"' ?>
                class="px-3 py-1 rounded-lg text-sm <?= $canAdminApprove ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-gray-200 text-gray-500 cursor-not-allowed' ?>"
              >
                Approve
              </button>
              <button
                onclick="handleFacilityAction(<?= (int)$row['id'] ?>, 'reject')"
                class="px-3 py-1 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 text-sm"
              >
                Reject
              </button>
              <?php endif; ?>
              <?php 
                // Show cancel button for both pending and approved bookings
                $canCancelFacility = ($isPending || $statusLower === 'approved');
                if ($canCancelFacility): 
              ?>
              <button
                onclick="cancelFacilityBooking(<?= (int)$row['id'] ?>)"
                class="px-3 py-1 bg-orange-500 text-white rounded-lg hover:bg-orange-600 text-sm"
              >
                Cancel
              </button>
              <?php endif; ?>
              <?php 
                // Only show delete button in rejected tab
                if ($currentTab === 'rejected'): 
              ?>
              <button
                onclick="confirmDelete(<?= (int)$row['id'] ?>)"
                class="px-3 py-1 bg-red-500 text-white rounded-lg hover:bg-red-600 text-sm"
              >
                Delete
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php
        $counter++;
        endwhile;
        endif;
        ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div class="mt-6 flex justify-center items-center gap-4">
    <a href="?tab=<?= urlencode($currentTab) ?>&page=<?= max(1, $page-1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition <?= $page <= 1 ? 'pointer-events-none opacity-60' : '' ?>">
      <i data-lucide="chevron-left" class="w-4 h-4 mr-1"></i> Prev
    </a>
    <span class="px-4 py-2 text-gray-700 font-medium">Page <?= $page ?> of <?= $totalPages ?></span>
    <a href="?tab=<?= urlencode($currentTab) ?>&page=<?= min($totalPages, $page+1) ?>" class="flex items-center px-4 py-2 rounded-lg bg-gray-200 text-gray-700 hover:bg-green-600 hover:text-white transition <?= $page >= $totalPages ? 'pointer-events-none opacity-60' : '' ?>">
      Next <i data-lucide="chevron-right" class="w-4 h-4 ml-1"></i>
    </a>
  </div>
</main>

<script>
lucide.createIcons();

// Attach event listeners to bulk action buttons - moved after function definition

function viewFacilityBooking(id) {
  if (!id || id <= 0) {
    console.error('Invalid booking ID:', id);
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  // Fetch booking details via AJAX
  // Ensure ID is a valid number
  const bookingId = parseInt(id, 10);
  if (isNaN(bookingId) || bookingId <= 0) {
    Swal.fire('Error', 'Invalid booking ID', 'error');
    return;
  }
  
  // Use the same path structure as equipment bookings
  const url = `../functions/get_facility_booking.php?id=${bookingId}`;
  console.log('Fetching facility booking:', url, 'ID:', bookingId);
  
  fetch(url, {
    method: 'GET',
    credentials: 'same-origin',
    cache: 'no-cache'
  })
    .then(response => {
      if (!response.ok) {
        // Try to get error message from response
        return response.text().then(text => {
          let errorMsg = `HTTP error! status: ${response.status}`;
          try {
            const errorData = JSON.parse(text);
            errorMsg = errorData.message || errorMsg;
          } catch (e) {
            // If not JSON, use the text or default message
            if (text) errorMsg = text;
          }
          throw new Error(errorMsg);
        });
      }
      return response.json();
    })
    .then(data => {
      if (!data.success) {
        throw new Error(data.message || 'Failed to fetch booking');
      }
      if (data.success) {
        const booking = data.booking;
        
        // Format date display
        let dateDisplay = '';
        if (booking.from_date && booking.from_date !== '0000-00-00') {
          dateDisplay = new Date(booking.from_date).toLocaleDateString();
          if (booking.to_date && booking.to_date !== '0000-00-00' && booking.to_date !== booking.from_date) {
            dateDisplay += ' - ' + new Date(booking.to_date).toLocaleDateString();
          }
        }

        // Format time display
        let timeDisplay = '';
        if (booking.start_time && booking.start_time !== '00:00:00') {
          timeDisplay = booking.start_time.substring(0, 5);
          if (booking.end_time && booking.end_time !== '00:00:00') {
            timeDisplay += ' - ' + booking.end_time.substring(0, 5);
          }
        }

        // Determine history and return info (match walk-in modal behavior)
        const historyStatuses = ['completed','deleted','canceled','cancelled','returned'];
        const statusNorm = (booking.status||'').toString().trim().toLowerCase();
        const isHistory = historyStatuses.includes(statusNorm);

        // For facilities, we show condition (use returned_at) and return time when present
        // Use the status directly from the booking object - ensure it's the actual status from database
        let condition = (booking.status || '').toString().trim();
        let returnTimeDisplay = 'N/A';
        let parsedReturnTime = null;
        const rawReturn = (booking.return_time || booking.returned_at || '').toString().trim();
        if (rawReturn && rawReturn !== '0000-00-00 00:00:00') {
          const timeOnly = /^\d{1,2}:\d{2}(:\d{2})?$/.test(rawReturn);
          let parseString = rawReturn;
          if (timeOnly) {
            const datePart = (booking.to_date && booking.to_date !== '0000-00-00') ? booking.to_date : ((booking.from_date && booking.from_date !== '0000-00-00') ? booking.from_date : new Date().toISOString().slice(0,10));
            parseString = datePart + ' ' + rawReturn;
          }
          const iso = parseString.replace(' ', 'T');
          const rtms = Date.parse(iso);
          if (!isNaN(rtms)) { parsedReturnTime = new Date(rtms); returnTimeDisplay = parsedReturnTime.toLocaleString(); }
        }

        // compute due datetime
        let dueDateTime = null;
        if (booking.to_date && booking.to_date !== '0000-00-00') {
          const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
          dueDateTime = new Date(booking.to_date + 'T' + t + ':00');
        } else if (booking.from_date) {
          const t = (booking.end_time && booking.end_time !== '00:00:00') ? booking.end_time.substring(0,5) : '23:59';
          dueDateTime = new Date(booking.from_date + 'T' + t + ':00');
        }
        // compute start datetime
        let startDateTime = null;
        if (booking.from_date && booking.from_date !== '0000-00-00') {
          const st = (booking.start_time && booking.start_time !== '00:00:00') ? booking.start_time.substring(0,5) : '00:00';
          startDateTime = new Date(booking.from_date + 'T' + st + ':00');
        }
        // determine if the booking is currently ongoing (now between start and due)
        const now = new Date();
        let isOngoing = false;
        if (startDateTime && dueDateTime) {
          isOngoing = (now.getTime() >= startDateTime.getTime() && now.getTime() <= dueDateTime.getTime());
        } else if (startDateTime && !dueDateTime) {
          isOngoing = (now.getTime() >= startDateTime.getTime());
        } else if (!startDateTime && dueDateTime) {
          isOngoing = (now.getTime() <= dueDateTime.getTime());
        }
        let returnStatusLabel = 'Not Returned';
        if (parsedReturnTime && dueDateTime) {
          returnStatusLabel = parsedReturnTime.getTime() <= dueDateTime.getTime() ? 'On Time' : 'Overdue';
        } else if (parsedReturnTime) { returnStatusLabel = 'Returned'; }

        // Create comprehensive HTML content
        let content = `
          <div class="text-left space-y-6">
            <!-- Booking Header -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg p-4 border border-green-200">
              <h3 class="text-xl font-bold text-green-800 mb-2">Facility Booking #${booking.id}</h3>
              <p class="text-green-700 text-sm">Facility Reservation</p>
            </div>
            
            <!-- Main Content Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <!-- Left Column: Booking Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                  </svg>
                  Booking Information
                </h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Booking ID:</span>
                    <span class="text-gray-900">#${booking.id}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Date:</span>
                    <span class="text-gray-900">${dateDisplay || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Time:</span>
                    <span class="text-gray-900">${timeDisplay || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Type:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">Facility</span>
                  </div>
                  ${( (booking.return_time || booking.returned_at) || isHistory) ? `
                    <div class="flex justify-between"><span class="font-medium text-gray-600">Condition:</span><span class="text-gray-900">${condition || 'Completed'}</span></div>
                    <div class="flex justify-between"><span class="font-medium text-gray-600">Return Time:</span><span class="text-gray-900">${returnTimeDisplay} • ${returnStatusLabel}</span></div>
                  ` : ''}
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Status:</span>
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold ${
                      (booking.status || '').toString().trim().toLowerCase() === 'approved' ? 'bg-green-100 text-green-700' :
                      (booking.status || '').toString().trim().toLowerCase() === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                      (booking.status || '').toString().trim().toLowerCase() === 'rejected' ? 'bg-red-100 text-red-700' :
                      'bg-blue-100 text-blue-700'
                    }">${(booking.status || 'Not specified').toString().trim()}</span>
                  </div>
                </div>
              </div>

              <!-- Right Column: Requester Information -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                  <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z"></path>
                  </svg>
                  Requester Information
                </h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Name:</span>
                    <span class="text-gray-900">${booking.requester || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Role:</span>
                    <span class="text-gray-900">${booking.role || 'Not specified'}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Department:</span>
                    <span class="text-gray-900">${booking.department || 'Not specified'}</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Facility Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-4">
              <h4 class="font-semibold text-gray-800 mb-3 flex items-center gap-2">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
                Facility Details
              </h4>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="flex justify-between">
                  <span class="font-medium text-gray-600">Item:</span>
                  <span class="text-gray-900">${booking.item_name || 'Not specified'}</span>
                </div>
                ${booking.purpose ? `
                  <div class="flex justify-between">
                    <span class="font-medium text-gray-600">Purpose:</span>
                    <span class="text-gray-900">${booking.purpose}</span>
                  </div>
                ` : ''}
              </div>
            </div>
          </div>
        `;

        // Only show Finish Early button for approved bookings that are currently ongoing
        const isApproved = (booking.status || '').toString().trim().toLowerCase() === 'approved';
        Swal.fire({
          title: 'Facility Booking Details',
          html: content,
          width: '900px',
          showCloseButton: true,
          showConfirmButton: isApproved && isOngoing,
          confirmButtonText: 'Finish Early',
          customClass: {
            popup: 'text-left'
          },
          preConfirm: () => { openFinishDialog(booking); return false; },
          didOpen: () => {
            try {
              if (!isHistory) {
                const inlineBtn = Swal.getPopup().querySelector('#swal-return-inline');
                if (inlineBtn) inlineBtn.addEventListener('click', ()=> openFinishDialog(booking));
              }
            } catch(e) { /* ignore */ }
          }
        });
      } else {
        Swal.fire('Error', 'Failed to load booking details', 'error');
      }
    })
    .catch(error => {
      console.error('Error fetching booking:', error);
      let errorMessage = error.message || 'Failed to load booking details';
      // Provide more helpful error messages
      if (errorMessage.includes('400')) {
        errorMessage = 'Invalid booking ID or request format. Please try again.';
      } else if (errorMessage.includes('401')) {
        errorMessage = 'Session expired. Please refresh the page and log in again.';
      } else if (errorMessage.includes('404')) {
        errorMessage = 'Booking not found. It may have been deleted.';
      }
      Swal.fire('Error', errorMessage, 'error');
    });
}

async function openFinishDialog(booking) {
  // Facility finish early dialog (admin)
  const bodyHtml = `
    <div class="grid grid-cols-1 gap-3 text-left">
      <div>
        <label class="block text-sm font-medium mb-1">Finish time</label>
        <input type="datetime-local" id="ret_time" class="w-full border rounded p-2" value="${(new Date()).toISOString().slice(0,16)}">
      </div>
    </div>`;

  const { value: formValues } = await Swal.fire({
    title: `Finish Early — Booking #${booking.id}`,
    html: bodyHtml,
    focusConfirm: false,
    showCancelButton: true,
    confirmButtonText: 'Finish Early',
    preConfirm: () => {
      const rt = document.getElementById('ret_time').value;
      if (!rt) { Swal.showValidationMessage('Please enter finish time'); return false; }
      return { return_time: rt };
    }
  });

  if (!formValues) return;
  const params = new URLSearchParams();
  params.append('booking_id', booking.id);
  params.append('return_time', formValues.return_time);
  params.append('admin_force', '1');

  try {
    // Make body an encoded string and explicitly include credentials so cookies/session are sent
    const bodyStr = params.toString();
    console.debug('finish_facility_booking: sending', bodyStr);
    const res = await fetch('../functions/finish_facility_booking.php', { 
      method: 'POST', 
      credentials: 'same-origin',
      headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
      body: bodyStr
    });

    // If HTTP error, surface the raw response text
    if (!res.ok) {
      const txt = await res.text().catch(() => '');
      console.error('finish_facility_booking HTTP error', res.status, txt);
      Swal.fire('Error', txt || `Failed to finish booking (HTTP ${res.status})`, 'error');
      return;
    }

    // Try to parse JSON, but if parsing fails show raw text for easier debugging
    let data = null;
    try {
      data = await res.json();
    } catch (parseErr) {
      const txt = await res.text().catch(() => '');
      console.error('finish_facility_booking parse error', parseErr, txt);
      Swal.fire('Error', txt || 'Unexpected server response (invalid JSON)', 'error');
      return;
    }

    if (data && data.success) { 
      Swal.fire('Done', 'Facility booking finished', 'success');
      // After finishing, move admin to History tab where completed bookings live
      window.location.href = 'facility_bookings.php?tab=history&page=1';
    } else {
      Swal.fire('Error', (data && data.message) || 'Failed to finish booking', 'error');
    }
  } catch (e) {
    // Surface the actual error message to help debugging (network/CORS/etc.)
    console.error('finish_facility_booking fetch exception', e);
    Swal.fire('Error', e && e.message ? e.message : 'Network error or server unreachable', 'error');
  }
}

// Bulk delete functions
function toggleSelectAll(checkbox) {
  const checkboxes = document.querySelectorAll('.booking-checkbox');
  checkboxes.forEach(cb => cb.checked = checkbox.checked);
  updateBulkActions();
}

function updateBulkActions() {
  const checkboxes = document.querySelectorAll('.booking-checkbox:checked');
  const count = checkboxes.length;
  const bulkBar = document.getElementById('bulkActionsBar');
  const selectedCount = document.getElementById('selectedCount');
  const selectAll = document.getElementById('selectAll');
  
  // Get current tab from body dataset
  const currentTab = document.body.dataset.currentTab || 'pending';
  
  // Hide all button groups first
  const pendingActions = document.getElementById('bulkActionsPending');
  const approvedActions = document.getElementById('bulkActionsApproved');
  const rejectedActions = document.getElementById('bulkActionsRejected');
  
  if (pendingActions) pendingActions.classList.add('hidden');
  if (approvedActions) approvedActions.classList.add('hidden');
  if (rejectedActions) rejectedActions.classList.add('hidden');
  
  // Show appropriate button group based on current tab
  if (count > 0) {
    bulkBar.classList.remove('hidden');
    selectedCount.textContent = `${count} selected`;
    
    if (currentTab === 'pending' && pendingActions) {
      pendingActions.classList.remove('hidden');
    } else if (currentTab === 'approved' && approvedActions) {
      approvedActions.classList.remove('hidden');
    } else if (currentTab === 'rejected' && rejectedActions) {
      rejectedActions.classList.remove('hidden');
    }
  } else {
    bulkBar.classList.add('hidden');
  }
  
  // Update select all checkbox state
  const allCheckboxes = document.querySelectorAll('.booking-checkbox');
  if (selectAll) {
    selectAll.checked = allCheckboxes.length > 0 && checkboxes.length === allCheckboxes.length;
    selectAll.indeterminate = checkboxes.length > 0 && checkboxes.length < allCheckboxes.length;
  }
}

function clearSelection() {
  const checkboxes = document.querySelectorAll('.booking-checkbox');
  checkboxes.forEach(cb => cb.checked = false);
  const selectAll = document.getElementById('selectAll');
  if (selectAll) {
    selectAll.checked = false;
    selectAll.indeterminate = false;
  }
  updateBulkActions();
}

function bulkAction(action) {
  console.log('bulkAction called with:', action);
  try {
    const checkboxes = document.querySelectorAll('.booking-checkbox:checked');
    console.log('Found checkboxes:', checkboxes.length);
    if (checkboxes.length === 0) {
      Swal.fire('No Selection', 'Please select at least one booking.', 'warning');
      return;
    }
    
    const ids = Array.from(checkboxes).map(cb => cb.value).filter(id => id && id > 0);
    if (ids.length === 0) {
      Swal.fire('Error', 'No valid booking IDs found.', 'error');
      return;
    }
    
    const actionConfig = {
      approve: {
        title: 'Approve Selected Bookings',
        html: `Are you sure you want to approve <strong>${ids.length}</strong> booking(s)?`,
        icon: 'question',
        confirmText: 'Approve',
        confirmColor: '#16a34a',
        input: false
      },
      reject: {
        title: 'Reject Selected Bookings',
        html: `Are you sure you want to reject <strong>${ids.length}</strong> booking(s)?`,
        icon: 'warning',
        confirmText: 'Reject',
        confirmColor: '#dc2626',
        input: 'text',
        inputPlaceholder: 'Rejection reason (optional)'
      },
      cancel: {
        title: 'Cancel Selected Bookings',
        html: `Are you sure you want to cancel <strong>${ids.length}</strong> booking(s)?`,
        icon: 'warning',
        confirmText: 'Cancel',
        confirmColor: '#ea580c',
        input: 'text',
        inputPlaceholder: 'Cancellation reason (optional)'
      },
      delete: {
        title: 'Delete Selected Bookings',
        html: `Are you sure you want to delete <strong>${ids.length}</strong> rejected booking(s)?<br><br>They will be moved to History.`,
        icon: 'warning',
        confirmText: 'Delete',
        confirmColor: '#6b7280',
        input: false
      }
    };
    
    const config = actionConfig[action];
    if (!config) return;
    
    const swalConfig = {
      title: config.title,
      html: config.html,
      icon: config.icon,
      showCancelButton: true,
      confirmButtonText: config.confirmText,
      confirmButtonColor: config.confirmColor,
      cancelButtonText: 'Cancel',
      cancelButtonColor: '#6b7280',
      reverseButtons: true,
      focusCancel: true
    };
    
    if (config.input) {
      swalConfig.input = config.input;
      swalConfig.inputPlaceholder = config.inputPlaceholder;
      swalConfig.inputValue = '';
    }
    
    console.log('Showing SweetAlert with config:', swalConfig);
    Swal.fire(swalConfig).then((result) => {
      console.log('SweetAlert result:', result);
      if (result.isConfirmed) {
        console.log('User confirmed, creating form...');
        const form = document.createElement('form');
        form.method = 'POST';
        // Use current page URL to ensure correct action
        form.action = window.location.pathname.split('/').pop() || 'facility_bookings.php';
        form.style.display = 'none';
        console.log('Form action set to:', form.action);
        
        const bulkActionInput = document.createElement('input');
        bulkActionInput.type = 'hidden';
        bulkActionInput.name = 'bulk_action';
        bulkActionInput.value = action;
        form.appendChild(bulkActionInput);
        
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = '<?= htmlspecialchars($_SESSION['csrf_token']) ?>';
        form.appendChild(csrfInput);
        
        ids.forEach(id => {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'selected_ids[]';
          input.value = id;
          form.appendChild(input);
        });
        
        if (config.input && result.value) {
          const reasonInput = document.createElement('input');
          reasonInput.type = 'hidden';
          reasonInput.name = action === 'reject' ? 'rejection_reason' : 'cancellation_reason';
          reasonInput.value = result.value;
          form.appendChild(reasonInput);
        }
        
        const currentTabInput = document.createElement('input');
        currentTabInput.type = 'hidden';
        currentTabInput.name = 'current_tab';
        currentTabInput.value = document.body.dataset.currentTab || 'pending';
        form.appendChild(currentTabInput);
        
        const currentPageInput = document.createElement('input');
        currentPageInput.type = 'hidden';
        currentPageInput.name = 'current_page';
        currentPageInput.value = document.body.dataset.currentPage || '1';
        form.appendChild(currentPageInput);
        
        // Log form data before submission
        const formData = new FormData(form);
        const formDataObj = {};
        for (let [key, value] of formData.entries()) {
          if (formDataObj[key]) {
            // Handle array values
            if (!Array.isArray(formDataObj[key])) {
              formDataObj[key] = [formDataObj[key]];
            }
            formDataObj[key].push(value);
          } else {
            formDataObj[key] = value;
          }
        }
        console.log('Form data to submit:', formDataObj);
        console.log('Form action:', form.action);
        console.log('Form method:', form.method);
        
      document.body.appendChild(form);
      
      // Add submit event listener for debugging
      form.addEventListener('submit', function(e) {
        console.log('Form submit event fired!');
        console.log('Form action:', this.action);
        console.log('Form method:', this.method);
      });
      
      // Submit form
      try {
        console.log('Calling form.submit() with IDs:', ids);
        form.submit();
        console.log('form.submit() called successfully');
      } catch (submitError) {
        console.error('Bulk form submission failed:', submitError);
        Swal.fire({
          title: 'Error',
          text: 'Failed to submit form. Please try again.',
          icon: 'error',
          confirmButtonText: 'OK'
        });
        document.body.removeChild(form);
      }
    } else {
      console.log('User cancelled the action');
    }
  }).catch((error) => {
    console.error('SweetAlert error:', error);
  });
  } catch (error) {
    console.error('Bulk action error:', error);
    Swal.fire('Error', 'An error occurred: ' + error.message, 'error');
  }
}

// Make function globally accessible
window.bulkAction = bulkAction;

// Attach event listeners to bulk action buttons after function is defined
document.addEventListener('DOMContentLoaded', function() {
  console.log('DOM loaded, attaching bulk action listeners...');
  
  const bulkApproveBtn = document.getElementById('bulkApproveBtn');
  const bulkRejectBtn = document.getElementById('bulkRejectBtn');
  const bulkCancelBtn = document.getElementById('bulkCancelBtn');
  
  console.log('Bulk action buttons found:', {bulkApproveBtn, bulkRejectBtn, bulkCancelBtn});
  console.log('bulkAction function available:', typeof window.bulkAction);
  
  if (bulkApproveBtn) {
    bulkApproveBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      console.log('Approve button clicked via event listener');
      if (typeof window.bulkAction === 'function') {
        window.bulkAction('approve');
      } else {
        console.error('bulkAction function not available!');
      }
    });
  } else {
    console.warn('bulkApproveBtn not found');
  }
  
  if (bulkRejectBtn) {
    bulkRejectBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      console.log('Reject button clicked via event listener');
      if (typeof window.bulkAction === 'function') {
        window.bulkAction('reject');
      } else {
        console.error('bulkAction function not available!');
      }
    });
  } else {
    console.warn('bulkRejectBtn not found');
  }
  
  if (bulkCancelBtn) {
    bulkCancelBtn.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      console.log('Cancel button clicked via event listener');
      if (typeof window.bulkAction === 'function') {
        window.bulkAction('cancel');
      } else {
        console.error('bulkAction function not available!');
      }
    });
  } else {
    console.warn('bulkCancelBtn not found');
  }
});

function confirmDelete(id) {
  Swal.fire({
    title: 'Delete Booking',
    text: 'Are you sure you want to delete this booking? This action cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#dc2626',
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280',
    reverseButtons: true,
    focusCancel: true
  }).then((result) => {
    if (result.isConfirmed) {
      const body = document.body;
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = 'facility_bookings.php';

      const csrfInput = document.createElement('input');
      csrfInput.type = 'hidden';
      csrfInput.name = 'csrf_token';
      csrfInput.value = '<?= $_SESSION['csrf_token'] ?>';

      const deleteIdInput = document.createElement('input');
      deleteIdInput.type = 'hidden';
      deleteIdInput.name = 'delete_id';
      deleteIdInput.value = id;

      const tabInput = document.createElement('input');
      tabInput.type = 'hidden';
      tabInput.name = 'current_tab';
      tabInput.value = body.dataset.currentTab || 'pending';

      const pageInput = document.createElement('input');
      pageInput.type = 'hidden';
      pageInput.name = 'current_page';
      pageInput.value = body.dataset.currentPage || '1';

      form.appendChild(csrfInput);
      form.appendChild(deleteIdInput);
      form.appendChild(tabInput);
      form.appendChild(pageInput);
      document.body.appendChild(form);
      form.submit();
    }
  });
}

function handleFacilityAction(id, action) {
  const actionConfig = {
    approve: {
      title: 'Approve Booking',
      text: 'Confirm approval for this facility booking?',
      confirmText: 'Approve',
      confirmColor: '#16a34a',
      url: `../functions/approve_facility_booking.php?id=${id}`
    },
    reject: {
      title: 'Reject Booking',
      text: 'Reject this facility booking? This action cannot be undone.',
      confirmText: 'Reject',
      confirmColor: '#f59e0b',
      url: `../functions/reject_facility_booking.php?id=${id}`
    }
  };

  const config = actionConfig[action];
  if (!config) return;

  Swal.fire({
    title: config.title,
    text: config.text,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: config.confirmText,
    confirmButtonColor: config.confirmColor,
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280'
  }).then(result => {
    if (result.isConfirmed) {
      window.location.href = config.url;
    }
  });
}

function cancelFacilityBooking(id) {
  Swal.fire({
    title: 'Cancel Booking',
    text: 'Are you sure you want to cancel this booking?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, cancel it',
    cancelButtonText: 'Keep booking'
  }).then(result => {
    if (!result.isConfirmed) {
      return;
    }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('booking_type', 'facility');
    formData.append('reason', 'Cancelled by admin');

    fetch('../functions/cancel_booking.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        Swal.fire('Cancelled!', data.message, 'success').then(() => {
          location.reload();
        });
      } else {
        Swal.fire('Error', data.message, 'error');
      }
    })
    .catch(error => {
      console.error('Error:', error);
      Swal.fire('Error', 'Failed to cancel booking', 'error');
    });
  });
}

// Session toast
<?php if(isset($_SESSION['alert'])): ?>
Swal.fire({
    toast: true,
    position: 'top-end',
    icon: '<?= $_SESSION['alert']['type'] ?>',
    title: '<?= $_SESSION['alert']['message'] ?>',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
<?php unset($_SESSION['alert']); endif; ?>
</script>

</div>
</body>
</html>
