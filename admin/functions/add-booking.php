<?php
session_start();
require_once __DIR__ . '/../../includes/db_connect.php';

if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

$equipments = $conn->query("SELECT id, name FROM equipment ORDER BY name ASC");
$facilities = $conn->query("SELECT id, name FROM facilities ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role        = $_POST['role'];
    $fname       = trim($_POST['fname']);
    $mname       = trim($_POST['mname']);
    $lname       = trim($_POST['lname']);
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
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $diffDays = (int)$start->diff($end)->days + 1;

    // Restriction checks
    if ($role === 'student') {
        if ($type === 'Equipment' && $diffDays > 3) $errors[] = "Students can only book equipment for max 3 days.";
        if ($type === 'Facility') {
            if ($diffDays > 1) $errors[] = "Students can only book facilities for 1 day.";
            if ($start_time && $end_time) {
                $hours = (new DateTime($end_time))->diff(new DateTime($start_time))->h;
                if ($hours > 4) $errors[] = "Students can only book facilities for max 4 hours.";
            }
        }
    } elseif ($role === 'faculty') {
        if ($type === 'Equipment' && $diffDays > 1) $errors[] = "Faculty can only book equipment for 1 day.";
        if ($type === 'Facility') {
            if ($diffDays > 3) $errors[] = "Faculty can only book facilities for max 3 days.";
            if ($diffDays === 1 && $start_time && $end_time) {
                $hours = (new DateTime($end_time))->diff(new DateTime($start_time))->h;
                if ($hours > 8) $errors[] = "Faculty can only book facilities max 8 hours for one day.";
            }
        }
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO walkin_bookings 
            (role,fname,mname,lname,department,booking_type,item_id,purpose,start_time,end_time,from_date,to_date,return_time,status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'Walk-in')");
        $stmt->bind_param(
            "ssssssissssss",
            $role, $fname, $mname, $lname, $department, $type, $item_id, $purpose, $start_time, $end_time, $start_date, $end_date, $return_time
        );
        if ($stmt->execute()) {
            $_SESSION['alert'] = ['type'=>'success','message'=>'Walk-in booking added successfully!'];
            header("Location: ../bookings/walk-in_bookings.php");
            exit();
        } else {
            $errors[] = "Error: ".$stmt->error;
        }
    }

    if (!empty($errors)) {
        $_SESSION['alert'] = ['type'=>'error','message'=>implode("<br>", $errors)];
    }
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
<style>body{font-family:'Poppins',sans-serif;}</style>
</head>
<body class="bg-gray-100 flex min-h-screen">

<a href="javascript:history.back()" class="absolute top-4 left-4 flex items-center gap-2 text-green-600 hover:text-green-800">
  <i data-lucide="arrow-left" class="w-5 h-5"></i> Back
</a>

<main class="flex-1 p-6">
  <h1 class="text-3xl font-bold text-green-700 mb-6 text-center">Add Booking</h1>

  <form method="POST" class="bg-white p-6 rounded-2xl shadow-lg max-w-3xl mx-auto space-y-5">
    <!-- Role -->
    <div>
      <label class="block font-semibold mb-1">Role</label>
      <select name="role" id="role" class="w-full border rounded-lg p-3 bg-gray-50">
        <option value="student">Student</option>
        <option value="faculty">Faculty</option>
      </select>
    </div>

    <!-- Name -->
    <div class="grid grid-cols-3 gap-3">
      <input type="text" name="fname" placeholder="First Name" class="w-full border rounded-lg p-3" required>
      <input type="text" name="mname" placeholder="Middle Name" class="w-full border rounded-lg p-3">
      <input type="text" name="lname" placeholder="Last Name" class="w-full border rounded-lg p-3" required>
    </div>

    <input type="text" name="department" placeholder="Department" class="w-full border rounded-lg p-3" required>

    <!-- Type -->
    <div>
      <label class="font-semibold">Type</label>
      <select name="type" id="type" class="w-full border rounded-lg p-3 bg-gray-50">
        <option value="Equipment">Equipment</option>
        <option value="Facility">Facility</option>
      </select>
    </div>

    <!-- Duration -->
    <div>
      <label class="font-semibold">Duration</label>
      <select name="duration" id="duration" class="w-full border rounded-lg p-3 bg-gray-50">
        <option value="one">One Day</option>
        <option value="multiple">Multiple Days</option>
      </select>
    </div>

    <!-- Item -->
    <div>
      <label id="item-label" class="font-semibold mt-3">Equipment</label>
      <select name="item" id="item" class="w-full border rounded-lg p-3 bg-gray-50"></select>
    </div>

    <textarea name="purpose" placeholder="Purpose" class="w-full border rounded-lg p-3 bg-gray-50" required></textarea>

    <div id="date-time-fields"></div>

    <button type="submit" class="w-full bg-green-600 text-white font-semibold py-3 rounded-xl hover:bg-green-700 transition">Add Booking</button>
  </form>
</main>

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

function updateFormFields() {
  const role = document.getElementById('role').value;
  const type = document.getElementById('type').value;
  const duration = document.getElementById('duration').value;
  const container = document.getElementById('date-time-fields');
  container.innerHTML   = '';

  if (type === 'Facility') {
    if (duration === 'one') {
      container.innerHTML = `
        <div class="space-y-1">
          <label class="font-semibold">Start Time</label>
          <input type="time" id="start_time" name="start_time" class="w-full border rounded-lg p-3 bg-gray-50" required>
        </div>
        <div class="space-y-1">
          <label class="font-semibold">End Time</label>
          <input type="time" id="end_time" name="end_time" class="w-full border rounded-lg p-3 bg-gray-50" required>
        </div>`;
    } else {
      container.innerHTML = `
        <div class="space-y-1">
          <label class="font-semibold">Start Date</label>
          <input type="date" name="start_date" class="w-full border rounded-lg p-3 bg-gray-50" required>
        </div>
        <div class="space-y-1">
          <label class="font-semibold">To Date</label>
          <input type="date" name="end_date" class="w-full border rounded-lg p-3 bg-gray-50" required>
        </div>`;
    }
  } else { // Equipment
    if (duration === 'one') {
      container.innerHTML = `
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label class="font-semibold">Start Time</label>
            <input type="time" name="start_time" class="w-full border rounded-lg p-3 bg-gray-50" required>
          </div>
          <div class="space-y-1">
            <label class="font-semibold">End Time</label>
            <input type="time" name="end_time" class="w-full border rounded-lg p-3 bg-gray-50" required>
          </div>
        </div>`;
    } else {
      if (role === 'faculty') {
        container.innerHTML = `<div class="text-red-600 font-semibold">Faculty cannot book equipment for multiple days.</div>`;
      } else {
        container.innerHTML = `
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label class="font-semibold">Start Date</label>
              <input type="date" name="start_date" class="w-full border rounded-lg p-3 bg-gray-50" required>
            </div>
            <div class="space-y-1">
              <label class="font-semibold">To Date</label>
              <input type="date" name="end_date" class="w-full border rounded-lg p-3 bg-gray-50" required>
            </div>
            <div class="space-y-1">
              <label class="font-semibold">Start Time (First Day)</label>
              <input type="time" name="start_time" class="w-full border rounded-lg p-3 bg-gray-50" required>
            </div>
            <div class="space-y-1">
              <label class="font-semibold">End Time (Last Day)</label>
              <input type="time" name="end_time" class="w-full border rounded-lg p-3 bg-gray-50" required>
            </div>
          </div>`;
      }
    }
  }
}

// Event listeners
document.getElementById('type').addEventListener('change', () => {
  showItems();
  updateFormFields();
});
document.getElementById('duration').addEventListener('change', updateFormFields);
document.getElementById('role').addEventListener('change', updateFormFields);

// Initial load
document.addEventListener('DOMContentLoaded', () => {
  showItems();
  updateFormFields();
});
</script>

</body>
</html>

