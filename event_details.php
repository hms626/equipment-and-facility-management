<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/path_helpers.php';

$eventId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($eventId <= 0) {
	http_response_code(404);
	echo 'Event not found';
	exit;
}

$stmt = $conn->prepare("SELECT id, name, description, date, date_from, date_to, start_time, end_time, grade_level, event_type, status, image, extras FROM event WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $eventId);
$stmt->execute();
$res = $stmt->get_result();
$event = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$event) {
	http_response_code(404);
	echo 'Event not found';
	exit;
}

// Visibility: academic events by grade level (for logged-in users)
session_start();
$viewerRole = $_SESSION['role'] ?? null;
if (strtolower($event['event_type']) === 'academic') {
    // Determine viewer grade level if student
    $viewerGrade = 'All';
    if ($viewerRole === 'student') {
        $uname = $_SESSION['username'] ?? null;
        if ($uname) {
            $qs = $conn->prepare("SELECT COALESCE(grade_level, '') AS grade_level, COALESCE(department,'') AS department FROM users WHERE username=? LIMIT 1");
            $qs->bind_param("s", $uname);
            $qs->execute();
            $qs->bind_result($gl, $dept);
            if ($qs->fetch()) {
                $viewerGrade = !empty($gl) ? $gl : (stripos($dept,'ted')!==false ? 'TED' : (stripos($dept,'k-12')!==false || stripos($dept,'k12')!==false ? 'K-12' : 'All'));
            }
            $qs->close();
        }
    }
    $evGrade = $event['grade_level'] ?? 'All';
    $allowed = ($evGrade === 'All' || $evGrade === '' || strcasecmp($evGrade, $viewerGrade) === 0 || $viewerRole === 'admin' || $viewerRole === 'faculty');
    if (!$allowed) {
        http_response_code(403);
        echo 'You do not have access to this academic event.';
        exit;
    }
}

$extras = [];
if (!empty($event['extras'])) {
	$decoded = json_decode($event['extras'], true);
	if (is_array($decoded)) { $extras = $decoded; }
}

$mainImg = !empty($event['image']) ? event_image_src_from_db($event['image']) : null;
$mainImgFs = $mainImg ? event_image_filesystem_path($mainImg) : null;
$bannerImg = !empty($extras['banner_image']) ? event_image_src_from_db($extras['banner_image']) : null;
$bannerImgFs = $bannerImg ? event_image_filesystem_path($bannerImg) : null;
$cardImg = !empty($extras['card_image']) ? event_image_src_from_db($extras['card_image']) : null;
$cardImgFs = $cardImg ? event_image_filesystem_path($cardImg) : null;

$displayDate = 'Date to be announced';
if (!empty($event['date']) && $event['date'] !== '0000-00-00') {
	$displayDate = date('M d, Y', strtotime($event['date']));
} elseif (!empty($event['date_from'])) {
	$end = (!empty($event['date_to']) && $event['date_to'] !== '0000-00-00') ? date('M d, Y', strtotime($event['date_to'])) : null;
	$displayDate = date('M d, Y', strtotime($event['date_from'])) . ($end ? ' - ' . $end : '');
}
$displayTime = !empty($event['start_time']) ? date('h:i A', strtotime($event['start_time'])) : '';
$displayEnd = !empty($event['end_time']) ? date('h:i A', strtotime($event['end_time'])) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($event['name']) ?> | Event Details</title>
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="style.css">
	<style>
		.event-banner { height: 320px; object-fit: cover; }
		.event-card   { border-radius: 12px; }
	</style>
</head>
<body>
	<nav class="navbar navbar-light bg-light px-3">
		<a class="navbar-brand" href="index.php">EFMS</a>
	</nav>

	<div class="container my-4">
		<?php if ($bannerImg && $bannerImgFs && file_exists($bannerImgFs)): ?>
			<img class="w-100 event-banner mb-3" src="<?= htmlspecialchars($bannerImg) ?>" alt="Banner">
		<?php elseif ($mainImg && $mainImgFs && file_exists($mainImgFs)): ?>
			<img class="w-100 event-banner mb-3" src="<?= htmlspecialchars($mainImg) ?>" alt="Event">
		<?php endif; ?>

		<div class="card event-card shadow-sm">
			<div class="card-body p-4">
				<h1 class="h3 mb-2"><?= htmlspecialchars($event['name']) ?></h1>
				<p class="text-muted mb-2">
					<?= htmlspecialchars($event['event_type']) ?> • <?= htmlspecialchars($event['grade_level']) ?>
				</p>
				<p class="mb-3">
					<strong><?= $displayDate ?></strong>
					<?php if ($displayTime): ?>
						• <?= $displayTime ?><?php if ($displayEnd): ?> - <?= $displayEnd ?><?php endif; ?>
					<?php endif; ?>
				</p>
				<?php if (!empty($event['description'])): ?>
					<p class="mb-0"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
				<?php endif; ?>
			</div>
		</div>

		<?php if (!empty($extras['location']) || !empty($extras['organizer']) || !empty($extras['speakers']) || !empty($extras['highlights'])): ?>
		<div class="row mt-4 g-3">
			<?php if (!empty($extras['location'])): ?>
			<div class="col-md-6">
				<div class="card h-100">
					<div class="card-body">
						<h5 class="card-title">Location</h5>
						<p class="card-text mb-0"><?= htmlspecialchars($extras['location']) ?></p>
					</div>
				</div>
			</div>
			<?php endif; ?>
			<?php if (!empty($extras['organizer'])): ?>
			<div class="col-md-6">
				<div class="card h-100">
					<div class="card-body">
						<h5 class="card-title">Organizer</h5>
						<p class="card-text mb-0"><?= htmlspecialchars($extras['organizer']) ?></p>
					</div>
				</div>
			</div>
			<?php endif; ?>
			<?php if (!empty($extras['speakers'])): ?>
			<div class="col-md-6">
				<div class="card h-100">
					<div class="card-body">
						<h5 class="card-title">Speakers/Guests</h5>
						<p class="card-text mb-0"><?= htmlspecialchars($extras['speakers']) ?></p>
					</div>
				</div>
			</div>
			<?php endif; ?>
			<?php if (!empty($extras['highlights'])): ?>
			<div class="col-md-6">
				<div class="card h-100">
					<div class="card-body">
						<h5 class="card-title">Highlights / Notes</h5>
						<p class="card-text mb-0"><?= nl2br(htmlspecialchars($extras['highlights'])) ?></p>
					</div>
				</div>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ($cardImg && $cardImgFs && file_exists($cardImgFs)): ?>
			<div class="mt-4">
				<img src="<?= htmlspecialchars($cardImg) ?>" class="img-fluid rounded" alt="Event image">
			</div>
		<?php endif; ?>
	</div>
</body>
</html>
