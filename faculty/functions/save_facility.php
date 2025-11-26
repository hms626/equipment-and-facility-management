<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require '../../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Force JSON response
header('Content-Type: application/json');

// Turn off display errors to avoid corrupting JSON output; log to file instead
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Start output buffering so we can control output formatting (ensure valid JSON)
ob_start();

// Log raw request body for debugging
$rawInput = file_get_contents('php://input');
@file_put_contents(__DIR__ . '/debug_save_facility.log', "[".date('Y-m-d H:i:s')."] INPUT: " . $rawInput . PHP_EOL, FILE_APPEND | LOCK_EX);

// Shutdown handler to catch fatal errors and return JSON
register_shutdown_function(function() {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
        // Clear buffer and log
        @file_put_contents(__DIR__ . '/debug_save_facility.log', "[".date('Y-m-d H:i:s')."] FATAL: " . json_encode($err) . PHP_EOL, FILE_APPEND | LOCK_EX);
        @ob_end_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Internal server error (fatal). Check server logs.']);
    }
});

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);

// 🔒 Check for active borrowing restrictions before allowing new booking
$restrictStmt = $conn->prepare("SELECT id, reason FROM user_restrictions WHERE user_id = ? AND active = 1 AND restrict_bookings = 1 LIMIT 1");
if ($restrictStmt) {
    $restrictStmt->bind_param("i", $user_id);
    $restrictStmt->execute();
    $resRestrict = $restrictStmt->get_result();
    if ($resRestrict && $resRestrict->fetch_assoc()) {
        echo json_encode(['success' => false, 'message' => 'You currently have a borrowing restriction. Please coordinate with your department before making new bookings.']);
        exit;
    }
    $restrictStmt->close();
}
$data    = json_decode(file_get_contents("php://input"), true);

// Sanitize inputs
$facility_id = isset($data['facility_id']) ? intval($data['facility_id']) : 0;
$type        = $data['type'] ?? '';
$purpose     = trim($data['purpose'] ?? '');
$status      = "Pending";
// Terms & Conditions – must be accepted before saving
$accepted_terms = !empty($data['accepted_terms']);
if (!$accepted_terms) {
    echo json_encode(['success' => false, 'message' => 'You must accept the borrowing terms and conditions before submitting.']);
    exit;
}
$terms_accepted    = 1;
$terms_version     = 'v1.0';
$terms_accepted_at = date('Y-m-d H:i:s');

// Save terms acceptance to user record (remember for future bookings)
$updateUserTerms = $conn->prepare("UPDATE users SET terms_accepted = 1, terms_version = ?, terms_accepted_at = ? WHERE id = ?");
$updateUserTerms->bind_param("ssi", $terms_version, $terms_accepted_at, $user_id);
$updateUserTerms->execute();
$updateUserTerms->close();

if (!$facility_id || !$type) {
    echo json_encode(['success' => false, 'message' => 'Missing facility ID or booking type']);
    exit;
}

try {
    if ($type === 'single') {
        $from_date  = $data['from_date'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';

        if (!$from_date) throw new Exception('Booking date is required');
        if (!$start_time || !$end_time) throw new Exception('Start and end time are required');
        
        // Advance booking validation for faculty (14 days)
        $maxAdvanceDays = 14;
        $bookingDate = new DateTime($from_date);
        $todayDate = new DateTime('today');
        $maxAdvanceDate = (clone $todayDate)->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
        if ($bookingDate > $maxAdvanceDate) {
            throw new Exception("Faculty can only book up to {$maxAdvanceDays} days in advance.");
        }
        
        // Advance notice: 30 minutes for same-day bookings
        if ($bookingDate->format('Y-m-d') === $todayDate->format('Y-m-d')) {
            $bookingDateTime = new DateTime($from_date . ' ' . $start_time);
            $currentDateTime = new DateTime();
            $currentDateTime->add(new DateInterval('PT30M')); // Add 30 minutes
            if ($bookingDateTime <= $currentDateTime) {
                throw new Exception('For same-day bookings, please book at least 30 minutes in advance.');
            }
        }

        // Duplicate guard: same user/facility/date/start/end within last 120 seconds
        $dup = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
        $s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
        $dup->bind_param('iisss', $user_id, $facility_id, $from_date, $s5, $e5);
        $dup->execute();
        $dupRes = $dup->get_result();
        if ($r = $dupRes->fetch_assoc()) {
            echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
            exit;
        }
        $dup->close();

        // Check overlapping bookings
    $sql = "SELECT start_time, end_time, from_date, to_date
        FROM facility_bookings
        WHERE facility_id = ? AND status='Approved' AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?)";
    $stmtCheck = $conn->prepare($sql);
    $stmtCheck->bind_param("iss", $facility_id, $from_date, $from_date);
            // Use transaction + row locking to avoid race condition between approval and walk-in inserts
            $conn->begin_transaction();
            $alreadyInserted = false;
            try {
                // Lock overlapping approved facility bookings for this date range
                $lockFacSql = "SELECT id, start_time, end_time FROM facility_bookings WHERE facility_id = ? AND status='Approved' AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) FOR UPDATE";
                $stmtCheck = $conn->prepare($lockFacSql);
                $stmtCheck->bind_param("iss", $facility_id, $from_date, $from_date);
                $stmtCheck->execute();
                $res = $stmtCheck->get_result();
                while ($row = $res->fetch_assoc()) {
                    if (!(strtotime($end_time) <= strtotime($row['start_time']) || strtotime($start_time) >= strtotime($row['end_time']))) {
                        throw new Exception("Selected time overlaps with an existing booking ({$row['start_time']} - {$row['end_time']})");
                    }
                }
                $stmtCheck->close();

                // Lock overlapping active walkin_bookings for same item/date range
                $sqlWalk = "SELECT id, start_time, end_time FROM walkin_bookings WHERE LOWER(booking_type) = 'facility' AND item_id = ? AND COALESCE(status,'') IN ('Walk-in','Borrowed') AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) FOR UPDATE";
                $stmtWalk = $conn->prepare($sqlWalk);
                $stmtWalk->bind_param("iss", $facility_id, $from_date, $from_date);
                $stmtWalk->execute();
                $rWalk = $stmtWalk->get_result();
                while ($w = $rWalk->fetch_assoc()) {
                    if (!(strtotime($end_time) <= strtotime($w['start_time']) || strtotime($start_time) >= strtotime($w['end_time']))) {
                        throw new Exception("Selected time overlaps with an existing walk-in booking ({$w['start_time']} - {$w['end_time']})");
                    }
                }
                $stmtWalk->close();

                // Save booking (inside transaction) + T&C
                $stmt = $conn->prepare(
                    "INSERT INTO facility_bookings 
                        (user_id, facility_id, from_date, to_date, start_time, end_time, purpose, terms_accepted, terms_version, terms_accepted_at, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param(
                    "iisssssisss",
                    $user_id,
                    $facility_id,
                    $from_date,
                    $from_date,
                    $start_time,
                    $end_time,
                    $purpose,
                    $terms_accepted,
                    $terms_version,
                    $terms_accepted_at,
                    $status
                );

                if (!$stmt->execute()) {
                    // insertion failed, roll back
                    $conn->rollback();
                    throw new Exception($stmt->error);
                }

                // commit after successful insert
                $conn->commit();
                $stmt->close();
                $alreadyInserted = true;
            } catch (Exception $e) {
                // If we caught an overlap or other error, ensure rollback and rethrow for outer catch
                if ($conn->in_transaction) {
                    $conn->rollback();
                }
                throw $e;
            }

        // Also check overlapping active walk-in bookings (facility walk-ins)
    $sqlWalk = "SELECT start_time, end_time, from_date, to_date FROM walkin_bookings WHERE LOWER(booking_type) = 'facility' AND item_id = ? AND COALESCE(status,'') IN ('Walk-in','Borrowed') AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?)";
        $stmtWalk = $conn->prepare($sqlWalk);
        $stmtWalk->bind_param("iss", $facility_id, $from_date, $from_date);
        if ($stmtWalk) {
            $stmtWalk->execute();
            $rWalk = $stmtWalk->get_result();
            while ($w = $rWalk->fetch_assoc()) {
                // If times overlap, reject
                if (!(strtotime($end_time) <= strtotime($w['start_time']) || strtotime($start_time) >= strtotime($w['end_time']))) {
                    throw new Exception("Selected time overlaps with an existing walk-in booking ({$w['start_time']} - {$w['end_time']})");
                }
            }
            $stmtWalk->close();
        }

    } elseif ($type === 'range') {
        $from = $data['from_date'] ?? '';
        $to   = $data['to'] ?? '';
        // optional times for first/last day
        $start_time = $data['start_time'] ?? '';
        $end_time = $data['end_time'] ?? '';
        if (!$from || !$to) throw new Exception('Both start and end dates are required');

        $start = new DateTime($from);
        $end   = new DateTime($to);
        if ($end < $start) throw new Exception('End date cannot be before start date');
        
        // Advance booking validation for faculty (14 days)
        $maxAdvanceDays = 14;
        $todayDate = new DateTime('today');
        $maxAdvanceDate = (clone $todayDate)->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
        if ($start > $maxAdvanceDate) {
            throw new Exception("Faculty can only book up to {$maxAdvanceDays} days in advance.");
        }
        
        // Advance notice: 30 minutes for same-day bookings
        if ($start->format('Y-m-d') === $todayDate->format('Y-m-d') && $start_time) {
            $bookingDateTime = new DateTime($from . ' ' . $start_time);
            $currentDateTime = new DateTime();
            $currentDateTime->add(new DateInterval('PT30M')); // Add 30 minutes
            if ($bookingDateTime <= $currentDateTime) {
                throw new Exception('For same-day bookings, please book at least 30 minutes in advance.');
            }
        }

        // Duplicate guard: same user/facility/date range/start/end within last 120 seconds
        $dup = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND to_date=? AND TIME_FORMAT(start_time,'%H:%i') = ? AND TIME_FORMAT(end_time,'%H:%i') = ? AND created_at >= (NOW() - INTERVAL 120 SECOND) LIMIT 1");
        $s5 = substr($start_time,0,5); $e5 = substr($end_time,0,5);
        $dup->bind_param('iissss', $user_id, $facility_id, $from, $to, $s5, $e5);
        $dup->execute();
        $dupRes = $dup->get_result();
        if ($r = $dupRes->fetch_assoc()) {
            echo json_encode(['success' => true, 'message' => 'Duplicate detected — existing booking used', 'booking_id' => (int)$r['id']]);
            exit;
        }
        $dup->close();

            $stmt = $conn->prepare("
                INSERT INTO facility_bookings 
                    (user_id, facility_id, from_date, to_date, start_time, end_time, purpose, terms_accepted, terms_version, terms_accepted_at, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iisssssisss",
                $user_id,
                $facility_id,
                $from,
                $to,
                $start_time,
                $end_time,
                $purpose,
                $terms_accepted,
                $terms_version,
                $terms_accepted_at,
                $status
            );

    } else {
        throw new Exception('Invalid booking type');
    }

    if (!isset($alreadyInserted) || !$alreadyInserted) {
        if (!$stmt->execute()) {
            throw new Exception($stmt->error);
        }
        $booking_id = $conn->insert_id;
        
            // Create admin notifications for new booking
            $checkTable = $conn->query("SHOW TABLES LIKE 'admin_notifications'");
            if ($checkTable && $checkTable->num_rows > 0) {
                $adminsQuery = $conn->query("SELECT id FROM users WHERE role = 'admin'");
                if ($adminsQuery) {
                    $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
                    $facilityName = '';
                    $facilityQuery = $conn->prepare("SELECT name FROM facilities WHERE id = ?");
                    $facilityQuery->bind_param("i", $facility_id);
                    $facilityQuery->execute();
                    $facilityResult = $facilityQuery->get_result();
                    if ($facilityRow = $facilityResult->fetch_assoc()) {
                        $facilityName = $facilityRow['name'];
                    }
                    $facilityQuery->close();
                    
                    $title = "New Facility Booking Request";
                    $message = "{$userName} has submitted a new facility booking request for {$facilityName}.";
                    
                    $notifStmt = $conn->prepare("INSERT INTO admin_notifications (equipment_id, user_id, notification_type, title, message, is_read, created_at) VALUES (0, ?, 'booking', ?, ?, 0, NOW())");
                    while ($admin = $adminsQuery->fetch_assoc()) {
                        $notifStmt->bind_param("iss", $admin['id'], $title, $message);
                        $notifStmt->execute();
                    }
                    $notifStmt->close();
                }
            }
            
            // Send email to admins for new booking request
            require_once __DIR__ . '/../../includes/email_functions.php';
            $facilityName = '';
            $facilityQuery = $conn->prepare("SELECT name FROM facilities WHERE id = ?");
            $facilityQuery->bind_param("i", $facility_id);
            $facilityQuery->execute();
            $facilityResult = $facilityQuery->get_result();
            if ($facilityRow = $facilityResult->fetch_assoc()) {
                $facilityName = $facilityRow['name'];
            }
            $facilityQuery->close();
            
            $userName = $_SESSION['fname'] . ' ' . $_SESSION['lname'];
            $toDate = $type === 'range' ? $to : null;
            $adminEmailBody = getNewBookingRequestEmailBody($userName, $facilityName, 'facility', 1, $booking_id, $from, $toDate);
            sendEmailToAdmins($conn, "New Facility Booking Request - #{$booking_id}", $adminEmailBody);
        }

    // Fetch user info for email
    $userQuery = $conn->prepare("SELECT fname, mname, lname, email FROM users WHERE id = ? LIMIT 1");
    $userQuery->bind_param("i", $user_id);
    $userQuery->execute();
    $userData = $userQuery->get_result()->fetch_assoc();
    $userQuery->close();

    $userEmail = $userData['email'];
    $userName  = trim($userData['fname'] . ' ' . (!empty($userData['mname']) ? $userData['mname'] . ' ' : '') . $userData['lname']);

    // Fetch facility name
    $facilityQuery = $conn->prepare("SELECT name FROM facilities WHERE id = ? LIMIT 1");
    $facilityQuery->bind_param("i", $facility_id);
    $facilityQuery->execute();
    $facilityData = $facilityQuery->get_result()->fetch_assoc();
    $facilityQuery->close();
    $facilityName = $facilityData['name'] ?? "Facility";

    // Send immediate JSON response so frontend is not delayed
    echo json_encode([
        'success' => true,
        'message' => 'Booking submitted! Our team will review it within 24 hours.'
    ]);

    // Flush output before sending email
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } else {
        @ob_end_flush();
        flush();
    }

        // --- Send confirmation email ---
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

                <!-- Body -->
                <tr>
                    <td style='padding: 20px; color: #333333; font-size: 16px; line-height: 1.5;'>
                        <p>Hello teacher, <strong>{$userName}</strong>,</p>
                        <p>Your booking request for <strong>{$facilityName}</strong> has been received and is currently pending approval.</p>

                        <table cellpadding='5' cellspacing='0' width='100%' style='margin: 20px 0; border-collapse: collapse;'>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd; width: 150px;'><strong>Date:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$from_date}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Time:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$start_time} - {$end_time}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Purpose:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$purpose}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Status:</strong></td>
                                <td style='border: 1px solid #ddd;'>Pending Approval</td>
                            </tr>
                        </table>

                        <p>Your booking is prioritized and will be approved either today or by the next business day. Thank you for using EFMS!</p>
                    </td>
                </tr>

                <!-- Footer -->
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

    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        try {
            $stmt->close();
        } catch (Throwable $t) {
            // ignore: stmt may have been closed earlier inside transaction
            error_log('Non-fatal: stmt close ignored - ' . $t->getMessage());
        }
    }
    $conn->close();
    exit;

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    $conn->close();
    exit;
}
?>
