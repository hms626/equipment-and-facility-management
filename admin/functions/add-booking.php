<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Allow unauthenticated GET availability checks (AJAX) to return JSON.
// Require login only for POST actions that create bookings or change state.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
  }
}

$equipments = $conn->query("SELECT id, name FROM equipment ORDER BY name ASC");
$facilities = $conn->query("SELECT id, name FROM facilities ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role        = $_POST['role'];
    $user_id     = intval($_POST['user_id']);
    $department  = trim($_POST['department']);
    $type        = $_POST['type'];
    $item_id     = intval($_POST['item']);
    $purpose     = trim($_POST['purpose']);
    $duration    = $_POST['duration'];
    $start_date  = $_POST['start_date'] ?? null;
    $end_date    = $_POST['end_date'] ?? $start_date;
    $start_time  = $_POST['start_time'] ?? null;
    $end_time    = $_POST['end_time'] ?? null;
    $return_time = $_POST['return_time'] ?? null;

    $errors = [];

  // For facilities, quantity is always 1. For equipment, use provided quantity or default to 1
  $quantity = ($type === 'Facility') ? 1 : (isset($_POST['quantity']) ? intval($_POST['quantity']) : 1);
    
    // Validate purpose field
    if (empty($purpose) || $purpose === '0') {
        $errors[] = "Purpose is required";
    }
    
    // Get user data for walk-in booking
    $fname = $mname = $lname = '';
    if ($user_id <= 0) {
        $errors[] = "Please select a valid user.";
    } else {
        $userCheck = $conn->prepare("SELECT fname, mname, lname, role, department FROM users WHERE id = ?");
        $userCheck->bind_param("i", $user_id);
        $userCheck->execute();
        $result = $userCheck->get_result();
        if ($result->num_rows === 0) {
            $errors[] = "Selected user does not exist.";
        } else {
            $userData = $result->fetch_assoc();
            $fname = $userData['fname'];
            $mname = $userData['mname'];
            $lname = $userData['lname'];
            if ($userData['role'] !== $role) {
                $errors[] = "User role mismatch.";
            }
            $department = $userData['department'];
        }
        $userCheck->close();
    }
    
    // Date validation - ensure dates are provided
    if (empty($start_date)) {
        $errors[] = "Start date is required.";
    }
    if (empty($end_date)) {
        $errors[] = "End date is required.";
    }
    
    // Time validation - ensure times are provided
    if (empty($start_time) || empty($end_time)) {
        $errors[] = "Start time and end time are required.";
    } else if (!empty($start_date) && !empty($end_date)) {
    // Parse start/end datetimes flexibly (accept 'Y-m-d H:i', 'd/m/Y H:i', or 'g:i A' combos)
    // Use strtotime for flexible parsing across formats
    $startTS = @strtotime(trim($start_date . ' ' . $start_time));
    $endTS = @strtotime(trim($end_date . ' ' . $end_time));
    $now = time();
    
    if ($startTS === false || $endTS === false) {
      $errors[] = 'Invalid start or end date/time. Please ensure both dates and times are selected.';
    } else {
      if ($endTS <= $startTS) {
        $errors[] = "End time must be after start time";
      }
      
      // Prevent expired bookings: start_time must be in the future
      if ($startTS <= $now) {
        $errors[] = "Cannot book past dates";
      }
    }

    // enforce 7:30-17:30 window for non-admin roles; admins may bypass this restriction
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
      $startTimeObj = DateTime::createFromFormat('H:i', $start_time);
      $endTimeObj = DateTime::createFromFormat('H:i', $end_time);
      $openTime = DateTime::createFromFormat('H:i', '07:30');
      $closeTime = DateTime::createFromFormat('H:i', '17:30');
      if ($startTimeObj && $endTimeObj && ($startTimeObj < $openTime || $endTimeObj > $closeTime)) {
        $errors[] = "Bookings allowed only from 7:30 AM to 5:30 PM";
      }
    }
    }
    
    // Advance booking validation (within the day only - no advance booking needed for same day)
    if ($start_date && $start_time) {
        $bookingDateTime = new DateTime($start_date . ' ' . $start_time);
        $currentDateTime = new DateTime();
        $currentDate = new DateTime('today');
        $bookingDate = new DateTime($start_date);
        
    // Advance booking limits for walk-ins
    if ($type === 'Equipment') {
      // Equipment walk-ins: students 3 days, faculty 7 days
      $maxAdvanceDays = ($role === 'student') ? 3 : 7;
    } else {
      // Facility walk-ins: students 7 days, faculty 14 days
      $maxAdvanceDays = ($role === 'student') ? 7 : 14;
    }
    $todayDate = new DateTime('today');
    $maxAdvanceDate = (clone $todayDate)->add(new DateInterval('P' . $maxAdvanceDays . 'D'));
    if ($bookingDate > $maxAdvanceDate) {
      $errors[] = ucfirst($role) . " can only book up to {$maxAdvanceDays} days in advance.";
    }

    // Walk-in bookings: No advance notice required (can book immediately)
    // Only check that booking time is in the future
    if ($bookingDateTime <= $currentDateTime) {
      $errors[] = "Cannot book past dates";
    }
    
    // For facility walk-ins, faculty need 30 minutes notice for same-day bookings
    if ($type === 'Facility' && $role === 'faculty' && $bookingDate->format('Y-m-d') === $currentDate->format('Y-m-d')) {
      if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        $currentDateTime->add(new DateInterval('PT30M')); // Add 30 minutes
        if ($bookingDateTime <= $currentDateTime) {
          $errors[] = "For same-day bookings, please book at least 30 minutes in advance.";
        }
      }
    }
    }
    
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $diffDays = (int)$start->diff($end)->days + 1;

    // Restriction checks
  // Maximum Booking Duration rules
  if ($role === 'student') {
    if ($type === 'Equipment' && $diffDays > 3) $errors[] = "Students can only book equipment for max 3 days.";
    if ($type === 'Facility') {
      if ($diffDays > 1) $errors[] = "Students can only book facilities for 1 day.";
      if ($start_time && $end_time) {
        // Calculate total hours including minutes
        // Try different time formats
        $startDT = DateTime::createFromFormat('H:i:s', $start_time);
        if (!$startDT) {
          $startDT = DateTime::createFromFormat('H:i', $start_time);
        }
        $endDT = DateTime::createFromFormat('H:i:s', $end_time);
        if (!$endDT) {
          $endDT = DateTime::createFromFormat('H:i', $end_time);
        }
        if ($startDT && $endDT) {
          $diff = $startDT->diff($endDT);
          $totalHours = $diff->h + ($diff->i / 60); // Convert minutes to decimal hours
          if ($totalHours > 4) {
            $errors[] = "Students can only book facilities for max 4 hours per day. (Requested: " . number_format($totalHours, 1) . " hours)";
          }
        }
      }
    }
  } elseif ($role === 'faculty') {
    if ($type === 'Equipment' && $diffDays > 7) {
      $errors[] = "Faculty can only book equipment for max 7 days.";
    }
    if ($type === 'Facility') {
      if ($diffDays > 7) {
        $errors[] = "Faculty can only book facilities for max 7 days.";
      }
      if ($diffDays === 1 && $start_time && $end_time) {
        // Calculate total hours including minutes
        // Try different time formats
        $startDT = DateTime::createFromFormat('H:i:s', $start_time);
        if (!$startDT) {
          $startDT = DateTime::createFromFormat('H:i', $start_time);
        }
        $endDT = DateTime::createFromFormat('H:i:s', $end_time);
        if (!$endDT) {
          $endDT = DateTime::createFromFormat('H:i', $end_time);
        }
        if ($startDT && $endDT) {
          $diff = $startDT->diff($endDT);
          $totalHours = $diff->h + ($diff->i / 60); // Convert minutes to decimal hours
          if ($totalHours > 8) {
            $errors[] = "Maximum booking is 8 hours. (Requested: " . number_format($totalHours, 1) . " hours)";
          }
        }
      }
    }
  }

    if (empty($errors)) {
        // Quantity-based auto-approval for equipment walk-ins
        $statusToSet = 'Walk-in';
        if ($type === 'Equipment') {
      // compute available stock for the interval; if none, set error
      $stock = 0; $available = 0; $damaged_count = 0; $lost_count = 0;
      $st = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment WHERE id=? LIMIT 1");
      $st->bind_param('i', $item_id);
      $st->execute();
      $res_st = $st->get_result();
      if ($res_st && ($r_st = $res_st->fetch_assoc())) {
        $stock = (int)$r_st['quantity'];
        $damaged_count = (int)$r_st['damaged_count'];
        $lost_count = (int)$r_st['lost_count'];
      }
      $st->close();
      if ($stock <= 0) {
        if ($type === 'Equipment') {
          $errors[] = 'No stock configured for this equipment.';
        } else {
          $errors[] = 'No stock configured for this facility.';
        }
      }

            // sums
      if (empty($errors)) {
                $date_from = $start_date; $date_to = $end_date ?: $start_date;
                $time_start = $start_time; $time_end = $end_time ?: $return_time;

                // events
                $eventSum = 0;
                $sqlEvents = "SELECT COALESCE(SUM(ee.quantity),0) AS total FROM event_equipment ee JOIN event e ON e.id=ee.event_id
                              WHERE ee.equipment_id=? AND NOT (COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from) < ? OR e.date_from > ?)
                              AND ((e.start_time IS NOT NULL AND e.end_time IS NOT NULL AND NOT (e.end_time<=? OR e.start_time>=?)) OR (e.start_time IS NULL OR e.end_time IS NULL))";
                $se = $conn->prepare($sqlEvents); $se->bind_param('issss',$item_id,$date_from,$date_to,$time_start,$time_end); $se->execute();
                $re = $se->get_result(); if ($re && ($r=$re->fetch_assoc())) $eventSum = (int)$r['total']; $se->close();

                // bookings - ONLY count 'Approved' bookings (Pending bookings haven't been approved yet)
                // Also exclude event-related bookings (they're counted via event_equipment)
                $bookSum = 0;
                $sqlBk = "SELECT COALESCE(SUM(quantity),0) AS total FROM equipment_bookings b 
                          WHERE b.equipment_id=? 
                          AND b.status = 'Approved' 
                          AND (b.purpose IS NULL OR b.purpose NOT LIKE 'Event:%')
                          AND NOT (COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date) < ? OR b.from_date > ?) 
                          AND NOT (b.end_time<=? OR b.start_time>=?)";
                $sb = $conn->prepare($sqlBk); $sb->bind_param('issss',$item_id,$date_from,$date_to,$time_start,$time_end); $sb->execute();
                $rb = $sb->get_result(); if ($rb && ($r2=$rb->fetch_assoc())) $bookSum = (int)$r2['total']; $sb->close();

                // walk-ins existing
                $wiSum = 0;
                $sqlWi = "SELECT COALESCE(SUM(COALESCE(quantity,1)),0) AS total FROM walkin_bookings w WHERE w.booking_type='equipment' AND w.item_id=?
                          AND COALESCE(w.status,'') IN ('Walk-in','Borrowed') AND NOT (COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date) < ? OR w.from_date > ?)
                          AND NOT (w.end_time<=? OR w.start_time>=?)";
                $sw = $conn->prepare($sqlWi); $sw->bind_param('issss',$item_id,$date_from,$date_to,$time_start,$time_end); $sw->execute();
                $rw = $sw->get_result(); if ($rw && ($r3=$rw->fetch_assoc())) $wiSum = (int)$r3['total']; $sw->close();

        // Subtract maintenance losses (damaged/lost) from total stock before computing available
        $available = max(0, (int)$stock - ($damaged_count + $lost_count) - ($eventSum + $bookSum + $wiSum));
                if ($available <= 0) {
                    $errors[] = 'Not enough stock available for the selected time. Available: ' . $available;
                }
        // Tiered per-user cap based on total stock
        $tierCap = 1;
        if ($stock >= 10) $tierCap = 3;
        elseif ($stock >= 6) $tierCap = 2;

        $max_allowed = min($tierCap, $available);
        if ($quantity <= 0) $errors[] = 'Quantity must be at least 1.';
        elseif ($quantity > $max_allowed) {
          $errors[] = "Requested quantity ({$quantity}) exceeds the allowed maximum of {$max_allowed}. Available: {$available}, Tier cap: {$tierCap}.";
        }
            }
        }

        if (empty($errors)) {
    // Normalize booking type to lowercase so it matches enum values ('equipment'|'facility')
    $booking_type_db = strtolower($type);

    // Begin transaction and lock potential overlapping rows to avoid race conditions
    $conn->begin_transaction();
    try {
      // Note: Overlap checking is now done per-day in the loop below
        // ✅ For multi-day bookings, create separate booking for each day
        $start_dt = new DateTime($start_date);
        $end_dt = new DateTime($end_date);
        $currentDate = clone $start_dt;
        
        $stmt = $conn->prepare("INSERT INTO walkin_bookings 
          (role,fname,mname,lname,department,booking_type,item_id,purpose,start_time,end_time,from_date,to_date,return_time,quantity,status)
          VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        
        while ($currentDate <= $end_dt) {
          $day_date = $currentDate->format('Y-m-d');
          
          // For equipment, check availability for this specific day
          if ($type === 'Equipment') {
            $slot_start = $day_date . ' ' . $start_time;
            $slot_end   = $day_date . ' ' . $end_time;
            
            // events
            $eventSum = 0;
            $sqlEvents = "SELECT COALESCE(SUM(ee.quantity),0) AS total FROM event_equipment ee JOIN event e ON e.id=ee.event_id
                          WHERE ee.equipment_id=? AND NOT (COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from) < ? OR e.date_from > ?)
                          AND ((e.start_time IS NOT NULL AND e.end_time IS NOT NULL AND NOT (e.end_time<=? OR e.start_time>=?)) OR (e.start_time IS NULL OR e.end_time IS NULL))";
            $se = $conn->prepare($sqlEvents); 
            $se->bind_param('issss',$item_id,$day_date,$day_date,$start_time,$end_time); 
            $se->execute();
            $re = $se->get_result(); 
            if ($re && ($r=$re->fetch_assoc())) $eventSum = (int)$r['total']; 
            $se->close();

            // bookings
            $bookSum = 0;
            $sqlBk = "SELECT COALESCE(SUM(quantity),0) AS total FROM equipment_bookings b 
                      WHERE b.equipment_id=? 
                      AND b.status = 'Approved' 
                      AND (b.purpose IS NULL OR b.purpose NOT LIKE 'Event:%')
                      AND NOT (COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date) < ? OR b.from_date > ?) 
                      AND NOT (b.end_time<=? OR b.start_time>=?)";
            $sb = $conn->prepare($sqlBk); 
            $sb->bind_param('issss',$item_id,$day_date,$day_date,$start_time,$end_time); 
            $sb->execute();
            $rb = $sb->get_result(); 
            if ($rb && ($r2=$rb->fetch_assoc())) $bookSum = (int)$r2['total']; 
            $sb->close();

            // walk-ins existing
            $wiSum = 0;
            $sqlWi = "SELECT COALESCE(SUM(COALESCE(quantity,1)),0) AS total FROM walkin_bookings w WHERE w.booking_type='equipment' AND w.item_id=?
                      AND COALESCE(w.status,'') IN ('Walk-in','Borrowed') AND NOT (COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date) < ? OR w.from_date > ?)
                      AND NOT (w.end_time<=? OR w.start_time>=?)";
            $sw = $conn->prepare($sqlWi); 
            $sw->bind_param('issss',$item_id,$day_date,$day_date,$start_time,$end_time); 
            $sw->execute();
            $rw = $sw->get_result(); 
            if ($rw && ($r3=$rw->fetch_assoc())) $wiSum = (int)$r3['total']; 
            $sw->close();

            $available = max(0, (int)$stock - ($damaged_count + $lost_count) - ($eventSum + $bookSum + $wiSum));
            if ($available <= 0) {
              $conn->rollback();
              $_SESSION['alert'] = ['type'=>'error','message'=>'Not enough stock available for ' . $day_date . '. Available: ' . $available];
              header("Location: ../bookings/walk-in_bookings.php");
              exit();
            }
            
            $max_allowed = min($tierCap, $available);
            if ($quantity > $max_allowed) {
              $conn->rollback();
              $_SESSION['alert'] = ['type'=>'error','message'=>"Requested quantity ({$quantity}) exceeds the allowed maximum of {$max_allowed} for {$day_date}. Available: {$available}, Tier cap: {$tierCap}."];
              header("Location: ../bookings/walk-in_bookings.php");
              exit();
            }
          }
          
          // For facilities, check overlap for this specific day
          if ($type === 'Facility') {
            $slot_start = $day_date . ' ' . $start_time;
            $slot_end   = $day_date . ' ' . $end_time;
            
            // Check for overlapping approved bookings
            $checkOverlap = $conn->prepare(
              "SELECT id, start_time, end_time FROM facility_bookings WHERE facility_id = ? AND status='Approved' AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) FOR UPDATE"
            );
            $checkOverlap->bind_param('iss', $item_id, $day_date, $day_date);
            $checkOverlap->execute();
            $overlapRes = $checkOverlap->get_result();
            while ($r = $overlapRes->fetch_assoc()) {
              if (!(strtotime($end_time) <= strtotime($r['start_time']) || strtotime($start_time) >= strtotime($r['end_time']))) {
                $checkOverlap->close();
                $conn->rollback();
                $_SESSION['alert'] = ['type'=>'error','message'=>"Selected time overlaps with an existing approved booking ({$r['start_time']} - {$r['end_time']}) on {$day_date}"];
                header("Location: ../bookings/walk-in_bookings.php");
                exit();
              }
            }
            $checkOverlap->close();
            
            // Check for overlapping walk-in bookings
            $checkWalkin = $conn->prepare(
              "SELECT id, start_time, end_time FROM walkin_bookings WHERE LOWER(booking_type) = 'facility' AND item_id = ? AND COALESCE(status,'') IN ('Walk-in','Borrowed') AND NOT (COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ? OR from_date > ?) FOR UPDATE"
            );
            $checkWalkin->bind_param('iss', $item_id, $day_date, $day_date);
            $checkWalkin->execute();
            $walkinRes = $checkWalkin->get_result();
            while ($w = $walkinRes->fetch_assoc()) {
              if (!(strtotime($end_time) <= strtotime($w['start_time']) || strtotime($start_time) >= strtotime($w['end_time']))) {
                $checkWalkin->close();
                $conn->rollback();
                $_SESSION['alert'] = ['type'=>'error','message'=>"Selected time overlaps with an existing booking ({$w['start_time']} - {$w['end_time']}) on {$day_date}"];
                header("Location: ../bookings/walk-in_bookings.php");
                exit();
              }
            }
            $checkWalkin->close();
          }
          
          // Insert booking for this day (to_date same as from_date for single-day booking)
          $stmt->bind_param(
            "ssssssissssssis",
            $role, $fname, $mname, $lname, $department, $booking_type_db, $item_id, $purpose, $start_time, $end_time, $day_date, $day_date, $return_time, $quantity, $statusToSet
          );

          if (!$stmt->execute()) {
            $conn->rollback();
            $_SESSION['alert'] = ['type'=>'error','message'=>"Error inserting booking for {$day_date}: " . $stmt->error];
            header("Location: ../bookings/walk-in_bookings.php");
            exit();
          }
          
          $currentDate->add(new DateInterval('P1D')); // Move to next day
        }
        $stmt->close();

        // All bookings inserted successfully
        $walkin_booking_id = $conn->insert_id; // Get the last inserted ID
        
        // Walk-in bookings should ONLY be stored in walkin_bookings table
        // They should NOT appear in equipment_bookings or facility_bookings tables
        // This prevents duplication in the equipment/facility booking dashboards
        
        // commit transaction after successful insert
        $conn->commit();
        
        // Send email notification in background (flush output first)
        if ($user_id > 0) {
          // Fetch user email
          $userEmailStmt = $conn->prepare("SELECT email, fname, mname, lname FROM users WHERE id = ? LIMIT 1");
          $userEmailStmt->bind_param("i", $user_id);
          $userEmailStmt->execute();
          $userEmailResult = $userEmailStmt->get_result();
          $userEmailData = $userEmailResult->fetch_assoc();
          $userEmailStmt->close();
          
          if ($userEmailData && !empty($userEmailData['email'])) {
            // Send email notification
            try {
              $userEmail = $userEmailData['email'];
              $userName = trim($userEmailData['fname'] . ' ' . (!empty($userEmailData['mname']) ? $userEmailData['mname'] . ' ' : '') . $userEmailData['lname']);
              
              // Get item name (facility or equipment)
              $itemNameStmt = $conn->prepare("SELECT name FROM " . ($booking_type_db === 'facility' ? 'facilities' : 'equipment') . " WHERE id = ? LIMIT 1");
              $itemNameStmt->bind_param("i", $item_id);
              $itemNameStmt->execute();
              $itemNameResult = $itemNameStmt->get_result();
              $itemNameData = $itemNameResult->fetch_assoc();
              $itemNameStmt->close();
              $itemName = $itemNameData['name'] ?? ($booking_type_db === 'facility' ? 'Facility' : 'Equipment');
              
              // Format date and time for email (show range for multi-day bookings)
              $dateDisplay = date("F j, Y", strtotime($start_date));
              if ($end_date && $end_date !== $start_date) {
                $dateDisplay .= ' - ' . date("F j, Y", strtotime($end_date)) . ' (each day)';
              }
              $timeDisplay = date("h:i A", strtotime($start_time)) . ' - ' . date("h:i A", strtotime($end_time));
              
              // Build quantity row for equipment bookings
              $quantityRow = '';
              if ($booking_type_db === 'equipment') {
                $quantityRow = "
                          <tr>
                              <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Quantity:</strong></td>
                              <td style='border: 1px solid #ddd;'>{$quantity}</td>
                          </tr>";
              }
              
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
              $mail->Subject = "Walk-in Booking Confirmation - EFMS";
              
              // Try to attach logo if it exists
              $logoPath = __DIR__ . '/logo.png';
              if (file_exists($logoPath)) {
                $mail->addEmbeddedImage($logoPath, 'efms_logo');
                $logoHtml = '<img src="cid:efms_logo" alt="EFMS Logo" width="120" style="display: block; margin: 0 auto;">';
              } else {
                $logoHtml = '<h1 style="color: #ffffff; font-size: 24px; margin: 10px 0 0 0;">EFMS</h1>';
              }
              
              $mail->Body = "
<table width='100%' cellpadding='0' cellspacing='0' style='font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;'>
    <tr>
        <td align='center'>
            <table width='600' cellpadding='0' cellspacing='0' style='background-color: #ffffff; border-radius: 8px; overflow: hidden;'>
                <tr>
                    <td style='background-color: #16a34a; padding: 20px; text-align: center;'>
                        {$logoHtml}
                        <h1 style='color: #ffffff; font-size: 24px; margin: 10px 0 0 0;'>Walk-in Booking Confirmation</h1>
                    </td>
                </tr>
                <tr>
                    <td style='padding: 20px; color: #333333; font-size: 16px; line-height: 1.5;'>
                        <p>Hello <strong>{$userName}</strong>,</p>
                        <p>Your walk-in booking for <strong>{$itemName}</strong> has been confirmed.</p>
                        <table cellpadding='5' cellspacing='0' width='100%' style='margin: 20px 0; border-collapse: collapse;'>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd; width: 150px;'><strong>Date:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$dateDisplay}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Time:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$timeDisplay}</td>
                            </tr>
                            {$quantityRow}
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Purpose:</strong></td>
                                <td style='border: 1px solid #ddd;'>{$purpose}</td>
                            </tr>
                            <tr>
                                <td style='background-color: #f9f9f9; border: 1px solid #ddd;'><strong>Status:</strong></td>
                                <td style='border: 1px solid #ddd;'><strong style='color: #16a34a;'>Walk-in (Approved)</strong></td>
                            </tr>
                        </table>
                        <p>Thank you for using EFMS!</p>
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
              $errorMsg = isset($mail) ? $mail->ErrorInfo : $e->getMessage();
              error_log("Mailer Error for walk-in booking {$walkin_booking_id}: {$errorMsg}");
            }
          }
        }
        
        $_SESSION['alert'] = ['type'=>'success','message'=>'Walk-in booking added successfully!'];
        header("Location: ../bookings/walk-in_bookings.php");
        exit();
      } catch (Exception $ex) {
        // ensure rollback on exception
        $conn->rollback();
        $errors[] = 'An internal error occurred while checking availability.';
      }

      if (!empty($errors)) {
          $_SESSION['alert'] = ['type'=>'error','message'=>implode("<br>", $errors)];
          header("Location: ../bookings/walk-in_bookings.php");
          exit();
      }
    }
}

// Simple AJAX availability endpoint for the form
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'availability') {
  $item = isset($_GET['item']) ? intval($_GET['item']) : 0;
  $from = $_GET['from'] ?? null; // yyyy-mm-dd
  $to = $_GET['to'] ?? $from;
  $start_time = $_GET['start_time'] ?? null;
  $end_time = $_GET['end_time'] ?? null;

  // server-side debug: log incoming availability requests to a file for diagnostics
  try {
    $dbg = [
      'ts' => date('c'),
      'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
      'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? '',
      'get' => $_GET,
      'cookie' => isset($_COOKIE) ? array_intersect_key($_COOKIE, array_flip(['PHPSESSID'])) : []
    ];
    @file_put_contents(__DIR__ . '/availability_debug.log', json_encode($dbg) . "\n", FILE_APPEND | LOCK_EX);
  } catch (Exception $e) {
    // ignore logging errors
  }

  // Ensure the AJAX endpoint returns strict JSON: clear any buffered output and suppress PHP warnings
  if (ob_get_level()) { @ob_clean(); }
  @ini_set('display_errors', 0);
  @error_reporting(0);
  header('Content-Type: application/json');
  if (!$item || !$from || !$start_time || !$end_time) {
    echo json_encode(['success'=>false,'message'=>'Missing parameters']);
    exit;
  }

  $stock = 0; $damaged_count = 0; $lost_count = 0;
  $st = $conn->prepare("SELECT quantity, COALESCE(damaged_count,0) AS damaged_count, COALESCE(lost_count,0) AS lost_count FROM equipment WHERE id=? LIMIT 1");
  $st->bind_param('i', $item);
  $st->execute();
  $resst = $st->get_result(); if ($resst && ($r_stt = $resst->fetch_assoc())) { $stock = (int)$r_stt['quantity']; $damaged_count = (int)$r_stt['damaged_count']; $lost_count = (int)$r_stt['lost_count']; }
  $st->close();

  $date_from = $from; $date_to = $to;
  $time_start = $start_time; $time_end = $end_time;
  $slot_start = $date_from . ' ' . $time_start;
  $slot_end   = $date_to   . ' ' . $time_end;

  // sum events
  $eventSum = 0;
  $sqlEvents = "SELECT COALESCE(SUM(ee.quantity),0) AS total FROM event_equipment ee JOIN event e ON e.id=ee.event_id
      WHERE ee.equipment_id=? AND NOT (TIMESTAMP(COALESCE(NULLIF(e.date_to,'0000-00-00'), e.date_from), COALESCE(e.end_time,'23:59:59')) <= ? OR TIMESTAMP(e.date_from, COALESCE(e.start_time,'00:00:00')) >= ?)";
  $se = $conn->prepare($sqlEvents); $se->bind_param('iss',$item,$slot_start,$slot_end); $se->execute();
  $re = $se->get_result(); if ($re && ($r=$re->fetch_assoc())) $eventSum = (int)$r['total']; $se->close();

  // bookings - ONLY count 'Approved' bookings (Pending bookings haven't been approved yet)
  // Also exclude event-related bookings (they're counted via event_equipment)
  $bookSum = 0;
  $sqlBk = "SELECT COALESCE(SUM(quantity),0) AS total FROM equipment_bookings b 
    WHERE b.equipment_id=? 
    AND b.status = 'Approved' 
    AND (b.purpose IS NULL OR b.purpose NOT LIKE 'Event:%')
    AND NOT (TIMESTAMP(COALESCE(NULLIF(b.to_date,'0000-00-00'), b.from_date), COALESCE(b.end_time,'23:59:59')) <= ? OR TIMESTAMP(b.from_date, COALESCE(b.start_time,'00:00:00')) >= ?)";
  $sb = $conn->prepare($sqlBk); $sb->bind_param('iss',$item,$slot_start,$slot_end); $sb->execute();
  $rb = $sb->get_result(); if ($rb && ($r2=$rb->fetch_assoc())) $bookSum = (int)$r2['total']; $sb->close();

  // walk-ins existing
  $wiSum = 0;
  $sqlWi = "SELECT COALESCE(SUM(COALESCE(quantity,1)),0) AS total FROM walkin_bookings w WHERE w.booking_type='equipment' AND w.item_id=?
    AND COALESCE(w.status,'') IN ('Walk-in','Borrowed') AND NOT (TIMESTAMP(COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date), COALESCE(w.end_time,'23:59:59')) <= ? OR TIMESTAMP(w.from_date, COALESCE(w.start_time,'00:00:00')) >= ?)";
  $sw = $conn->prepare($sqlWi); $sw->bind_param('iss',$item,$slot_start,$slot_end); $sw->execute();
  $rw = $sw->get_result(); if ($rw && ($r3=$rw->fetch_assoc())) $wiSum = (int)$r3['total']; $sw->close();

  // Subtract damaged and lost counts from stock when reporting availability
  $available = max(0, (int)$stock - ($damaged_count + $lost_count) - ($eventSum + $bookSum + $wiSum));

  // tier cap
  $tierCap = 1; if ($stock >= 10) $tierCap = 3; elseif ($stock >= 6) $tierCap = 2;
  $max_allowed = min($tierCap, $available);

  echo json_encode(['success'=>true,'stock'=>$stock,'damaged_count'=>$damaged_count,'lost_count'=>$lost_count,'available'=>$available,'tierCap'=>$tierCap,'max_allowed'=>$max_allowed]);
  exit;
}

// Ensure any opened PHP blocks are properly closed (fix for unclosed brace during recent edits)
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Walk-in Booking | EFMS</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Poppins',sans-serif;}

/* Calendar Styles */
#calendarGrid div {
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
}

#calendarGrid div:hover:not(.text-gray-400) {
  background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
  color: white;
  transform: scale(1.05);
}

#calendarGrid div.bg-blue-500 {
  background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
}

/* Time Picker Styles */
#timeGrid div {
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
}

#timeGrid div:hover {
  background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
  color: white;
  transform: scale(1.05);
}

/* Modal backdrop blur */
.backdrop-blur-sm {
  backdrop-filter: blur(4px);
}

/* Smooth transitions */
.transition-all {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
</style>
</head>
<body class="bg-gray-100 flex min-h-screen">

<script>
  // Expose whether current user is admin for client-side rules
  const isAdminUser = <?= (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'true' : 'false' ?>;
</script>

<a href="javascript:history.back()" class="absolute top-4 left-4 flex items-center gap-2 text-green-600 hover:text-green-800">
  <i data-lucide="arrow-left" class="w-5 h-5"></i> Back
</a>

<main class="flex-1 p-6">
  <h1 class="text-3xl font-bold text-green-700 mb-6 text-center">Add Booking</h1>

  <form method="POST" class="bg-white p-6 rounded-2xl shadow-lg max-w-3xl mx-auto space-y-5">
    <!-- Role -->
    <div>
      <label class="block font-semibold mb-1">Role</label>
      <select name="role" id="role" class="w-full border rounded-lg p-3 bg-gray-50" required>
        <option value="">Select Role</option>
        <option value="student">Student</option>
        <option value="faculty">Faculty</option>
      </select>
    </div>

    <!-- User Selection -->
    <div>
      <label class="block font-semibold mb-1">User</label>
      <select name="user_id" id="user_id" class="w-full border rounded-lg p-3 bg-gray-50" required>
        <option value="">Select User</option>
      </select>
    </div>

    <div>
      <label class="block font-semibold mb-1">Department</label>
      <input type="text" name="department" id="department" placeholder="Department" class="w-full border rounded-lg p-3" readonly>
    </div>

    <!-- Type -->
    <div>
      <label class="font-semibold">Type</label>
      <select name="type" id="type" class="w-full border rounded-lg p-3 bg-gray-50" required>
        <option value="">Select Type</option>
        <option value="Equipment">Equipment</option>
        <option value="Facility">Facility</option>
      </select>
    </div>

    <!-- Duration -->
    <div>
      <label class="font-semibold">Duration</label>
      <select name="duration" id="duration" class="w-full border rounded-lg p-3 bg-gray-50" required>
        <option value="">Select Duration</option>
        <option value="one">Within the Day</option>
        <option value="multiple">Multiple Days</option>
      </select>
    </div>

    <!-- Item -->
    <div>
      <label id="item-label" class="font-semibold mt-3">Equipment</label>
      <select name="item" id="item" class="w-full border rounded-lg p-3 bg-gray-50" required></select>
    </div>

    <textarea name="purpose" placeholder="Purpose" class="w-full border rounded-lg p-3 bg-gray-50" required></textarea>

    <div id="date-time-fields"></div>

    <button type="submit" class="w-full bg-green-600 text-white font-semibold py-3 rounded-xl hover:bg-green-700 transition">Add Booking</button>
  </form>
</main>

<script>
// Add comprehensive form submission validation
document.querySelector('form').addEventListener('submit', function(e) {
  e.preventDefault();
  
  // Get all form fields
  const role = document.getElementById('role')?.value;
  const userId = document.getElementById('user_id')?.value;
  const type = document.getElementById('type')?.value;
  const duration = document.getElementById('duration')?.value;
  const item = document.getElementById('item')?.value;
  const purpose = document.querySelector('textarea[name="purpose"]')?.value?.trim();
  const startDate = document.getElementById('start_date_hidden')?.value;
  const endDate = document.getElementById('end_date_hidden')?.value;
  const startTime = document.getElementById('start_time_hidden')?.value;
  const endTime = document.getElementById('end_time_hidden')?.value;
  // Get quantity only for equipment (field doesn't exist for facilities)
  const quantityInput = document.getElementById('quantity_input');
  const quantity = quantityInput ? quantityInput.value : null;
  
  // Validate all required fields
  const errors = [];
  
  if (!role) {
    errors.push('Please select a role.');
  }
  
  if (!userId || userId === '') {
    errors.push('Please select a user.');
  }
  
  if (!type) {
    errors.push('Please select a booking type (Equipment or Facility).');
  }
  
  if (!duration) {
    errors.push('Please select a duration.');
  }
  
  if (!item || item === '') {
    errors.push('Please select an item.');
  }
  
  if (!purpose || purpose === '' || purpose === '0') {
    errors.push('Please provide a purpose for the booking.');
  }
  
  if (!startDate) {
    errors.push('Please select a start date.');
  }
  
  if (!endDate) {
    errors.push('Please select an end date.');
  }
  
  if (!startTime) {
    errors.push('Please select a start time.');
  }
  
  if (!endTime) {
    errors.push('Please select an end time.');
  }
  
  // Quantity validation only for equipment, not facilities
  if (type === 'Equipment') {
    if (!quantityInput || !quantity || parseInt(quantity) < 1) {
      errors.push('Please enter a valid quantity (minimum 1).');
    }
  }
  
  // If there are validation errors, show them and stop submission
  if (errors.length > 0) {
    Swal.fire({
      icon: 'error',
      title: 'Validation Error',
      html: errors.join('<br>'),
      confirmButtonText: 'OK'
    });
    return false;
  }
  
  // Validate time logic
  if (startDate && endDate && startTime && endTime) {
    const now = new Date();
    const bookingStart = new Date(`${startDate}T${startTime}:00`);
    const bookingEnd = new Date(`${endDate}T${endTime}:00`);
    
    // Check if end time is before or equal to start time
    if (bookingEnd <= bookingStart) {
      Swal.fire({
        icon: 'error',
        title: 'Invalid Time Range',
        text: 'End time must be after start time.',
        confirmButtonText: 'OK'
      });
      return false;
    }
    
    // Check if start time is in the past
    if (bookingStart <= now) {
      Swal.fire({
        icon: 'error',
        title: 'Expired Time Slot',
        text: 'Cannot book a time slot that has already started. Start time must be in the future.',
        confirmButtonText: 'OK'
      });
      return false;
    }
    
    // Check if end time is in the past
    if (bookingEnd <= now) {
      Swal.fire({
        icon: 'error',
        title: 'Expired Time Slot',
        text: 'Cannot book expired time slot. End time must be in the future.',
        confirmButtonText: 'OK'
      });
      return false;
    }
    
    // Check maximum hours for facilities
    if (type === 'Facility') {
      const diffMs = bookingEnd - bookingStart;
      const diffHours = diffMs / (1000 * 60 * 60); // Convert milliseconds to hours
      const diffDays = Math.ceil(diffMs / (1000 * 60 * 60 * 24));
      
      if (diffDays === 1) {
        // Single day booking - check hours limit
        if (role === 'student' && diffHours > 4) {
          Swal.fire({
            icon: 'error',
            title: 'Duration Exceeded',
            text: `Students can only book facilities for max 4 hours per day. (Requested: ${diffHours.toFixed(1)} hours)`,
            confirmButtonText: 'OK'
          });
          return false;
        } else if (role === 'faculty' && diffHours > 8) {
          Swal.fire({
            icon: 'error',
            title: 'Duration Exceeded',
            text: `Faculty can only book facilities for max 8 hours per day. (Requested: ${diffHours.toFixed(1)} hours)`,
            confirmButtonText: 'OK'
          });
          return false;
        }
      }
    }
  }
  
  // If all validations pass, submit the form
  this.submit();
});
</script>

<!-- Modern Calendar Modal -->
<div id="calendarModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div class="bg-white rounded-3xl shadow-2xl w-auto max-w-lg p-8 relative">
    <button onclick="closeCalendar()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <div class="flex items-center justify-center mb-6 gap-4">
      <button id="prevMonthBtn" onclick="prevMonth()" class="bg-green-600 text-white p-3 rounded-full shadow-lg hover:bg-green-700">
        <i data-lucide="chevron-left" class="w-5 h-5"></i>
      </button>
      <h2 id="calendarTitle" class="text-2xl font-bold text-green-700"></h2>
      <button id="nextMonthBtn" onclick="nextMonth()" class="bg-green-600 text-white p-3 rounded-full shadow-lg hover:bg-green-700">
        <i data-lucide="chevron-right" class="w-5 h-5"></i>
      </button>
    </div>
    
    <div class="grid grid-cols-7 text-center font-semibold text-gray-600 mb-4">
      <div class="py-2">Su</div><div class="py-2">Mo</div><div class="py-2">Tu</div><div class="py-2">We</div>
      <div class="py-2">Th</div><div class="py-2">Fr</div><div class="py-2">Sa</div>
    </div>
    
    <div id="calendarGrid" class="grid grid-cols-7 gap-2"></div>
    
    <div class="flex justify-between mt-6">
      <button onclick="clearDate()" class="text-blue-500 hover:text-blue-700 font-semibold">Clear</button>
      <button onclick="setToday()" class="text-blue-500 hover:text-blue-700 font-semibold">Today</button>
    </div>
  </div>
</div>

<!-- Modern Time Picker Modal -->
<div id="timeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div class="bg-white rounded-3xl shadow-2xl w-auto max-w-md p-8 relative">
    <button onclick="closeTimePicker()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <h3 class="text-xl font-bold text-green-700 mb-6 text-center">Select Time</h3>
    
    <div class="flex justify-center gap-4 mb-6">
      <div class="text-center">
        <label class="block text-sm font-semibold text-gray-600 mb-2">Hour</label>
        <div id="hourSelector" class="bg-blue-500 text-white px-4 py-2 rounded-lg font-bold text-lg">09</div>
      </div>
      <div class="text-center">
        <label class="block text-sm font-semibold text-gray-600 mb-2">Minute</label>
        <div id="minuteSelector" class="bg-blue-500 text-white px-4 py-2 rounded-lg font-bold text-lg">00</div>
      </div>
      <div class="text-center">
        <label class="block text-sm font-semibold text-gray-600 mb-2">Period</label>
        <div id="periodSelector" class="bg-blue-500 text-white px-4 py-2 rounded-lg font-bold text-lg">am</div>
      </div>
    </div>
    
    <div class="grid grid-cols-4 gap-2 mb-6" id="timeGrid">
      <!-- Time slots will be populated here -->
    </div>
    
    <div class="flex justify-end gap-3">
      <button onclick="closeTimePicker()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">Cancel</button>
      <button onclick="confirmTime()" class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">Confirm</button>
    </div>
  </div>
</div>

<!-- Time Range Picker Modal -->
<div id="timeRangeModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden flex items-center justify-center z-50">
  <div class="bg-white rounded-3xl shadow-2xl w-auto max-w-sm p-8 relative">
    <button onclick="closeTimeRangePicker()" class="absolute top-6 right-6 text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
      <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    
    <h3 class="text-xl font-bold text-gray-800 mb-6 text-center">Select Time Range</h3>
    
    <div class="space-y-4">
      <div class="flex items-center gap-4">
        <div class="flex-1">
          <label class="block text-sm font-semibold text-gray-600 mb-2">From</label>
          <div class="relative">
            <input type="text" id="startTimeInput" class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-gray-50 cursor-pointer" placeholder="1:00 AM" readonly onclick="openTimeDropdown('start')">
            <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400"></i>
          </div>
          <div id="startTimeDropdown" class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-xl shadow-lg hidden max-h-48 overflow-y-auto">
            <!-- Time options will be populated here -->
          </div>
        </div>
        
        <div class="text-gray-500 font-semibold mt-6">to</div>
        
        <div class="flex-1">
          <label class="block text-sm font-semibold text-gray-600 mb-2">To</label>
          <div class="relative">
            <input type="text" id="endTimeInput" class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-gray-50 cursor-pointer" placeholder="2:00 AM" readonly onclick="openTimeDropdown('end')">
            <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400"></i>
          </div>
          <div id="endTimeDropdown" class="absolute z-10 w-full mt-1 bg-white border border-gray-300 rounded-xl shadow-lg hidden max-h-48 overflow-y-auto">
            <!-- Time options will be populated here -->
          </div>
        </div>
      </div>
    </div>
    
    <div class="flex justify-end gap-3 mt-6">
      <button onclick="closeTimeRangePicker()" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">Cancel</button>
      <button onclick="confirmTimeRange()" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">Confirm</button>
    </div>
  </div>
</div>

<script>
lucide.createIcons();

// SweetAlert
<?php if(isset($_SESSION['alert'])): ?>
Swal.fire({
  icon: '<?= $_SESSION['alert']['type'] ?>',
  title: '<?= $_SESSION['alert']['type']==='success'?'Success':'Oops!' ?>',
  html: '<?= $_SESSION['alert']['message'] ?>',
  timer: 4000,
  timerProgressBar: true,
  showConfirmButton: true
});
<?php unset($_SESSION['alert']); endif; ?>

<?php
$equipArray = []; $equipments->data_seek(0);
while($row=$equipments->fetch_assoc()) $equipArray[]=['id'=>$row['id'],'name'=>$row['name']];
$facArray = []; $facilities->data_seek(0);
while($row=$facilities->fetch_assoc()) $facArray[]=['id'=>$row['id'],'name'=>$row['name']];
?>

function showItems() {
  const type = document.getElementById('type').value;
  const itemLabel = document.getElementById('item-label');
  const itemSelect = document.getElementById('item');
  itemSelect.innerHTML = '';
  itemLabel.textContent = type==='Equipment'?'Equipment':'Facility';

  let items = type==='Equipment'?<?= json_encode($equipArray) ?>:<?= json_encode($facArray) ?>;
  items.forEach(i=>{
    let opt=document.createElement('option');
    opt.value=i.id; opt.textContent=i.name;
    itemSelect.appendChild(opt);
  });
}

function loadUsers() {
  const role = document.getElementById('role').value;
  const userSelect = document.getElementById('user_id');
  const departmentField = document.getElementById('department');
  
  userSelect.innerHTML = '<option value="">Select User</option>';
  departmentField.value = '';
  
  if (!role) {
    return;
  }
  
  // Build path that works with URL rewriting
  // Get the current directory path and ensure we use .php extension for API
  const currentPath = window.location.pathname;
  // Remove trailing slash if present, and remove any .php extension that might have been rewritten
  let basePath = currentPath.replace(/\/$/, '').replace(/\.php$/, '');
  basePath = basePath.substring(0, basePath.lastIndexOf('/'));
  
  // Use explicit .php extension for API endpoints (they need the extension)
  const apiUrl = `${basePath}/get_users_by_role.php?role=${encodeURIComponent(role)}`;
  
  console.log('Loading users from:', apiUrl);
  
  fetch(apiUrl, {
    method: 'GET',
    headers: {
      'Accept': 'application/json',
    },
    cache: 'no-cache'
  })
    .then(response => {
      console.log('Response status:', response.status, response.statusText);
      if (!response.ok) {
        return response.text().then(text => {
          console.error('Error response:', text);
          throw new Error(`HTTP error! status: ${response.status}, body: ${text.substring(0, 100)}`);
        });
      }
      const contentType = response.headers.get('content-type');
      if (!contentType || !contentType.includes('application/json')) {
        return response.text().then(text => {
          console.error('Non-JSON response:', text.substring(0, 200));
          throw new Error('Response is not JSON');
        });
      }
      return response.json();
    })
    .then(users => {
      console.log('Users received:', users);
      if (Array.isArray(users) && users.length > 0) {
        users.forEach(user => {
          const option = document.createElement('option');
          option.value = user.id;
          option.textContent = `${user.fname} ${user.lname} (${user.username})`;
          option.dataset.department = user.department || '';
          userSelect.appendChild(option);
        });
        console.log(`Loaded ${users.length} users for role: ${role}`);
      } else {
        console.warn('No users found for role:', role);
        userSelect.innerHTML = '<option value="">No users found</option>';
      }
    })
    .catch(error => {
      console.error('Error loading users:', error);
      userSelect.innerHTML = '<option value="">Error loading users - check console</option>';
    });
}

function updateDepartment() {
  const userSelect = document.getElementById('user_id');
  const departmentField = document.getElementById('department');
  const selectedOption = userSelect.options[userSelect.selectedIndex];
  
  if (selectedOption && selectedOption.dataset.department) {
    departmentField.value = selectedOption.dataset.department;
  } else {
    departmentField.value = '';
  }
}

// Modern Date-Time Picker Variables
let currentCalendarMonth, currentCalendarYear;
let currentDateField = null;
let currentTimeField = null;
let selectedHour = 9;
let selectedMinute = 0;
let selectedPeriod = 'am';
let selectedStartDate = null;
let selectedEndDate = null;
let selectedStartTime = null;
let selectedEndTime = null;
let currentTimeRangeType = null;

function updateFormFields() {
  const role = document.getElementById('role').value;
  const type = document.getElementById('type').value;
  const duration = document.getElementById('duration').value;
  const container = document.getElementById('date-time-fields');
  container.innerHTML = '';

  if (type === 'Facility') {
    if (duration === 'one') {
      container.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Date</label>
            <div class="relative">
              <input type="text" id="start_date_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="03/10/2025" readonly onclick="openDateRangePicker('start_date')">
              <input type="hidden" name="start_date" id="start_date_hidden">
              <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Date</label>
            <div class="relative">
              <input type="text" id="end_date_display" class="w-full border rounded-lg p-3 bg-gray-200 cursor-not-allowed" placeholder="Auto-synced with start date" readonly disabled>
              <input type="hidden" name="end_date" id="end_date_hidden">
              <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Time</label>
            <div class="relative">
              <input type="text" id="start_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('start')">
              <input type="hidden" name="start_time" id="start_time_hidden" required>
              <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Time</label>
            <div class="relative">
              <input type="text" id="end_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('end')">
              <input type="hidden" name="end_time" id="end_time_hidden" required>
              <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
        </div>`;
    } else {
      container.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Date</label>
            <div class="relative">
              <input type="text" id="start_date_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="03/10/2025" readonly onclick="openDateRangePicker('start_date')">
              <input type="hidden" name="start_date" id="start_date_hidden">
              <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Date</label>
            <div class="relative">
              <input type="text" id="end_date_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="06/10/2025" readonly onclick="openDateRangePicker('end_date')">
              <input type="hidden" name="end_date" id="end_date_hidden">
              <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Time</label>
            <div class="relative">
              <input type="text" id="start_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('start')">
              <input type="hidden" name="start_time" id="start_time_hidden" required>
              <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Time</label>
            <div class="relative">
              <input type="text" id="end_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('end')">
              <input type="hidden" name="end_time" id="end_time_hidden" required>
              <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
        </div>`;
    }
  } else { // Equipment
    if (duration === 'one') {
      container.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Date</label>
            <div class="relative">
              <input type="text" id="start_date_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="03/10/2025" readonly onclick="openDateRangePicker('start_date')">
              <input type="hidden" name="start_date" id="start_date_hidden">
              <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Date</label>
            <div class="relative">
              <input type="text" id="end_date_display" class="w-full border rounded-lg p-3 bg-gray-200 cursor-not-allowed" placeholder="Auto-synced with start date" readonly disabled>
              <input type="hidden" name="end_date" id="end_date_hidden">
              <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Time</label>
            <div class="relative">
              <input type="text" id="start_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('start')">
              <input type="hidden" name="start_time" id="start_time_hidden" required>
              <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Time</label>
            <div class="relative">
              <input type="text" id="end_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('end')">
              <input type="hidden" name="end_time" id="end_time_hidden" required>
              <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
            </div>
          </div>
        </div>`;
    // append quantity + availability for equipment
    container.innerHTML += `
      <div class="mt-2">
        <label class="font-semibold">Quantity</label>
        <div class="flex items-center gap-3">
          <input type="number" min="1" id="quantity_input" name="quantity" value="1" class="w-32 border rounded-lg p-3 bg-gray-50" required>
          <div id="availability_text" class="text-sm text-gray-600">Available: -</div>
        </div>
      </div>`;
    } else {
      // Allow faculty multi-day equipment walk-ins; render the same fields
      {
        container.innerHTML = `
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label class="font-semibold">Start Date</label>
              <div class="relative">
                <input type="text" id="start_date_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="03/10/2025" readonly onclick="openDateRangePicker('start_date')">
                <input type="hidden" name="start_date" id="start_date_hidden" required>
                <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
              </div>
            </div>
            <div class="space-y-1">
              <label class="font-semibold">End Date</label>
              <div class="relative">
                <input type="text" id="end_date_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="06/10/2025" readonly onclick="openDateRangePicker('end_date')">
                <input type="hidden" name="end_date" id="end_date_hidden" required>
                <i data-lucide="calendar" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
              </div>
            </div>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label class="font-semibold">Start Time</label>
              <div class="relative">
                <input type="text" id="start_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('start')">
                <input type="hidden" name="start_time" id="start_time_hidden">
                <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
              </div>
            </div>
            <div class="space-y-1">
              <label class="font-semibold">End Time</label>
              <div class="relative">
                <input type="text" id="end_time_display" class="w-full border rounded-lg p-3 bg-gray-50 cursor-pointer" placeholder="--:-- --" readonly onclick="openTimeRangePicker('end')">
                <input type="hidden" name="end_time" id="end_time_hidden">
                <i data-lucide="clock" class="absolute right-3 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400 pointer-events-none"></i>
              </div>
            </div>
          </div>`;
      // append quantity + availability for equipment
      container.innerHTML += `
        <div class="mt-2">
          <label class="font-semibold">Quantity</label>
          <div class="flex items-center gap-3">
            <input type="number" min="1" id="quantity_input" name="quantity" value="1" class="w-32 border rounded-lg p-3 bg-gray-50" required>
            <div id="availability_text" class="text-sm text-gray-600">Available: -</div>
          </div>
        </div>`;
      }
    }
  }
  
  // Re-initialize Lucide icons
  lucide.createIcons();

    // Auto-populate today's date for one day bookings
    if (duration === 'one') {
    setTimeout(() => {
      const today = new Date();
      const formattedDate = today.toISOString().split('T')[0];
      const displayDate = `${String(today.getDate()).padStart(2, '0')}/${String(today.getMonth() + 1).padStart(2, '0')}/${today.getFullYear()}`;
      
      const startDateDisplay = document.getElementById('start_date_display');
      const startDateHidden = document.getElementById('start_date_hidden');
      const endDateDisplay = document.getElementById('end_date_display');
      const endDateHidden = document.getElementById('end_date_hidden');
      
      if (startDateDisplay && startDateHidden) {
        startDateDisplay.value = displayDate;
        startDateHidden.value = formattedDate;
      }
      if (endDateDisplay && endDateHidden) {
        endDateDisplay.value = displayDate;
        endDateHidden.value = formattedDate;
      }
    }, 100);
    setTimeout(function(){ try{ fetchAvailability(); }catch(e){} }, 300);
  // re-bind availability listeners for the newly created form controls
  bindAvailabilityListeners();
  }
}

// Event listeners
document.getElementById('type').addEventListener('change', () => {
  showItems();
  updateFormFields();
});
document.getElementById('duration').addEventListener('change', () => {
  updateFormFields();
  // If switching to 'one' (Within the Day), sync end date with start date
  const duration = document.getElementById('duration').value;
  if (duration === 'one') {
    const startDateDisplay = document.getElementById('start_date_display');
    const startDateHidden = document.getElementById('start_date_hidden');
    const endDateDisplay = document.getElementById('end_date_display');
    const endDateHidden = document.getElementById('end_date_hidden');
    
    if (startDateDisplay && startDateHidden && endDateDisplay && endDateHidden) {
      endDateDisplay.value = startDateDisplay.value;
      endDateHidden.value = startDateHidden.value;
    }
  }
});
document.getElementById('role').addEventListener('change', () => {
  loadUsers();
  updateFormFields();
});
document.getElementById('user_id').addEventListener('change', updateDepartment);

// Initial load
document.addEventListener('DOMContentLoaded', () => {
  showItems();
  loadUsers();
  updateFormFields();
    // Bind change handlers to update availability when relevant fields change
    setTimeout(() => {
      const itemEl = document.getElementById('item');
      const startDate = document.getElementById('start_date_hidden');
      const endDate = document.getElementById('end_date_hidden');
      const startTime = document.getElementById('start_time_hidden');
      const endTime = document.getElementById('end_time_hidden');
      const qty = document.getElementById('quantity_input');
      if (itemEl) itemEl.addEventListener('change', fetchAvailability);
      [startDate,endDate,startTime,endTime].forEach(el=>{ if(el) el.addEventListener('change', fetchAvailability); });
      if (qty) qty.addEventListener('input', onQuantityInput);
    }, 300);
});

function onQuantityInput(e){
  const val = parseInt(e.target.value) || 1;
  // enforce min 1
  if (val < 1) e.target.value = 1;
  // Optionally: enforce max from last fetched max_allowed
  if (window._lastMaxAllowed && val > window._lastMaxAllowed) {
    e.target.value = window._lastMaxAllowed;
    Swal.fire('Info','Quantity adjusted to available maximum: '+window._lastMaxAllowed,'info');
  }
}

function fetchAvailability(){
  const itemEl = document.getElementById('item');
  const startDate = document.getElementById('start_date_hidden');
  const endDate = document.getElementById('end_date_hidden');
  const startTime = document.getElementById('start_time_hidden');
  const endTime = document.getElementById('end_time_hidden');
  const availText = document.getElementById('availability_text');
  if (!itemEl || !startDate || !startTime || !endTime || !availText) return;
  const item = itemEl.value; const from = startDate.value; const to = endDate.value || from;
  // provide default times if user hasn't selected specific times yet
  const st = startTime.value || '09:00';
  const et = endTime.value || '17:00';
  if (!item || !from) return;
  
  // Build path that works with URL rewriting
  // Get current path and replace add-booking (with or without .php) with availability.php
  const currentPath = window.location.pathname;
  // Remove .php if present (due to URL rewriting), then replace add-booking with availability.php
  let basePath = currentPath.replace(/\/$/, '').replace(/add-booking(\.php)?$/, '');
  // Ensure we use .php extension explicitly for API endpoints
  const endpoint = window.location.origin + basePath + 'availability.php';
  
  // show a quick loading hint while waiting for response
  availText.textContent = 'Available: loading...';
  // construct full URL for debugging
  const fullUrl = `${endpoint}?action=availability&item=${encodeURIComponent(item)}&from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&start_time=${encodeURIComponent(st)}&end_time=${encodeURIComponent(et)}`;
  // debug: log the URL and current hidden field values
  console.debug('fetchAvailability ->', { fullUrl, item, from, to, start_time: st, end_time: et, start_hidden: startDate.value, start_time_hidden: startTime.value, end_time_hidden: endTime.value });
  fetch(fullUrl, {
    method: 'GET',
    headers: {
      'Accept': 'application/json',
    },
    cache: 'no-cache'
  })
    .then(response => {
      if (!response.ok) {
        return response.text().then(text => {
          console.error('Availability HTTP error:', response.status, text.substring(0, 200));
          throw new Error(`HTTP ${response.status}: ${text.substring(0, 100)}`);
        });
      }
      const contentType = response.headers.get('content-type');
      if (!contentType || !contentType.includes('application/json')) {
        return response.text().then(text => {
          console.error('Availability non-JSON response:', text.substring(0, 200));
          throw new Error('Response is not JSON');
        });
      }
      return response.json();
    })
    .then(data=>{
      console.log('Availability data received:', data);
      if (!data || !data.success) {
        console.warn('Availability endpoint returned no data or error', data && data.message);
        // show error + endpoint for quick debugging (client-side only)
        availText.textContent = 'Available: error';
        const debugInfo = data && data.message ? ` (${data.message})` : '';
        console.debug('Availability debug:', fullUrl, debugInfo, data);
        window._lastMaxAllowed = 0;
        return;
      }
      // show both available stock and the computed max allowed for this user
      availText.textContent = `Available: ${data.available} (Tier cap: ${data.tierCap}) — Max allowed: ${data.max_allowed}`;
      window._lastMaxAllowed = data.max_allowed;
      const qty = document.getElementById('quantity_input');
      const submitBtn = document.querySelector('form button[type="submit"]');
      if (qty) {
        qty.max = data.max_allowed;
        if (parseInt(qty.value) > data.max_allowed) {
          qty.value = Math.max(1, data.max_allowed);
        }
      }
      // disable submit when nothing available
      if (submitBtn) {
        submitBtn.disabled = (data.max_allowed <= 0);
        submitBtn.classList.toggle('opacity-50', data.max_allowed <= 0);
      }
    })
  .catch(err=>{ 
    console.error('Failed to fetch availability:', err); 
    availText.textContent = 'Available: -'; 
    window._lastMaxAllowed = 0; 
  });
}

// Ensure listeners are attached whenever updateFormFields re-renders inputs
function bindAvailabilityListeners(){
  try{
    const itemEl = document.getElementById('item');
    const startDate = document.getElementById('start_date_hidden');
    const endDate = document.getElementById('end_date_hidden');
    const startTime = document.getElementById('start_time_hidden');
    const endTime = document.getElementById('end_time_hidden');
    const qty = document.getElementById('quantity_input');
    if (itemEl) {
      itemEl.removeEventListener('change', fetchAvailability);
      itemEl.addEventListener('change', fetchAvailability);
    }
    [startDate,endDate,startTime,endTime].forEach(el=>{
      if(el){ el.removeEventListener('change', fetchAvailability); el.addEventListener('change', fetchAvailability); }
    });
    if (qty){ qty.removeEventListener('input', onQuantityInput); qty.addEventListener('input', onQuantityInput); }
  }catch(e){ console.debug('bindAvailabilityListeners failed', e); }
}

// Calendar Functions
function openCalendar(fieldName) {
  currentDateField = fieldName;
  const today = new Date();
  currentCalendarMonth = today.getMonth();
  currentCalendarYear = today.getFullYear();
  renderCalendar();
  document.getElementById('calendarModal').classList.remove('hidden');
}

function closeCalendar() {
  document.getElementById('calendarModal').classList.add('hidden');
  currentDateField = null;
}

function renderCalendar() {
  const title = document.getElementById('calendarTitle');
  const grid = document.getElementById('calendarGrid');
  grid.innerHTML = '';
  
  const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
    'July', 'August', 'September', 'October', 'November', 'December'];
  title.textContent = `${monthNames[currentCalendarMonth]} ${currentCalendarYear}`;
  
  const firstDay = new Date(currentCalendarYear, currentCalendarMonth, 1).getDay();
  const daysInMonth = new Date(currentCalendarYear, currentCalendarMonth + 1, 0).getDate();
  const today = new Date();
  
  // Empty slots for days before the first day of the month
  for (let i = 0; i < firstDay; i++) {
    const emptyDiv = document.createElement('div');
    grid.appendChild(emptyDiv);
  }
  
  // Days of the month
  for (let day = 1; day <= daysInMonth; day++) {
    const dayDiv = document.createElement('div');
    dayDiv.textContent = day;
    dayDiv.className = 'p-3 rounded-xl text-center cursor-pointer font-semibold transition-all duration-300 hover:bg-green-600 hover:text-white';
    
    const currentDate = new Date(currentCalendarYear, currentCalendarMonth, day);
    const isToday = currentDate.toDateString() === today.toDateString();
    const isPast = currentDate < today.setHours(0,0,0,0);
    
    if (isToday) {
      dayDiv.classList.add('bg-blue-500', 'text-white');
    } else if (isPast) {
      dayDiv.classList.add('text-gray-400', 'cursor-not-allowed');
      dayDiv.onclick = null;
    } else {
      dayDiv.onclick = () => selectDate(day);
    }
    
    if (!isPast) {
      dayDiv.onclick = () => selectDate(day);
    }
    
    grid.appendChild(dayDiv);
  }
}

function selectDate(day) {
  const selectedDate = new Date(currentCalendarYear, currentCalendarMonth, day);
  // Fix: Use local date formatting instead of UTC to avoid timezone shift
  const formattedDate = `${currentCalendarYear}-${String(currentCalendarMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
  const displayDate = `${String(day).padStart(2, '0')}/${String(currentCalendarMonth + 1).padStart(2, '0')}/${currentCalendarYear}`;
  
  // Get the clicked element safely
  const clickedElement = event ? event.target : null;
  // Only set the currently-opened date field (currentDateField)
  if (!currentDateField) {
    // nothing to set
    return;
  }
  const displayField = document.getElementById(currentDateField + '_display');
  const hiddenField = document.getElementById(currentDateField + '_hidden');
  if (displayField) displayField.value = displayDate;
  if (hiddenField) hiddenField.value = formattedDate;

  // If duration is 'one' and we're setting start_date, also set end date to same
  try {
    const duration = document.getElementById('duration').value;
    if (duration === 'one' && currentDateField === 'start_date') {
      const endDisplay = document.getElementById('end_date_display');
      const endHidden = document.getElementById('end_date_hidden');
      if (endDisplay) endDisplay.value = displayDate;
      if (endHidden) endHidden.value = formattedDate;
    }
  } catch(e) {}

  // Close calendar and refresh availability
  closeCalendar();
  setTimeout(function(){ try{ fetchAvailability(); }catch(e){} }, 80);
}

function resetDateSelection() {
  selectedStartDate = null;
  selectedEndDate = null;
}

function prevMonth() {
  currentCalendarMonth--;
  if (currentCalendarMonth < 0) {
    currentCalendarMonth = 11;
    currentCalendarYear--;
  }
  renderCalendar();
}

function nextMonth() {
  currentCalendarMonth++;
  if (currentCalendarMonth > 11) {
    currentCalendarMonth = 0;
    currentCalendarYear++;
  }
  renderCalendar();
}

function clearDate() {
  if (currentDateField) {
    const d = document.getElementById(`${currentDateField}_display`);
    const h = document.getElementById(`${currentDateField}_hidden`);
    if (d) d.value = '';
    if (h) h.value = '';
  }
  closeCalendar();
  setTimeout(function(){ try{ fetchAvailability(); }catch(e){} }, 80);
}

function setToday() {
  const today = new Date();
  const formattedDate = today.toISOString().split('T')[0];
  const displayDate = `${String(today.getDate()).padStart(2, '0')}/${String(today.getMonth() + 1).padStart(2, '0')}/${today.getFullYear()}`;
  
  if (currentDateField) {
    const d = document.getElementById(`${currentDateField}_display`);
    const h = document.getElementById(`${currentDateField}_hidden`);
    if (d) d.value = displayDate;
    if (h) h.value = formattedDate;
    // If duration is "one day" and we're setting start date, also set end date
    try {
      const duration = document.getElementById('duration').value;
      if (duration === 'one' && currentDateField === 'start_date') {
        const ed = document.getElementById('end_date_display');
        const eh = document.getElementById('end_date_hidden');
        if (ed) ed.value = displayDate;
        if (eh) eh.value = formattedDate;
      }
    } catch(e) {}
  }
  closeCalendar();
}

// Time Picker Functions
function openTimePicker(fieldName) {
  currentTimeField = fieldName;
  selectedHour = 9;
  selectedMinute = 0;
  selectedPeriod = 'am';
  updateTimeDisplay();
  generateTimeGrid();
  document.getElementById('timeModal').classList.remove('hidden');
}

function closeTimePicker() {
  document.getElementById('timeModal').classList.add('hidden');
  currentTimeField = null;
}

function updateTimeDisplay() {
  document.getElementById('hourSelector').textContent = String(selectedHour).padStart(2, '0');
  document.getElementById('minuteSelector').textContent = String(selectedMinute).padStart(2, '0');
  document.getElementById('periodSelector').textContent = selectedPeriod;
}

function generateTimeGrid() {
  const grid = document.getElementById('timeGrid');
  grid.innerHTML = '';
  
  // Generate time slots from 7:30 AM to 5:30 PM
  const times = [
    '07:30', '08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00',
    '11:30', '12:00', '12:30', '13:00', '13:30', '14:00', '14:30', '15:00',
    '15:30', '16:00', '16:30', '17:00', '17:30'
  ];
  
  times.forEach(time => {
    const [hour, minute] = time.split(':');
    const hour24 = parseInt(hour);
    const hour12 = hour24 > 12 ? hour24 - 12 : (hour24 == 0 ? 12 : hour24);
    const period = hour24 >= 12 ? 'PM' : 'AM';
    const displayTime = `${hour12}:${minute} ${period}`;

    const timeDiv = document.createElement('div');
    timeDiv.textContent = displayTime;
    timeDiv.className = 'p-2 text-center rounded-lg cursor-pointer font-semibold transition-all hover:bg-green-600 hover:text-white border border-gray-200';

    // Disable slot if start_date is today and slot is less than 1 hour from now
    let disabled = false;
    try {
      const startHidden = document.getElementById('start_date_hidden');
      if (startHidden && startHidden.value) {
        const selDate = new Date(startHidden.value + 'T00:00:00');
        const now = new Date();
        if (selDate.toDateString() === now.toDateString()) {
          const slotDt = new Date(now.getFullYear(), now.getMonth(), now.getDate(), hour24, parseInt(minute));
          const minAllowed = new Date(now.getTime() + (60 * 60 * 1000)); // now + 1 hour
          if (slotDt < minAllowed) disabled = true;
        }
      }
    } catch (e) { /* ignore */ }

    if (disabled && !isAdminUser) {
      timeDiv.classList.add('text-gray-400', 'cursor-not-allowed', 'opacity-60');
    } else {
      timeDiv.onclick = () => selectTimeSlot(time);
    }

    grid.appendChild(timeDiv);
  });
}

function selectTimeSlot(time) {
  const [hour, minute] = time.split(':');
  selectedHour = parseInt(hour);
  selectedMinute = parseInt(minute);
  selectedPeriod = selectedHour >= 12 ? 'PM' : 'AM';
  updateTimeDisplay();
}

function confirmTime() {
  if (currentTimeField) {
    const displayTime = `${String(selectedHour > 12 ? selectedHour - 12 : (selectedHour == 0 ? 12 : selectedHour)).padStart(2, '0')}:${String(selectedMinute).padStart(2, '0')} ${selectedPeriod}`;
    const hiddenTime = `${String(selectedHour).padStart(2, '0')}:${String(selectedMinute).padStart(2, '0')}`;
    
    document.getElementById(`${currentTimeField}_display`).value = displayTime;
    document.getElementById(`${currentTimeField}_hidden`).value = hiddenTime;
  }
  closeTimePicker();
  setTimeout(function(){ try{ fetchAvailability(); }catch(e){} },80);
}

// Date Range Picker Functions
function openDateRangePicker(fieldName) {
  // Check if this is end_date and duration is 'one' (Within the Day)
  const duration = document.getElementById('duration').value;
  if (fieldName === 'end_date' && duration === 'one') {
    // Don't allow editing end date for within the day bookings
    return;
  }
  
  // Remember which date field opened the calendar so selectDate can set it
  currentDateField = fieldName || null;
  const today = new Date();
  currentCalendarMonth = today.getMonth();
  currentCalendarYear = today.getFullYear();
  renderCalendar();
  document.getElementById('calendarModal').classList.remove('hidden');
}

// Time Range Picker Functions
function openTimeRangePicker(type) {
  currentTimeRangeType = type;
  populateTimeDropdowns();
  document.getElementById('timeRangeModal').classList.remove('hidden');
}

function closeTimeRangePicker() {
  document.getElementById('timeRangeModal').classList.add('hidden');
  document.getElementById('startTimeDropdown').classList.add('hidden');
  document.getElementById('endTimeDropdown').classList.add('hidden');
  currentTimeRangeType = null;
}

function populateTimeDropdowns() {
  // Only show times from 7:30 AM to 5:30 PM
  const times = [
    '7:30 AM', '8:00 AM', '8:30 AM', '9:00 AM', '9:30 AM', '10:00 AM', '10:30 AM', '11:00 AM',
    '11:30 AM', '12:00 PM', '12:30 PM', '1:00 PM', '1:30 PM', '2:00 PM', '2:30 PM', '3:00 PM',
    '3:30 PM', '4:00 PM', '4:30 PM', '5:00 PM', '5:30 PM'
  ];
  
  const startDropdown = document.getElementById('startTimeDropdown');
  const endDropdown = document.getElementById('endTimeDropdown');
  const startDate = document.getElementById('start_date_hidden')?.value;
  const endDate = document.getElementById('end_date_hidden')?.value || startDate;
  const now = new Date();
  
  startDropdown.innerHTML = '';
  endDropdown.innerHTML = '';
  
  times.forEach(time => {
    const time24 = convertTo24Hour(time);
    
    // For start time, disable expired slots when date is today
    const startOption = document.createElement('div');
    let isStartExpired = false;
    
    if (startDate) {
      const isToday = new Date(startDate).toDateString() === now.toDateString();
      if (isToday) {
        const bookingStart = new Date(`${startDate}T${time24}:00`);
        isStartExpired = bookingStart <= now;
      }
    }
    
    if (isStartExpired) {
      startOption.className = 'px-4 py-2 text-gray-400 cursor-not-allowed text-sm opacity-50';
      startOption.textContent = time + ' (Expired)';
    } else {
      startOption.className = 'px-4 py-2 hover:bg-blue-50 cursor-pointer text-sm';
      startOption.textContent = time;
      startOption.onclick = () => selectTimeFromDropdown('start', time);
    }
    startDropdown.appendChild(startOption);
    
    // For end time, disable expired slots
    const endOption = document.createElement('div');
    let isEndExpired = false;
    
    if (endDate) {
      const bookingEnd = new Date(`${endDate}T${time24}:00`);
      isEndExpired = bookingEnd <= now;
    }
    
    if (isEndExpired) {
      endOption.className = 'px-4 py-2 text-gray-400 cursor-not-allowed text-sm opacity-50';
      endOption.textContent = time + ' (Expired)';
    } else {
      endOption.className = 'px-4 py-2 hover:bg-blue-50 cursor-pointer text-sm';
      endOption.textContent = time;
      endOption.onclick = () => selectTimeFromDropdown('end', time);
    }
    endDropdown.appendChild(endOption);
  });
}

function openTimeDropdown(type) {
  const dropdown = document.getElementById(`${type}TimeDropdown`);
  const otherDropdown = document.getElementById(`${type === 'start' ? 'end' : 'start'}TimeDropdown`);
  
  // Close other dropdown
  otherDropdown.classList.add('hidden');
  
  // Toggle current dropdown
  dropdown.classList.toggle('hidden');
}

function selectTimeFromDropdown(type, time) {
  // Validate expired time slots
  const startDate = document.getElementById('start_date_hidden')?.value;
  const endDate = document.getElementById('end_date_hidden')?.value || startDate;
  const now = new Date();
  const time24 = convertTo24Hour(time);
  
  if (type === 'start' && startDate) {
    const bookingStart = new Date(`${startDate}T${time24}:00`);
    
    if (bookingStart <= now) {
      Swal.fire({
        icon: 'error',
        title: 'Expired Time Slot',
        text: 'Cannot book a time slot that has already started. Please select a future time.',
        confirmButtonText: 'OK'
      });
      return;
    }
  }
  
  if (endDate && type === 'end') {
    const bookingEnd = new Date(`${endDate}T${time24}:00`);
    
    if (bookingEnd <= now) {
      Swal.fire({
        icon: 'error',
        title: 'Expired Time Slot',
        text: 'Cannot book expired time slot. Please select a future time.',
        confirmButtonText: 'OK'
      });
      return;
    }
  }
  
  if (type === 'start') {
    selectedStartTime = time;
    document.getElementById('startTimeInput').value = time;
  } else {
    selectedEndTime = time;
    document.getElementById('endTimeInput').value = time;
  }
  
  document.getElementById(`${type}TimeDropdown`).classList.add('hidden');
}

function confirmTimeRange() {
  if (selectedStartTime && selectedEndTime) {
    // Convert to 24-hour format for hidden inputs
    const startTime24 = convertTo24Hour(selectedStartTime);
    const endTime24 = convertTo24Hour(selectedEndTime);
    
    // Update the form fields
    document.getElementById('start_time_display').value = selectedStartTime;
    document.getElementById('end_time_display').value = selectedEndTime;
    document.getElementById('start_time_hidden').value = startTime24;
    document.getElementById('end_time_hidden').value = endTime24;
    
    closeTimeRangePicker();
    // update availability after time selection
    setTimeout(function(){ try{ fetchAvailability(); }catch(e){} }, 80);
  } else {
    Swal.fire('Error', 'Please select both start and end times', 'error');
  }
}

function convertTo24Hour(time12h) {
  const [time, modifier] = time12h.split(' ');
  let [hours, minutes] = time.split(':');
  
  if (hours === '12') {
    hours = '00';
  }
  
  if (modifier === 'PM') {
    hours = parseInt(hours, 10) + 12;
  }
  
  return `${String(hours).padStart(2, '0')}:${minutes}`;
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
  const startDropdown = document.getElementById('startTimeDropdown');
  const endDropdown = document.getElementById('endTimeDropdown');
  const startInput = document.getElementById('startTimeInput');
  const endInput = document.getElementById('endTimeInput');
  
  if (startDropdown && startInput && !startInput.contains(event.target) && !startDropdown.contains(event.target)) {
    startDropdown.classList.add('hidden');
  }
  
  if (endDropdown && endInput && !endInput.contains(event.target) && !endDropdown.contains(event.target)) {
    endDropdown.classList.add('hidden');
  }
});

// Fix potential issues with hosted environment
document.addEventListener('DOMContentLoaded', function() {
  // Ensure all required elements exist before binding events
  const datePicker = document.getElementById('slotDatePicker');
  if (datePicker) {
    datePicker.addEventListener('change', function() {
      generateTimeSlots();
      loadBookedSlots();
    });
  }
  
  // Initialize form fields
  setTimeout(() => {
    if (typeof updateFormFields === 'function') {
      updateFormFields();
    }
  }, 100);
});
</script>

</body>
</html>

