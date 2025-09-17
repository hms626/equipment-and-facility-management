<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect if not logged in or not a faculty
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

$username = $_SESSION['username'];

// Fetch first name if not already in session
if (!isset($_SESSION['fname'])) {
    $stmt = $conn->prepare("SELECT fname FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->bind_result($fname);
    $stmt->fetch();
    $_SESSION['fname'] = $fname ?? '';
    $stmt->close();
}

// Fetch user ID, fullname, and email
$stmt = $conn->prepare("SELECT id, fullname, email FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$stmt->bind_result($user_id, $fullname, $email);
$stmt->fetch();
$_SESSION['user_id'] = $user_id ?? null;
$_SESSION['fullname'] = $fullname ?? '';
$_SESSION['email'] = $email ?? '';
$stmt->close();

// Fetch upcoming academic events
$today = date('Y-m-d');
$events = [];
$stmt = $conn->prepare("
    SELECT id, name, description, date_from, date_to, start_time, grade_level 
    FROM event 
    WHERE LOWER(event_type)='academic' 
      AND (date_to >= ? OR date_to = '0000-00-00') 
    ORDER BY date_from ASC
");
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $events[] = $row;
    }
}
$stmt->close();

// Fetch upcoming non-academic events (info section)
$nonAcademic = [];
$stmt = $conn->prepare("
    SELECT name, description, date_from, date_to, start_time, image
    FROM event
    WHERE LOWER(event_type)='non-academic'
      AND status='Upcoming'
    ORDER BY COALESCE(NULLIF(date,'0000-00-00'), date_from) ASC
    LIMIT 6
");
$stmt->execute();
$result = $stmt->get_result();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        if ($row['date_to'] == '0000-00-00' || empty($row['date_to'])) {
            $row['date_to'] = $row['date_from'];
        }
        $nonAcademic[] = $row;
    }
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Faculty Dashboard | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">

  <!-- Email Alert -->
  <?php if (empty($_SESSION['email'])): ?>
    <div class="mb-6 p-4 rounded-lg bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 flex items-center gap-3 fade-in">
      <i data-lucide="alert-triangle" class="w-6 h-6"></i>
      <p><strong>Important:</strong> You haven’t added your email yet. Please update it in <a href="settings.php" class="underline text-yellow-700 font-semibold">Account Settings</a> to receive important notifications.</p>
    </div>
  <?php endif; ?>

  <!-- Welcome & User Info -->
  <div class="mb-6 fade-in">
    <h1 class="text-3xl font-bold text-green-700">Welcome, Teacher <?= htmlspecialchars($_SESSION['fname'] ?? $fname) ?>!</h1>
    <p id="datetime" class="text-gray-600 mt-1"></p>
  </div>

  <!-- Filters -->
  <div class="mb-4 flex flex-col sm:flex-row gap-3 fade-in">
    <input id="eventSearch" type="text" placeholder="Search events..." class="border rounded px-3 py-2 flex-1" />
    <select id="eventType" class="border rounded px-3 py-2">
      <option value="all" selected>All</option>
      <option value="academic">Academic</option>
      <option value="non-academic">Non-academic</option>
    </select>
  </div>

  <!-- Upcoming Academic Events -->
  <div class="fade-in" id="academicSection">
    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Upcoming Academic Events</h2>
    <?php if (!empty($events)): ?>
      <div class="space-y-4">
        <?php foreach($events as $event): ?>
          <div class="flex flex-col md:flex-row bg-white rounded-xl shadow-md overflow-hidden hover:shadow-xl transition duration-300">
            
            <!-- Date section -->
            <div class="bg-green-700 text-white px-4 py-4 flex flex-row md:flex-col items-center justify-center md:w-24 w-full">
              <span class="text-xl font-bold md:text-xl mr-2 md:mr-0"><?= date('d', strtotime($event['date_from'])) ?></span>
              <span class="text-sm uppercase"><?= date('M', strtotime($event['date_from'])) ?></span>
            </div>
            
            <!-- Event details -->
            <div class="flex-1 p-4">
              <div class="flex items-center justify-between mb-1 flex-col sm:flex-row">
            <a href="../event_details.php?id=<?= urlencode($event['id']) ?>" class="text-lg font-semibold text-green-700 hover:underline">
              <?= htmlspecialchars($event['name']) ?>
            </a>
                <span class="text-gray-500 text-sm mt-1 sm:mt-0"><?= date('h:i A', strtotime($event['start_time'])) ?></span>
              </div>
              <p class="text-gray-600 text-sm mb-2"><?= htmlspecialchars($event['description']) ?></p>
              <span class="text-gray-500 text-xs">Grade Level: <?= htmlspecialchars($event['grade_level']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-gray-500">No upcoming academic events.</p>
    <?php endif; ?>
  </div>

  <!-- Campus Events (Non-academic) -->
  <div class="fade-in mt-10" id="nonAcademicSection">
    <h2 class="text-2xl font-semibold text-gray-800 mb-6">Campus Events</h2>
    <?php if (!empty($nonAcademic)): ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php foreach($nonAcademic as $ev): ?>
      <a href="#" onclick="openEventModal(<?= (int)$ev['id'] ?>);return false;" class="bg-white rounded-xl shadow hover:shadow-lg transition overflow-hidden block">
        <div class="h-36 bg-gray-100">
          <?php 
            require_once __DIR__ . '/../includes/path_helpers.php';
            $imgSrc = !empty($ev['image']) ? event_image_src_from_db($ev['image']) : null;
            $imgFs  = $imgSrc ? event_image_filesystem_path($imgSrc) : null;
          ?>
          <?php if ($imgSrc && $imgFs && file_exists($imgFs)): ?>
            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Event" class="w-full h-full object-cover">
          <?php endif; ?>
        </div>
        <div class="p-4">
          <div class="flex items-center justify-between mb-1">
            <h3 class="text-md font-semibold text-gray-800 truncate"><?= htmlspecialchars($ev['name']) ?></h3>
            <?php if(!empty($ev['start_time'])): ?>
              <span class="text-gray-500 text-xs ml-2 shrink-0"><?= date('h:i A', strtotime($ev['start_time'])) ?></span>
            <?php endif; ?>
          </div>
          <?php if (!empty($ev['description'])): ?>
          <p class="text-gray-600 text-sm line-clamp-2"><?= htmlspecialchars($ev['description']) ?></p>
          <?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="text-gray-500">No campus events at this time.</p>
    <?php endif; ?>
  </div>

</main>

<script>
  function updateDateTime() {
    const now = new Date();
    const options = { 
      weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', 
      hour: '2-digit', minute:'2-digit', second:'2-digit' 
    };
    document.getElementById('datetime').textContent = now.toLocaleDateString('en-US', options);
  }
  updateDateTime();
  setInterval(updateDateTime, 1000);

  // Client-side filtering
  const searchInput = document.getElementById('eventSearch');
  const typeSelect = document.getElementById('eventType');
  const academicSection = document.getElementById('academicSection');
  const nonAcademicSection = document.getElementById('nonAcademicSection');

  function filterLists() {
    const term = (searchInput.value || '').toLowerCase();
    const type = (typeSelect.value || 'all');
    academicSection.style.display = (type === 'all' || type === 'academic') ? '' : 'none';
    nonAcademicSection.style.display = (type === 'all' || type === 'non-academic') ? '' : 'none';

    document.querySelectorAll('#academicSection .flex').forEach(card => {
      const text = card.textContent.toLowerCase();
      card.style.display = text.includes(term) ? '' : 'none';
    });
    document.querySelectorAll('#nonAcademicSection .block').forEach(card => {
      const text = card.textContent.toLowerCase();
      card.style.display = text.includes(term) ? '' : 'none';
    });
  }
  searchInput.addEventListener('input', filterLists);
  typeSelect.addEventListener('change', filterLists);
</script>
<!-- shared modal loader -->
<script>
  (function(){
    if(!document.getElementById('eventModalBackdrop')){
      const div = document.createElement('div');
      div.id = 'eventModalBackdrop';
      div.className = 'event-modal-backdrop';
      div.innerHTML = '<div class="event-modal"><div class="modal-header"><strong id="evTitle">Event</strong><button class="modal-close" onclick="closeEventModal()">×</button></div><div class="modal-body" id="evBody">Loading...</div></div>';
      document.body.appendChild(div);
    }
  })();
  function closeEventModal(){ document.getElementById('eventModalBackdrop').style.display='none'; }
  async function openEventModal(id){
    try{
      const res = await fetch('../api/get_event.php?id='+encodeURIComponent(id), { credentials: 'same-origin' });
      const data = await res.json();
      if(!data.success){ window.location.href = '../event_details.php?id='+id; return; }
      const e = data.event;
      document.getElementById('evTitle').textContent = e.name;
      const dateRange = e.date && e.date!=='0000-00-00' ? new Date(e.date).toDateString() : (e.date_from ? new Date(e.date_from).toDateString() + (e.date_to && e.date_to!=='0000-00-00' ? ' - ' + new Date(e.date_to).toDateString() : '') : 'Date TBA');
      const time = e.start_time ? new Date('1970-01-01T'+e.start_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
      const end = e.end_time ? new Date('1970-01-01T'+e.end_time).toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'}) : '';
      const img = e.extras.banner_image || e.image || e.extras.card_image;
      const imgHtml = img ? '<img src="'+img+'" style="width:100%;max-height:300px;object-fit:cover;border-radius:8px;margin-bottom:12px">' : '';
      const body = `${imgHtml}<div class=\"text-muted mb-2\">${e.event_type} • ${e.grade_level || ''}</div><div><strong>${dateRange}</strong> ${time ? ' • '+time+(end? ' - '+end : '') : ''}</div>${e.description ? '<p class=\"mt-2\">'+escapeHtml(e.description)+'</p>' : ''}`;
      document.getElementById('evBody').innerHTML = body;
      document.getElementById('eventModalBackdrop').style.display='flex';
    }catch(err){ window.location.href = '../event_details.php?id='+id; }
  }
  function escapeHtml(str){ return (str||'').replace(/[&<>"']/g, s=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[s])); }
</script>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
