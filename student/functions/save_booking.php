<?php
// ✅ Force JSON response & silence warnings
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ERROR | E_PARSE);
ini_set("log_errors", 1);
ini_set("error_log", __DIR__ . "/php-error.log"); // errors go to file

session_start();
require '../../db_connect.php';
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

    // ✅ Insert booking
    if ($type === 'single') {
        $from_date   = $data['from'] ?? '';
        $return_time = $data['time'] ?? '';
        if (!$from_date || !$return_time) throw new Exception("Please select from date and return time");

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, return_time, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iississis", $equipment_id, $user_id, $from_date, $return_time, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

    } elseif ($type === 'range') {
        $from_date = $data['from'] ?? '';
        $to_date   = $data['to'] ?? '';
        if (!$from_date || !$to_date) throw new Exception("Please select both start and end dates");
        if ($to_date < $from_date) throw new Exception("End date cannot be earlier than start date");

        $stmt = $conn->prepare("
            INSERT INTO equipment_bookings 
            (equipment_id, user_id, from_date, to_date, quantity, purpose, status, faculty_id, faculty_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iississis", $equipment_id, $user_id, $from_date, $to_date, $quantity, $purpose, $status, $faculty_user_id, $faculty_approved);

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
        $mail->Password   = 'hmma evqz itgx ofur'; // app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('feuroosevelt.efms@gmail.com', 'EFMS System');
        $mail->addAddress($userEmail, $userName);

        $mail->isHTML(true);
        $mail->Subject = "Booking Confirmation - EFMS";
        $mail->Body    = "
            <h2>Booking Confirmation</h2>
            <p>Hello <b>{$userName}</b>,</p>
            <p>Your booking request for <b>{$equipName}</b> has been received.</p>
            <p><b>Purpose:</b> {$purpose}</p>
            <p><b>Quantity:</b> {$quantity}</p>
            <p><b>Status:</b> Pending Approval</p>
            <br>
            <p>Thank you,<br>EFMS</p>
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
