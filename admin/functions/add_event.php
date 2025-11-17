<?php
// Enable error reporting for debugging (disable in production if needed)
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../../admin/debug_log.txt');

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $date_from   = $_POST['date_from'] ?? null;
    $date_to     = $_POST['date_to'] ?? null;
    // Normalize empty strings to NULL for robust overlap logic
    $time_start  = isset($_POST['time_start']) && $_POST['time_start'] !== '' ? $_POST['time_start'] : null;
    $time_end    = isset($_POST['time_end']) && $_POST['time_end'] !== '' ? $_POST['time_end'] : null;
    $grade_level = $_POST['grade_level'] ?? '';
    $event_type  = $_POST['event_type'] ?? '';
    $status      = 'Upcoming';
    $image       = null;

    // Auto-compute status based on current datetime and event window
    try {
        $now = new DateTime();
        $startDate = $date_from ?: $date_to;
        $endDate   = $date_to ?: $date_from;
        $startDateTime = $startDate ? new DateTime($startDate . ' ' . ($time_start ?: '00:00:00')) : null;
        $endDateTime   = $endDate ? new DateTime($endDate . ' ' . ($time_end ?: '23:59:59')) : null;
        if ($startDateTime && $endDateTime) {
            if ($now < $startDateTime) {
                $status = 'Upcoming';
            } elseif ($now > $endDateTime) {
                $status = 'Completed';
            } else {
                $status = 'Ongoing';
            }
        }
    } catch (Exception $e) {
        $status = 'Upcoming';
    }

    // Validate time window according to rules:
    // - For single-day events (date_to empty or equal to date_from): require end_time > start_time
    // - For multi-day events (date_to > date_from): allow equal or earlier end_time (continuous across midnight)
    if (!empty($time_start) && !empty($time_end)) {
        if (empty($date_to) || $date_to === $date_from) {
            if (strtotime($time_end) <= strtotime($time_start)) {
                $_SESSION['error'] = 'Invalid time range: End Time must be after Start Time for single-day events.';
                header('Location: ../event.php');
                exit;
            }
        }
        // else: multi-day -> allow equality or earlier end time
    }

    // ✅ Start transaction (para pwede rollback)
    $conn->begin_transaction();

    try {
        // -------------------------------
        // 1. Facility conflict check
        // -------------------------------
        if (!empty($_POST['facility_id'])) {
            // Compute requested date window; allow single date when only one provided
            $newStartDate = $date_from ?: $date_to;
            $newEndDate   = $date_to ?: $date_from;

            foreach ($_POST['facility_id'] as $facId) {
                $sqlCheck = "
                    SELECT e.id
                    FROM event e
                    INNER JOIN event_facilities ef ON e.id = ef.event_id
                    WHERE ef.facility_id = ?
                    -- Date windows overlap: NOT (existing_end < new_start OR existing_start > new_end)
                    AND NOT (
                        COALESCE(NULLIF(e.date_to,'0000-00-00'), NULLIF(e.date_from,'0000-00-00'), NULLIF(e.date,'0000-00-00')) < ?
                        OR COALESCE(NULLIF(e.date_from,'0000-00-00'), NULLIF(e.date,'0000-00-00')) > ?
                    )
                    -- Time windows overlap only if BOTH have times; if either lacks, treat as all-day overlap
                    AND (
                        ((? IS NOT NULL AND ? IS NOT NULL) AND (e.start_time IS NOT NULL AND e.end_time IS NOT NULL) AND NOT (e.end_time <= ? OR e.start_time >= ?))
                        OR (? IS NULL OR ? IS NULL OR e.start_time IS NULL OR e.end_time IS NULL)
                    )
                ";
                $stmtCheck = $conn->prepare($sqlCheck);
                $stmtCheck->bind_param(
                    "issssssss",
                    $facId,
                    $newStartDate, $newEndDate,
                    $time_start, $time_end,
                    $time_start, $time_end,
                    $time_start, $time_end
                );
                $stmtCheck->execute();
                $stmtCheck->store_result();

                if ($stmtCheck->num_rows > 0) {
                    throw new Exception("Facility is already booked for the selected date/time.");
                }
                $stmtCheck->close();
                                // Also check against facility_bookings (approved bookings)
                                $sqlCheck2 = "
                                        SELECT id FROM facility_bookings
                                        WHERE facility_id = ? AND status = 'Approved'
                                        AND NOT (
                                            COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ?
                                            OR from_date > ?
                                        )
                                        AND (
                                            ( (? IS NOT NULL AND ? IS NOT NULL) AND (start_time IS NOT NULL AND end_time IS NOT NULL) AND NOT (end_time <= ? OR start_time >= ?) )
                                            OR (? IS NULL OR ? IS NULL OR start_time IS NULL OR end_time IS NULL)
                                        )
                                ";
                                $stmtCheck2 = $conn->prepare($sqlCheck2);
                                $stmtCheck2->bind_param('issssssss', $facId, $newStartDate, $newEndDate, $time_start, $time_end, $time_start, $time_end, $time_start, $time_end);
                                $stmtCheck2->execute();
                                $stmtCheck2->store_result();
                                if ($stmtCheck2->num_rows > 0) {
                                        throw new Exception("Facility is already booked (existing booking) for the selected date/time.");
                                }
                                $stmtCheck2->close();
                                // Also check against walk-in facility bookings (they may be stored separately)
                                $sqlCheck3 = "
                                        SELECT id FROM walkin_bookings
                                        WHERE item_id = ? AND booking_type = 'facility' AND (status = 'Walk-in' OR status = 'Borrowed')
                                        AND NOT (
                                            COALESCE(NULLIF(to_date,'0000-00-00'), from_date) < ?
                                            OR from_date > ?
                                        )
                                        AND (
                                            ( (? IS NOT NULL AND ? IS NOT NULL) AND (start_time IS NOT NULL AND end_time IS NOT NULL) AND NOT (end_time <= ? OR start_time >= ?) )
                                            OR (? IS NULL OR ? IS NULL OR start_time IS NULL OR end_time IS NULL)
                                        )
                                ";
                                $stmtCheck3 = $conn->prepare($sqlCheck3);
                                $stmtCheck3->bind_param('issssssss', $facId, $newStartDate, $newEndDate, $time_start, $time_end, $time_start, $time_end, $time_start, $time_end);
                                $stmtCheck3->execute();
                                $stmtCheck3->store_result();
                                if ($stmtCheck3->num_rows > 0) {
                                        throw new Exception("Facility is already booked (walk-in) for the selected date/time.");
                                }
                                $stmtCheck3->close();
            }
        }

        // -------------------------------
        // 2. Insert into events table
        // -------------------------------
        // Ensure extras column exists
        $conn->query("ALTER TABLE event ADD COLUMN IF NOT EXISTS extras TEXT NULL");

        $sql = "INSERT INTO event 
                (name, description, date_from, date_to, start_time, end_time, grade_level, event_type, status, department, program, created_at, extras) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?)";
        $stmt = $conn->prepare($sql);
        $extrasJson = null; // temporary, will update after uploads
        $department = $_POST['department'] ?? 'all';
        $program = $_POST['program'] ?? 'all';
        $stmt->bind_param("ssssssssssss", $title, $description, $date_from, $date_to, $time_start, $time_end, $grade_level, $event_type, $status, $department, $program, $extrasJson);

        if (!$stmt->execute()) {
            throw new Exception("SQL Error (Insert Event): " . $stmt->error);
        }

        $eventId = $stmt->insert_id;
        $stmt->close();

        // -------------------------------
        // 3. Upload images (main, card, banner) and build extras
        // -------------------------------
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

        if (!empty($_FILES['image']['name'])) {
            $targetDir = "../uploads/events/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }

            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fileName   = $eventId . "." . $ext;
            $targetFile = $targetDir . $fileName;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                $image = "../uploads/events/" . $fileName;
                $updateStmt = $conn->prepare("UPDATE event SET image = ? WHERE id = ?");
                $updateStmt->bind_param("si", $image, $eventId);
                $updateStmt->execute();
                $updateStmt->close();
            }
        }

        // Card image
        if (!empty($_FILES['card_image']['name'])) {
            $targetDir = "../uploads/events/";
            if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['card_image']['name'], PATHINFO_EXTENSION));
            $cardName = $eventId . "_card." . $ext;
            if (move_uploaded_file($_FILES['card_image']['tmp_name'], $targetDir . $cardName)) {
                $extras['card_image'] = "../uploads/events/" . $cardName;
            }
        }
        // Banner image
        if (!empty($_FILES['banner_image']['name'])) {
            $targetDir = "../uploads/events/";
            if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['banner_image']['name'], PATHINFO_EXTENSION));
            $bannerName = $eventId . "_banner." . $ext;
            if (move_uploaded_file($_FILES['banner_image']['tmp_name'], $targetDir . $bannerName)) {
                $extras['banner_image'] = "../uploads/events/" . $bannerName;
            }
        }

        // Save extras JSON
        $extrasJson = json_encode($extras);
        $stmtExtras = $conn->prepare("UPDATE event SET extras=? WHERE id=?");
        $stmtExtras->bind_param("si", $extrasJson, $eventId);
        $stmtExtras->execute();
        $stmtExtras->close();

        // -------------------------------
        // 4. Save facilities
        // -------------------------------
        if (!empty($_POST['facility_id'])) {
            foreach ($_POST['facility_id'] as $facId) {
                $stmtFac = $conn->prepare("INSERT INTO event_facilities (event_id, facility_id) VALUES (?, ?)");
                $stmtFac->bind_param("ii", $eventId, $facId);
                $stmtFac->execute();
                $stmtFac->close();
            }
        }

        // -------------------------------
        // 5. Save equipment with time-window validation (no permanent stock deduction)
        // -------------------------------
        if (!empty($_POST['equipment_ids'])) {
            foreach ($_POST['equipment_ids'] as $eqId) {
                $qty = $_POST['equipment_qty'][$eqId] ?? 1;

                // Compute time-window availability
                $check = $conn->prepare("SELECT quantity FROM equipment WHERE id = ?");
                $check->bind_param("i", $eqId);
                $check->execute();
                $check->bind_result($baseStock);
                $check->fetch();
                $check->close();

                // Sum overlapping events
                $sumEv = 0;
                $sqlSumEv = "SELECT COALESCE(SUM(ee.quantity),0) AS total FROM event_equipment ee JOIN event ev ON ev.id=ee.event_id WHERE ee.equipment_id=? AND NOT (COALESCE(NULLIF(ev.date_to,'0000-00-00'), ev.date_from) < ? OR ev.date_from > ?) AND (((? IS NOT NULL AND ? IS NOT NULL) AND (ev.start_time IS NOT NULL AND ev.end_time IS NOT NULL) AND NOT (ev.end_time <= ? OR ev.start_time >= ?)) OR (? IS NULL OR ? IS NULL OR ev.start_time IS NULL OR ev.end_time IS NULL))";
                $st1 = $conn->prepare($sqlSumEv);
                $overlapStart = !empty($date_from) ? $date_from : $date_to;
                $overlapEnd   = !empty($date_to) ? $date_to : $date_from;
                $stA = $time_start; $etA = $time_end; $stB = $time_start; $etB = $time_end; $stC = $time_start; $etC = $time_end;
                $st1->bind_param("issssssss", $eqId, $overlapStart, $overlapEnd, $stA, $etA, $stB, $etB, $stC, $etC);
                $st1->execute();
                $r1 = $st1->get_result();
                if ($r1 && $rw = $r1->fetch_assoc()) { $sumEv = (int)$rw['total']; }
                $st1->close();

                // Sum overlapping equipment_bookings (Approved + Pending)
                $sumBk = 0;
                $sqlSumBk = "SELECT COALESCE(SUM(b.quantity),0) AS total FROM equipment_bookings b WHERE b.equipment_id=? AND b.status IN ('Approved','Pending') AND NOT (COALESCE(NULLIF(b.return_date,'0000-00-00'), b.booking_date) < ? OR b.booking_date > ?)";
                $st2 = $conn->prepare($sqlSumBk);
                $bkStart = !empty($date_from) ? $date_from : $date_to;
                $bkEnd   = !empty($date_to) ? $date_to : $date_from;
                $st2->bind_param("iss", $eqId, $bkStart, $bkEnd);
                $st2->execute();
                $r2 = $st2->get_result();
                if ($r2 && $rw2 = $r2->fetch_assoc()) { $sumBk = (int)$rw2['total']; }
                $st2->close();

                // Sum active walk-in equipment bookings that should reduce availability
                $sumWalkin = 0;
                $sqlSumWalkin = "SELECT COALESCE(SUM(w.quantity),0) AS total FROM walkin_bookings w WHERE w.item_id = ? AND w.booking_type = 'equipment' AND (w.status = 'Walk-in' OR (w.status = 'Borrowed' AND w.equipment_status = 'Borrowed')) AND NOT (COALESCE(NULLIF(w.to_date,'0000-00-00'), w.from_date) < ? OR w.from_date > ?)";
                $st3 = $conn->prepare($sqlSumWalkin);
                $st3->bind_param("iss", $eqId, $bkStart, $bkEnd);
                $st3->execute();
                $r3 = $st3->get_result();
                if ($r3 && $rw3 = $r3->fetch_assoc()) { $sumWalkin = (int)$rw3['total']; }
                $st3->close();

                $availableNow = max(0, (int)$baseStock - $sumEv - $sumBk - $sumWalkin);
                if ($availableNow < $qty) {
                    throw new Exception("Insufficient availability for equipment ID $eqId in the selected window (Available: $availableNow, Needed: $qty).");
                }

                // Save to event_equipment
                $stmtEq = $conn->prepare("INSERT INTO event_equipment (event_id, equipment_id, quantity) VALUES (?, ?, ?)");
                $stmtEq->bind_param("iii", $eventId, $eqId, $qty);
                $stmtEq->execute();
                $stmtEq->close();

                // ❌ REMOVED: Don't create equipment_bookings entry for events
                // Events are tracked via event_equipment table only to prevent double counting
                // The availability checks count events from event_equipment, so we don't need a separate booking entry
            }
        }
        // 6. CREATE FACILITY BOOKINGS for integration
        // -------------------------------
        if (!empty($_POST['facility_id'])) {
            foreach ($_POST['facility_id'] as $facId) {
                $stmtFacBooking = $conn->prepare("INSERT INTO facility_bookings 
                    (user_id, facility_id, from_date, to_date, end_date, start_time, end_time, purpose, status, faculty_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Approved', 0)");
                $userId = $_SESSION['user_id'] ?? 1;
                $purpose = "Event: " . $title;
                $endDate = $date_to ?: $date_from;
                $stmtFacBooking->bind_param("iissssss", $userId, $facId, $date_from, $date_to, $endDate, $time_start, $time_end, $purpose);
                $stmtFacBooking->execute();
                $stmtFacBooking->close();
            }
        }

        // ✅ Commit transaction kung walang problema
        $conn->commit();
        $_SESSION['success'] = "Event created successfully!";
    } catch (Exception $e) {
        // ❌ Rollback lahat pag may error
        $conn->rollback();
        $_SESSION['error'] = "Failed to create event: " . $e->getMessage();
        error_log("Event creation error: " . $e->getMessage());
    }

    // Ensure output is clean before redirect
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Use relative path for redirect (works with URL rewriting)
    // Go up one level from functions/ to admin/, then to event.php
    $redirectUrl = '../event.php';
    header("Location: " . $redirectUrl);
    exit;
}
?>