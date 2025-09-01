<?php
session_start();
require '../../db_connect.php';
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

$status           = "Pending";
$faculty_approved = "no";

if (!$facility_id || !$from_date || !$start_time || !$end_time) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

try {
    $diffHrs = (strtotime($end_time) - strtotime($start_time)) / 3600;
    if ($diffHrs <= 0) throw new Exception("End time must be after start time");
    if ($diffHrs > 4) throw new Exception("You can only book up to 4 hours at a time.");

    // --- 1. Check total booked hours for this date ---
    $sqlDay = "SELECT start_time, end_time 
               FROM facility_bookings 
               WHERE facility_id = ? AND from_date = ? AND status='Approved'";
    $stmtDay = $conn->prepare($sqlDay);
    $stmtDay->bind_param("is", $facility_id, $from_date);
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
        "iiisssssss",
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

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Booking submitted! Please wait for approval (1-3 business days).'
        ]);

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

        // --- Flush output for frontend ---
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
            $mail->Password   = 'hmma evqz itgx ofur'; // app password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('feuroosevelt.efms@gmail.com', 'EFMS System');
            $mail->addAddress($userEmail, $userName);

            $mail->isHTML(true);
            $mail->Subject = "Facility Booking Confirmation - EFMS";
            $mail->Body    = "
                <h2>Booking Confirmation</h2>
                <p>Hello <b>{$userName}</b>,</p>
                <p>Your booking request for <b>{$facilityName}</b> has been received.</p>
                <p>Date: <b>{$from_date}</b><br>Time: <b>{$start_time} - {$end_time}</b></p>
                <p><b>Purpose:</b> {$purpose}</p>
                <p><b>Status:</b> Pending Approval</p>
                <br>
                <p>Thank you,<br>EFMS</p>
            ";
            $mail->send();
        } catch (Exception $e) {
            error_log("Mailer Error: {$mail->ErrorInfo}");
        }

    } else {
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }

    $stmt->close();
    $stmtDay->close();
    $stmtUser->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
