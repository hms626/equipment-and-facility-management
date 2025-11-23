<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Invalid request'];
error_log("Received POST: " . print_r($_POST, true));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->begin_transaction();
        $admin_id = intval($_SESSION['user_id'] ?? 0);
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // Helper: check if a table exists (to keep compatibility across DB states)
        $checkTable = function($name) use ($conn) {
            $r = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($name) . "'");
            return ($r && $r->num_rows > 0);
        };

        if (isset($_POST['id']) && !empty($_POST['id'])) {
            $id = $_POST['id'];
            $status = $_POST['status'] ?? '';
            $qty    = max(1, intval($_POST['qty'] ?? 1));
            $notes = $_POST['notes'] ?? '';

            // Read old status for logging
            $old_status = null;
            if ($stmtSel = $conn->prepare("SELECT status FROM equipment WHERE id = ?")) {
                $stmtSel->bind_param("i", $id);
                $stmtSel->execute();
                $stmtSel->bind_result($old_status);
                $stmtSel->fetch();
                $stmtSel->close();
            }

            // Adjust counters for damaged/lost/available if those columns exist
            // Add columns if they don't exist silently
            $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
            $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");

            // Restrict maintenance actions
            if (!in_array($status, ['Damaged','Lost','Returned',''])) {
                throw new Exception('Invalid status. Allowed: Damaged, Lost, Returned');
            }

            $stmt = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt === false) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $stmt->bind_param("si", $status, $id);
            $stmt->execute();
            // Validate and increment damaged/lost counters even if status did not change
            if (in_array($status, ['Damaged', 'Lost'])) {
                $col = $status === 'Damaged' ? 'damaged_count' : 'lost_count';
                // compute remaining quantity
                $q = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc FROM equipment WHERE id = ?");
                if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                $booked = 0;
                $qb = $conn->prepare("SELECT COALESCE(SUM(quantity),0) FROM equipment_bookings WHERE equipment_id = ? AND status = 'Approved'");
                if ($qb) { $qb->bind_param("i", $id); $qb->execute(); $qb->bind_result($booked); $qb->fetch(); $qb->close(); }
                $remaining = max(0, intval($rowq['quantity'] ?? 0) - intval($rowq['dc'] ?? 0) - intval($rowq['lc'] ?? 0) - intval($booked));
                if ($qty > $remaining) {
                    $conn->rollback();
                    $response['success'] = false;
                    $response['message'] = "Cannot mark {$qty} items as {$status}. Only {$remaining} available.";
                    echo json_encode($response);
                    exit();
                }
                if ($col === 'damaged_count') {
                    $stmtUpd = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count + ?), updated_at = NOW() WHERE id = ?");
                } else {
                    $stmtUpd = $conn->prepare("UPDATE equipment SET lost_count = GREATEST(0, lost_count + ?), updated_at = NOW() WHERE id = ?");
                }
                if($stmtUpd){ $stmtUpd->bind_param('ii', $qty, $id); $stmtUpd->execute(); $stmtUpd->close(); }
            } elseif ($status === 'Returned') {
                // Treat 'Returned' here as repaired: move from damaged back to available
                $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
                $q = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc FROM equipment WHERE id = ?");
                if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                $damagedNow = intval($rowq['dc'] ?? 0);
                if ($damagedNow <= 0) {
                    // nothing to repair; keep status flow
                } else {
                    $apply = min($qty, $damagedNow);
                    $stmtUpd = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count - ?), updated_at = NOW() WHERE id = ?");
                    if($stmtUpd){ $stmtUpd->bind_param('ii', $apply, $id); $stmtUpd->execute(); $stmtUpd->close(); }
                }
            }

            // If explicitly set to Available via empty status, decrement damaged first then lost by qty
            if ($status === '') {
                $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
                $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");
                $q = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc FROM equipment WHERE id = ?");
                if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                $toRepair = max(0, intval($qty));
                $dc = intval($rowq['dc'] ?? 0);
                $lc = intval($rowq['lc'] ?? 0);
                if ($toRepair > 0 && ($dc > 0 || $lc > 0)) {
                    $fromDamaged = min($dc, $toRepair);
                    $fromLost = max(0, $toRepair - $fromDamaged);
                    if ($fromDamaged > 0) {
                        $stmtRD = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count - ?), updated_at = NOW() WHERE id = ?");
                        if($stmtRD){ $stmtRD->bind_param('ii', $fromDamaged, $id); $stmtRD->execute(); $stmtRD->close(); }
                    }
                    if ($fromLost > 0) {
                        $stmtRL = $conn->prepare("UPDATE equipment SET lost_count = GREATEST(0, lost_count - ?), updated_at = NOW() WHERE id = ?");
                        if($stmtRL){ $stmtRL->bind_param('ii', $fromLost, $id); $stmtRL->execute(); $stmtRL->close(); }
                    }
                }
            }

            // Re-evaluate overdue status based on actual bookings (same logic as maintenance.php and manage_returns)
            // Check if there are actual overdue bookings
            $hasOverdue = false;
            $overdueCheck = $conn->prepare("SELECT 
                (SELECT COUNT(*) FROM equipment_bookings ob 
                 WHERE ob.equipment_id = ? AND ob.status='Approved' AND ob.equipment_status='Borrowed' AND ob.quantity>0 AND (
                     (ob.to_date IS NOT NULL AND ob.to_date <> '0000-00-00' AND ob.to_date < CURDATE())
                     OR ((ob.to_date IS NULL OR ob.to_date='0000-00-00') AND ob.from_date < CURDATE() AND ob.end_time < TIME(NOW()))
                 )) +
                (SELECT COUNT(*) FROM walkin_bookings ow 
                 WHERE ow.item_id = ? AND ow.booking_type='equipment' 
                 AND (ow.status='Walk-in' OR (ow.status IN ('Borrowed') AND ow.equipment_status='Borrowed'))
                 AND COALESCE(ow.quantity, 1) > 0 AND (
                     (ow.to_date IS NOT NULL AND ow.to_date <> '0000-00-00' AND ow.to_date < CURDATE())
                     OR ((ow.to_date IS NULL OR ow.to_date='0000-00-00') AND ow.from_date < CURDATE() AND ow.end_time < TIME(NOW()))
                 )) AS overdue_count");
            if($overdueCheck){ 
                $overdueCheck->bind_param('ii',$id,$id); 
                $overdueCheck->execute(); 
                $overdueRow = $overdueCheck->get_result()->fetch_assoc(); 
                $overdueCheck->close(); 
                $hasOverdue = intval($overdueRow['overdue_count'] ?? 0) > 0;
                
                // If status was manually changed to something other than Overdue, but there are overdue bookings, keep Overdue
                // If status was manually changed and there are NO overdue bookings, clear Overdue status
                if (!$hasOverdue && $status !== 'Overdue') {
                    // Clear overdue status if manually setting to something else and no overdue bookings exist
                    $clearOverdue = $conn->prepare("UPDATE equipment SET status = CASE WHEN status = 'Overdue' THEN ? ELSE status END, updated_at = NOW() WHERE id = ?");
                    if($clearOverdue){ $clearOverdue->bind_param('si', $status, $id); $clearOverdue->execute(); $clearOverdue->close(); }
                } elseif ($hasOverdue && $status !== 'Overdue') {
                    // If there are overdue bookings but user set status to something else, set back to Overdue
                    $setOverdue = $conn->prepare("UPDATE equipment SET status = 'Overdue', updated_at = NOW() WHERE id = ?");
                    if($setOverdue){ $setOverdue->bind_param('i',$id); $setOverdue->execute(); $setOverdue->close(); }
                }
            }
            
            // If no damaged/lost and no active borrowed, clear status to Available (unless overdue)
            $chk = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc, (SELECT COALESCE(SUM(quantity),0) FROM equipment_bookings WHERE equipment_id = ? AND status='Approved' AND equipment_status='Borrowed' AND quantity>0) AS borrowed FROM equipment WHERE id = ?");
            if($chk){ $chk->bind_param('ii',$id,$id); $chk->execute(); $rowc = $chk->get_result()->fetch_assoc(); $chk->close(); }
            if ($rowc && intval($rowc['dc']) === 0 && intval($rowc['lc']) === 0 && intval($rowc['borrowed']) === 0) {
                // Only clear to Available if not overdue
                $finalStatus = $hasOverdue ? 'Overdue' : '';
                $stmtClr = $conn->prepare("UPDATE equipment SET status = ? , updated_at = NOW() WHERE id = ?");
                if($stmtClr){ $stmtClr->bind_param('si', $finalStatus, $id); $stmtClr->execute(); $stmtClr->close(); }
            }

            // Success response (status may or may not have changed, counters updated if applicable)
            $response['success'] = true;
            $response['message'] = 'Equipment updated successfully';

            // Write maintenance log if table exists
            if ($checkTable('maintenance_logs') && $admin_id > 0) {
                // Add missing columns if they don't exist
                $conn->query("ALTER TABLE maintenance_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL");
                $conn->query("ALTER TABLE maintenance_logs ADD COLUMN IF NOT EXISTS user_agent TEXT DEFAULT NULL");
                
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                
                $stmtLog = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes, ip_address, user_agent, created_at) VALUES (?, ?, 'Status Update', ?, ?, ?, ?, ?, NOW())");
                if ($stmtLog) {
                    $stmtLog->bind_param("iisssss", $id, $admin_id, $old_status, $status, $notes, $ip_address, $user_agent);
                    $stmtLog->execute();
                    $stmtLog->close();
                }
            }

            // Insert bell notifications for admins if table exists
            if ($checkTable('admin_notifications')) {
                $notification_type = strtolower($status ?: 'available');
                $title = "Equipment " . ($status === '' ? 'Available' : $status);
                $message = "Equipment (ID: {$id}) was marked '" . ($status === '' ? 'Available' : $status) . "' by admin ID {$admin_id}.";
                if (!empty($notes)) { $message .= " Notes: {$notes}"; }
                $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                if ($admins_q) {
                    $stmtAdminNotif = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
                    if ($stmtAdminNotif) {
                        while ($adm = $admins_q->fetch_assoc()) {
                            $aid = intval($adm['id']);
                            $stmtAdminNotif->bind_param("iisss", $id, $aid, $notification_type, $title, $message);
                            $stmtAdminNotif->execute();
                        }
                        $stmtAdminNotif->close();
                    }
                }
            }
        } elseif (isset($_POST['adjust_counters'])) {
            $id = intval($_POST['id'] ?? 0);
            $d = intval($_POST['d_delta'] ?? 0);
            $l = intval($_POST['l_delta'] ?? 0);
            if ($id <= 0) throw new Exception('Invalid id for adjust');

            // Apply deltas safely
            $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
            $conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");

            if ($d !== 0) {
                $stmtD = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count + (?)), updated_at = NOW() WHERE id = ?");
                if($stmtD){ $stmtD->bind_param('ii', $d, $id); $stmtD->execute(); $stmtD->close(); }
            }
            if ($l !== 0) {
                $stmtL = $conn->prepare("UPDATE equipment SET lost_count = GREATEST(0, lost_count + (?)), updated_at = NOW() WHERE id = ?");
                if($stmtL){ $stmtL->bind_param('ii', $l, $id); $stmtL->execute(); $stmtL->close(); }
            }

            $response['success'] = true;
            $response['message'] = 'Counters adjusted';
        } elseif (isset($_POST['ids']) && !empty($_POST['ids'])) {
            $ids = explode(',', $_POST['ids']);
            $status = $_POST['new_status'] ?? '';
            $qty    = max(1, intval($_POST['qty'] ?? 1));
            $notes = $_POST['notes'] ?? '';
            $isReset = isset($_POST['reset_available']) && $_POST['reset_available'] == '1';
            $resetQty = isset($_POST['reset_qty']) ? max(0, intval($_POST['reset_qty'])) : 0;

            $stmt = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt === false) {
                throw new Exception("Prepare failed: " . $conn->error);
            }
            $updatedCount = 0; $touched = 0;
            foreach ($ids as $id) {
                $id = trim($id);
                if (!empty($id)) {
                    // Read old status for logging
                    $old_status = null;
                    if ($stmtSel = $conn->prepare("SELECT status FROM equipment WHERE id = ?")) {
                        $stmtSel->bind_param("i", $id);
                        $stmtSel->execute();
                        $stmtSel->bind_result($old_status);
                        $stmtSel->fetch();
                        $stmtSel->close();
                    }

                    if ($isReset) {
                        // Full reset or partial reset by reset_qty
                        if ($resetQty > 0) {
                            $q = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc FROM equipment WHERE id = ?");
                            if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                            $dc = intval($rowq['dc'] ?? 0);
                            $lc = intval($rowq['lc'] ?? 0);
                            $toRepair = min($resetQty, $dc + $lc);
                            if ($toRepair > 0) {
                                $fromDamaged = min($dc, $toRepair);
                                $fromLost = max(0, $toRepair - $fromDamaged);
                                if ($fromDamaged > 0) {
                                    $stmtRD = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count - ?), updated_at = NOW() WHERE id = ?");
                                    if($stmtRD){ $stmtRD->bind_param('ii', $fromDamaged, $id); $stmtRD->execute(); $stmtRD->close(); }
                                }
                                if ($fromLost > 0) {
                                    $stmtRL = $conn->prepare("UPDATE equipment SET lost_count = GREATEST(0, lost_count - ?), updated_at = NOW() WHERE id = ?");
                                    if($stmtRL){ $stmtRL->bind_param('ii', $fromLost, $id); $stmtRL->execute(); $stmtRL->close(); }
                                }
                                $updatedCount++;
                            }
                        } else {
                            // Full reset to available
                            $stmtR = $conn->prepare("UPDATE equipment SET damaged_count = 0, lost_count = 0, status = '' , updated_at = NOW() WHERE id = ?");
                            if($stmtR){ $stmtR->bind_param('i',$id); $stmtR->execute(); $stmtR->close(); }
                            $updatedCount++;
                        }
                    } else {
                        $stmt->bind_param("si", $status, $id);
                        $stmt->execute();
                        $updatedCount += $stmt->affected_rows;
                    }

                    // Increment damaged/lost counters
                    if (!$isReset && in_array($status, ['Damaged', 'Lost'])) {
                        $col = $status === 'Damaged' ? 'damaged_count' : 'lost_count';
                        // compute remaining for each id
                        $q = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc FROM equipment WHERE id = ?");
                        if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                        $booked = 0;
                        $qb = $conn->prepare("SELECT COALESCE(SUM(quantity),0) FROM equipment_bookings WHERE equipment_id = ? AND status = 'Approved'");
                        if ($qb) { $qb->bind_param("i", $id); $qb->execute(); $qb->bind_result($booked); $qb->fetch(); $qb->close(); }
                        $remaining = max(0, intval($rowq['quantity'] ?? 0) - intval($rowq['dc'] ?? 0) - intval($rowq['lc'] ?? 0) - intval($booked));
                        if ($qty > $remaining) {
                            $conn->rollback();
                            $response['success'] = false;
                            $response['message'] = "Cannot bulk mark {$qty} items as {$status} for ID {$id}. Only {$remaining} available.";
                            echo json_encode($response);
                            exit();
                        }
                        if ($col === 'damaged_count') {
                            $stmtU = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count + ?), updated_at = NOW() WHERE id = ?");
                        } else {
                            $stmtU = $conn->prepare("UPDATE equipment SET lost_count = GREATEST(0, lost_count + ?), updated_at = NOW() WHERE id = ?");
                        }
                        if($stmtU){ $stmtU->bind_param('ii', $qty, $id); $stmtU->execute(); $stmtU->close(); }
                    } elseif (!$isReset && $status === 'Returned') {
                        // Bulk repair: decrement damaged_count
                        $q = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc FROM equipment WHERE id = ?");
                        if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                        $damagedNow = intval($rowq['dc'] ?? 0);
                        if ($damagedNow > 0) {
                            $apply = min($qty, $damagedNow);
                            $stmtU = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count - ?), updated_at = NOW() WHERE id = ?");
                            if($stmtU){ $stmtU->bind_param('ii', $apply, $id); $stmtU->execute(); $stmtU->close(); }
                        }
                    } elseif (!$isReset && $status === '') {
                        // Bulk available: repair counters by qty per id
                        $q = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc FROM equipment WHERE id = ?");
                        if($q){ $q->bind_param('i',$id); $q->execute(); $rowq = $q->get_result()->fetch_assoc(); $q->close(); }
                        $toRepair = max(0, $qty);
                        $dc = intval($rowq['dc'] ?? 0);
                        $lc = intval($rowq['lc'] ?? 0);
                        if ($toRepair > 0 && ($dc > 0 || $lc > 0)) {
                            $fromDamaged = min($dc, $toRepair);
                            $fromLost = max(0, $toRepair - $fromDamaged);
                            if ($fromDamaged > 0) {
                                $stmtRD = $conn->prepare("UPDATE equipment SET damaged_count = GREATEST(0, damaged_count - ?), updated_at = NOW() WHERE id = ?");
                                if($stmtRD){ $stmtRD->bind_param('ii', $fromDamaged, $id); $stmtRD->execute(); $stmtRD->close(); }
                            }
                            if ($fromLost > 0) {
                                $stmtRL = $conn->prepare("UPDATE equipment SET lost_count = GREATEST(0, lost_count - ?), updated_at = NOW() WHERE id = ?");
                                if($stmtRL){ $stmtRL->bind_param('ii', $fromLost, $id); $stmtRL->execute(); $stmtRL->close(); }
                            }
                            $touched++;
                        }
                    }

                    // Re-evaluate overdue status for bulk updates too
                    $hasOverdueBulk = false;
                    $overdueCheckBulk = $conn->prepare("SELECT 
                        (SELECT COUNT(*) FROM equipment_bookings ob 
                         WHERE ob.equipment_id = ? AND ob.status='Approved' AND ob.equipment_status='Borrowed' AND ob.quantity>0 AND (
                             (ob.to_date IS NOT NULL AND ob.to_date <> '0000-00-00' AND ob.to_date < CURDATE())
                             OR ((ob.to_date IS NULL OR ob.to_date='0000-00-00') AND ob.from_date < CURDATE() AND ob.end_time < TIME(NOW()))
                         )) +
                        (SELECT COUNT(*) FROM walkin_bookings ow 
                         WHERE ow.item_id = ? AND ow.booking_type='equipment' 
                         AND (ow.status='Walk-in' OR (ow.status IN ('Borrowed') AND ow.equipment_status='Borrowed'))
                         AND COALESCE(ow.quantity, 1) > 0 AND (
                             (ow.to_date IS NOT NULL AND ow.to_date <> '0000-00-00' AND ow.to_date < CURDATE())
                             OR ((ow.to_date IS NULL OR ow.to_date='0000-00-00') AND ow.from_date < CURDATE() AND ow.end_time < TIME(NOW()))
                         )) AS overdue_count");
                    if($overdueCheckBulk){ 
                        $overdueCheckBulk->bind_param('ii',$id,$id); 
                        $overdueCheckBulk->execute(); 
                        $overdueRowBulk = $overdueCheckBulk->get_result()->fetch_assoc(); 
                        $overdueCheckBulk->close(); 
                        $hasOverdueBulk = intval($overdueRowBulk['overdue_count'] ?? 0) > 0;
                    }
                    
                    // Normalize to Available if no damaged/lost and no borrowed (unless overdue)
                    $chk = $conn->prepare("SELECT COALESCE(damaged_count,0) AS dc, COALESCE(lost_count,0) AS lc, (SELECT COALESCE(SUM(quantity),0) FROM equipment_bookings WHERE equipment_id = ? AND status='Approved' AND equipment_status='Borrowed' AND quantity>0) AS borrowed FROM equipment WHERE id = ?");
                    if($chk){ $chk->bind_param('ii',$id,$id); $chk->execute(); $rowc = $chk->get_result()->fetch_assoc(); $chk->close(); }
                    if ($rowc && intval($rowc['dc']) === 0 && intval($rowc['lc']) === 0 && intval($rowc['borrowed']) === 0) {
                        $finalStatusBulk = $hasOverdueBulk ? 'Overdue' : '';
                        $stmtClr = $conn->prepare("UPDATE equipment SET status = ? , updated_at = NOW() WHERE id = ?");
                        if($stmtClr){ $stmtClr->bind_param('si', $finalStatusBulk, $id); $stmtClr->execute(); $stmtClr->close(); }
                    }

                    // Write maintenance log if table exists
                    if (($isReset || $stmt->affected_rows > 0 || $touched>0) && $checkTable('maintenance_logs') && $admin_id > 0) {
                        // Add missing columns if they don't exist
                        $conn->query("ALTER TABLE maintenance_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL");
                        $conn->query("ALTER TABLE maintenance_logs ADD COLUMN IF NOT EXISTS user_agent TEXT DEFAULT NULL");
                        
                        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
                        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        
                        $stmtLog = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes, ip_address, user_agent, created_at) VALUES (?, ?, 'Bulk Status Update', ?, ?, ?, ?, ?, NOW())");
                        if ($stmtLog) {
                            $new_status = $isReset ? 'Available' : $status;
                            $stmtLog->bind_param("iisssss", $id, $admin_id, $old_status, $new_status, $notes, $ip_address, $user_agent);
                            $stmtLog->execute();
                            $stmtLog->close();
                        }
                    }

                    // Insert bell notifications for admins if table exists
                    if (($isReset || $stmt->affected_rows > 0 || $touched>0) && $checkTable('admin_notifications')) {
                        $notification_type = strtolower($status ?: 'available');
                        $title = "Equipment " . ($isReset ? 'Available' : ($status === '' ? 'Available' : $status));
                        $message = $isReset 
                            ? ( ($resetQty>0)
                                ? "Equipment (ID: {$id}) had {$resetQty} repaired to 'Available' by admin ID {$admin_id}."
                                : "Equipment (ID: {$id}) was reset to 'Available' by admin ID {$admin_id}."
                              )
                            : "Equipment (ID: {$id}) was bulk marked '" . ($status === '' ? 'Available' : $status) . "' by admin ID {$admin_id}.";
                        if (!empty($notes)) { $message .= " Notes: {$notes}"; }
                        $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                        if ($admins_q) {
                            $stmtAdminNotif = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
                            if ($stmtAdminNotif) {
                                while ($adm = $admins_q->fetch_assoc()) {
                                    $aid = intval($adm['id']);
                                    $stmtAdminNotif->bind_param("iisss", $id, $aid, $notification_type, $title, $message);
                                    $stmtAdminNotif->execute();
                                }
                                $stmtAdminNotif->close();
                            }
                        }
                    }
                }
            }
            if ($updatedCount > 0 || $touched > 0) {
                $response['success'] = true;
                $response['message'] = 'Equipment updated successfully';
            } else {
                $response['message'] = 'No rows updated';
            }
        } else {
            $response['message'] = 'No ID or IDs provided';
        }

        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        $response['message'] = 'Error: ' . $e->getMessage();
        error_log("Update error: " . $e->getMessage());
    }
}

echo json_encode($response);
exit; // Ensure no further output

try {
    // Auth
    if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
        $response['steps'][] = "Unauthorized - session not admin";
        echo json_encode($response);
        exit();
    }

    $admin_id = intval($_SESSION['user_id'] ?? 0);
    if ($admin_id <= 0) {
        $response['steps'][] = "Session user_id not set or invalid";
        echo json_encode($response);
        exit();
    }
    $response['steps'][] = "Authenticated as user_id {$admin_id}";

    // Helper to check table existence
    function table_exists($conn, $name) {
        $r = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($name) . "'");
        return ($r && $r->num_rows > 0);
    }

    // Get client info
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    // Start transaction
    $conn->begin_transaction();
    $response['steps'][] = "Transaction started";

    // --- MAINTENANCE LOG ---
    if (isset($_POST['log_maintenance'])) {
        $equipment_id = intval($_POST['equipment_id']);
        $action = $_POST['action'] ?? 'Maintenance';
        $notes = $_POST['notes'] ?? '';
        $reason = $_POST['reason'] ?? '';

        if ($equipment_id <= 0) throw new Exception("Invalid equipment ID");

        $stmt = $conn->prepare("SELECT name FROM equipment WHERE id = ?");
        if (!$stmt) throw new Exception("Prepare failed (select equipment): " . $conn->error);
        $stmt->bind_param("i", $equipment_id);
        $stmt->execute();
        $stmt->bind_result($equip_name);
        if (!$stmt->fetch()) {
            $stmt->close();
            throw new Exception("Equipment not found (id={$equipment_id})");
        }
        $stmt->close();
        $response['steps'][] = "Loaded equipment: id={$equipment_id}, name=" . ($equip_name ?? '(null)');

        if (table_exists($conn, 'maintenance_logs')) {
            $stmt = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, notes, reason, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            if (!$stmt) throw new Exception("Prepare failed (insert maintenance_logs): " . $conn->error);
            $stmt->bind_param("iisssss", $equipment_id, $admin_id, $action, $notes, $reason, $ip_address, $user_agent);
            $stmt->execute();
            $stmt->close();
            $response['steps'][] = "Inserted maintenance_logs for equipment id={$equipment_id}";
        } else {
            $response['steps'][] = "maintenance_logs table not found, skipping";
        }

        $conn->commit();
        $response['success'] = true;
        $response['steps'][] = "Transaction committed for maintenance log";
        echo json_encode($response);
        exit();
    }

if (isset($_POST['equipment_id']) && isset($_POST['status']) && !isset($_POST['new_status'])) {
    $equipment_id = intval($_POST['equipment_id']);
    $new_status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';
    $reason = $_POST['reason'] ?? '';

    if ($equipment_id <= 0) throw new Exception("Invalid equipment ID");

    // Get current equipment info
    $stmt = $conn->prepare("SELECT name, status FROM equipment WHERE id = ?");
    if (!$stmt) throw new Exception("Prepare failed (select equipment): " . $conn->error);
    $stmt->bind_param("i", $equipment_id);
    $stmt->execute();
    $stmt->bind_result($equip_name, $old_status);
    if (!$stmt->fetch()) {
        $stmt->close();
        throw new Exception("Equipment not found (id={$equipment_id})");
    }
    $stmt->close();
    $response['steps'][] = "Found equipment: id={$equipment_id}, name={$equip_name}, current_status={$old_status}";

    // Check for approved bookings if changing to unavailable status
    if (in_array($new_status, ['Damaged', 'Lost', 'Maintenance'])) {
        if (table_exists($conn, 'equipment_bookings')) {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM equipment_bookings WHERE equipment_id = ? AND status = 'Approved'");
            if (!$stmt) throw new Exception("Prepare failed (booking check): " . $conn->error);
            $stmt->bind_param("i", $equipment_id);
            $stmt->execute();
            $stmt->bind_result($booking_count);
            $stmt->fetch();
            $stmt->close();
            
            if ($booking_count > 0) {
                throw new Exception("Cannot update equipment status. This equipment has {$booking_count} approved booking(s). Please cancel them first.");
            }
            $response['steps'][] = "Booking check passed - no approved bookings found";
        }
    }

    // Update equipment status
    $stmt = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
    if (!$stmt) throw new Exception("Prepare failed (update equipment): " . $conn->error);
    $stmt->bind_param("si", $new_status, $equipment_id);
    if (!$stmt->execute()) throw new Exception("Failed to update equipment: " . $conn->error);
    $stmt->close();
    $response['steps'][] = "Updated equipment id={$equipment_id} from {$old_status} to {$new_status}";

    // Log to maintenance_logs
    if (table_exists($conn, 'maintenance_logs')) {
        $stmt = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes, reason, ip_address, user_agent, created_at) VALUES (?, ?, 'Status Update', ?, ?, ?, ?, ?, ?, NOW())");
        if (!$stmt) throw new Exception("Prepare failed (maintenance_logs): " . $conn->error);
        $stmt->bind_param("iissssss", $equipment_id, $admin_id, $old_status, $new_status, $notes, $reason, $ip_address, $user_agent);
        $stmt->execute();
        $stmt->close();
        $response['steps'][] = "Logged to maintenance_logs";
    }

    $conn->commit();
    $response['success'] = true;
    $response['message'] = "Equipment status updated successfully";
    $response['steps'][] = "Individual update completed successfully";
    echo json_encode($response);
    exit();
}


    // --- BULK UPDATE ---
    if (isset($_POST['new_status'])) {
        $new_status = $_POST['new_status'];
        $notes = $_POST['notes'] ?? '';
        $reason = $_POST['reason'] ?? '';

        $response['steps'][] = "Received new_status: {$new_status}, notes: {$notes}, reason: {$reason}";

        // Check for approved bookings or fully booked status
        $equip_with_bookings = [];
        $result = $conn->query("SELECT id, quantity FROM equipment");
        if (!$result) throw new Exception("Query failed to retrieve equipment: " . $conn->error);
        $response['steps'][] = "Retrieved equipment list for booking check";

        if (table_exists($conn, 'equipment_bookings')) {
            $stmtBookingCheck = $conn->prepare("
                SELECT e.id, 
                       COALESCE(SUM(CASE WHEN b.status='Approved' THEN b.quantity ELSE 0 END), 0) as booked_quantity, 
                       e.quantity as total_quantity
                FROM equipment e
                LEFT JOIN equipment_bookings b ON e.id = b.equipment_id
                WHERE e.id = ?
                GROUP BY e.id, e.quantity
            ");
            if (!$stmtBookingCheck) throw new Exception("Prepare failed (bulk booking check): " . $conn->error);
            $response['steps'][] = "Prepared booking check statement";

            while ($row = $result->fetch_assoc()) {
                $eid = $row['id'];
                $total_quantity = $row['quantity']; // Use row's quantity
                $stmtBookingCheck->bind_param("i", $eid);
                if (!$stmtBookingCheck->execute()) throw new Exception("Execute failed for booking check on id={$eid}: " . $conn->error);
                $stmtBookingCheck->bind_result($equip_id, $booked_quantity, $db_total_quantity);
                $stmtBookingCheck->fetch();
                $response['steps'][] = "Checked equipment id={$eid}, booked={$booked_quantity}, total={$db_total_quantity}";
                if ($booked_quantity > 0 || $booked_quantity >= $total_quantity) {
                    $equip_with_bookings[] = $eid;
                }
            }
            $stmtBookingCheck->close();
            $response['steps'][] = "Completed booking check";
        } else {
            $response['steps'][] = "equipment_bookings table not found, skipping booking check";
        }

        if (!empty($equip_with_bookings)) {
            throw new Exception("Cannot perform bulk update. Equipment with IDs " . implode(", ", $equip_with_bookings) . " have approved bookings or are fully booked. Please cancel or adjust them first.");
        }
        $response['steps'][] = "Booking check passed, no conflicts";

        $result = $conn->query("SELECT id, status, name FROM equipment");
        if (!$result) throw new Exception("Query failed to retrieve equipment for update: " . $conn->error);
        $response['steps'][] = "Retrieved equipment for update";

        $stmtUpdate = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
        if (!$stmtUpdate) throw new Exception("Prepare failed (update stmt): " . $conn->error);
        $response['steps'][] = "Prepared update statement";

        $stmtMaintenance = null;
        if (table_exists($conn, 'maintenance_logs')) {
            $stmtMaintenance = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes, reason, ip_address, user_agent, created_at) VALUES (?, ?, 'Bulk Status Update', ?, ?, ?, ?, ?, ?, NOW())");
            if (!$stmtMaintenance) throw new Exception("Prepare failed (maintenance_logs): " . $conn->error);
            $response['steps'][] = "Prepared maintenance log statement";
        }

        $stmtEquipLog = null;
        if (table_exists($conn, 'equipment_logs')) {
            $stmtEquipLog = $conn->prepare("INSERT INTO equipment_logs (equipment_id, user_id, old_status, new_status, notes) VALUES (?, ?, ?, ?, ?)");
            if (!$stmtEquipLog) throw new Exception("Prepare failed (equipment_logs): " . $conn->error);
        }

        $stmtStatusLog = null;
        if (table_exists($conn, 'equipment_status_logs')) {
            $stmtStatusLog = $conn->prepare("INSERT INTO equipment_status_logs (equipment_id, user_id, old_status, new_status, notes) VALUES (?, ?, ?, ?, ?)");
            if (!$stmtStatusLog) throw new Exception("Prepare failed (equipment_status_logs): " . $conn->error);
        }

        $stmtNotif = null;
        if (table_exists($conn, 'notifications')) {
            $stmtNotif = $conn->prepare("INSERT INTO notifications (user_id, equipment_id, type, message, created_at) VALUES (?, ?, ?, ?, NOW())");
            if (!$stmtNotif) throw new Exception("Prepare failed (notifications): " . $conn->error);
        }

        $stmtAdminNotif = null;
        if (table_exists($conn, 'admin_notifications')) {
            $stmtAdminNotif = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
            if (!$stmtAdminNotif) throw new Exception("Prepare failed (admin_notifications): " . $conn->error);
        }

        $rowsProcessed = 0;
        while ($row = $result->fetch_assoc()) {
            $rowsProcessed++;
            $eid = intval($row['id']);
            $old_status = $row['status'];
            $equip_name = $row['name'];

            $stmtUpdate->bind_param("si", $new_status, $eid);
            if (!$stmtUpdate->execute()) throw new Exception("Update failed for equipment id={$eid}: " . $conn->error);
            $response['steps'][] = "Updated equipment id={$eid} to status={$new_status}";

            if ($stmtMaintenance) {
                $stmtMaintenance->bind_param("iissssiss", $eid, $admin_id, $old_status, $new_status, $notes, $reason, $ip_address, $user_agent);
                if (!$stmtMaintenance->execute()) throw new Exception("Maintenance log failed for equipment id={$eid}: " . $conn->error);
                $response['steps'][] = "Logged maintenance for equipment id={$eid}";
            }

            if ($stmtEquipLog) {
                $stmtEquipLog->bind_param("iisss", $eid, $admin_id, $old_status, $new_status, $notes);
                if (!$stmtEquipLog->execute()) throw new Exception("Equipment log failed for equipment id={$eid}: " . $conn->error);
            }

            if ($stmtStatusLog) {
                $stmtStatusLog->bind_param("iisss", $eid, $admin_id, $old_status, $new_status, $notes);
                if (!$stmtStatusLog->execute()) throw new Exception("Status log failed for equipment id={$eid}: " . $conn->error);
            }

            if (in_array($new_status, ['Damaged', 'Lost'])) {
                $message = "Equipment '{$equip_name}' (ID: {$eid}) was bulk marked '{$new_status}' by admin ID {$admin_id}.";
                if (!empty($notes)) $message .= " Notes: {$notes}";
                $notification_type = strtolower($new_status);
                $title = "Equipment {$new_status}";

                if ($stmtNotif) {
                    $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                    $count = 0;
                    while ($adm = $admins_q->fetch_assoc()) {
                        $aid = intval($adm['id']);
                        $stmtNotif->bind_param("iiss", $aid, $eid, $notification_type, $message);
                        if (!$stmtNotif->execute()) throw new Exception("Notification failed for admin id={$aid}: " . $conn->error);
                        $count++;
                    }
                    $response['steps'][] = "Inserted {$count} notifications for equipment id={$eid}";
                }

                if ($stmtAdminNotif) {
                    $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                    $count2 = 0;
                    while ($adm = $admins_q->fetch_assoc()) {
                        $aid = intval($adm['id']);
                        $stmtAdminNotif->bind_param("iisss", $eid, $aid, $notification_type, $title, $message);
                        if (!$stmtAdminNotif->execute()) throw new Exception("Admin notification failed for admin id={$aid}: " . $conn->error);
                        $count2++;
                    }
                    $response['steps'][] = "Inserted {$count2} admin_notifications for equipment id={$eid}";
                }
            }
        }

        $stmtUpdate->close();
        if ($stmtMaintenance) $stmtMaintenance->close();
        if ($stmtEquipLog) $stmtEquipLog->close();
        if ($stmtStatusLog) $stmtStatusLog->close();
        if ($stmtNotif) $stmtNotif->close();
        if ($stmtAdminNotif) $stmtAdminNotif->close();

        $conn->commit();
        $response['success'] = true;
        $response['steps'][] = "Bulk update processed {$rowsProcessed} rows, transaction committed";
        echo json_encode($response);
        exit();
    }

    // Invalid request
    $response['steps'][] = "Invalid request - no log_maintenance or new_status";
    echo json_encode($response);
    exit();

} catch (Exception $ex) {
    if (isset($conn) && $conn->in_transaction) $conn->rollback();
    $response['success'] = false;
    $response['error'] = $ex->getMessage();
    $response['mysql_error'] = isset($conn) ? $conn->error : 'No connection';
    $response['steps'][] = "Exception thrown: " . $ex->getMessage();
    error_log("Exception in update_equipment.php: " . $ex->getMessage() . " - MySQL: " . (isset($conn) ? $conn->error : 'No connection'));
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>