<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Simple response builder
$response = ['success' => false, 'steps' => []];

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
        $r = $conn->query("SHOW TABLES LIKE '".$conn->real_escape_string($name)."'");
        return ($r && $r->num_rows > 0);
    }

    // We'll use a transaction so we can rollback if anything fails.
    $conn->begin_transaction();
    $response['steps'][] = "Transaction started";

    // --- SINGLE UPDATE ---
    if (isset($_POST['id']) || isset($_POST['equipment_id'])) {
        $id = intval($_POST['id'] ?? $_POST['equipment_id']);
        $new_status = $_POST['status'] ?? '';
        $notes = $_POST['notes'] ?? '';
        $reason = $_POST['reason'] ?? ''; // New: Get reason from POST

        if ($id <= 0) throw new Exception("Invalid equipment ID");

        // 1) read old status + name
        $stmt = $conn->prepare("SELECT status, name FROM equipment WHERE id = ?");
        if (!$stmt) throw new Exception("Prepare failed (select equipment): " . $conn->error);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($old_status, $equip_name);
        if (!$stmt->fetch()) {
            $stmt->close();
            throw new Exception("Equipment not found (id={$id})");
        }
        $stmt->close();
        $response['steps'][] = "Loaded equipment: id={$id}, name=" . ($equip_name ?? '(null)') . ", old_status=" . ($old_status ?? '(null)');

        // 2) update equipment (fixed to detect failures)
        $stmt = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
        if (!$stmt) throw new Exception("Prepare failed (update equipment): " . $conn->error);
        $stmt->bind_param("si", $new_status, $id);
        if (!$stmt->execute()) {
            throw new Exception("Execute failed (update equipment): " . $conn->error);
        }
        $affected = $stmt->affected_rows;
        $stmt->close();
        if ($affected == 0) {
            $response['steps'][] = "Warning: No rows affected for equipment id={$id}, new_status={$new_status} (status may already be {$new_status} or id not found)";
        } else {
            $response['steps'][] = "Updated equipment id={$id}, new_status={$new_status}, affected_rows={$affected}";
        }

        // 3) equipment_status_logs
        if (table_exists($conn, 'equipment_status_logs')) {
            $stmt = $conn->prepare("INSERT INTO equipment_status_logs (equipment_id, user_id, old_status, new_status, notes) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) throw new Exception("Prepare failed (insert equipment_status_logs): " . $conn->error);
            $stmt->bind_param("iisss", $id, $admin_id, $old_status, $new_status, $notes);
            $stmt->execute();
            $stmt->close();
            $response['steps'][] = "Inserted equipment_status_logs";
        } else {
            $response['steps'][] = "equipment_status_logs table not found, skipping";
        }

        // 4) maintenance_logs
        if (table_exists($conn, 'maintenance_logs')) {
            $stmt = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes, reason) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) throw new Exception("Prepare failed (insert maintenance_logs): " . $conn->error);
            $action = 'Status Update';
            $stmt->bind_param("iisssss", $id, $admin_id, $action, $old_status, $new_status, $notes, $reason); // Updated to include reason
            $stmt->execute();
            $stmt->close();
            $response['steps'][] = "Inserted maintenance_logs";
        } else {
            $response['steps'][] = "maintenance_logs table not found, skipping";
        }

        // 5) equipment_logs (audit)
        if (table_exists($conn, 'equipment_logs')) {
            $stmt = $conn->prepare("INSERT INTO equipment_logs (equipment_id, user_id, old_status, new_status, notes) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt) throw new Exception("Prepare failed (insert equipment_logs): " . $conn->error);
            $stmt->bind_param("iisss", $id, $admin_id, $old_status, $new_status, $notes);
            $stmt->execute();
            $stmt->close();
            $response['steps'][] = "Inserted equipment_logs";
        } else {
            $response['steps'][] = "equipment_logs table not found, skipping";
        }

        // 6) Notifications -> insert into notifications for ALL admins so bell updates
        if (in_array($new_status, ['Damaged', 'Lost'])) {
            $message = "Equipment '{$equip_name}' (ID: {$id}) was marked '{$new_status}' by admin ID {$admin_id}.";
            if (!empty($notes)) $message .= " Notes: {$notes}";
            $notification_type = strtolower($new_status);

            if (!table_exists($conn, 'notifications')) {
                $response['steps'][] = "notifications table not found - bell will not receive updates";
            } else {
                $stmtNotif = $conn->prepare("INSERT INTO notifications (user_id, equipment_id, type, message, created_at) VALUES (?, ?, ?, ?, NOW())");
                if (!$stmtNotif) throw new Exception("Prepare failed (insert notifications): " . $conn->error);

                $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                if ($admins_q) {
                    $inserted = 0;
                    while ($row = $admins_q->fetch_assoc()) {
                        $aid = intval($row['id']);
                        $stmtNotif->bind_param("iiss", $aid, $id, $notification_type, $message);
                        $stmtNotif->execute();
                        $inserted++;
                    }
                    $stmtNotif->close();
                    $response['steps'][] = "Inserted {$inserted} row(s) into notifications for admins";
                } else {
                    $response['steps'][] = "Query to get admins failed: " . $conn->error;
                }
            }

            // Also insert into admin_notifications if that table exists (optional)
            if (table_exists($conn, 'admin_notifications')) {
                $stmtAdmin = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
                if ($stmtAdmin) {
                    $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                    $countAdmin = 0;
                    while ($row = $admins_q->fetch_assoc()) {
                        $aid = intval($row['id']);
                        $title = "Equipment {$new_status}";
                        $stmtAdmin->bind_param("iisss", $id, $aid, $notification_type, $title, $message);
                        $stmtAdmin->execute();
                        $countAdmin++;
                    }
                    $stmtAdmin->close();
                    $response['steps'][] = "Inserted {$countAdmin} row(s) into admin_notifications";
                } else {
                    $response['steps'][] = "Prepare failed admin_notifications: " . $conn->error;
                }
            } else {
                $response['steps'][] = "admin_notifications table not found, skipping admin_notifications insert";
            }
        } else {
            $response['steps'][] = "Status '{$new_status}' not in Damaged/Lost → no notifications created";
        }

        $conn->commit();
        $response['success'] = true;
        $response['steps'][] = "Transaction committed for single update";
        echo json_encode($response);
        exit();
    }

    // --- BULK UPDATE ---
    if (isset($_POST['new_status'])) {
        $new_status = $_POST['new_status'];
        $notes = $_POST['notes'] ?? '';
        $reason = $_POST['reason'] ?? ''; // New: Get reason from POST

        $result = $conn->query("SELECT id, status, name FROM equipment");
        if (!$result) throw new Exception("Query failed to retrieve equipment: " . $conn->error);

        // prepare statements used in loop
        $stmtUpdate = $conn->prepare("UPDATE equipment SET status = ?, updated_at = NOW() WHERE id = ?");
        if (!$stmtUpdate) throw new Exception("Prepare failed (update stmt): " . $conn->error);

        $stmtMaintenance = null;
        if (table_exists($conn, 'maintenance_logs')) {
            $stmtMaintenance = $conn->prepare("INSERT INTO maintenance_logs (equipment_id, admin_id, action, old_status, new_status, notes, reason) VALUES (?, ?, 'Bulk Status Update', ?, ?, ?, ?)");
            if (!$stmtMaintenance) throw new Exception("Prepare failed (maintenance_logs): " . $conn->error);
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

            // update
            $stmtUpdate->bind_param("si", $new_status, $eid);
            $stmtUpdate->execute();

            // equipment_status_logs
            if ($stmtStatusLog) {
                $stmtStatusLog->bind_param("iisss", $eid, $admin_id, $old_status, $new_status, $notes);
                $stmtStatusLog->execute();
            }

            // maintenance_logs
            if ($stmtMaintenance) {
                $stmtMaintenance->bind_param("iissss", $eid, $admin_id, $old_status, $new_status, $notes, $reason); // Updated to include reason
                $stmtMaintenance->execute();
            }

            // equipment_logs
            if ($stmtEquipLog) {
                $stmtEquipLog->bind_param("iisss", $eid, $admin_id, $old_status, $new_status, $notes);
                $stmtEquipLog->execute();
            }

            // notifications for Damaged/Lost
            if (in_array($new_status, ['Damaged', 'Lost'])) {
                $message = "Equipment '{$equip_name}' (ID: {$eid}) was bulk marked '{$new_status}' by admin ID {$admin_id}.";
                if (!empty($notes)) $message .= " Notes: {$notes}";
                $notification_type = strtolower($new_status);
                $title = "Equipment {$new_status}";

                // insert into notifications (all admins)
                if ($stmtNotif) {
                    $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                    $count = 0;
                    while ($adm = $admins_q->fetch_assoc()) {
                        $aid = intval($adm['id']);
                        $stmtNotif->bind_param("iiss", $aid, $eid, $notification_type, $message);
                        $stmtNotif->execute();
                        $count++;
                    }
                    $response['steps'][] = "Inserted {$count} notifications for equipment id {$eid}";
                }

                // admin_notifications
                if ($stmtAdminNotif) {
                    $admins_q = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                    $count2 = 0;
                    while ($adm = $admins_q->fetch_assoc()) {
                        $aid = intval($adm['id']);
                        $stmtAdminNotif->bind_param("iisss", $eid, $aid, $notification_type, $title, $message);
                        $stmtAdminNotif->execute();
                        $count2++;
                    }
                    $response['steps'][] = "Inserted {$count2} admin_notifications for equipment id {$eid}";
                }
            }
        } // end loop

        // close prepared stmts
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

    // invalid request
    $response['steps'][] = "Invalid request - no id or new_status";
    echo json_encode($response);
    exit();

} catch (Exception $ex) {
    // rollback and return error info
    if ($conn->in_transaction) $conn->rollback();
    $response['success'] = false;
    $response['error'] = $ex->getMessage();
    $response['mysql_error'] = $conn->error;
    $response['steps'][] = "Exception thrown: " . $ex->getMessage();
    echo json_encode($response);
    exit();
}