<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = $_POST['id'];
    // Align with form field names in admin/event.php
    $name        = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    // Determine duration implicitly based on presence of date_from/date_to
    $date_from   = $_POST['date_from'] ?? null;
    $date_to     = $_POST['date_to'] ?? null;
    $date        = null; // single-day not currently provided by form
    $start_time  = $_POST['time_start'] ?? null;
    $end_time    = $_POST['time_end'] ?? null;
    $grade_level = $_POST['grade_level'] ?? '';
    $event_type  = $_POST['event_type'] ?? '';
    // Auto compute status
    $now = new DateTime();
    $startDate = $date_from ?: $date_to;
    $endDate   = $date_to ?: $date_from;
    $startDateTime = $startDate ? new DateTime($startDate . ' ' . ($start_time ?: '00:00:00')) : null;
    $endDateTime   = $endDate ? new DateTime($endDate . ' ' . ($end_time ?: '23:59:59')) : null;
    if ($startDateTime && $endDateTime) {
        if ($now < $startDateTime) { $status = 'Upcoming'; }
        else if ($now > $endDateTime) { $status = 'Completed'; }
        else { $status = 'Ongoing'; }
    } else { $status = 'Upcoming'; }

    // Handle file upload (image saved as event ID + extension)
    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "../uploads/events/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            $targetFile = $targetDir . $id . "." . $ext;

            // Remove old images with same ID but different extension
            foreach ($allowed as $oldExt) {
                $oldFile = $targetDir . $id . "." . $oldExt;
                if (file_exists($oldFile)) unlink($oldFile);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                // Store full relative path to match add flow
                $image = "../uploads/events/" . $id . "." . $ext;
            }
        }
    }

    // Begin transactional update to handle facilities/equipment safely
    $conn->begin_transaction();
    try {
        // Prevent double booking on edit: check overlap for selected facilities excluding this event
        if (!empty($_POST['facility_id'])) {
            $newStartDate = $date_from ?: $date_to;
            $newEndDate   = $date_to ?: $date_from;

            foreach ($_POST['facility_id'] as $facId) {
                $sqlCheck = "
                    SELECT e.id
                    FROM event e
                    INNER JOIN event_facilities ef ON e.id = ef.event_id
                    WHERE ef.facility_id = ?
                      AND e.id <> ?
                      AND NOT (
                          COALESCE(e.date_to, e.date_from, e.date) < ?
                          OR COALESCE(e.date_from, e.date) > ?
                      )
                      AND (
                          (? IS NULL OR ? IS NULL)
                          OR (e.start_time IS NULL OR e.end_time IS NULL)
                          OR NOT (e.end_time <= ? OR e.start_time >= ?)
                      )
                ";
                $stmtCheck = $conn->prepare($sqlCheck);
                $stmtCheck->bind_param(
                    "iissssss",
                    $facId, $id,
                    $newStartDate, $newEndDate,
                    $start_time, $end_time,
                    $start_time, $end_time
                );
                $stmtCheck->execute();
                $stmtCheck->store_result();
                if ($stmtCheck->num_rows > 0) {
                    throw new Exception("Facility is already booked for the selected date/time.");
                }
                $stmtCheck->close();
            }
        }

        // Ensure extras column exists
        $conn->query("ALTER TABLE event ADD COLUMN IF NOT EXISTS extras TEXT NULL");

        // Update the core event record
        $sql = "UPDATE event 
                SET name=?, description=?, date=NULL, date_from=?, date_to=?, 
                    start_time=?, end_time=?, grade_level=?, event_type=?, status=?, department=?, program=?, image=IFNULL(?, image)
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $department = $_POST['department'] ?? 'all';
        $program = $_POST['program'] ?? 'all';
        $stmt->bind_param(
            "ssssssssssssi",
            $name, $description, $date_from, $date_to, $start_time, $end_time,
            $grade_level, $event_type, $status, $department, $program, $image, $id
        );
        if (!$stmt->execute()) {
            throw new Exception("Error updating event: " . $stmt->error);
        }
        $stmt->close();

        // Build extras from POST and uploads
        $extras = [
            'card_subtitle' => $_POST['card_subtitle'] ?? '',
            'cta_text' => $_POST['cta_text'] ?? '',
            'cta_link' => $_POST['cta_link'] ?? '',
            'location' => $_POST['location'] ?? '',
            'organizer' => $_POST['organizer'] ?? '',
            'speakers' => $_POST['speakers'] ?? '',
            'highlights' => $_POST['highlights'] ?? '',
            'card_image' => null,
            'banner_image' => null,
        ];

        // Load previous extras to preserve images if not re-uploaded
        $prevExtras = null;
        $getPrev = $conn->prepare("SELECT extras FROM event WHERE id=?");
        $getPrev->bind_param("i", $id);
        $getPrev->execute();
        $getPrev->bind_result($prevExtrasJson);
        $getPrev->fetch();
        $getPrev->close();
        if ($prevExtrasJson) {
            $decoded = json_decode($prevExtrasJson, true);
            if (is_array($decoded)) {
                $extras['card_image'] = $decoded['card_image'] ?? null;
                $extras['banner_image'] = $decoded['banner_image'] ?? null;
            }
        }

        // Upload new images if provided
        $targetDir = "../uploads/events/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        if (!empty($_FILES['card_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['card_image']['name'], PATHINFO_EXTENSION));
            $cardName = $id . "_card." . $ext;
            if (move_uploaded_file($_FILES['card_image']['tmp_name'], $targetDir . $cardName)) {
                $extras['card_image'] = "../uploads/events/" . $cardName;
            }
        }
        if (!empty($_FILES['banner_image']['name'])) {
            $ext = strtolower(pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION));
            $bannerName = $id . "_banner." . $ext;
            if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $targetDir . $bannerName)) {
                $extras['banner_image'] = "../uploads/events/" . $bannerName;
            }
        }

        $extrasJson = json_encode($extras);
        $updExtras = $conn->prepare("UPDATE event SET extras=? WHERE id=?");
        $updExtras->bind_param("si", $extrasJson, $id);
        $updExtras->execute();
        $updExtras->close();

        // Replace facilities
        $delFac = $conn->prepare("DELETE FROM event_facilities WHERE event_id = ?");
        $delFac->bind_param("i", $id);
        $delFac->execute();
        $delFac->close();

        if (!empty($_POST['facility_id'])) {
            foreach ($_POST['facility_id'] as $facId) {
                $insFac = $conn->prepare("INSERT INTO event_facilities (event_id, facility_id) VALUES (?, ?)");
                $insFac->bind_param("ii", $id, $facId);
                $insFac->execute();
                $insFac->close();
            }
        }

        // Replace allocations (no stock mutation; we validate window availability)
        $delEq = $conn->prepare("DELETE FROM event_equipment WHERE event_id = ?");
        $delEq->bind_param("i", $id);
        $delEq->execute();
        $delEq->close();

        if (!empty($_POST['equipment_ids'])) {
            foreach ($_POST['equipment_ids'] as $eqId) {
                $qty = isset($_POST['equipment_qty'][$eqId]) ? (int)$_POST['equipment_qty'][$eqId] : 1;

                // Validate time-window availability excluding this event
                $baseStock = 0;
                $c = $conn->prepare("SELECT quantity FROM equipment WHERE id = ?");
                $c->bind_param("i", $eqId);
                $c->execute();
                $c->bind_result($baseStock);
                $c->fetch();
                $c->close();

                $sumEv = 0;
                $sqlSumEv = "SELECT COALESCE(SUM(ee.quantity),0) AS total FROM event_equipment ee JOIN event ev ON ev.id=ee.event_id WHERE ee.equipment_id=? AND ev.id <> ? AND NOT (COALESCE(NULLIF(ev.date_to,'0000-00-00'), ev.date_from) < ? OR ev.date_from > ?) AND (((? IS NOT NULL AND ? IS NOT NULL) AND (ev.start_time IS NOT NULL AND ev.end_time IS NOT NULL) AND NOT (ev.end_time <= ? OR ev.start_time >= ?)) OR (? IS NULL OR ? IS NULL OR ev.start_time IS NULL OR ev.end_time IS NULL))";
                $s1 = $conn->prepare($sqlSumEv);
                $windowStart = !empty($date_from) ? $date_from : $date_to;
                $windowEnd   = !empty($date_to) ? $date_to : $date_from;
                $st1 = $start_time; $et1 = $end_time; $st2 = $start_time; $et2 = $end_time; $st3 = $start_time; $et3 = $end_time;
                $s1->bind_param("iissssssss", $eqId, $id, $windowStart, $windowEnd, $st1, $et1, $st2, $et2, $st3, $et3);
                $s1->execute();
                $r1 = $s1->get_result();
                if ($r1 && $rw = $r1->fetch_assoc()) { $sumEv = (int)$rw['total']; }
                $s1->close();

                $sumBk = 0;
                $sqlSumBk = "SELECT COALESCE(SUM(b.quantity),0) AS total FROM equipment_bookings b WHERE b.equipment_id=? AND b.status IN ('Approved','Pending') AND NOT (COALESCE(NULLIF(b.return_date,'0000-00-00'), b.booking_date) < ? OR b.booking_date > ?)";
                $s2 = $conn->prepare($sqlSumBk);
                $bkWindowStart = !empty($date_from) ? $date_from : $date_to;
                $bkWindowEnd   = !empty($date_to) ? $date_to : $date_from;
                $s2->bind_param("iss", $eqId, $bkWindowStart, $bkWindowEnd);
                $s2->execute();
                $r2 = $s2->get_result();
                if ($r2 && $rw2 = $r2->fetch_assoc()) { $sumBk = (int)$rw2['total']; }
                $s2->close();

                $availableNow = max(0, (int)$baseStock - $sumEv - $sumBk);
                if ($availableNow < $qty) {
                    throw new Exception("Insufficient availability for equipment ID $eqId in the selected window (Available: $availableNow, Needed: $qty).");
                }

                // Insert allocation
                $stmtEq = $conn->prepare("INSERT INTO event_equipment (event_id, equipment_id, quantity) VALUES (?, ?, ?)");
                $stmtEq->bind_param("iii", $id, $eqId, $qty);
                $stmtEq->execute();
                $stmtEq->close();

                // no stock mutation here
            }
        }

        // Commit all
        $conn->commit();

        $_SESSION['success'] = "Event updated successfully!";

        // Log action (guard missing username to avoid NULL errors)
        if (!empty($_SESSION['username'])) {
            $action = "Edited event: " . $name;
            $userId = 0;
            $stmtUser = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmtUser->bind_param("s", $_SESSION['username']);
            $stmtUser->execute();
            $stmtUser->bind_result($userId);
            $stmtUser->fetch();
            $stmtUser->close();

            $logStmt = $conn->prepare("INSERT INTO user_logs (user_id, username, role, action, created_at) VALUES (?, ?, 'admin', ?, NOW())");
            $logStmt->bind_param("iss", $userId, $_SESSION['username'], $action);
            $logStmt->execute();
            $logStmt->close();
        }

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = $e->getMessage();
    }

    $conn->close();

    header("Location: ../event.php");
    exit();
}
?>