<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Fetch all events
$events = $conn->query("SELECT * FROM event ORDER BY date DESC, date_from DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>EFMS | Admin Facilities Page</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
</style>
</head>
<body class="flex bg-gray-100">

  <!-- Sidebar (PHP include only) -->
  <?php include 'sidebar.php'; ?>

  <!-- Main Content -->
  <main class="flex-1 p-6">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-green-700">Manage Events</h1>
      <button onclick="openAddModal()" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800">+ Add Event</button>
    </div>

    <!-- Events Table -->
    <div class="bg-white rounded-xl shadow p-4 overflow-x-auto">
      <table class="w-full text-sm text-left border-collapse">
        <thead>
          <tr class="bg-gray-100 text-green-700">
            <th class="px-4 py-2">Name</th>
            <th class="px-4 py-2">Description</th>
            <th class="px-4 py-2">Date(s)</th>
            <th class="px-4 py-2">Time</th>
            <th class="px-4 py-2">Grade Level</th>
            <th class="px-4 py-2">Type</th>
            <th class="px-4 py-2">Status</th>
            <th class="px-4 py-2">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $events->fetch_assoc()): ?>
            <tr class="border-t">
              <td class="px-4 py-2 font-semibold"><?= htmlspecialchars($row['name']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($row['description']) ?></td>
              <td class="px-4 py-2">
                <?php if (!empty($row['date']) && $row['date'] !== "0000-00-00"): ?>
                  <?= date("M d, Y", strtotime($row['date'])) ?>
                <?php elseif (!empty($row['date_from']) && !empty($row['date_to'])): ?>
                  <?= date("M d, Y", strtotime($row['date_from'])) ?> - <?= date("M d, Y", strtotime($row['date_to'])) ?>
                <?php else: ?>
                  <span class="text-gray-400">No date</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-2"><?= date("h:i A", strtotime($row['start_time'])) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($row['grade_level']) ?></td>
              <td class="px-4 py-2"><?= htmlspecialchars($row['event_type']) ?></td>
              <td class="px-4 py-2">
                <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold 
                  <?= $row['status'] === 'Upcoming' ? 'bg-blue-100 text-blue-700' : 
                     ($row['status'] === 'Ongoing' ? 'bg-yellow-100 text-yellow-700' : 
                     'bg-green-100 text-green-700') ?>">
                  <?= htmlspecialchars($row['status']) ?>
                </span>
              <td class="px-4 py-2 flex gap-3">
                <!-- Edit -->
                <button onclick="editEvent(<?= $row['id'] ?>)" 
                        class="text-blue-600 hover:text-blue-800" 
                        title="Edit">
                  <i class="fas fa-edit"></i>
                </button>

                <!-- Delete -->
                <a href="functions/delete_event.php?id=<?= $row['id'] ?>" 
                  onclick="return confirm('Delete this event?')" 
                  class="text-red-600 hover:text-red-800" 
                  title="Delete">
                  <i class="fas fa-trash-alt"></i>
                </a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </main>

<!-- Add Event Modal -->
<div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-full max-w-lg max-h-[90vh] flex flex-col">
    
    <!-- Header -->
    <div class="p-6 border-b">
      <h2 class="text-xl font-bold text-green-700">Add Event</h2>
    </div>

    <!-- Scrollable Body -->
    <div class="p-6 overflow-y-auto flex-1">
      <form id="addEventForm" action="functions/add_event.php" method="POST" enctype="multipart/form-data" class="space-y-3">
        
        <!-- Name -->
        <div>
          <label class="block text-sm font-semibold">Name</label>
          <input type="text" name="name" class="w-full border rounded-lg px-3 py-2" required>
        </div>

        <!-- Description -->
        <div>
          <label class="block text-sm font-semibold">Description</label>
          <textarea name="description" rows="3" class="w-full border rounded-lg px-3 py-2" required></textarea>
        </div>

        <!-- Event Duration -->
        <div>
          <label class="block text-sm font-semibold">Event Duration</label>
          <select id="eventDuration" name="duration" class="w-full border rounded-lg px-3 py-2" onchange="toggleDateFields()">
            <option value="one-day">One Day</option>
            <option value="multi-day">Multiple Days</option>
          </select>
        </div>

        <!-- One-Day Fields -->
        <div id="oneDayFields">
          <label class="block text-sm font-semibold">Date</label>
          <input type="date" name="date" class="w-full border rounded-lg px-3 py-2">
        </div>

        <!-- Multi-Day Fields -->
        <div id="multiDayFields" class="hidden">
          <label class="block text-sm font-semibold">From</label>
          <input type="date" name="date_from" class="w-full border rounded-lg px-3 py-2">
          <label class="block text-sm font-semibold mt-2">To</label>
          <input type="date" name="date_to" class="w-full border rounded-lg px-3 py-2">
        </div>

        <!-- Start Time -->
        <div>
          <label class="block text-sm font-semibold">Start Time</label>
          <input type="time" name="start_time" class="w-full border rounded-lg px-3 py-2" required>
        </div>

        <!-- Grade Level -->
        <div>
          <label class="block text-sm font-semibold">Grade Level</label>
          <select name="grade_level" class="w-full border rounded-lg px-3 py-2" required>
            <option value="K-12">K-12</option>
            <option value="TED">TED</option>
            <option value="All">All</option>
          </select>
        </div>

        <!-- Event Type -->
        <div>
          <label class="block text-sm font-semibold">Event Type</label>
          <select name="event_type" class="w-full border rounded-lg px-3 py-2" required>
            <option value="Academic">Academic</option>
            <option value="Non-academic">Non-academic</option>
          </select>
        </div>

        <!-- Image Upload -->
        <div>
          <label class="block text-sm font-semibold">Image</label>
          <input type="file" name="image" class="w-full border rounded-lg px-3 py-2">
        </div>
      </form>
    </div>

    <!-- Footer Buttons -->
    <div class="p-4 border-t flex justify-end gap-2">
      <button type="button" onclick="closeAddModal()" class="bg-gray-400 text-white px-4 py-2 rounded-lg hover:bg-gray-500">
        Cancel
      </button>
      <button type="submit" form="addEventForm" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800">
        Save
      </button>
    </div>
  </div>
</div>

<!-- Edit Event Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-xl shadow-lg w-full max-w-lg max-h-[90vh] flex flex-col">
    
    <!-- Header -->
    <div class="p-6 border-b">
      <h2 class="text-xl font-bold text-green-700">Edit Event</h2>
    </div>

    <!-- Scrollable Body -->
    <div class="p-6 overflow-y-auto flex-1">
      <form id="editEventForm" action="functions/edit_event.php" method="POST" enctype="multipart/form-data" class="space-y-3">
        <input type="hidden" name="id" id="edit_id">

        <div>
          <label class="block text-sm font-semibold">Name</label>
          <input type="text" name="name" id="edit_name" class="w-full border rounded-lg px-3 py-2" required>
        </div>

        <div>
          <label class="block text-sm font-semibold">Description</label>
          <textarea name="description" id="edit_description" rows="3" class="w-full border rounded-lg px-3 py-2" required></textarea>
        </div>

        <div>
          <label class="block text-sm font-semibold">Event Duration</label>
          <select id="edit_duration" name="duration" class="w-full border rounded-lg px-3 py-2" onchange="toggleEditDateFields()">
            <option value="one-day">One Day</option>
            <option value="multi-day">Multiple Days</option>
          </select>
        </div>

        <div id="edit_oneDayFields">
          <label class="block text-sm font-semibold">Date</label>
          <input type="date" name="date" id="edit_date" class="w-full border rounded-lg px-3 py-2">
        </div>

        <div id="edit_multiDayFields" class="hidden">
          <label class="block text-sm font-semibold">From</label>
          <input type="date" name="date_from" id="edit_date_from" class="w-full border rounded-lg px-3 py-2">
          <label class="block text-sm font-semibold mt-2">To</label>
          <input type="date" name="date_to" id="edit_date_to" class="w-full border rounded-lg px-3 py-2">
        </div>

        <div>
          <label class="block text-sm font-semibold">Start Time</label>
          <input type="time" name="start_time" id="edit_start_time" class="w-full border rounded-lg px-3 py-2" required>
        </div>

        <div>
          <label class="block text-sm font-semibold">Grade Level</label>
          <select name="grade_level" id="edit_grade_level" class="w-full border rounded-lg px-3 py-2" required>
            <option value="K-12">K-12</option>
            <option value="TED">TED</option>
            <option value="All">All</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-semibold">Event Type</label>
          <select name="event_type" id="edit_event_type" class="w-full border rounded-lg px-3 py-2" required>
            <option value="Academic">Academic</option>
            <option value="Non-academic">Non-academic</option>
          </select>
        </div>

<div>
  <label class="block text-sm font-semibold">Status</label>
  <select name="status" id="edit_status" class="w-full border rounded-lg px-3 py-2" required>
    <option value="Upcoming">Upcoming</option>
    <option value="Ongoing">Ongoing</option>
    <option value="Completed">Completed</option>
  </select>
</div>

<div>
  <label class="block text-sm font-semibold">Image</label>
  <input type="file" name="image" class="w-full border rounded-lg px-3 py-2">
</div>

      </form>
    </div>

    <!-- Footer -->
    <div class="p-4 border-t flex justify-end gap-2">
      <button type="button" onclick="closeEditModal()" class="bg-gray-400 text-white px-4 py-2 rounded-lg hover:bg-gray-500">Cancel</button>
      <button type="submit" form="editEventForm" class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800">Update</button>
    </div>
  </div>
</div>


  <script>
    function openAddModal() {
      document.getElementById('addModal').classList.remove('hidden');
      document.getElementById('addModal').classList.add('flex');
    }
    function closeAddModal() {
      document.getElementById('addModal').classList.add('hidden');
      document.getElementById('addModal').classList.remove('flex');
    }
    function toggleDateFields() {
      const duration = document.getElementById('eventDuration').value;
      document.getElementById('oneDayFields').classList.toggle('hidden', duration !== 'one-day');
      document.getElementById('multiDayFields').classList.toggle('hidden', duration !== 'multi-day');
    }

    function editEvent(id) {
  fetch("functions/get_event.php?id=" + id)
    .then(res => res.json())
    .then(data => {
      document.getElementById('edit_id').value = data.id;
      document.getElementById('edit_name').value = data.name;
      document.getElementById('edit_description').value = data.description;
      document.getElementById('edit_start_time').value = data.start_time;
      document.getElementById('edit_grade_level').value = data.grade_level;
      document.getElementById('edit_event_type').value = data.event_type;

      if (data.date) {
        document.getElementById('edit_duration').value = "one-day";
        document.getElementById('edit_date').value = data.date;
        toggleEditDateFields();
      } else {
        document.getElementById('edit_duration').value = "multi-day";
        document.getElementById('edit_date_from').value = data.date_from;
        document.getElementById('edit_date_to').value = data.date_to;
        toggleEditDateFields();
      }

      openEditModal();
    });
}

function openEditModal() {
  document.getElementById('editModal').classList.remove('hidden');
  document.getElementById('editModal').classList.add('flex');
}
function closeEditModal() {
  document.getElementById('editModal').classList.add('hidden');
  document.getElementById('editModal').classList.remove('flex');
}
function toggleEditDateFields() {
  const duration = document.getElementById('edit_duration').value;
  document.getElementById('edit_oneDayFields').classList.toggle('hidden', duration !== 'one-day');
  document.getElementById('edit_multiDayFields').classList.toggle('hidden', duration !== 'multi-day');
}

  </script>

<?php if (isset($_SESSION['success'])): ?>
<script>
Swal.fire({
    toast: true,
    icon: 'success',
    title: '<?= $_SESSION['success'] ?>',
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['success']); endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<script>
Swal.fire({
    toast: true,
    icon: 'error',
    title: '<?= $_SESSION['error'] ?>',
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});
</script>
<?php unset($_SESSION['error']); endif; ?>

</body>
</html>
