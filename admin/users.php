<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Get totals for each role
$roles = ['admin', 'student', 'faculty'];
$totals = [];

foreach ($roles as $role) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $totals[$role] = $count;
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>EFMS | Admin Users Page</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="../assets/logo.png">

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    
    <?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Top Bar -->
    <div class="flex justify-between items-center p-5 bg-white shadow">
        <h1 class="text-2xl font-bold text-green-700">Users</h1>
        <button class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i> Add User
        </button>
    </div>

<!-- Add User Modal -->
<div id="addUserModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 overflow-auto">
  <div class="bg-white rounded-xl w-full max-w-md p-6 relative mx-4 my-8 shadow-lg">
    <h2 class="text-2xl font-bold mb-4 text-center">Add New User</h2>
    
    <form id="addUserForm" action="functions/add_user.php" method="POST" class="space-y-4 max-h-[80vh] overflow-y-auto pr-2">
      
      <!-- Username / Access ID -->
      <div>
        <label for="username" class="block font-semibold text-gray-700">Access ID</label>
        <input type="text" id="username" name="username" placeholder="R2023029811@feuroosevelt.edu.ph" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Password -->
      <div>
        <label for="password" class="block font-semibold text-gray-700">Password</label>
        <input type="password" id="password" name="password" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- First Name -->
      <div>
        <label for="fname" class="block font-semibold text-gray-700">First Name</label>
        <input type="text" id="fname" name="fname" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Middle Name -->
      <div>
        <label for="mname" class="block font-semibold text-gray-700">Middle Name</label>
        <input type="text" id="mname" name="mname"
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Last Name -->
      <div>
        <label for="lname" class="block font-semibold text-gray-700">Last Name</label>
        <input type="text" id="lname" name="lname" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Department -->
      <div>
        <label for="department" class="block font-semibold text-gray-700">Department</label>
        <input type="text" id="department" name="department" placeholder="IT, HRM, etc."
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Role -->
      <div>
        <label for="role" class="block font-semibold text-gray-700">Role</label>
        <select id="role" name="role" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
          <option value="">Select Role</option>
          <option value="student">Student</option>
          <option value="faculty">Teacher</option>
        </select>
      </div>

      <!-- Buttons -->
      <div class="flex flex-col sm:flex-row justify-end gap-2 mt-4">
        <button type="button" onclick="toggleModal(false)"
          class="px-4 py-2 rounded-lg bg-gray-300 hover:bg-gray-400 transition w-full sm:w-auto">Cancel</button>
        <button type="submit"
          class="px-4 py-2 rounded-lg bg-green-700 text-white hover:bg-green-800 transition w-full sm:w-auto">Add User</button>
      </div>
    </form>
  </div>
</div>


<script>
  const modal = document.getElementById('addUserModal');
  const addBtn = document.querySelector('button.bg-green-700 i[data-lucide="plus"]').parentElement;
  function toggleModal(show) {
    if (show) {
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    } else {
      modal.classList.add('hidden');
      modal.classList.remove('flex');
    }
  }

  addBtn.addEventListener('click', () => toggleModal(true));
</script>


<!-- User Stats -->
<div class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-5">
    <?php 
    $stats = [
        ['count' => $totals['admin'], 'label' => 'Admins', 'icon' => 'shield', 'bg' => 'bg-green-100', 'text' => 'text-green-700'],
        ['count' => $totals['student'], 'label' => 'Students', 'icon' => 'graduation-cap', 'bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
        ['count' => $totals['faculty'], 'label' => 'Faculty', 'icon' => 'book-user', 'bg' => 'bg-yellow-100', 'text' => 'text-yellow-700'],
    ];
    foreach($stats as $s):
    ?>
    <div class="bg-white rounded-xl shadow p-5 flex items-center gap-4 hover:shadow-lg transition">
        <div class="<?= $s['bg'] ?> <?= $s['text'] ?> p-4 rounded-full flex items-center justify-center text-xl">
            <i data-lucide="<?= $s['icon'] ?>" class="w-6 h-6"></i>
        </div>
        <div>
            <h2 class="text-2xl font-bold"><?= $s['count'] ?></h2>
            <p class="text-gray-600 font-medium"><?= $s['label'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Search Bar -->
<div class="p-5">
  <div class="flex flex-col sm:flex-row gap-3">
    <input type="text" id="userSearch" placeholder="Search users..." 
           class="flex-1 px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-green-500 focus:outline-none">
  </div>
</div>

<!-- User Management with Tabs -->
<div class="p-5">
    <!-- Tabs -->
    <div class="flex border-b border-gray-200 mb-4">
        <button onclick="showTab('admins')" id="tab-admins"
            class="px-4 py-2 font-medium text-sm text-green-700 border-b-2 border-green-700">
            Admins
        </button>
        <button onclick="showTab('students')" id="tab-students"
            class="px-4 py-2 font-medium text-sm text-gray-600 hover:text-green-700">
            Students
        </button>
        <button onclick="showTab('faculty')" id="tab-faculty"
            class="px-4 py-2 font-medium text-sm text-gray-600 hover:text-green-700">
            Faculty
        </button>
    </div>

<!-- Admins Table -->
<div id="admins" class="tab-content">
    <table class="w-full bg-white rounded-xl shadow text-sm">
        <thead class="bg-green-700 text-white uppercase text-xs">
            <tr>
                <th class="p-3 text-left">Full Name</th>
                <th class="p-3 text-left">Access ID</th>
                <th class="p-3 text-left">Role</th>
                <th class="p-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT * FROM users WHERE role='admin' ORDER BY lname ASC, fname ASC");
            if ($result->num_rows > 0):
                while ($user = $result->fetch_assoc()):
                    $fullname = htmlspecialchars($user['fname'] . ' ' . ($user['mname'] ? $user['mname'] . ' ' : '') . $user['lname']);
            ?>
            <tr class="border-b hover:bg-gray-50">
                <td class="p-3"><?= $fullname ?></td>
                <td class="p-3"><?= htmlspecialchars($user['username']) ?></td>
                <td class="p-3"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">Admin</span></td>
                <td class="p-3 flex gap-2">
                    <button class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 text-sm edit-btn"
                        data-id="<?= $user['id'] ?>" 
                        data-fname="<?= htmlspecialchars($user['fname']) ?>"
                        data-mname="<?= htmlspecialchars($user['mname']) ?>"
                        data-lname="<?= htmlspecialchars($user['lname']) ?>"
                        data-username="<?= htmlspecialchars($user['username']) ?>" 
                        data-role="<?= $user['role'] ?>"
                        data-department="<?= htmlspecialchars($user['department']) ?>">
                        Edit
                    </button>
                    <a href="functions/delete_user.php?id=<?= $user['id'] ?>"
                       onclick="return confirm('Are you sure?');"
                       class="bg-red-100 text-red-600 px-3 py-1 rounded-lg hover:bg-red-200 text-sm">
                        Delete
                    </a>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="4" class="p-3 text-center text-gray-500">No admins found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Students Table -->
<div id="students" class="tab-content hidden">
    <table class="w-full bg-white rounded-xl shadow text-sm">
        <thead class="bg-green-700 text-white uppercase text-xs">
            <tr>
                <th class="p-3 text-left">Full Name</th>
                <th class="p-3 text-left">Access ID</th>
                <th class="p-3 text-left">Department</th>
                <th class="p-3 text-left">Role</th>
                <th class="p-3 text-left">Account Status</th>
                <th class="p-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT * FROM users WHERE role='student' ORDER BY lname ASC, fname ASC");
            if ($result->num_rows > 0):
                while ($user = $result->fetch_assoc()):
                    $fullname = htmlspecialchars($user['fname'] . ' ' . ($user['mname'] ? $user['mname'] . ' ' : '') . $user['lname']);
                    $status_label = $user['account_status'] === 'locked' 
                        ? '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Locked</span>'
                        : '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">Active</span>';
            ?>
            <tr class="border-b hover:bg-gray-50">
                <td class="p-3"><?= $fullname ?></td>
                <td class="p-3"><?= htmlspecialchars($user['username']) ?></td>
                <td class="p-3"><?= htmlspecialchars($user['department']) ?></td>
                <td class="p-3"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">Student</span></td>
                <td class="p-3"><?= $status_label ?></td>
                <td class="p-3 flex gap-2">
                    <button class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 text-sm edit-btn"
                        data-id="<?= $user['id'] ?>" 
                        data-fname="<?= htmlspecialchars($user['fname']) ?>"
                        data-mname="<?= htmlspecialchars($user['mname']) ?>"
                        data-lname="<?= htmlspecialchars($user['lname']) ?>"
                        data-username="<?= htmlspecialchars($user['username']) ?>" 
                        data-role="<?= $user['role'] ?>"
                        data-status="<?= $user['account_status'] ?>"
                        data-department="<?= htmlspecialchars($user['department']) ?>">
                        Edit
                    </button>
                    <a href="functions/delete_user.php?id=<?= $user['id'] ?>"
                       onclick="return confirm('Are you sure?');"
                       class="bg-red-100 text-red-600 px-3 py-1 rounded-lg hover:bg-red-200 text-sm">
                        Delete
                    </a>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" class="p-3 text-center text-gray-500">No students found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Faculty Table -->
<div id="faculty" class="tab-content hidden">
    <table class="w-full bg-white rounded-xl shadow text-sm">
        <thead class="bg-green-700 text-white uppercase text-xs">
            <tr>
                <th class="p-3 text-left">Full Name</th>
                <th class="p-3 text-left">Access ID</th>
                <th class="p-3 text-left">Department</th>
                <th class="p-3 text-left">Role</th>
                <th class="p-3 text-left">Account Status</th>
                <th class="p-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT * FROM users WHERE role='faculty' ORDER BY lname ASC, fname ASC");
            if ($result->num_rows > 0):
                while ($user = $result->fetch_assoc()):
                    $fullname = htmlspecialchars($user['fname'] . ' ' . ($user['mname'] ? $user['mname'] . ' ' : '') . $user['lname']);
                    $status_label = $user['account_status'] === 'locked' 
                        ? '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Locked</span>'
                        : '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-700">Active</span>';
            ?>
            <tr class="border-b hover:bg-gray-50">
                <td class="p-3"><?= $fullname ?></td>
                <td class="p-3"><?= htmlspecialchars($user['username']) ?></td>
                <td class="p-3"><?= htmlspecialchars($user['department']) ?></td>
                <td class="p-3"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">Faculty</span></td>
                <td class="p-3"><?= $status_label ?></td>
                <td class="p-3 flex gap-2">
                    <button class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 text-sm edit-btn"
                        data-id="<?= $user['id'] ?>" 
                        data-fname="<?= htmlspecialchars($user['fname']) ?>"
                        data-mname="<?= htmlspecialchars($user['mname']) ?>"
                        data-lname="<?= htmlspecialchars($user['lname']) ?>"
                        data-username="<?= htmlspecialchars($user['username']) ?>" 
                        data-role="<?= $user['role'] ?>"
                        data-status="<?= $user['account_status'] ?>"
                        data-department="<?= htmlspecialchars($user['department']) ?>">
                        Edit
                    </button>
                    <a href="functions/delete_user.php?id=<?= $user['id'] ?>"
                       onclick="return confirm('Are you sure?');"
                       class="bg-red-100 text-red-600 px-3 py-1 rounded-lg hover:bg-red-200 text-sm">
                        Delete
                    </a>
                </td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" class="p-3 text-center text-gray-500">No faculty found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function showTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('[id^="tab-"]').forEach(el => el.classList.remove('border-green-700','text-green-700','border-b-2'));
    document.getElementById(tabId).classList.remove('hidden');
    document.getElementById('tab-' + tabId).classList.add('border-green-700','text-green-700','border-b-2');
}

// Live search for active tab only
document.getElementById("userSearch").addEventListener("keyup", function () {
    const searchValue = this.value.toLowerCase();
    const activeTab = document.querySelector(".tab-content:not(.hidden)");
    const rows = activeTab.querySelectorAll("tbody tr");

    rows.forEach(row => {
        const fullname = row.cells[0].textContent.toLowerCase();
        const username = row.cells[1].textContent.toLowerCase();
        const role = row.cells[2].textContent.toLowerCase();

        row.style.display = (fullname.includes(searchValue) || username.includes(searchValue) || role.includes(searchValue)) ? "" : "none";
    });
});
</script>


<script>
// Live Search Function
  document.getElementById("userSearch").addEventListener("keyup", function () {
    const searchValue = this.value.toLowerCase();
    const rows = document.querySelectorAll("#userTable tbody tr");

    rows.forEach(row => {
      const fullname = row.cells[0].textContent.toLowerCase();
      const username = row.cells[1].textContent.toLowerCase();
      const role = row.cells[2].textContent.toLowerCase();

      if (fullname.includes(searchValue) || username.includes(searchValue) || role.includes(searchValue)) {
        row.style.display = "";
      } else {
        row.style.display = "none";
      }
    });
  });


function showTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('[id^="tab-"]').forEach(el => el.classList.remove('border-green-700','text-green-700','border-b-2'));
    document.getElementById(tabId).classList.remove('hidden');
    document.getElementById('tab-' + tabId).classList.add('border-green-700','text-green-700','border-b-2');
}
</script>

<!-- Lucide icons script at the bottom of your page -->
<script src="https://unpkg.com/lucide@latest"></script>
<script>
    lucide.createIcons();
</script>


<?php
$success = isset($_SESSION['user_success']) ? $_SESSION['user_success'] : '';
unset($_SESSION['user_success']);
$error = isset($_SESSION['user_error']) ? $_SESSION['user_error'] : '';
unset($_SESSION['user_error']);
?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if ($success): ?>
<script>
Swal.fire({
  toast: true,
  position: 'top-end',
  icon: 'success',
  title: '<?= htmlspecialchars($success) ?>',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true
});
</script>
<?php endif; ?>
<?php if ($error): ?>
<script>
Swal.fire({
  toast: true,
  position: 'top-end',
  icon: 'error',
  title: '<?= htmlspecialchars($error) ?>',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true
});
</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        const fname = btn.dataset.fname || '';
        const mname = btn.dataset.mname || '';
        const lname = btn.dataset.lname || '';
        const username = btn.dataset.username || '';
        const department = btn.dataset.department || '';
        const role = btn.dataset.role || '';
        const account_status = btn.dataset.status || 'active';

        Swal.fire({
            title: 'Edit User',
            html: `
                <div style="display: flex; flex-direction: column; gap: 10px; text-align: left;">
                    <label>First Name</label>
                    <input id="swal-fname" class="swal2-input" placeholder="First Name" value="${fname}">
                    
                    <label>Middle Name</label>
                    <input id="swal-mname" class="swal2-input" placeholder="Middle Name" value="${mname}">
                    
                    <label>Last Name</label>
                    <input id="swal-lname" class="swal2-input" placeholder="Last Name" value="${lname}">
                    
                    <label>Username</label>
                    <input id="swal-username" class="swal2-input" placeholder="Username" value="${username}">
                    
                    <label>Department</label>
                    <input id="swal-department" class="swal2-input" placeholder="Department" value="${department}">
                    
                    <label>Role</label>
                    <select id="swal-role" class="swal2-select">
                        <option value="admin" ${role==='admin'?'selected':''}>Admin</option>
                        <option value="student" ${role==='student'?'selected':''}>Student</option>
                        <option value="faculty" ${role==='faculty'?'selected':''}>Faculty</option>
                    </select>
                    
                    <label>Account Status</label>
                    <select id="swal-status" class="swal2-select">
                        <option value="active" ${account_status==='active'?'selected':''}>Active</option>
                        <option value="locked" ${account_status==='locked'?'selected':''}>Locked</option>
                    </select>
                </div>
            `,
            focusConfirm: false,
            showCancelButton: true,
            width: 450,
            padding: '1.5rem',
            confirmButtonText: 'Update',
            cancelButtonText: 'Cancel',
            preConfirm: () => {
                return {
                    id: id,
                    fname: document.getElementById('swal-fname').value.trim(),
                    mname: document.getElementById('swal-mname').value.trim(),
                    lname: document.getElementById('swal-lname').value.trim(),
                    username: document.getElementById('swal-username').value.trim(),
                    department: document.getElementById('swal-department').value.trim(),
                    role: document.getElementById('swal-role').value,
                    account_status: document.getElementById('swal-status').value
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('functions/edit_user.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(result.value)
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success){
                        Swal.fire({
                            icon: 'success',
                            title: 'User updated!',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => location.reload());
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(err => Swal.fire('Error', err, 'error'));
            }
        });
    });
});
</script>



</body>
</html>
