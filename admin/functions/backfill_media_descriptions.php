<?php
// Backfill images and richer descriptions for existing equipment and facilities.
// Safe to run multiple times. Only fills when image is empty or description is blank/placeholder.
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';
header('Content-Type: application/json');

function ok($msg, $details){ echo json_encode(['success'=>true,'message'=>$msg,'details'=>$details]); exit; }
function err($msg){ echo json_encode(['success'=>false,'message'=>$msg]); exit; }

// Auth (web context only)
if (php_sapi_name() !== 'cli') {
    if (!isset($_SESSION['username'])) { err('Unauthorized'); }
}

// Ensure upload dir
$uploadDir = __DIR__ . '/../uploads';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }

function fetch_image_to_uploads($url, $prefix){
    $ext = pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'jpg';
    $ext = strtolower($ext);
    if (!in_array($ext, ['jpg','jpeg','png','webp'])) $ext = 'jpg';
    $name = preg_replace('/[^a-z0-9]+/i','_',strtolower($prefix)).'_'.uniqid().'.'.$ext;
    $dest = __DIR__ . '/../uploads/' . $name;
    $ch = curl_init($url);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_TIMEOUT=>15,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_USERAGENT=>'EFMS Backfill/1.0']);
    $data = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($data && $code && $code < 400 && file_put_contents($dest,$data)!==false) return $name;
    return null;
}

// Canonical descriptions
$eqDesc = [
  'Volleyball Net' => 'Official-size volleyball net suitable for indoor/outdoor court setups; includes tension cords and poles (subject to availability).',
  'Badminton Net' => 'Regulation badminton net for singles and doubles play; lightweight and easy to assemble.',
  'Table Tennis Table' => 'Foldable table tennis setup with locking wheels; includes net post set. Paddles and balls issued separately.',
  'Board Games' => 'Mixed set of classic board and card games for student activities and socials. Inventory may vary.',
  'Basketball' => 'Indoor/outdoor composite leather basketballs; official size and weight.',
  'Volleyball' => 'Tournament-grade volleyballs for training and scrimmages.',
  'Badminton Rackets (pairs)' => 'Durable aluminum rackets issued in pairs; shuttlecocks provided upon request.',
  'Table Tennis Paddles (pairs)' => 'Recreational paddles issued in pairs; 40mm ABS balls available.',
  'Folding Tables' => 'Rectangular folding tables for meetings and events; wipe-clean surface.',
  'Folding Chairs' => 'Stackable folding chairs suitable for indoor events.',
  'Ladder - 6ft' => 'Aluminum step ladder for light maintenance tasks; requires approved use.',
  'Ladder - 12ft' => 'Extended height ladder for facilities work; use with faculty supervision.',
  'Projector - HD' => '1080p multimedia projector; HDMI input recommended; remote and case included when available.',
  'Television - 55" QLED' => '55-inch QLED display with HDR support; HDMI and USB inputs.',
  'Projector Screen - Portable' => 'Portable tripod screen for mobile presentations; matte white surface.',
  'Computer Monitor - 27"' => '27-inch IPS monitor; 1080p or higher; HDMI/DisplayPort depending on unit.',
  'HDMI Cable - 10ft' => 'High-speed HDMI cable (3m) for displays and projectors.',
  'Extension Cord - 25ft' => 'Heavy-duty extension cord with surge protection; 7.6m length.',
  'USB-C Charging Cable' => 'USB‑C charging/data cable; suitable for modern laptops and phones.',
  'VGA Cable' => 'Legacy VGA cable for older projectors and PCs.',
  'Wireless Microphone' => 'Handheld wireless microphone set; receiver included; AA batteries required.',
  'Wired Microphone' => 'Dynamic wired microphone with XLR cable; stage-ready.',
  'Portable Speakers' => 'Portable amplified speakers for small events; AUX/Bluetooth depending on unit.',
  'Headphones' => 'Closed-back headphones for labs and media work.',
  'Conference Tables' => 'Modular conference tables for seminars and meetings.',
  'Office Chairs' => 'Ergonomic office chairs with adjustable height and wheels.'
];

$facDesc = [
  'Campus Gymnasium' => 'Field (Ground Level). Full basketball court with stage and bleachers; suited for assemblies and sports events.',
  'Room 309 - Assembly Hall' => 'Large multi-purpose hall for assemblies and seminars; equipped with AV ports.',
  'Library' => 'Quiet study and resource center; open reading spaces and stacks.',
  'Consultation Room' => 'Small private room for academic consultations and meetings.',
  'Dance Room' => 'Mirrored studio with sound system; suitable for dance rehearsals and PE.',
  'Drawing Room' => 'Art room with drafting tables and storage; ventilation-equipped.',
  'Music Room' => 'Acoustic room with basic instruments and seating.',
  'Mac Computer Lab' => 'Lab with Apple computers for media and design courses.',
  'Science Laboratory' => 'Wet lab benches, safety gear, and prep area for experiments.'
];

// Image URL heuristics
require_once __DIR__ . '/seed_initial_data.php'; // reuse URL maps and helpers if present

$changed = ['equipment'=>0,'facilities'=>0];

// Equipment backfill
$res = $conn->query("SELECT id, name, image, description FROM equipment");
while($r = $res->fetch_assoc()){
  $id = (int)$r['id']; $name = $r['name'];
  $desc = trim((string)$r['description']);
  $img = trim((string)$r['image']);
  $set = [];
  if ($desc === '' || strtolower($desc) === 'lorem ipsum' || strtolower($desc) === 'lorem ipsum dolor sit amet, consectetur adipiscing elit. sed ut.' || $desc === 'nice') {
    if (isset($eqDesc[$name])) { $set['description'] = $eqDesc[$name]; }
  }
  if ($img === '' && isset($equipmentImageUrls[$name])){
    $file = downloadImageToUploads($equipmentImageUrls[$name], $name);
    if ($file) { $set['image'] = $file; }
  }
  if ($set){
    $parts = [];$vals=[];$types='';
    foreach($set as $k=>$v){ $parts[] = "$k=?"; $vals[]=$v; $types.='s'; }
    $vals[]=$id; $types.='i';
    $stmt = $conn->prepare("UPDATE equipment SET ".implode(',', $parts)." WHERE id=?");
    $stmt->bind_param($types, ...$vals); $stmt->execute();
    $changed['equipment']++;
  }
}

// Facilities backfill
$res = $conn->query("SELECT id, name, image, description FROM facilities");
while($r = $res->fetch_assoc()){
  $id = (int)$r['id']; $name = $r['name'];
  $desc = trim((string)$r['description']);
  $img = trim((string)$r['image']);
  $set = [];
  if ($desc === '' || strtolower($desc) === 'lorem ipsum dolor sit amet, consectetur adipiscing elit.'){
    foreach($facDesc as $key=>$val){ if (stripos($name, $key) !== false) { $set['description'] = $val; break; } }
  }
  if ($img === 'default.jpg' || $img === ''){
    $pick = null;
    foreach(['Assembly Hall','Computer Lab','Library','Consultation Room','Dance Room','Drawing Room','Music Room','Mac Computer Lab','Science Laboratory','Quadrangle','Gymnasium','Lobby'] as $k){ if (stripos($name,$k)!==false){ $pick=$k==='Gymnasium'?'Campus Gymnasium':$k; break; }}
    if ($pick && isset($facilityImageUrls[$pick])){
      $file = downloadImageToUploads($facilityImageUrls[$pick], $name);
      if ($file) { $set['image'] = $file; }
    }
  }
  if ($set){
    $parts = [];$vals=[];$types='';
    foreach($set as $k=>$v){ $parts[] = "$k=?"; $vals[]=$v; $types.='s'; }
    $vals[]=$id; $types.='i';
    $stmt = $conn->prepare("UPDATE facilities SET ".implode(',', $parts)." WHERE id=?");
    $stmt->bind_param($types, ...$vals); $stmt->execute();
    $changed['facilities']++;
  }
}

ok('Backfill completed', $changed);


