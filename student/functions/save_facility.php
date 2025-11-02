<?php
session_start();
// Ensure clean JSON responses even if warnings occur
@ini_set('display_errors', '0');
@ini_set('implicit_flush', '0');
ob_start();

require_once __DIR__ . '/../../includes/db_connect.php';
require '../../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$data    = json_decode(file_get_contents("php://input"), true);

$facility_id = isset($data['facility_id']) ? intval($data['facility_id']) : 0;
$faculty_id  = isset($data['faculty_id']) ? intval($data['faculty_id']) : 0;
$purpose     = trim($data['purpose'] ?? '');
$from_date   = $data['from_date'] ?? '';
$start_time  = $data['start_time'] ?? '';
$end_time    = $data['end_time'] ?? '';

    $status           = "Pending";  // Ensure exact case matching enum
    $faculty_approved = "No";      // Ensure exact case matching enum ('Yes','No','','')

if (!$facility_id || !$from_date || !$start_time || !$end_time) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

if (!$faculty_id) {
    echo json_encode(['success' => false, 'message' => 'Faculty approval is required for facility bookings']);
    exit;
}

try {
    // Validate faculty ID
    $checkFaculty = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'faculty' LIMIT 1");
    $checkFaculty->bind_param("i", $faculty_id);
    $checkFaculty->execute();
    $checkFaculty->store_result();
    if ($checkFaculty->num_rows === 0) {
        throw new Exception("Invalid faculty selected");
    }
    $checkFaculty->close();

    // Disallow past dates
    if (strtotime($from_date) < strtotime(date('Y-m-d'))) throw new Exception('Cannot book past dates');

    $diffHrs = (strtotime($end_time) - strtotime($start_time)) / 3600;
    if ($diffHrs <= 0) throw new Exception("End time must be after start time");
    if ($diffHrs > 4) throw new Exception("You can only book up to 4 hours at a time.");

    // Enforce time window 7:30 AM – 5:30 PM for non-admin users + 30-minute lead time
    $role = $_SESSION['role'] ?? 'student';
    $open  = strtotime('07:30');
    $close = strtotime('17:30');
    if ($role !== 'admin') {
        if (strtotime($start_time) < $open || strtotime($end_time) > $close) {
            throw new Exception('Bookings allowed only from 7:30 AM to 5:30 PM');
        }
        if (strtotime($from_date.' '.$start_time) < time() + 30*60) {
            throw new Exception('Bookings must be made at least 30 minutes before start time');
        }
    }

    // --- 1. Check total booked hours for this date ---
    // Use transaction + FOR UPDATE to lock overlapping rows and avoid races
    $conn->begin_transaction();
    try {
        $sqlDay = "SELECT id, start_time, end_time, from_date, to_date
               FROM facility_bookings
               WHERE facility_id = ? AND status='Approved' AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) FOR UPDATE";
        $stmtDay = $conn->prepare($sqlDay);
        $stmtDay->bind_param("iss", $facility_id, $from_date, $from_date);
        $stmtDay->execute();
        $resDay = $stmtDay->get_result();

        $totalDayHours = $diffHrs;
        while ($row = $resDay->fetch_assoc()) {
            $s = strtotime($row['start_time']);
            $e = strtotime($row['end_time']);
            $totalDayHours += ($e - $s) / 3600;

            if (!(strtotime($end_time) <= $s || strtotime($start_time) >= $e)) {
                throw new Exception("Selected time overlaps with an existing booking ({$row['start_time']} - {$row['end_time']})");
            }
        }
        $stmtDay->close();

        // Also check overlapping active walk-in bookings for facilities
        $sqlWalk = "SELECT id, start_time, end_time, from_date, to_date FROM walkin_bookings WHERE LOWER(booking_type) = 'facility' AND item_id = ? AND COALESCE(status,'') IN ('Walk-in','Borrowed') AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) FOR UPDATE";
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
    } catch (Exception $e) {
        if ($conn->in_transaction) $conn->rollback();
        throw $e;
    }
    if ($totalDayHours > 8) throw new Exception("This day already has bookings totaling 8 hours. No more slots available.");

    // --- 2. Check user's booked hours ---
    $sqlUser = "SELECT start_time, end_time 
                FROM facility_bookings 
                WHERE facility_id = ? AND from_date = ? AND user_id = ? AND status='Approved'";
    $stmtUser = $conn->prepare($sqlUser);
    $stmtUser->bind_param("isi", $facility_id, $from_date, $user_id);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result();

    $userDayHours = $diffHrs;
    while ($row = $resUser->fetch_assoc()) {
        $s = strtotime($row['start_time']);
        $e = strtotime($row['end_time']);
        $userDayHours += ($e - $s) / 3600;
    }
    if ($userDayHours > 4) throw new Exception("You can only book up to 4 hours in a single day.");

    // --- Save booking ---
    $stmt = $conn->prepare("
        INSERT INTO facility_bookings 
            (user_id, facility_id, faculty_id, from_date, to_date, start_time, end_time, purpose, status, faculty_approved) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        "iiiissssss",
        $user_id,
        $facility_id,
        $faculty_id,
        $from_date,
        $from_date,
        $start_time,
        $end_time,
        $purpose,
        $status,
        $faculty_approved
    );

    if (!$stmt->execute()) {
        if ($conn->in_transaction) { $conn->rollback(); }
        while (ob_get_level() > 0) { @ob_end_clean(); }
        error_log("Facility booking INSERT failed: " . $stmt->error);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
        exit;
    }
    
    // Verify insert and resolve new id
    $affected = $stmt->affected_rows;
    $newId = $conn->insert_id;
    if ($affected < 1) {
        if ($conn->in_transaction) { $conn->rollback(); }
        while (ob_get_level() > 0) { @ob_end_clean(); }
        error_log("Facility booking INSERT returned 0 affected rows");
        echo json_encode(['success' => false, 'message' => 'Insert returned 0 affected rows.']);
        exit;
    }

        // Fallback: if insert_id is 0 (non-AI table), try to resolve the new id
        if ((int)$newId === 0) {
            $probe = $conn->prepare("SELECT id FROM facility_bookings WHERE user_id=? AND facility_id=? AND from_date=? AND start_time=? ORDER BY id DESC LIMIT 1");
            $probe->bind_param('iiss', $user_id, $facility_id, $from_date, $start_time);
            $probe->execute();
            $probeRes = $probe->get_result();
            if ($row = $probeRes->fetch_assoc()) { $newId = (int)$row['id']; }
            $probe->close();
        }

        // Fix edge case: some environments store empty dates as '0000-00-00'
        try {
            $fix = $conn->prepare("UPDATE facility_bookings SET from_date = CASE WHEN from_date='0000-00-00' OR from_date IS NULL OR from_date='' THEN to_date ELSE from_date END WHERE id = ?");
            $fix->bind_param('i', $newId);
            $fix->execute();
            $fix->close();
        } catch (Throwable $t) { /* ignore */ }

        // Persist all changes - COMMIT TRANSACTION
        if ($conn->in_transaction) { 
            if (!$conn->commit()) {
                error_log("Transaction commit failed: " . $conn->error);
                $conn->rollback();
                while (ob_get_level() > 0) { @ob_end_clean(); }
                echo json_encode(['success' => false, 'message' => 'Failed to save booking. Please try again.']);
                exit;
            }
        }
        // --- Fetch user info for email ---
        $userQuery = $conn->prepare("SELECT fname, mname, lname, email FROM users WHERE id = ? LIMIT 1");
        $userQuery->bind_param("i", $user_id);
        $userQuery->execute();
        $userData = $userQuery->get_result()->fetch_assoc();
        $userQuery->close();
        $userEmail = $userData['email'];
        $userName  = trim($userData['fname'] . ' ' . (!empty($userData['mname']) ? $userData['mname'].' ' : '').$userData['lname']);

        // --- Fetch facility name ---
        $facQuery = $conn->prepare("SELECT name FROM facilities WHERE id = ? LIMIT 1");
        $facQuery->bind_param("i", $facility_id);
        $facQuery->execute();
        $facData = $facQuery->get_result()->fetch_assoc();
        $facQuery->close();
        $facilityName = $facData['name'] ?? "Facility";

        // Write debug log for visibility
        try {
            $logLine = date('c') . " | facility_booking_inserted | id=" . $newId . " | user=" . $user_id . " | facility=" . $facility_id . " | from=" . $from_date . " " . $start_time . "-" . $end_time . " | status=" . $status . " | faculty_id=" . $faculty_id . "\n";
            @file_put_contents(__DIR__ . '/../../admin/debug_log.txt', $logLine, FILE_APPEND);
            // Snapshot the inserted row for diagnostics
            $snap = $conn->prepare("SELECT id, user_id, facility_id, from_date, to_date, start_time, end_time, status, faculty_id, faculty_approved, created_at, booking_date FROM facility_bookings WHERE id = ? LIMIT 1");
            $snap->bind_param('i', $newId);
            $snap->execute();
            $snapRes = $snap->get_result();
            if ($row = $snapRes->fetch_assoc()) {
                @file_put_contents(__DIR__ . '/../../admin/debug_log.txt', date('c') . ' | facility_booking_snapshot | ' . json_encode($row) . "\n", FILE_APPEND);
            }
            $snap->close();
        } catch (Throwable $t) { /* ignore logging failures */ }

        // --- Send confirmation email (suppress any output) ---
        try {
            $mailBufferLevel = ob_get_level();
            ob_start();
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
                        <p>Hello <strong>{$userName}</strong>,</p>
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

                        <p>We will notify you once the booking is approved. Approval typically takes 1-3 business days. Thank you for using EFMS!</p>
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
            // Discard any accidental output produced while sending email
            if (ob_get_level() > $mailBufferLevel) { @ob_end_clean(); }
        } catch (Exception $e) {
            error_log("Mailer Error: {$mail->ErrorInfo}");
            // Ensure buffer is clean even on error
            while (ob_get_level() > 0) { @ob_end_clean(); }
        }

        // Verify the booking was actually created with correct values
        $verifyStmt = $conn->prepare("SELECT id, status, faculty_id, faculty_approved, from_date, created_at FROM facility_bookings WHERE id = ? LIMIT 1");
        $verifyStmt->bind_param('i', $newId);
        $verifyStmt->execute();
        $verifyResult = $verifyStmt->get_result();
        $verifyRow = $verifyResult->fetch_assoc();
        $verifyStmt->close();
        
        if (!$verifyRow || $verifyRow['id'] != $newId) {
            error_log("Facility booking verification failed for ID: " . $newId);
            while (ob_get_level() > 0) { @ob_end_clean(); }
            echo json_encode(['success' => false, 'message' => 'Booking created but verification failed. Please contact support.']);
            exit;
        }
        
        // Verify status is exactly 'Pending' (check for exact match)
        if (trim($verifyRow['status']) !== 'Pending') {
            error_log("WARNING: Facility booking ID {$newId} has status '{$verifyRow['status']}' instead of 'Pending'");
        }
        
        // Verify faculty_approved is exactly 'No' 
        if (trim($verifyRow['faculty_approved'] ?? '') !== 'No') {
            error_log("WARNING: Facility booking ID {$newId} has faculty_approved '{$verifyRow['faculty_approved']}' instead of 'No'");
        }
        
        // Log successful booking for debugging
        error_log("Facility booking created successfully - ID: {$newId}, Status: '{$verifyRow['status']}', Faculty ID: {$verifyRow['faculty_id']}, Faculty Approved: '{$verifyRow['faculty_approved']}', User ID: {$user_id}, Facility ID: {$facility_id}");
        
        // Write to debug log file for easier inspection
        $debugLog = __DIR__ . '/../../admin/debug_log.txt';
        $debugEntry = date('Y-m-d H:i:s') . " | FACILITY_BOOKING_CREATED | ID={$newId} | USER_ID={$user_id} | FACULTY_ID={$verifyRow['faculty_id']} | STATUS='{$verifyRow['status']}' | FACULTY_APPROVED='{$verifyRow['faculty_approved']}' | FROM_DATE={$from_date}\n";
        @file_put_contents($debugLog, $debugEntry, FILE_APPEND);
        
        // Ensure no stray output precedes JSON
        while (ob_get_level() > 0) { @ob_end_clean(); }
        
        // Send clean JSON response
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'message' => 'Booking submitted! Please wait for approval (1-3 business days).',
            'booking_id' => $newId
        ]);
        exit;

    if (isset($stmt)) $stmt->close();
    if (isset($stmtDay)) $stmtDay->close();
    if (isset($stmtUser)) $stmtUser->close();

} catch (Exception $e) {
    error_log("Save facility error: " . $e->getMessage());
    while (ob_get_level() > 0) { @ob_end_clean(); }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

$conn->close();
// Intentionally omit closing PHP tag to avoid accidental output
