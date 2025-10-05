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
    // ✅ Check login; resolve user_id if only username is present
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
        if (!isset($_SESSION['user_id'])) {
            throw new Exception("Not logged in");
        }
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

    // ✅ Time window: 7:30–17:30 and 30-minute lead time for students/faculty
    $role = $_SESSION['role'] ?? 'student';
    $openMinutes  = 7*60 + 30;   // 07:30
    $closeMinutes = 17*60 + 30;  // 17:30
    $leadMinutes  = 30;

    $toMinutes = function($t){
        $parts = explode(':', $t);
        if (count($parts) < 2) return null;
        return intval($parts[0]) * 60 + intval($parts[1]);
    };

    // ✅ Insert booking
    if ($type === 'single') {
        $from_date  = $data['from'] ?? '';
        $start_time = $data['start_time'] ?? '';
        $end_time   = $data['end_time'] ?? '';
        if (!$from_date || !$start_time || !$end_time) throw new Exception("Please provide date, start and end time");

        // Disallow past dates
        if (strtotime($from_date) < strtotime(date('Y-m-d'))) {
            throw new Exception('Cannot book past dates');
        }

        $s = $toMinutes($start_time);
        $e = $toMinutes($end_time);
        if ($e === null || $s === null || $e <= $s) throw new Exception("Return time must be after start time");

        if ($role !== 'admin') {
            if ($s < $openMinutes || $e > $closeMinutes) throw new Exception('Bookings allowed only from 7:30 AM to 5:30 PM');
            // 30-minute lead time
            $startDT = strtotime($from_date . ' ' . $start_time);
            if ($startDT < (time() + $leadMinutes*60)) throw new Exception('Bookings must be made at least 30 minutes before start time');
        }

        $to_date = $from_date; // ensure to_date is populated for single-day bookings

        // ✅ Prevent overlap with existing equipment bookings for same date
        $overlapSql = "SELECT 1 FROM equipment_bookings WHERE equipment_id=? AND from_date=? AND status IN ('Approved','Pending') AND NOT( end_time<=? OR start_time>=? ) LIMIT 1";
        $overlapStmt = $conn->prepare($overlapSql);
        $overlapStmt->bind_param("isss", $equipment_id, $from_date, $start_time, $end_time);
        $overlapStmt->execute();
        $overlapStmt->store_result();
        if ($overlapStmt->num_rows > 0) throw new Exception('Selected time overlaps with an existing booking');
        $overlapStmt->close();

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

        // Disallow past start date
        if (strtotime($from_date) < strtotime(date('Y-m-d'))) {
            throw new Exception('Cannot book past dates');
        }

        // enforce time windows for students/faculty
        if ($role !== 'admin') {
            $sMin = $toMinutes($start_time); $eMin = $toMinutes($end_time);
            if ($sMin < $openMinutes || $eMin > $closeMinutes) throw new Exception('Bookings allowed only from 7:30 AM to 5:30 PM');
            $startDT = strtotime($from_date . ' ' . $start_time);
            if ($startDT < (time() + $leadMinutes*60)) throw new Exception('Bookings must be made at least 30 minutes before start time');
        }

        // overlap for any date in range
        $ovStmt = $conn->prepare("SELECT 1 FROM equipment_bookings WHERE equipment_id=? AND ((from_date BETWEEN ? AND ?) OR (to_date BETWEEN ? AND ?)) AND status IN ('Approved','Pending') AND NOT( end_time<=? OR start_time>=? ) LIMIT 1");
        $ovStmt->bind_param("issssss", $equipment_id, $from_date, $to_date, $from_date, $to_date, $start_time, $end_time);
        $ovStmt->execute();
        $ovStmt->store_result();
        if ($ovStmt->num_rows > 0) throw new Exception('Selected time overlaps with an existing booking');
        $ovStmt->close();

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
                        <p>Hello <strong>{$userName}</strong>,</p>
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

                        <p>We will notify you once the booking is approved. Approval typically takes 1-3 business days. Thank you for using EFMS!</p>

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
