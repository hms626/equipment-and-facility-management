<?php
// Seed initial Equipment and Facilities data (idempotent upserts)
// Usage: visit /admin/functions/seed_initial_data.php while logged in as admin OR run via CLI

session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

header('Content-Type: application/json');

function respond($ok, $message, $details = []) {
	echo json_encode([
		'success' => $ok,
		'message' => $message,
		'details' => $details
	]);
	exit;
}

// Optional: Require admin session in web context
if (php_sapi_name() !== 'cli') {
	if (!isset($_SESSION['username'])) {
		respond(false, 'Unauthorized. Please log in.');
	}
}

// Ensure schema has required columns (safe no-ops if exist)
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS damaged_count INT UNSIGNED NOT NULL DEFAULT 0");
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS lost_count INT UNSIGNED NOT NULL DEFAULT 0");
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS stock INT UNSIGNED DEFAULT 0");
$conn->query("ALTER TABLE equipment ADD COLUMN IF NOT EXISTS sub_category VARCHAR(100) NULL");

// Helpers
function ensureUploadsDir(): string {
	$path = __DIR__ . '/../uploads';
	if (!is_dir($path)) {
		@mkdir($path, 0775, true);
	}
	return $path;
}

function downloadImageToUploads(string $url, string $basenamePrefix): ?string {
	$uploadsDir = ensureUploadsDir();
	$ext = pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'jpg';
	$ext = strtolower($ext);
	if (!in_array($ext, ['jpg','jpeg','png','webp'])) { $ext = 'jpg'; }
	$filename = preg_replace('/[^a-z0-9]+/i', '_', strtolower($basenamePrefix)) . '_' . uniqid() . '.' . $ext;
	$dest = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

	$ch = curl_init($url);
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_FOLLOWLOCATION => true,
		CURLOPT_TIMEOUT => 15,
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_USERAGENT => 'EFMS Seeder/1.0'
	]);
	$data = curl_exec($ch);
	$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
	curl_close($ch);

	if ($data === false || !$code || $code >= 400) {
		return null;
	}
	if (file_put_contents($dest, $data) === false) {
		return null;
	}
	return $filename; // return basename to store in DB
}

function upsertEquipment(mysqli $conn, string $name, string $description, int $quantity, string $type, ?string $subCategory = null) {
	$stmt = $conn->prepare("SELECT id, quantity FROM equipment WHERE name = ? LIMIT 1");
	$stmt->bind_param('s', $name);
	$stmt->execute();
	$res = $stmt->get_result();
	if ($res && $res->num_rows) {
		$row = $res->fetch_assoc();
		$id = (int)$row['id'];
		$upd = $conn->prepare("UPDATE equipment SET description = ?, quantity = ?, equipment_type = ?, sub_category = IFNULL(?, sub_category), stock = ? WHERE id = ?");
		$stock = $quantity; // initialize stock same as quantity
		$upd->bind_param('sissii', $description, $quantity, $type, $subCategory, $stock, $id);
		$upd->execute();
		return ['action' => 'updated', 'id' => $id, 'name' => $name];
	} else {
		$ins = $conn->prepare("INSERT INTO equipment (name, description, quantity, image, status, equipment_type, damaged_count, lost_count, stock, sub_category) VALUES (?, ?, ?, '', '', ?, 0, 0, ?, ?)");
		$stock = $quantity;
		$ins->bind_param('ssissi', $name, $description, $quantity, $type, $stock, $subCategory);
		$ins->execute();
		return ['action' => 'inserted', 'id' => $conn->insert_id, 'name' => $name];
	}
}

function upsertFacility(mysqli $conn, string $name, string $description, int $capacity, string $floor, string $type) {
	$stmt = $conn->prepare("SELECT id FROM facilities WHERE name = ? LIMIT 1");
	$stmt->bind_param('s', $name);
	$stmt->execute();
	$res = $stmt->get_result();
	if ($res && $res->num_rows) {
		$row = $res->fetch_assoc();
		$id = (int)$row['id'];
		$upd = $conn->prepare("UPDATE facilities SET description = ?, capacity = ?, floor = ?, type = ? WHERE id = ?");
		$upd->bind_param('sissi', $description, $capacity, $floor, $type, $id);
		$upd->execute();
		return ['action' => 'updated', 'id' => $id, 'name' => $name];
	} else {
		$ins = $conn->prepare("INSERT INTO facilities (name, description, capacity, image, floor, type, created_at) VALUES (?, ?, ?, 'default.jpg', ?, ?, NOW())");
		$ins->bind_param('ssiss', $name, $description, $capacity, $floor, $type);
		$ins->execute();
		return ['action' => 'inserted', 'id' => $conn->insert_id, 'name' => $name];
	}
}

$results = [
	'equipment' => [],
	'facilities' => []
];

// Image URL maps (royalty-free representative images)
$equipmentImageUrls = [
	'Volleyball Net' => 'https://images.unsplash.com/photo-1519741497674-611481863552?q=80&w=1200&auto=format&fit=crop',
	'Badminton Net' => 'https://images.unsplash.com/photo-1611501275019-1d6a2b592e2f?q=80&w=1200&auto=format&fit=crop',
	'Table Tennis Table' => 'https://images.unsplash.com/photo-1572451476909-0b80bdc6e6f8?q=80&w=1200&auto=format&fit=crop',
	'Board Games' => 'https://images.unsplash.com/photo-1511512578047-dfb367046420?q=80&w=1200&auto=format&fit=crop',
	'Basketball' => 'https://images.unsplash.com/photo-1517649763962-0c623066013b?q=80&w=1200&auto=format&fit=crop',
	'Volleyball' => 'https://images.unsplash.com/photo-1519751138087-5a110f3aefab?q=80&w=1200&auto=format&fit=crop',
	'Badminton Rackets (pairs)' => 'https://images.unsplash.com/photo-1600695219954-9a5f9fc5f386?q=80&w=1200&auto=format&fit=crop',
	'Table Tennis Paddles (pairs)' => 'https://images.unsplash.com/photo-1574641500261-519037aab2b6?q=80&w=1200&auto=format&fit=crop',
	'Folding Tables' => 'https://images.unsplash.com/photo-1541534401786-2077eed87a72?q=80&w=1200&auto=format&fit=crop',
	'Folding Chairs' => 'https://images.unsplash.com/photo-1519710164239-da123dc03ef4?q=80&w=1200&auto=format&fit=crop',
	'Ladder - 6ft' => 'https://images.unsplash.com/photo-1523419409543-8aa5e7f3a5a0?q=80&w=1200&auto=format&fit=crop',
	'Ladder - 12ft' => 'https://images.unsplash.com/photo-1523419409543-8aa5e7f3a5a0?q=80&w=1200&auto=format&fit=crop',
	'Projector - HD' => 'https://images.unsplash.com/photo-1529101091764-c3526daf38fe?q=80&w=1200&auto=format&fit=crop',
	'Television - 55" QLED' => 'https://images.unsplash.com/photo-1583225272833-7133d0734b0c?q=80&w=1200&auto=format&fit=crop',
	'Projector Screen - Portable' => 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?q=80&w=1200&auto=format&fit=crop',
	'Computer Monitor - 27"' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?q=80&w=1200&auto=format&fit=crop',
	'HDMI Cable - 10ft' => 'https://images.unsplash.com/photo-1588872657571-0f85ba328927?q=80&w=1200&auto=format&fit=crop',
	'Extension Cord - 25ft' => 'https://images.unsplash.com/photo-1565538420870-da9ac31df58f?q=80&w=1200&auto=format&fit=crop',
	'USB-C Charging Cable' => 'https://images.unsplash.com/photo-1527430253228-e93688616381?q=80&w=1200&auto=format&fit=crop',
	'VGA Cable' => 'https://images.unsplash.com/photo-1588872657571-0f85ba328927?q=80&w=1200&auto=format&fit=crop',
	'Wireless Microphone' => 'https://images.unsplash.com/photo-1521334884684-d80222895322?q=80&w=1200&auto=format&fit=crop',
	'Wired Microphone' => 'https://images.unsplash.com/photo-1516280440614-37939bbacd81?q=80&w=1200&auto=format&fit=crop',
	'Portable Speakers' => 'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?q=80&w=1200&auto=format&fit=crop',
	'Headphones' => 'https://images.unsplash.com/photo-1518444080746-1143b9b4a9bd?q=80&w=1200&auto=format&fit=crop',
	'Conference Tables' => 'https://images.unsplash.com/photo-1507208773393-40d9fc670acf?q=80&w=1200&auto=format&fit=crop',
	'Office Chairs' => 'https://images.unsplash.com/photo-1582582429416-c5d7a0b0b7e6?q=80&w=1200&auto=format&fit=crop',
];

$facilityImageUrls = [
	'Campus Gymnasium' => 'https://images.unsplash.com/photo-1505666287802-931dc83948e9?q=80&w=1200&auto=format&fit=crop',
	'Assembly Hall' => 'https://images.unsplash.com/photo-1511578314322-379afb476865?q=80&w=1200&auto=format&fit=crop',
	'Computer Lab' => 'https://images.unsplash.com/photo-1518779578993-ec3579fee39f?q=80&w=1200&auto=format&fit=crop',
	'Library' => 'https://images.unsplash.com/photo-1519681393784-d120267933ba?q=80&w=1200&auto=format&fit=crop',
	'Lobby' => 'https://images.unsplash.com/photo-1501183638710-841dd1904471?q=80&w=1200&auto=format&fit=crop',
	'Quadrangle' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?q=80&w=1200&auto=format&fit=crop',
	'Dance Room' => 'https://images.unsplash.com/photo-1561214115-f2f134cc4912?q=80&w=1200&auto=format&fit=crop',
	'Drawing Room' => 'https://images.unsplash.com/photo-1526318472351-c75fcf070305?q=80&w=1200&auto=format&fit=crop',
	'Music Room' => 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?q=80&w=1200&auto=format&fit=crop',
	'Mac Computer Lab' => 'https://images.unsplash.com/photo-1518779578993-ec3579fee39f?q=80&w=1200&auto=format&fit=crop',
	'Science Laboratory' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=1200&auto=format&fit=crop',
	'Consultation Room' => 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?q=80&w=1200&auto=format&fit=crop',
];

// Equipment data
$basicSportsEquipment = [
	['Volleyball Net', 5, 'Sports Equipment'],
	['Badminton Net', 4, 'Sports Equipment'],
	['Table Tennis Table', 3, 'Sports Equipment'],
	['Board Games', 15, 'Sports Equipment'],
];

$basicSportsGear = [
	['Basketball', 10, 'Sports Gear'],
	['Volleyball', 8, 'Sports Gear'],
	['Badminton Rackets (pairs)', 12, 'Sports Gear'],
	['Table Tennis Paddles (pairs)', 8, 'Sports Gear'],
];

$basicFurnitureTools = [
	['Folding Tables', 20, 'Furniture & Tools'],
	['Folding Chairs', 50, 'Furniture & Tools'],
	['Ladder - 6ft', 3, 'Furniture & Tools'],
	['Ladder - 12ft', 2, 'Furniture & Tools'],
];

$advancedAV = [
	['Projector - HD', 8, 'Audio Visual'],
	['Television - 55\" QLED', 4, 'Audio Visual'],
	['Projector Screen - Portable', 6, 'Audio Visual'],
	['Computer Monitor - 27\"', 10, 'Audio Visual'],
];

$advancedCables = [
	['HDMI Cable - 10ft', 15, 'Cables & Connectivity'],
	['Extension Cord - 25ft', 20, 'Cables & Connectivity'],
	['USB-C Charging Cable', 25, 'Cables & Connectivity'],
	['VGA Cable', 10, 'Cables & Connectivity'],
];

$advancedAudio = [
	['Wireless Microphone', 12, 'Audio Equipment'],
	['Wired Microphone', 15, 'Audio Equipment'],
	['Portable Speakers', 8, 'Audio Equipment'],
	['Headphones', 20, 'Audio Equipment'],
];

$advancedFurniture = [
	['Conference Tables', 10, 'Premium Furniture'],
	['Office Chairs', 30, 'Premium Furniture'],
];

foreach ($basicSportsEquipment as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Basic', $sub);
	// If inserted, try to add image
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}
foreach ($basicSportsGear as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Basic', $sub);
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}
foreach ($basicFurnitureTools as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Basic', $sub);
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}
foreach ($advancedAV as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Advanced', $sub);
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}
foreach ($advancedCables as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Advanced', $sub);
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}
foreach ($advancedAudio as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Advanced', $sub);
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}
foreach ($advancedFurniture as [$name, $qty, $sub]) {
	$res = upsertEquipment($conn, $name, '', (int)$qty, 'Advanced', $sub);
	if ($res['action'] === 'inserted' && isset($equipmentImageUrls[$name])) {
		$img = downloadImageToUploads($equipmentImageUrls[$name], $name);
		if ($img) {
			$upd = $conn->prepare("UPDATE equipment SET image = ? WHERE id = ?");
			$upd->bind_param('si', $img, $res['id']);
			$upd->execute();
			$res['image'] = $img;
		}
	}
	$results['equipment'][] = $res;
}

// Facilities data
// Campus Gymnasium (Advanced)
$gym = upsertFacility($conn, 'Campus Gymnasium', 'Field (Ground Level). Features: Stage, Bleachers, Full Basketball Court', 500, 'Field', 'Advanced');
if ($gym['action'] === 'inserted' && isset($facilityImageUrls['Campus Gymnasium'])) {
	$img = downloadImageToUploads($facilityImageUrls['Campus Gymnasium'], 'Campus Gymnasium');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$gym['id']); $gym['image']=$img; }
}
$results['facilities'][] = $gym;

// New Building Facilities (All Advanced)
// Floors 2-6 and Ground Floor rooms
for ($floor = 2; $floor <= 6; $floor++) {
	$roomsCount = ($floor === 4) ? 7 : 8; // floor 4: 401-407 (7 rooms)
	for ($i = 1; $i <= $roomsCount; $i++) {
		$roomNum = ($floor * 100) + $i;
		$name = "Room {$roomNum}";
		$f = upsertFacility($conn, $name, '', 30, "Floor {$floor}", 'Advanced');
		// Try to map image by keywords
		$pick = null;
		if (strpos($name, 'Assembly Hall') !== false) $pick = 'Assembly Hall';
		elseif (strpos($name, 'Computer Lab') !== false) $pick = 'Computer Lab';
		elseif (strpos($name, 'Lobby') !== false) $pick = 'Lobby';
		if ($f['action'] === 'inserted' && $pick && isset($facilityImageUrls[$pick])) {
			$img = downloadImageToUploads($facilityImageUrls[$pick], $name);
			if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
		}
		$results['facilities'][] = $f;
	}
	// special rooms per floor
	if ($floor === 3) {
		$f = upsertFacility($conn, 'Room 309 - Assembly Hall', '', 150, 'Floor 3', 'Advanced');
		if ($f['action'] === 'inserted' && isset($facilityImageUrls['Assembly Hall'])) {
			$img = downloadImageToUploads($facilityImageUrls['Assembly Hall'], 'Room 309 - Assembly Hall');
			if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
		}
		$results['facilities'][] = $f;
		$results['facilities'][] = upsertFacility($conn, 'Lobby 3F', '', 50, 'Floor 3', 'Advanced');
	}
	if ($floor === 2) {
		$results['facilities'][] = upsertFacility($conn, 'Lobby 2F', '', 50, 'Floor 2', 'Advanced');
	}
	if ($floor === 4) {
		$f = upsertFacility($conn, 'Room 402 - Computer Lab', '', 40, 'Floor 4', 'Advanced');
		if ($f['action'] === 'inserted' && isset($facilityImageUrls['Computer Lab'])) {
			$img = downloadImageToUploads($facilityImageUrls['Computer Lab'], 'Room 402 - Computer Lab');
			if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
		}
		$results['facilities'][] = $f;
		$f = upsertFacility($conn, 'Room 403 - Computer Lab', '', 40, 'Floor 4', 'Advanced');
		if ($f['action'] === 'inserted' && isset($facilityImageUrls['Computer Lab'])) {
			$img = downloadImageToUploads($facilityImageUrls['Computer Lab'], 'Room 403 - Computer Lab');
			if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
		}
		$results['facilities'][] = $f;
		$f = upsertFacility($conn, 'Room 407 - Computer Lab', '', 40, 'Floor 4', 'Advanced');
		if ($f['action'] === 'inserted' && isset($facilityImageUrls['Computer Lab'])) {
			$img = downloadImageToUploads($facilityImageUrls['Computer Lab'], 'Room 407 - Computer Lab');
			if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
		}
		$results['facilities'][] = $f;
		$results['facilities'][] = upsertFacility($conn, 'Lobby 4F', '', 50, 'Floor 4', 'Advanced');
	}
	if ($floor === 5) {
		$results['facilities'][] = upsertFacility($conn, 'Science Laboratory', '', 35, 'Floor 5', 'Advanced');
		$results['facilities'][] = upsertFacility($conn, 'Lobby 5F', '', 50, 'Floor 5', 'Advanced');
	}
	if ($floor === 6) {
		$results['facilities'][] = upsertFacility($conn, 'Consultation Room', '', 10, 'Floor 6', 'Advanced');
		$results['facilities'][] = upsertFacility($conn, 'Lobby 6F', '', 50, 'Floor 6', 'Advanced');
	}
}

// Ground Floor
$f = upsertFacility($conn, 'Library', '', 100, 'Ground Floor', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Library'])) {
	$img = downloadImageToUploads($facilityImageUrls['Library'], 'Library');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;

// Old Building Facilities (All Advanced)
$f = upsertFacility($conn, 'Dance Room', '', 40, 'Old Building - Floor 1', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Dance Room'])) {
	$img = downloadImageToUploads($facilityImageUrls['Dance Room'], 'Dance Room');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;
$f = upsertFacility($conn, 'Drawing Room', '', 30, 'Old Building - Floor 1', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Drawing Room'])) {
	$img = downloadImageToUploads($facilityImageUrls['Drawing Room'], 'Drawing Room');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;
$f = upsertFacility($conn, 'Music Room', '', 25, 'Old Building - Floor 1', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Music Room'])) {
	$img = downloadImageToUploads($facilityImageUrls['Music Room'], 'Music Room');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;

$f = upsertFacility($conn, 'Room 401 - Assembly Hall', '', 200, 'Old Building - Floor 4', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Assembly Hall'])) {
	$img = downloadImageToUploads($facilityImageUrls['Assembly Hall'], 'Room 401 - Assembly Hall');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;
$f = upsertFacility($conn, 'Science Laboratory (Old Building)', '', 35, 'Old Building - Floor 4', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Science Laboratory'])) {
	$img = downloadImageToUploads($facilityImageUrls['Science Laboratory'], 'Science Laboratory Old');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;
$f = upsertFacility($conn, 'Mac Computer Lab', '', 35, 'Old Building - Floor 4', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Mac Computer Lab'])) {
	$img = downloadImageToUploads($facilityImageUrls['Mac Computer Lab'], 'Mac Computer Lab');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;

// Outdoor
$f = upsertFacility($conn, 'Quadrangle', '', 300, 'Outdoor', 'Advanced');
if ($f['action'] === 'inserted' && isset($facilityImageUrls['Quadrangle'])) {
	$img = downloadImageToUploads($facilityImageUrls['Quadrangle'], 'Quadrangle');
	if ($img) { $conn->query("UPDATE facilities SET image='".$conn->real_escape_string($img)."' WHERE id=".(int)$f['id']); $f['image']=$img; }
}
$results['facilities'][] = $f;

respond(true, 'Seeding completed', $results);


