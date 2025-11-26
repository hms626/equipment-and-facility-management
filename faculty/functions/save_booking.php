<?php
// ✅ Force JSON response & silence warnings
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ERROR | E_PARSE);
ini_set("log_errors", 1);
ini_set("error_log", __DIR__ . "/php-error.log"); // errors go to file

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require '../../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$response = ['success' => false, 'message' => 'Unknown error']; // default

try {
    // ✅ Check login (allow resolving user_id from username if present)
    if (!isset($_SESSION['user_id'])) {
        if (isset($_SESSION['username'])) {
            $tmpUsername = $_SESSION['username'];
            $stmtUser = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            if ($stmtUser) {
                $stmtUser->bind_param("s", $tmpUsername);
                $stmtUser->execute();
                $stmtUser->bind_result($resolvedId);
                if ($stmtUser->fetch()) {
                    $_SESSION['user_id'] = intval($resolvedId);
                }
                $stmtUser->close();
            }
        }
    }

    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Not logged in");
    }

    $user_id = intval($_SESSION['user_id']);

    // 🔒 Check for active borrowing restrictions before allowing new booking
    $restrictStmt = $conn->prepare("SELECT id, reason FROM user_restrictions WHERE user_id = ? AND active = 1 AND restrict_bookings = 1 LIMIT 1");
    if ($restrictStmt) {
        $restrictStmt->bind_param("i", $user_id);
        $restrictStmt->execute();
        $resRestrict = $restrictStmt->get_result();
        if ($resRestrict && $resRestrict->fetch_assoc()) {
            throw new Exception("You currently have a borrowing restriction. Please coordinate with your department before making new bookings.");
        }
        $restrictStmt->close();
    }
    // Capture raw input for debugging (temporary)
    $rawInput = file_get_contents("php://input");
    @file_put_contents(__DIR__ . '/debug_save_booking_faculty.log', "[".date('c')."] INPUT: " . $rawInput . PHP_EOL, FILE_APPEND | LOCK_EX);
    $data    = json_decode($rawInput, true);

    if (!$data) {
        throw new Exception("Invalid request data");
    }

    // ✅ Validate equipment
    $equipment_id = isset($data['equipment_id']) ? intval($data['equipment_id']) : 0;
    if ($equipment_id <= 0) {
        throw new Exception("Invalid equipment ID");
    }

    $type     = $data['type'] ?? '';
    $quantity = isset($data['quantity']) ? intval($data['quantity']) : 1;
    $purpose  = trim($data['purpose'] ?? '');
    $status   = "Pending";
    // Terms & Conditions – must be accepted before saving
    $accepted_terms = !empty($data['accepted_terms']);
    if (!$accepted_terms) {
        throw new Exception("You must accept the borrowing terms and conditions before submitting.");
    }
    $terms_accepted     = 1;
    $terms_version      = 'v1.0';
    $terms_accepted_at  = date('Y-m-d H:i:s');
    
    // Save terms acceptance to user record (remember for future bookings)
    $updateUserTerms = $conn->prepare("UPDATE users SET terms_accepted = 1, terms_version = ?, terms_accepted_at = ? WHERE id = ?");
    $updateUserTerms->bind_param("ssi", $terms_version, $terms_accepted_at, $user_id);
    $updateUserTerms->execute();
    $updateUserTerms->close();
    
    // Use logged-in user as the faculty_id (remove prompts for selecting other users)
    $faculty_user_id   = $user_id;
    // Faculty users don't need separate faculty approval — mark as approved for faculty role
    $faculty_approved  = (isset($_SESSION['role']) && $_SESSION['role'] === 'faculty') ? "Yes" : "No";

    if ($quantity < 1) throw new Exception("Quantity must be at least 1");
    if (empty($purpose)) throw new Exception("Purpose is required");

    // ✅ Fetch equipment name and type
    $equipQuery = $conn->prepare("SELECT name, equipment_type FROM equipment WHERE id = ? LIMIT 1");
    $equipQuery->bind_param("i", $equipment_id);
    $equipQuery->execute();
    $equipData  = $equipQuery->get_result()->fetch_assoc();
    $equipQuery->close();

    $equipName  = $equipData['name'] ?? "Equipment";
    $equipType  = $equipData['equipment_type'] ?? "";

    // ✅ Time rules: 7:30–17:30 and 30-minute lead time for faculty
    $role = $_SESSION['role'] ?? 'faculty';
    $openMinutes  = 7*60 + 30;   // 07:30
    $closeMinutes = 17*60 + 30;  // 17:30
    $leadMinutes  = 30;  // 30 minutes advance notice for faculty
    $toMinutes = function($t){
        $parts = explode(':', $t);
        if (count($parts) < 2) return null;
        return intval($parts[0]) * 60 + intval($parts[1]);
    };

    // Enforce faculty advance booking limit (7 days ahead)
    $maxAdvanceDays = 7;

    // ✅ Insert booking
    if ($type === 'single') {
        $from_date_raw  = $data['from'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';
        if (!$from_date_raw || !$start_time || !$end_time) throw new Exception("Please provide date, start and end time");

        // normalize single-day date
        try {
            $from_dt = new DateTime($from_date_raw);
        } catch (Exception $e) {
            throw new Exception('Invalid booking date');
        }
        $from_date = $from_dt->format('Y-m-d');

        // Disallow past dates (server-side)
        if (strtotime($from_date) < strtotime(date('Y-m-d'))) {
            throw new Exception('Cannot book past dates');
        }

        // Enforce faculty advance window
        $bookingDate = new DateTime($from_date);
        $nowDate = new DateTime('today');
        $maxAdvance = (new DateTime('today'))->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
        if ($bookingDate > $maxAdvance) {
            throw new Exception('Faculty can only book up to ' . $maxAdvanceDays . ' days in advance.');
        }

        $s = $toMinutes($start_time);
        $e = $toMinutes($end_time);
        if ($e === null || $s === null || $e <= $s) throw new Exception("Return time must be after start time");

        // Time window + lead time for non-admin
        if ($role !== 'admin') {
            if ($s < $openMinutes || $e > $closeMinutes) throw new Exception('Bookings allowed only from 7:30 AM to 5:30 PM');
            $startDT = strtotime($from_date . ' ' . $start_time);
            if ($startDT < (time() + $leadMinutes*60)) throw new Exception('For same-day bookings, please book at least 30 minutes in advance.');
        }

    $to_date = $from_date; // ensure to_date is populated for single-day bookings

        // Duplicate guard: same user/equipment/date/start/end/quantity within last 120 seconds
        $dup = $conn->prepare("SELECT id FROM equipment_bookings WHERE user_id=? AND equipment_id=? AND from_date=? AND to_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND quantity=? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
        $s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
        $dup->bind_param('iissssi', $user_id, $equipment_id, $from_date, $to_date, $s5, $e5, $quantity);
        $dup->execute();
        $dupRes = $dup->get_result();
        if ($r = $dupRes->fetch_assoc()) {
            echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
            exit;
        }
        $dup->close();

        // Quantity-based availability (single day) — perform checks and insert inside a transaction with row-locking
        $date_from = $from_date; $date_to = $from_date; $time_start = $start_time; $time_end = $end_time;

        // Start transaction and acquire locks to prevent races
        $conn->begin_transaction();
        try {
                // Lock equipment row to serialize stock changes
                $lockEq = $conn->prepare("SELECT id, quantity, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment WHERE id=? FOR UPDATE");
                $lockEq->bind_param('i', $equipment_id);
                $lockEq->execute();
                $resLock = $lockEq->get_result();
                if ($resLock && ($r = $resLock->fetch_assoc())) {
                        $stock = (int)$r['quantity'];
                        $damaged_count = (int)$r['damaged_count'];
                        $lost_count = (int)$r['lost_count'];
                } else {
                        throw new Exception('No stock configured for this equipment');
                }
                $lockEq->close();

                if ((int)$stock <= 0) throw new Exception('No stock configured for this equipment');

                // Lock overlapping equipment bookings (Approved/Pending) for the same time window
                // treat existing bookings as datetime ranges for accurate overlap across multiple days
                $slot_start = $date_from . ' ' . $time_start;
                $slot_end   = $date_to   . ' ' . $time_end;
                // Lock only 'Approved' bookings (Pending bookings don't reduce availability yet)
                // Also exclude event-related bookings
                $lockBk = $conn->prepare("SELECT id FROM equipment_bookings 
                    WHERE equipment_id=? 
                    AND status = 'Approved' 
                    AND (purpose IS NULL OR purpose NOT LIKE 'Event:%')
                    AND NOT (TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?) FOR UPDATE");
                $lockBk->bind_param('iss', $equipment_id, $slot_start, $slot_end);
                $lockBk->execute();
                $lockBk->store_result();
                $lockBk->close();

                // Lock overlapping active walkin_bookings for equipment
                $lockWi = $conn->prepare("SELECT id FROM walkin_bookings WHERE LOWER(booking_type) = 'equipment' AND item_id = ? AND COALESCE(status,'') IN ('Walk-in','Borrowed') AND NOT (TIMESTAMP(COALESCE(NULLIF(to_date,'0000-00-00'), from_date), COALESCE(end_time,'23:59:59')) <= ? OR TIMESTAMP(from_date, COALESCE(start_time,'00:00:00')) >= ?) FOR UPDATE");
                $lockWi->bind_param('iss', $equipment_id, $slot_start, $slot_end);
                $lockWi->execute();
                $lockWi->store_result();
                $lockWi->close();

                // Compute event allocations overlapping
                $eventSum = 0;
                                $sqlEvents = "
                                                SELECT COALESCE(SUM(ee.quantity),0) AS total
                                                FROM event_equipment ee
                                                JOIN event ev ON ev.id = ee.event_id
                                                WHERE ee.equipment_id = ?
                                                    AND NOT (
                                                        TIMESTAMP(COALESCE(NULLIF(ev.date_to,'0000-00-00'), ev.date_from), COALESCE(ev.end_time,'23:59:59')) <= ?
                                                        OR TIMESTAMP(ev.date_from, COALESCE(ev.start_time,'00:00:00')) >= ?
                                                    )
                                ";
                // compute overlap against events using datetimes
                $stEv = $conn->prepare($sqlEvents);
                $stEv->bind_param('iss', $equipment_id, $slot_start, $slot_end);
                $stEv->execute();
                $resEv = $stEv->get_result();
                if ($resEv && ($row = $resEv->fetch_assoc())) { $eventSum = (int)$row['total']; }
                $stEv->close();

                // Sum existing bookings
                $bookSum = 0;
                                $sqlBk = "
                                                SELECT COALESCE(SUM(b.quantity),0) AS total
                                                FROM equipment_bookings b
                                                WHERE b.equipment_id=?
                                                    AND b.status = 'Approved'
                                                    AND (b.purpose IS NULL OR b.purpose NOT LIKE 'Event:%')
                                                    AND NOT (
                                                        TIMESTAMP(COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date), COALESCE(b.end_time,'23:59:59')) <= ?
                                                        OR TIMESTAMP(b.from_date, COALESCE(b.start_time,'00:00:00')) >= ?
                                                    )
                                ";
                $stBk = $conn->prepare($sqlBk);
                $stBk->bind_param('iss', $equipment_id, $slot_start, $slot_end);
                $stBk->execute();
                $resBk = $stBk->get_result();
                if ($resBk && ($row2 = $resBk->fetch_assoc())) { $bookSum = (int)$row2['total']; }
                $stBk->close();

                // Sum walk-ins
                $walkinSum = 0;
                                $sqlWiSum = "
                                                SELECT COALESCE(SUM(COALESCE(w.quantity,1)),0) AS total
                                                FROM walkin_bookings w
                                                WHERE LOWER(w.booking_type)='equipment' AND w.item_id=?
                                                    AND COALESCE(w.status,'') IN ('Walk-in','Borrowed')
                                                    AND NOT (
                                                        TIMESTAMP(COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date), COALESCE(w.end_time,'23:59:59')) <= ?
                                                        OR TIMESTAMP(w.from_date, COALESCE(w.start_time,'00:00:00')) >= ?
                                                    )
                                ";
                $stWi = $conn->prepare($sqlWiSum);
                $stWi->bind_param('iss', $equipment_id, $slot_start, $slot_end);
                $stWi->execute();
                $resWi = $stWi->get_result();
                if ($resWi && ($row3 = $resWi->fetch_assoc())) { $walkinSum = (int)$row3['total']; }
                $stWi->close();

                $alreadyBooked = $eventSum + $bookSum + $walkinSum;
                $available = max(0, (int)$stock - ($damaged_count + $lost_count) - $alreadyBooked);
                if ($quantity > $available) {
                        throw new Exception('Not enough stock available for the selected time. Available: ' . $available);
                }

                // Prepare insert (still inside transaction)
        $stmt = $conn->prepare(" 
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, to_date, start_time, end_time, quantity, purpose, terms_accepted, terms_version, terms_accepted_at, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "iissssisssssis",
            $equipment_id,
            $user_id,
            $from_date,
            $to_date,
            $start_time,
            $end_time,
            $quantity,
            $purpose,
            $terms_accepted,
            $terms_version,
            $terms_accepted_at,
            $status,
            $faculty_user_id,
            $faculty_approved
        );

                if (!$stmt->execute()) {
                        $conn->rollback();
                        throw new Exception("Database insert failed: " . $stmt->error);
                }
                $stmt->close();

            // commit transaction after successful insert
                $conn->commit();
                $insertedInTransaction = true;
        } catch (Exception $e) {
                if ($conn->in_transaction) $conn->rollback();
                throw $e;
        }

    } elseif ($type === 'range') {
        $from_date_raw  = $data['from'] ?? '';
        $to_date_raw    = $data['to'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';
        if (!$from_date_raw || !$to_date_raw) throw new Exception("Please select both start and end dates");
        if (!$start_time || !$end_time) throw new Exception('Please provide start time and end time');

        // Normalize incoming dates to YYYY-MM-DD and validate
        try {
            $from_dt = new DateTime($from_date_raw);
            $to_dt = new DateTime($to_date_raw);
        } catch (Exception $e) {
            throw new Exception('Invalid booking dates');
        }
        $from_date = $from_dt->format('Y-m-d');
        $to_date = $to_dt->format('Y-m-d');

        if ($to_date < $from_date) throw new Exception("End date cannot be earlier than start date");

        if (strtotime($from_date) < strtotime(date('Y-m-d'))) {
            throw new Exception('Cannot book past dates');
        }

        // Enforce faculty advance window for range bookings too
        $bookingDate = new DateTime($from_date);
        $maxAdvance = (new DateTime('today'))->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
        if ($bookingDate > $maxAdvance) {
            throw new Exception('Faculty can only book up to ' . $maxAdvanceDays . ' days in advance.');
        }

        if ($role !== 'admin') {
            $sMin = $toMinutes($start_time); $eMin = $toMinutes($end_time);
            if ($sMin < $openMinutes || $eMin > $closeMinutes) throw new Exception('Bookings allowed only from 7:30 AM to 5:30 PM');
            $startDT = strtotime($from_date . ' ' . $start_time);
            if ($startDT < (time() + $leadMinutes*60)) throw new Exception('For same-day bookings, please book at least 30 minutes in advance.');
        }

        // Duplicate guard: same user/equipment/date range/start/end/quantity within last 120 seconds
        $dup = $conn->prepare("SELECT id FROM equipment_bookings WHERE user_id=? AND equipment_id=? AND from_date=? AND to_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND quantity=? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
        $s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
        $dup->bind_param('iissssi', $user_id, $equipment_id, $from_date, $to_date, $s5, $e5, $quantity);
        $dup->execute();
        $dupRes = $dup->get_result();
        if ($r = $dupRes->fetch_assoc()) {
            echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
            exit;
        }
        $dup->close();

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, to_date, start_time, end_time, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissssissis", $equipment_id, $user_id, $from_date, $to_date, $start_time, $end_time, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

    } else {
        throw new Exception("Invalid booking type");
    }

    // If the insert was already executed inside a transaction (single-day flow), skip re-executing
    if (empty($insertedInTransaction)) {
        if (!$stmt->execute()) {
            throw new Exception("Database insert failed: " . $stmt->error);
        }
        $booking_id = $conn->insert_id;
        $stmt->close();
        
        // Create admin notifications for new booking
        $checkTable = $conn->query("SHOW TABLES LIKE 'admin_notifications'");
        if ($checkTable && $checkTable->num_rows > 0) {
            $adminsQuery = $conn->query("SELECT id FROM users WHERE role = 'admin'");
            if ($adminsQuery) {
                $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
                $equipmentName = '';
                $equipmentQuery = $conn->prepare("SELECT name FROM equipment WHERE id = ?");
                $equipmentQuery->bind_param("i", $equipment_id);
                $equipmentQuery->execute();
                $equipmentResult = $equipmentQuery->get_result();
                if ($equipmentRow = $equipmentResult->fetch_assoc()) {
                    $equipmentName = $equipmentRow['name'];
                }
                $equipmentQuery->close();
                
                $title = "New Booking Request";
                $message = "{$userName} has submitted a new booking request for {$equipmentName} (Quantity: {$quantity}).";
                
                $notifStmt = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (?, ?, 'booking', ?, ?, 0, NOW())");
                while ($admin = $adminsQuery->fetch_assoc()) {
                    $notifStmt->bind_param("iiss", $equipment_id, $admin['id'], $title, $message);
                    $notifStmt->execute();
                }
                $notifStmt->close();
            }
        }
        
        // Send email to admins for new booking request
        require_once __DIR__ . '/../../includes/email_functions.php';
        $equipmentName = '';
        $equipmentQuery = $conn->prepare("SELECT name FROM equipment WHERE id = ?");
        $equipmentQuery->bind_param("i", $equipment_id);
        $equipmentQuery->execute();
        $equipmentResult = $equipmentQuery->get_result();
        if ($equipmentRow = $equipmentResult->fetch_assoc()) {
            $equipmentName = $equipmentRow['name'];
        }
        $equipmentQuery->close();
        
        $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
        $toDate = $type === 'range' ? $to_date : null;
        $adminEmailBody = getNewBookingRequestEmailBody($userName, $equipmentName, 'equipment', $quantity, $booking_id, $from_date, $toDate);
        sendEmailToAdmins($conn, "New Equipment Booking Request - #{$booking_id}", $adminEmailBody);
    }

    // ✅ Fetch user info
    $userQuery = $conn->prepare("SELECT fname, mname, lname, email FROM users WHERE id = ? LIMIT 1");
    $userQuery->bind_param("i", $user_id);
    $userQuery->execute();
    $userData = $userQuery->get_result()->fetch_assoc();
    $userQuery->close();

    $userEmail = $userData['email'];
    $userName  = trim($userData['fname'] . ' ' . (!empty($userData['mname']) ? $userData['mname'] . ' ' : '') . $userData['lname']);

    // ✅ Send immediate response so SweetAlert shows instantly
    $response = ['success' => true, 'message' => 'Booking saved! Confirmation email will follow. Wait for approval.'];
    echo json_encode($response);

    // ✅ Flush output before sending email (so frontend gets JSON immediately)
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        @ob_end_flush();
        flush();
    }

    // ✅ Continue sending email in background
    try {
   $mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host       = 'smtp.gmail.com';
$mail->SMTPAuth   = true;
$mail->Username   = 'feuroosevelt.efms@gmail.com';
$mail->Password   = 'hmma evqz itgx ofur';
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port       = 587;

$mail->setFrom('feuroosevelt.efms@gmail.com', 'EFMS System');
$mail->addAddress($userEmail, $userName);

$mail->isHTML(true);
$mail->Subject = "Booking Confirmation - EFMS";

// Attach logo and give it an ID
$mail->addEmbeddedImage(__DIR__ . '/logo.png', 'efms_logo');

// Now reference it in the email body using the CID
$mail->Body = "
<table width='100%' cellpadding='0' cellspacing='0' style='font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;'>
    <tr>
        <td align='center'>
            <table width='600' cellpadding='0' cellspacing='0' style='background-color: #ffffff; border-radius: 8px; overflow: hidden;'>
                <tr>
                    <td style='background-color: #16a34a; padding: 20px; text-align: center;'>
                        <img src='cid:efms_logo' alt='EFMS Logo' width='120' style='display: block; margin: 0 auto;'>
                        <h1 style='color: #ffffff; font-size: 24px; margin: 10px 0 0 0;'>Booking Confirmation</h1>
                    </td>
                </tr>
                <tr>
                    <td style='padding: 20px; color: #333333; font-size: 16px; line-height: 1.5;'>
                        <p>Hello teacher, <strong>{$userName}</strong>,</p>
                        <p>Your booking request for <strong>{$equipName}</strong> has been received and is currently pending approval.</p>

                        <table cellpadding='5' cellspacing='0' width='100%' style='margin: 20px 0; border-collapse: collapse;'>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd; width: 150px;'><strong>Purpose:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$purpose}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Quantity:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$quantity}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Status:</strong></td>
                                <td style='border: 1px solid #ddd;'>Pending Approval</td>
                            </tr>
                        </table>

                        <p>Your booking is prioritized and will be approved either today or by the next business day. Thank you for using EFMS!</p>

                    </td>
                </tr>
                <tr>
                    <td style='background-color: #f4f4f4; padding: 15px; text-align: center; font-size: 12px; color: #777777;'>
                        &copy; " . date('Y') . " EFMS System. All rights reserved.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
";

        $mail->send();
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
    }

    $conn->close();
    exit; // make sure script stops

} catch (Exception $e) {
    $response = ['success' => false, 'message' => $e->getMessage()];
    echo json_encode($response);
    $conn->close();
    exit;
}
