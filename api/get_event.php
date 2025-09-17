<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/path_helpers.php';
session_start();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing id']);
    exit;
}

$stmt = $conn->prepare("SELECT id, name, description, date, date_from, date_to, start_time, end_time, grade_level, event_type, status, image, extras FROM event WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$event = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$event) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Not found']);
    exit;
}

// Visibility for academic events
$role = $_SESSION['role'] ?? null;
if (strtolower($event['event_type']) === 'academic' && !in_array($role, ['admin','faculty'], true)) {
    $viewerGrade = 'All';
    $uname = $_SESSION['username'] ?? null;
    if ($uname) {
        $u = $conn->prepare("SELECT COALESCE(grade_level,'') AS grade_level, COALESCE(department,'') AS department FROM users WHERE username=? LIMIT 1");
        $u->bind_param("s", $uname);
        $u->execute();
        $u->bind_result($gl, $dept);
        if ($u->fetch()) {
            $viewerGrade = !empty($gl) ? $gl : (stripos($dept,'ted')!==false ? 'TED' : (stripos($dept,'k-12')!==false || stripos($dept,'k12')!==false ? 'K-12' : 'All'));
        }
        $u->close();
    }
    $evGrade = $event['grade_level'] ?? 'All';
    if (!($evGrade === 'All' || $evGrade === '' || strcasecmp($evGrade, $viewerGrade) === 0)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Forbidden']);
        exit;
    }
}

// Prepare payload
$extras = [];
if (!empty($event['extras'])) {
    $tmp = json_decode($event['extras'], true);
    if (is_array($tmp)) { $extras = $tmp; }
}

$mainImg = !empty($event['image']) ? event_image_src_from_db($event['image']) : null;
$cardImg = !empty($extras['card_image']) ? event_image_src_from_db($extras['card_image']) : null;
$bannerImg = !empty($extras['banner_image']) ? event_image_src_from_db($extras['banner_image']) : null;

echo json_encode([
    'success' => true,
    'event' => [
        'id' => (int)$event['id'],
        'name' => $event['name'],
        'description' => $event['description'],
        'date' => $event['date'],
        'date_from' => $event['date_from'],
        'date_to' => $event['date_to'],
        'start_time' => $event['start_time'],
        'end_time' => $event['end_time'],
        'grade_level' => $event['grade_level'],
        'event_type' => $event['event_type'],
        'status' => $event['status'],
        'image' => $mainImg,
        'extras' => [
            'card_subtitle' => $extras['card_subtitle'] ?? '',
            'cta_text' => $extras['cta_text'] ?? '',
            'cta_link' => $extras['cta_link'] ?? '',
            'location' => $extras['location'] ?? '',
            'organizer' => $extras['organizer'] ?? '',
            'speakers' => $extras['speakers'] ?? '',
            'highlights' => $extras['highlights'] ?? '',
            'card_image' => $cardImg,
            'banner_image' => $bannerImg,
        ],
    ]
]);
?>

