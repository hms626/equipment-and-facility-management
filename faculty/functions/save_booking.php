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
    // ✅ Check login
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Not logged in");
    }

    $user_id = intval($_SESSION['user_id']);
    $data    = json_decode(file_get_contents("php://input"), true);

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
    $faculty_user_id   = isset($data['faculty_id']) && $data['faculty_id'] !== '' ? intval($data['faculty_id']) : null;
    $faculty_approved  = "No";

    if ($quantity < 1) throw new Exception("Quantity must be at least 1");
    if (empty($purpose)) throw new Exception("Purpose is required");

    // ✅ Validate faculty ID if given
    if (!is_null($faculty_user_id)) {
        $checkFaculty = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'faculty' LIMIT 1");
        $checkFaculty->bind_param("i", $faculty_user_id);
        $checkFaculty->execute();
        $checkFaculty->store_result();
        if ($checkFaculty->num_rows === 0) {
            throw new Exception("Invalid faculty selected");
        }
        $checkFaculty->close();
    }

    // ✅ Fetch equipment name and type
    $equipQuery = $conn->prepare("SELECT name, equipment_type FROM equipment WHERE id = ? LIMIT 1");
    $equipQuery->bind_param("i", $equipment_id);
    $equipQuery->execute();
    $equipData  = $equipQuery->get_result()->fetch_assoc();
    $equipQuery->close();

    $equipName  = $equipData['name'] ?? "Equipment";
    $equipType  = $equipData['equipment_type'] ?? "";

    // ✅ If equipment type is Basic, auto-approve faculty
    if (strtolower($equipType) === "basic") {
        $faculty_approved = "Yes";
    }

    // ✅ Unified time rules: 7:30–17:30 and 1-hour lead time for faculty (match Walk-in rules)
    $role = $_SESSION['role'] ?? 'faculty';
    $openMinutes  = 7*60 + 30;   // 07:30
    $closeMinutes = 17*60 + 30;  // 17:30
    $leadMinutes  = 60;
    $toMinutes = function($t){
        $parts = explode(':', $t);
        if (count($parts) < 2) return null;
        return intval($parts[0]) * 60 + intval($parts[1]);
    };

    // Enforce faculty advance booking limit (7 days ahead)
    $maxAdvanceDays = 7;

    // ✅ Insert booking
    if ($type === 'single') {
        $from_date  = $data['from'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';
        if (!$from_date || !$start_time || !$end_time) throw new Exception("Please provide date, start and end time");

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
            if ($startDT < (time() + $leadMinutes*60)) throw new Exception('For same-day bookings, please book at least 1 hour in advance.');
        }

        $to_date = $from_date; // ensure to_date is populated for single-day bookings

    // Quantity-based availability (single day)
    $stock = 0; $damaged_count = 0; $lost_count = 0;
    $qStock = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment WHERE id=? LIMIT 1");
    $qStock->bind_param("i", $equipment_id);
    $qStock->execute();
    $resStock = $qStock->get_result(); if ($resStock && ($rs = $resStock->fetch_assoc())) { $stock = (int)$rs['quantity']; $damaged_count = (int)$rs['damaged_count']; $lost_count = (int)$rs['lost_count']; }
    $qStock->close();
    if ((int)$stock <= 0) throw new Exception('No stock configured for this equipment');

        $date_from = $from_date; $date_to = $from_date; $time_start = $start_time; $time_end = $end_time;

        // events
        $eventSum = 0;
        $sqlEvents = "
            SELECT COALESCE(SUM(ee.quantity),0) AS total
            FROM event_equipment ee
            JOIN event ev ON ev.id = ee.event_id
            WHERE ee.equipment_id = ?
              AND NOT (
                COALESCE(NULLIF(ev.date_to,'0000-00-00'), ev.date_from) < ?
                OR ev.date_from > ?
              )
              AND (
                (ev.start_time IS NOT NULL AND ev.end_time IS NOT NULL AND NOT (ev.end_time <= ? OR ev.start_time >= ?))
                OR (ev.start_time IS NULL OR ev.end_time IS NULL)
              )
        ";
        $stEv = $conn->prepare($sqlEvents);
        $stEv->bind_param('issss', $equipment_id, $date_from, $date_to, $time_start, $time_end);
        $stEv->execute();
        $resEv = $stEv->get_result();
        if ($resEv && ($row = $resEv->fetch_assoc())) { $eventSum = (int)$row['total']; }
        $stEv->close();

        // bookings
        $bookSum = 0;
        $sqlBk = "
            SELECT COALESCE(SUM(b.quantity),0) AS total
            FROM equipment_bookings b
            WHERE b.equipment_id=?
              AND b.status IN ('Approved','Pending')
              AND NOT (
                COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date) < ?
                OR b.from_date > ?
              )
              AND NOT (b.end_time <= ? OR b.start_time >= ?)
        ";
        $stBk = $conn->prepare($sqlBk);
        $stBk->bind_param('issss', $equipment_id, $date_from, $date_to, $time_start, $time_end);
        $stBk->execute();
        $resBk = $stBk->get_result();
        if ($resBk && ($row2 = $resBk->fetch_assoc())) { $bookSum = (int)$row2['total']; }
        $stBk->close();

        // walk-ins
        $walkinSum = 0;
        $sqlWi = "
            SELECT COALESCE(SUM(COALESCE(w.quantity,1)),0) AS total
            FROM walkin_bookings w
            WHERE w.booking_type='equipment' AND w.item_id=?
              AND COALESCE(w.status,'') IN ('Walk-in','Borrowed')
              AND NOT (
                COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date) < ?
                OR w.from_date > ?
              )
              AND NOT (w.end_time <= ? OR w.start_time >= ?)
        ";
        $stWi = $conn->prepare($sqlWi);
        $stWi->bind_param('issss', $equipment_id, $date_from, $date_to, $time_start, $time_end);
        $stWi->execute();
        $resWi = $stWi->get_result();
        if ($resWi && ($row3 = $resWi->fetch_assoc())) { $walkinSum = (int)$row3['total']; }
        $stWi->close();

    // Subtract damaged/lost units from usable stock
    $alreadyBooked = $eventSum + $bookSum + $walkinSum;
    $available = max(0, (int)$stock - ($damaged_count + $lost_count) - $alreadyBooked);
    if ($quantity > $available) throw new Exception('Not enough stock available for the selected time. Available: ' . $available);

        // end single-day branch

        $stmt = $conn->prepare(" 
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, to_date, start_time, end_time, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissssissis", $equipment_id, $user_id, $from_date, $to_date, $start_time, $end_time, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

    } elseif ($type === 'range') {
        $from_date  = $data['from'] ?? '';
        $to_date    = $data['to'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';
        if (!$from_date || !$to_date) throw new Exception("Please select both start and end dates");
        if ($to_date < $from_date) throw new Exception("End date cannot be earlier than start date");
        if (!$start_time || !$end_time) throw new Exception('Please provide start time and end time');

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
            if ($startDT < (time() + $leadMinutes*60)) throw new Exception('For same-day bookings, please book at least 1 hour in advance.');
        }

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, to_date, start_time, end_time, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissssissis", $equipment_id, $user_id, $from_date, $to_date, $start_time, $end_time, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

    } else {
        throw new Exception("Invalid booking type");
    }

    if (!$stmt->execute()) {
        throw new Exception("Database insert failed: " . $stmt->error);
    }
    $stmt->close();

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
