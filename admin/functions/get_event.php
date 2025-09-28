<?php
require_once __DIR__ . '/../../includes/db_connect.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $sql = "SELECT * FROM event WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $event = $stmt->get_result()->fetch_assoc();
    
    if ($event) {
        // Compute status based on current date/time
        $now = new DateTime('now');
        $startDateStr = (!empty($event['date']) && $event['date'] !== '0000-00-00') ? $event['date'] : ($event['date_from'] ?? null);
        $endDateStr = (!empty($event['date']) && $event['date'] !== '0000-00-00') ? $event['date'] : 
                     (!empty($event['date_to']) && $event['date_to'] !== '0000-00-00' ? $event['date_to'] : ($event['date_from'] ?? null));
        
        $startTimeStr = !empty($event['start_time']) ? $event['start_time'] : '00:00:00';
        $endTimeStr = !empty($event['end_time']) ? $event['end_time'] : 
                     (!empty($event['start_time']) ? $event['start_time'] : '23:59:59');
        
        if (preg_match('/^\d{2}:\d{2}$/', $startTimeStr)) { 
            $startTimeStr .= ':00'; 
        }
        if (preg_match('/^\d{2}:\d{2}$/', $endTimeStr)) { 
            $endTimeStr .= ':00'; 
        }
        
        $startDt = $startDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $startDateStr.' '.$startTimeStr) : null;
        if(!$startDt && $startDateStr){ 
            $startDt = DateTime::createFromFormat('Y-m-d', $startDateStr); 
            if($startDt){ 
                $startDt->setTime(0,0,0);
            } 
        }
        
        $endDt = $endDateStr ? DateTime::createFromFormat('Y-m-d H:i:s', $endDateStr.' '.$endTimeStr) : null;
        if(!$endDt && $endDateStr){ 
            $endDt = DateTime::createFromFormat('Y-m-d', $endDateStr); 
            if($endDt){ 
                $endDt->setTime(23,59,59);
            } 
        }
        
        $computedStatus = 'Upcoming';
        if ($startDt && $endDt) {
            if ($now < $startDt) { 
                $computedStatus = 'Upcoming'; 
            }
            elseif ($now > $endDt) { 
                $computedStatus = 'Completed'; 
            }
            else { 
                $computedStatus = 'Ongoing'; 
            }
        }
        
        // Update the event status in the database
        $updateStmt = $conn->prepare("UPDATE event SET status = ? WHERE id = ?");
        $updateStmt->bind_param("si", $computedStatus, $id);
        $updateStmt->execute();
        
        // Update the status in the response
        $event['status'] = $computedStatus;
    }
    
    header('Content-Type: application/json');
    echo json_encode($event);
}
?>