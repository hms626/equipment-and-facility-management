<?php
session_start();
require '../../db_connect.php';
require '../../vendor/autoload.php'; // PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Force JSON response
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$data    = json_decode(file_get_contents("php://input"), true);

// Sanitize inputs
$facility_id = isset($data['facility_id']) ? intval($data['facility_id']) : 0;
$type        = $data['type'] ?? '';
$purpose     = trim($data['purpose'] ?? '');
$status      = "Pending";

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

        // Check overlapping bookings
        $sql = "SELECT start_time, end_time 
                FROM facility_bookings 
                WHERE facility_id = ? AND from_date = ? AND status='Approved'";
        $stmtCheck = $conn->prepare($sql);
        $stmtCheck->bind_param("is", $facility_id, $from_date);
        $stmtCheck->execute();
        $res = $stmtCheck->get_result();
        while ($row = $res->fetch_assoc()) {
            if (!(strtotime($end_time) <= strtotime($row['start_time']) || strtotime($start_time) >= strtotime($row['end_time']))) {
                throw new Exception("Selected time overlaps with an existing booking ({$row['start_time']} - {$row['end_time']})");
            }
        }

        // Save booking
        $stmt = $conn->prepare("
            INSERT INTO facility_bookings 
                (user_id, facility_id, from_date, to_date, start_time, end_time, purpose, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissssss", $user_id, $facility_id, $from_date, $from_date, $start_time, $end_time, $purpose, $status);

    } elseif ($type === 'range') {
        $from = $data['from_date'] ?? '';
        $to   = $data['to'] ?? '';
        if (!$from || !$to) throw new Exception('Both start and end dates are required');

        $start = new DateTime($from);
        $end   = new DateTime($to);
        if ($end < $start) throw new Exception('End date cannot be before start date');

        $stmt = $conn->prepare("
            INSERT INTO facility_bookings 
                (user_id, facility_id, from_date, to_date, purpose, status) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iissss", $user_id, $facility_id, $from, $to, $purpose, $status);

    } else {
        throw new Exception('Invalid booking type');
    }

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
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

    // Send confirmation email in the background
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

        $bookingDetails = $type === 'single'
            ? "Date: <b>{$from_date}</b><br>Time: <b>{$start_time} - {$end_time}</b>"
            : "From: <b>{$from}</b> To: <b>{$to}</b>";

        $mail->Body = "
            <h2>Booking Confirmation</h2>
            <p>Hello <b>{$userName}</b>,</p>
            <p>Your booking request for <b>{$facilityName}</b> has been received.</p>
            <p>{$bookingDetails}</p>
            <p><b>Purpose:</b> {$purpose}</p>
            <p><b>Status:</b> Pending Approval</p>
            <br>
            <p>Thank you,<br>EFMS</p>
        ";

        $mail->send();
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
    }

    $stmt->close();
    $conn->close();
    exit;

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    $conn->close();
    exit;
}
?>
