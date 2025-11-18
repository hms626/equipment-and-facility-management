<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['admin']);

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
    /* EFMS modal base styles to align Edit with Add modal */
    .efms-modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 50; padding: 1rem; }
    .efms-modal-backdrop.show { display: flex; }
    .efms-modal { background: #ffffff; border-radius: 1rem; width: 100%; max-width: 42rem; box-shadow: 0 10px 25px rgba(0,0,0,0.15); overflow: hidden; }
    .efms-modal__header { display:flex; align-items:center; justify-content: space-between; padding: 1rem 1.5rem; color: #fff; background: linear-gradient(90deg, #047857, #059669); }
    .efms-modal__title { font-weight: 600; font-size: 1.125rem; }
    .efms-modal__close { color: rgba(255,255,255,0.8); }
    .efms-modal__close:hover { color: #fff; }
    .efms-modal__body { padding: 1.5rem; max-height: 70vh; overflow-y: auto; }
    .efms-modal__footer { display:flex; justify-content: flex-end; gap: 0.5rem; padding: 0 1.5rem 1rem; }
    .btn { border-radius: 0.5rem; padding: 0.5rem 1rem; }
    .btn-primary { background: #059669; color: #fff; }
    .btn-primary:hover { background: #047857; }
    .btn-secondary { background: #e5e7eb; }
    .btn-secondary:hover { background: #d1d5db; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    
    <?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 m-5 mb-0">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">User Management</h1>
                <p class="text-gray-600 text-sm mt-1">Manage user accounts, roles, and permissions</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 justify-end">
                <button class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition flex items-center gap-2" id="openImportUsers">
                    <i data-lucide="file-spreadsheet" class="w-5 h-5"></i> Import Users
                </button>
                <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Refresh
                </button>
                <button class="bg-green-700 text-white px-4 py-2 rounded-lg hover:bg-green-800 transition flex items-center gap-2" id="openAddUser">
                    <i data-lucide="plus" class="w-5 h-5"></i> Add User
                </button>
            </div>
        </div>
    </div>

<!-- Add User Modal -->
<div id="addUserModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 overflow-auto">
  <div class="bg-white rounded-2xl w-full max-w-2xl p-0 relative mx-4 my-8 shadow-xl overflow-hidden">
    <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-green-700 to-emerald-600 text-white">
      <h2 class="text-xl font-semibold">Add New User</h2>
      <button type="button" onclick="toggleModal(false)" class="text-white/80 hover:text-white">✕</button>
    </div>
    <div class="p-6">
    
    <form id="addUserForm" action="functions/add_user.php" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 max-h-[70vh] overflow-y-auto pr-2">
      
        <!-- Username / Access ID (ID only) -->
        <div class="md:col-span-2">
          <label for="access_id" class="block font-semibold text-gray-700 mb-1">Access ID</label>
          <input type="text" id="access_id" name="access_id" placeholder="R2023029811" required
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none"
            pattern="^[A-Z][0-9A-Za-z]+$">
        </div>
        
        <!-- Email -->
        <div class="md:col-span-2">
          <label for="email" class="block font-semibold text-gray-700 mb-1">Email</label>
          <input type="email" id="email" name="email" placeholder="user@example.com" required
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
        </div>
        
        <!-- Password -->
        <div class="md:col-span-2">
          <label for="password" class="block font-semibold text-gray-700 mb-1">Password</label>
          <input type="password" id="password" name="password" required
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
        </div>

      <!-- First Name -->
      <div class="md:col-span-1">
        <label for="fname" class="block font-semibold text-gray-700">First Name</label>
        <input type="text" id="fname" name="fname" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Middle Name -->
      <div class="md:col-span-1">
        <label for="mname" class="block font-semibold text-gray-700">Middle Name</label>
        <input type="text" id="mname" name="mname"
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Last Name -->
      <div class="md:col-span-1">
        <label for="lname" class="block font-semibold text-gray-700">Last Name</label>
        <input type="text" id="lname" name="lname" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
      </div>

      <!-- Department (Student only) -->
      <div id="studentDeptGroup" class="hidden md:col-span-2">
        <label for="department_group" class="block font-semibold text-gray-700">Department</label>
        <select id="department_group" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
          <option value="">Select Department / Track</option>
          <option value="TED">TED</option>
          <option value="SHS">SHS</option>
          <option value="JHS">JHS</option>
          <option value="Elementary">Elementary</option>
          <option value="Pre-School">Pre-School</option>
        </select>
        <div id="programGroup" class="hidden mt-3">
          <label for="program" class="block font-semibold text-gray-700">Program</label>
          <select id="program" name="program" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
            <option value="">Select Program</option>
            <optgroup label="TED Programs">
              <option value="BSIT">BSIT</option>
              <option value="BSBA">BSBA</option>
              <option value="BMMA">BMMA</option>
            </optgroup>
            <optgroup label="SHS Tracks">
              <option value="STEM">STEM</option>
              <option value="ABM">ABM</option>
              <option value="HUMSS">HUMSS</option>
              <option value="ICT">ICT</option>
              <option value="GAS">GAS</option>
            </optgroup>
          </select>
        </div>
        <input type="hidden" id="department" name="department" value="">
      </div>

      <div id="gradeLevelGroup" class="hidden md:col-span-1">
        <label for="grade_level" class="block font-semibold text-gray-700">Grade Level <span class="text-gray-500 text-sm">(optional)</span></label>
        <select id="grade_level" name="grade_level" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
          <option value="">Select Grade Level</option>
        </select>
      </div>

      <!-- Role -->
      <div class="md:col-span-1">
        <label for="role" class="block font-semibold text-gray-700">Role</label>
        <select id="role" name="role" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
          <option value="">Select Role</option>
          <option value="admin">Admin</option>
          <option value="faculty">Faculty</option>
          <option value="student">Student</option>
        </select>
      </div>

      <!-- Buttons -->
      <div class="md:col-span-2 flex flex-col sm:flex-row justify-end gap-2 mt-2">
        <button type="button" onclick="toggleModal(false)"
          class="px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 transition w-full sm:w-auto">Cancel</button>
        <button type="submit"
          class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition w-full sm:w-auto">Add User</button>
      </div>
    </form>
    </div>
  </div>
</div>

<!-- Import Users Modal -->
<div id="importUsersModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 overflow-auto">
  <div class="bg-white rounded-2xl w-full max-w-2xl p-0 relative mx-4 my-8 shadow-xl overflow-hidden">
    <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-emerald-600 to-green-500 text-white">
      <h2 class="text-xl font-semibold">Bulk Import Users</h2>
      <button type="button" onclick="toggleImportModal(false)" class="text-white/80 hover:text-white">✕</button>
    </div>
    <div class="p-6 space-y-5">
      <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-sm text-emerald-900">
        <p class="font-semibold mb-2">Import guidelines:</p>
        <ul class="list-disc pl-5 space-y-1">
          <li>Accepted formats: Excel (.xlsx) or CSV exported from Excel.</li>
          <li>Access ID becomes the username (AccessID@feuroosevelt.edu.ph).</li>
          <li>If the password column is blank, the Access ID is used as the initial password.</li>
          <li>Role must be one of: student, faculty, admin.</li>
        </ul>
      </div>
      <div class="flex flex-wrap gap-3">
        <a href="templates/user_import_template.csv" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-emerald-200 text-emerald-700 hover:bg-emerald-50 transition" download>
          <i data-lucide="download" class="w-4 h-4"></i> Download Template (.csv)
        </a>
      </div>
      <form action="functions/import_users.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <div>
          <label for="user_file" class="block font-semibold text-gray-700 mb-2">Upload file</label>
          <input type="file" id="user_file" name="user_file" accept=".xlsx,.csv" required
                 class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none bg-white">
          <p class="text-xs text-gray-500 mt-2">Maximum 500 rows per import. For larger batches, split the file and import in multiple passes.</p>
        </div>
        <div class="flex flex-col sm:flex-row justify-end gap-2 pt-2">
          <button type="button" onclick="toggleImportModal(false)" class="px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 transition w-full sm:w-auto">Cancel</button>
          <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition w-full sm:w-auto flex items-center justify-center gap-2">
            <i data-lucide="upload" class="w-4 h-4"></i> Import Users
          </button>
        </div>
      </form>
    </div>
  </div>
</div>


<script>
  const modal = document.getElementById('addUserModal');
  const addBtn = document.getElementById('openAddUser');
  const importModal = document.getElementById('importUsersModal');
  const importBtn = document.getElementById('openImportUsers');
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
  if (importBtn) {
    importBtn.addEventListener('click', () => toggleImportModal(true));
  }

  function toggleImportModal(show) {
    if (!importModal) return;
    if (show) {
      importModal.classList.remove('hidden');
      importModal.classList.add('flex');
    } else {
      importModal.classList.add('hidden');
      importModal.classList.remove('flex');
      const input = document.getElementById('user_file');
      if (input) input.value = '';
    }
  }

  // Role/Department toggle and grade-level auto-set
  const roleSel = document.getElementById('role');
  const deptGroup = document.getElementById('studentDeptGroup');
  const deptSel = document.getElementById('department');
  const deptGroupSel = document.getElementById('department_group');
  const programSel = document.getElementById('program');
  const programGroup = document.getElementById('programGroup');
  // Add Program support: use department_group + program, then write to hidden department
  const deptGroupSelect = document.createElement('select');
  const programSelect = document.createElement('select');
  const gradeSel = document.getElementById('grade_level');
  const gradeGroup = document.getElementById('gradeLevelGroup');
  function syncDeptVisibility(){
    const isStudent = roleSel.value === 'student';
    const isFaculty = roleSel.value === 'faculty';
    if(isStudent){ deptGroup.classList.remove('hidden'); gradeGroup.classList.remove('hidden'); }
    else if(isFaculty){ deptGroup.classList.remove('hidden'); gradeGroup.classList.add('hidden'); }
    else {
      deptGroup.classList.add('hidden'); gradeGroup.classList.add('hidden');
      if(deptGroupSel) deptGroupSel.value='';
      if(programSel) programSel.value='';
      deptSel.value='';
      gradeSel.value='';
      if(programGroup) programGroup.classList.add('hidden');
    }
  }
  function setGradeOptions(options){
    gradeSel.innerHTML = '';
    const mk = (v,t)=>{ const o=document.createElement('option'); o.value=v; o.textContent=t; return o; };
    gradeSel.appendChild(mk('', 'Select Grade Level'));
    options.forEach(([v,t])=> gradeSel.appendChild(mk(v,t)) );
  }
  function setProgramOptions(deptGroupVal){
    if(!programSel) return;
    
    programSel.innerHTML = '';
    const mk = (v,t)=>{ const o=document.createElement('option'); o.value=v; o.textContent=t; return o; };
    programSel.appendChild(mk('', 'Select Program'));
    
    if(deptGroupVal === 'TED'){
      const tedGroup = document.createElement('optgroup');
      tedGroup.label = 'TED Programs';
      tedGroup.appendChild(mk('BSIT', 'BSIT'));
      tedGroup.appendChild(mk('BSBA', 'BSBA'));
      tedGroup.appendChild(mk('BMMA', 'BMMA'));
      programSel.appendChild(tedGroup);
    } else if(deptGroupVal === 'SHS'){
      const shsGroup = document.createElement('optgroup');
      shsGroup.label = 'SHS Tracks';
      shsGroup.appendChild(mk('STEM', 'STEM'));
      shsGroup.appendChild(mk('ABM', 'ABM'));
      shsGroup.appendChild(mk('HUMSS', 'HUMSS'));
      shsGroup.appendChild(mk('ICT', 'ICT'));
      shsGroup.appendChild(mk('GAS', 'GAS'));
      programSel.appendChild(shsGroup);
    }
  }
  function syncGradeFromDept(){
    const deptGroupVal = (deptGroupSel && deptGroupSel.value) || '';
    const programVal = (programSel && programSel.value) || '';

    // Assign department group value to department field
    deptSel.value = deptGroupVal;

    // Update program options based on department
    setProgramOptions(deptGroupVal);

    // Ensure program value is populated correctly
    if (programSel) {
      programSel.value = programVal;
    }

    if(['BSIT','BSBA','BMMA'].includes(programVal)){
      setGradeOptions([
        ['First Year','First Year'],['Second Year','Second Year'],['Third Year','Third Year'],['Fourth Year','Fourth Year']
      ]);
    } else if(['STEM','ABM','HUMSS','ICT','GAS'].includes(programVal)){
      setGradeOptions([
        ['Grade 11','Grade 11'],['Grade 12','Grade 12']
      ]);
    } else if(deptGroupVal === 'JHS'){
      setGradeOptions([
        ['Grade 7','Grade 7'],['Grade 8','Grade 8'],['Grade 9','Grade 9'],['Grade 10','Grade 10']
      ]);
    } else if(deptGroupVal === 'Elementary'){
      setGradeOptions([
        ['Grade 1','Grade 1'],['Grade 2','Grade 2'],['Grade 3','Grade 3'],['Grade 4','Grade 4'],['Grade 5','Grade 5'],['Grade 6','Grade 6']
      ]);
    } else if(deptGroupVal === 'Pre-School'){
      setGradeOptions([
        ['Pre-K','Pre-K'],['Kindergarten','Kindergarten']
      ]);
    } else {
      setGradeOptions([]);
    }

    // Toggle program visibility - only show for TED and SHS
    if(programGroup){
      programGroup.classList.toggle('hidden', !(deptGroupVal==='TED' || deptGroupVal==='SHS'));
    }
    
    // Show grade level group for JHS, Elementary, Pre-School when no program is selected
    if(gradeGroup){
      if(deptGroupVal === 'JHS' || deptGroupVal === 'Elementary' || deptGroupVal === 'Pre-School'){
        gradeGroup.classList.remove('hidden');
      } else if(!programVal && (deptGroupVal === 'TED' || deptGroupVal === 'SHS')){
        gradeGroup.classList.add('hidden');
      }
    }

    // Debugging log to verify program value
    console.log("Program Value:", programVal);
  }
  roleSel.addEventListener('change', syncDeptVisibility);
  if(deptGroupSel) deptGroupSel.addEventListener('change', syncGradeFromDept);
  if(programSel) programSel.addEventListener('change', syncGradeFromDept);
  // initialize
  syncDeptVisibility();
  syncGradeFromDept();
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
<div class="flex border-b border-gray-200 mb-4" id="usersTabs">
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
  <div class="overflow-x-auto bg-white rounded-xl shadow h-[650px] p-4">
  <table class="w-full text-sm">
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
            $result = $conn->query("SELECT id, fname, mname, lname, username, email, role, account_status FROM users WHERE role='admin' ORDER BY lname ASC, fname ASC");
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
                        data-email="<?= htmlspecialchars($user['email'] ?? '') ?>" 
                        data-role="<?= $user['role'] ?>" 
                        data-department="<?= htmlspecialchars($user['department'] ?? '') ?>"
                        data-program="<?= htmlspecialchars($user['program'] ?? '') ?>"
                        data-grade-level="<?= htmlspecialchars($user['grade_level'] ?? '') ?>">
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
</div>

<!-- Students Table -->
<div id="students" class="tab-content hidden">
  <div class="overflow-x-auto bg-white rounded-xl shadow h-[650px] p-4">
  <table class="w-full text-sm">
        <thead class="bg-green-700 text-white uppercase text-xs">
            <tr>
                <th class="p-3 text-left">Full Name</th>
                <th class="p-3 text-left">Access ID</th>
                <th class="p-3 text-left">Department</th>
                <th class="p-3 text-left">Program</th>
                <th class="p-3 text-left">Grade Level</th>
                <th class="p-3 text-left">Role</th>
                <th class="p-3 text-left">Account Status</th>
                <th class="p-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT id, fname, mname, lname, username, email, department, program, COALESCE(grade_level,'') AS grade_level, role, account_status FROM users WHERE role='student' ORDER BY lname ASC, fname ASC");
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
                <td class="p-3"><?= htmlspecialchars($user['department'] ?? 'N/A') ?></td>
                <td class="p-3"><?= htmlspecialchars($user['program'] ?? 'N/A') ?></td>
                <td class="p-3"><?= htmlspecialchars($user['grade_level'] ?? 'N/A') ?></td>
                <td class="p-3"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">Student</span></td>
                <td class="p-3"><?= $status_label ?></td>
                <td class="p-3 flex gap-2">
                    <button class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 text-sm edit-btn"
                        data-id="<?= $user['id'] ?>" 
                        data-fname="<?= htmlspecialchars($user['fname']) ?>"
                        data-mname="<?= htmlspecialchars($user['mname']) ?>"
                        data-lname="<?= htmlspecialchars($user['lname']) ?>"
                        data-username="<?= htmlspecialchars($user['username']) ?>" 
                        data-email="<?= htmlspecialchars($user['email'] ?? '') ?>" 
                        data-role="<?= $user['role'] ?>"
                        data-status="<?= $user['account_status'] ?>"
                        data-department="<?= htmlspecialchars($user['department']) ?>"
                        data-program="<?= htmlspecialchars($user['program'] ?? '') ?>"
                        data-grade-level="<?= htmlspecialchars($user['grade_level'] ?? '') ?>">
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
</div>

<!-- Faculty Table -->
<div id="faculty" class="tab-content hidden">
  <div class="overflow-x-auto bg-white rounded-xl shadow h-[650px] p-4">
  <table class="w-full text-sm">
        <thead class="bg-green-700 text-white uppercase text-xs">
            <tr>
                <th class="p-3 text-left">Full Name</th>
                <th class="p-3 text-left">Access ID</th>
                <th class="p-3 text-left">Department</th>
                <th class="p-3 text-left">Program</th>
                <th class="p-3 text-left">Role</th>
                <th class="p-3 text-left">Account Status</th>
                <th class="p-3 text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $result = $conn->query("SELECT id, fname, mname, lname, username, email, department, program, role, account_status FROM users WHERE role='faculty' ORDER BY lname ASC, fname ASC");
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
                <td class="p-3"><?= htmlspecialchars($user['department'] ?? 'N/A') ?></td>
                <td class="p-3"><?= htmlspecialchars($user['program'] ?? 'N/A') ?></td>
                <td class="p-3"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-700">Faculty</span></td>
                <td class="p-3"><?= $status_label ?></td>
                <td class="p-3 flex gap-2">
                    <button class="bg-blue-100 text-blue-700 px-3 py-1 rounded-lg hover:bg-blue-200 text-sm edit-btn"
                        data-id="<?= $user['id'] ?>" 
                        data-fname="<?= htmlspecialchars($user['fname']) ?>"
                        data-mname="<?= htmlspecialchars($user['mname']) ?>"
                        data-lname="<?= htmlspecialchars($user['lname']) ?>"
                        data-username="<?= htmlspecialchars($user['username']) ?>" 
                        data-email="<?= htmlspecialchars($user['email'] ?? '') ?>" 
                        data-role="<?= $user['role'] ?>"
                        data-status="<?= $user['account_status'] ?>"
                        data-department="<?= htmlspecialchars($user['department']) ?>"
                        data-program="<?= htmlspecialchars($user['program'] ?? '') ?>"
                        data-grade-level="<?= htmlspecialchars($user['grade_level'] ?? '') ?>">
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
</div>

<script>
function showTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('[id^="tab-"]').forEach(el => el.classList.remove('border-green-700','text-green-700','border-b-2'));
    document.getElementById(tabId).classList.remove('hidden');
    document.getElementById('tab-' + tabId).classList.add('border-green-700','text-green-700','border-b-2');
    // persist active tab in hash and localStorage
    try { localStorage.setItem('adminUsersActiveTab', tabId); } catch(e) {}
    if (location.hash !== '#' + tabId) history.replaceState(null, '', '#' + tabId);
}

// Live search for active tab only
document.getElementById("userSearch").addEventListener("input", function () {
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
  document.getElementById("userSearch").addEventListener("input", function () {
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

<script>
// Reset password handler
document.addEventListener('click', function(e){
  if (e.target && e.target.id === 'eu-reset-password') {
    const id = document.getElementById('eu-id').value;
    if (!id) return Swal.fire('Error','Missing user id','error');
    Swal.fire({
      title: 'Reset password?'
      ,text: 'This will generate a temporary password and update the user account.'
      ,icon: 'warning'
      ,showCancelButton: true
      ,confirmButtonText: 'Yes, reset'
    }).then(res=>{
      if (!res.isConfirmed) return;
      const btn = document.getElementById('eu-reset-password');
      const orig = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = 'Processing...';
      fetch('functions/reset_user_password.php',{
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ user_id: id })
      }).then(r=>r.json()).then(data=>{
        btn.disabled = false;
        btn.innerHTML = orig;
        if (data && data.success) {
          // show temporary password once
          Swal.fire({
            icon: 'success',
            title: 'Temporary password generated',
            html: `<div class="text-sm">Temporary password: <strong>${data.temp_password}</strong></div>`,
            showConfirmButton: true
          });
        } else {
          Swal.fire('Error', data.message || 'Failed to reset password', 'error');
        }
      }).catch(err=>{
        btn.disabled = false;
        btn.innerHTML = orig;
        console.error(err);
        Swal.fire('Error','Request failed.','error');
      });
    });
  }
});
</script>

<script>
  // Restore active tab on load from hash/localStorage
  (function(){
    const hash = (location.hash || '').replace('#','');
    const saved = (function(){ try { return localStorage.getItem('adminUsersActiveTab'); } catch(e){ return null; }})();
    const tabId = hash || saved || 'admins';
    if (tabId && document.getElementById('tab-' + tabId)) {
      showTab(tabId);
    }
    // ensure tab click calls showTab (already wired via onclick)
  })();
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
$importIssues = isset($_SESSION['user_import_issues']) ? $_SESSION['user_import_issues'] : [];
unset($_SESSION['user_import_issues']);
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
<?php if (!empty($importIssues)): ?>
<script>
(function(){
  const issues = <?= json_encode($importIssues) ?>;
  if (!Array.isArray(issues) || !issues.length) return;
  let html = '<div class="text-left text-sm">Some rows were skipped:<ul class="list-disc mt-2 pl-5">';
  issues.slice(0,5).forEach(issue => {
    html += '<li>' + issue + '</li>';
  });
  if (issues.length > 5) {
    html += '<li>and ' + (issues.length - 5) + ' more...</li>';
  }
  html += '</ul><p class="mt-3 text-xs text-gray-500">Download the template, fix the highlighted rows, and re-import.</p></div>';
  Swal.fire({
    icon: 'info',
    title: 'Import completed with warnings',
    html: html,
    confirmButtonText: 'Got it'
  });
})();
</script>
<?php endif; ?>

<!-- EFMS Edit User Modal -->
<div id="editUserModal" class="efms-modal-backdrop hidden">
  <div class="efms-modal">
    <div class="efms-modal__header">
      <div class="efms-modal__title">Edit User</div>
      <button type="button" onclick="toggleEdit(false)" class="efms-modal__close">✕</button>
    </div>
    <div class="efms-modal__body">
      <form id="editUserForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <input type="hidden" id="eu-id">
        <div>
          <label class="block font-semibold text-gray-700">First Name</label>
          <input type="text" id="eu-fname" class="w-full px-4 py-2 border rounded-lg"/>
        </div>
        <div>
          <label class="block font-semibold text-gray-700">Middle Name</label>
          <input type="text" id="eu-mname" class="w-full px-4 py-2 border rounded-lg"/>
        </div>
        <div>
          <label class="block font-semibold text-gray-700">Last Name</label>
          <input type="text" id="eu-lname" class="w-full px-4 py-2 border rounded-lg"/>
        </div>
        <div>
          <label class="block font-semibold text-gray-700">Access ID</label>
          <input type="text" id="eu-username" class="w-full px-4 py-2 border rounded-lg" pattern="^[A-Z][0-9A-Za-z]+$"/>
        </div>
        <div>
          <label class="block font-semibold text-gray-700">Email</label>
          <input type="email" id="eu-email" class="w-full px-4 py-2 border rounded-lg"/>
        </div>
        <!-- Department (Student and Faculty) -->
        <div id="eu-studentDeptGroup" class="hidden md:col-span-2">
          <label class="block font-semibold text-gray-700">Department</label>
          <select id="eu-department_group" class="w-full px-4 py-2 border rounded-lg">
            <option value="">Select Department / Track</option>
            <option value="TED">TED</option>
            <option value="SHS">SHS</option>
            <option value="JHS">JHS</option>
            <option value="Elementary">Elementary</option>
            <option value="Pre-School">Pre-School</option>
          </select>
          <div id="eu-programGroup" class="hidden mt-3">
            <label class="block font-semibold text-gray-700">Program</label>
            <select id="eu-program" class="w-full px-4 py-2 border rounded-lg">
              <option value="">Select Program</option>
              <optgroup label="TED Programs">
                <option value="BSIT">BSIT</option>
                <option value="BSBA">BSBA</option>
                <option value="BMMA">BMMA</option>
              </optgroup>
              <optgroup label="SHS Tracks">
                <option value="STEM">STEM</option>
                <option value="ABM">ABM</option>
                <option value="HUMSS">HUMSS</option>
                <option value="ICT">ICT</option>
                <option value="GAS">GAS</option>
              </optgroup>
            </select>
          </div>
          <input type="hidden" id="eu-department" class="w-full px-4 py-2 border rounded-lg" />
        </div>
        <!-- Grade Level (Student only) -->
        <div id="eu-gradeLevelGroup" class="hidden">
          <label class="block font-semibold text-gray-700">Grade Level <span class="text-gray-500 text-sm">(optional)</span></label>
          <select id="eu-grade" class="w-full px-4 py-2 border rounded-lg">
            <option value="">Select Grade Level</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-gray-700">Role</label>
          <select id="eu-role" class="w-full px-4 py-2 border rounded-lg">
            <option value="admin">Admin</option>
            <option value="student">Student</option>
            <option value="faculty">Faculty</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-gray-700">Account Status</label>
          <select id="eu-status" class="w-full px-4 py-2 border rounded-lg">
            <option value="active">Active</option>
            <option value="locked">Locked</option>
          </select>
        </div>
      </form>
    </div>
    <div class="efms-modal__footer">
      <button class="btn btn-secondary" onclick="toggleEdit(false)">Cancel</button>
      <button class="btn btn-secondary" id="eu-reset-password">Reset Password</button>
      <button class="btn btn-primary" id="eu-save">Update</button>
    </div>
  </div>
  </div>

<script>
function toggleEdit(show){
  const m = document.getElementById('editUserModal');
  if(show){ m.classList.remove('hidden'); m.classList.add('show'); }
  else { m.classList.add('hidden'); m.classList.remove('show'); }
}

// Edit modal role/department toggle and grade auto
const euRole = document.getElementById('eu-role');
const euDeptGroup = document.getElementById('eu-studentDeptGroup');
const euDept = document.getElementById('eu-department');
const euDeptGroupSel = document.getElementById('eu-department_group');
const euProgramSel = document.getElementById('eu-program');
const euProgramGroup = document.getElementById('eu-programGroup');
const euGrade = document.getElementById('eu-grade');
const euGradeGroup = document.getElementById('eu-grade') ? document.getElementById('eu-grade').closest('div') : null;
function euSyncDept(){
  const isStudent = euRole && euRole.value === 'student';
  const isFaculty = euRole && euRole.value === 'faculty';
  if(isStudent || isFaculty){ 
    euDeptGroup.classList.remove('hidden'); 
    if(isStudent && euGradeGroup) euGradeGroup.classList.remove('hidden');
    else if(euGradeGroup) euGradeGroup.classList.add('hidden');
  }
  else { 
    euDeptGroup.classList.add('hidden'); 
    if(euGradeGroup) euGradeGroup.classList.add('hidden'); 
    euDept.value=''; 
    if(euGrade) euGrade.value=''; 
  }
}
function euSetProgramOptions(deptGroupVal){
  if(!euProgramSel) return;
  
  euProgramSel.innerHTML = '';
  const mk = (v,t)=>{ const o=document.createElement('option'); o.value=v; o.textContent=t; return o; };
  euProgramSel.appendChild(mk('', 'Select Program'));
  
  if(deptGroupVal === 'TED'){
    const tedGroup = document.createElement('optgroup');
    tedGroup.label = 'TED Programs';
    tedGroup.appendChild(mk('BSIT', 'BSIT'));
    tedGroup.appendChild(mk('BSBA', 'BSBA'));
    tedGroup.appendChild(mk('BMMA', 'BMMA'));
    euProgramSel.appendChild(tedGroup);
  } else if(deptGroupVal === 'SHS'){
    const shsGroup = document.createElement('optgroup');
    shsGroup.label = 'SHS Tracks';
    shsGroup.appendChild(mk('STEM', 'STEM'));
    shsGroup.appendChild(mk('ABM', 'ABM'));
    shsGroup.appendChild(mk('HUMSS', 'HUMSS'));
    shsGroup.appendChild(mk('ICT', 'ICT'));
    shsGroup.appendChild(mk('GAS', 'GAS'));
    euProgramSel.appendChild(shsGroup);
  }
}
function euSyncGradeFromDept(){
  const deptGroupVal = (euDeptGroupSel && euDeptGroupSel.value) || '';
  const programVal = (euProgramSel && euProgramSel.value) || '';

  // Assign department group value to department field
  euDept.value = deptGroupVal;

  // Update program options based on department
  euSetProgramOptions(deptGroupVal);

  // Ensure program value is populated correctly
  if (euProgramSel) {
    euProgramSel.value = programVal;
  }

  if(['BSIT','BSBA','BMMA'].includes(programVal)){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    if(euProgramGroup){ euProgramGroup.classList.remove('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="First Year">First Year</option>'+
      '<option value="Second Year">Second Year</option>'+
      '<option value="Third Year">Third Year</option>'+
      '<option value="Fourth Year">Fourth Year</option>';
  } else if(['STEM','ABM','HUMSS','ICT','GAS'].includes(programVal)){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    if(euProgramGroup){ euProgramGroup.classList.remove('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Grade 11">Grade 11</option>'+
      '<option value="Grade 12">Grade 12</option>';
  } else if(deptGroupVal === 'JHS'){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    if(euProgramGroup){ euProgramGroup.classList.add('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Grade 7">Grade 7</option>'+
      '<option value="Grade 8">Grade 8</option>'+
      '<option value="Grade 9">Grade 9</option>'+
      '<option value="Grade 10">Grade 10</option>';
  } else if(deptGroupVal === 'Elementary'){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    if(euProgramGroup){ euProgramGroup.classList.add('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Grade 1">Grade 1</option>'+
      '<option value="Grade 2">Grade 2</option>'+
      '<option value="Grade 3">Grade 3</option>'+
      '<option value="Grade 4">Grade 4</option>'+
      '<option value="Grade 5">Grade 5</option>'+
      '<option value="Grade 6">Grade 6</option>';
  } else if(deptGroupVal === 'Pre-School'){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    if(euProgramGroup){ euProgramGroup.classList.add('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Pre-K">Pre-K</option>'+
      '<option value="Kindergarten">Kindergarten</option>';
  } else {
    if(euProgramGroup){ euProgramGroup.classList.toggle('hidden', !(deptGroupVal==='TED' || deptGroupVal==='SHS')); }
    if(euGradeGroup){ euGradeGroup.classList.add('hidden'); }
    if(euGrade) euGrade.innerHTML = '<option value="">Select Grade Level</option>';
  }
}
if(euRole){ euRole.addEventListener('change', euSyncDept); }
if(euDeptGroupSel){ euDeptGroupSel.addEventListener('change', euSyncGradeFromDept); }
if(euProgramSel){ euProgramSel.addEventListener('change', euSyncGradeFromDept); }

document.querySelectorAll('.edit-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const userRole = btn.dataset.role || 'student';
    const userDept = btn.dataset.department || '';
    const userProgram = btn.dataset.program || ''; // Added program dataset
    const userGrade = btn.dataset.gradeLevel || '';
    const fullUsername = btn.dataset.username || '';
    
    // Extract access ID from username (remove @feuroosevelt.edu.ph)
    const accessId = fullUsername.includes('@') ? fullUsername.split('@')[0] : fullUsername;

    document.getElementById('eu-id').value = btn.dataset.id || '';
    document.getElementById('eu-fname').value = btn.dataset.fname || '';
    document.getElementById('eu-mname').value = btn.dataset.mname || '';
    document.getElementById('eu-lname').value = btn.dataset.lname || '';
    document.getElementById('eu-username').value = accessId;
    document.getElementById('eu-email').value = btn.dataset.email || '';
    document.getElementById('eu-role').value = userRole;
    document.getElementById('eu-status').value = btn.dataset.status || 'active';

    // Set department/program based on user's department and program
    let deptGroupVal = '';

    if (['TED', 'SHS', 'JHS', 'Elementary', 'Pre-School'].includes(userDept)) {
      deptGroupVal = userDept;
    }

    if (euDeptGroupSel) euDeptGroupSel.value = deptGroupVal;
    if (euProgramSel) euProgramSel.value = userProgram; // Set program value directly
    document.getElementById('eu-department').value = userDept;
    if (euGrade) euGrade.value = userGrade;

    toggleEdit(true);
    euSyncDept();
    euSyncGradeFromDept();
  });
});

document.getElementById('eu-save').addEventListener('click', function(){
  const payload = {
    id: document.getElementById('eu-id').value,
    fname: document.getElementById('eu-fname').value.trim(),
    mname: document.getElementById('eu-mname').value.trim(),
    lname: document.getElementById('eu-lname').value.trim(),
    username: document.getElementById('eu-username').value.trim(),
    email: document.getElementById('eu-email').value.trim(),
    department: document.getElementById('eu-department').value.trim(),
    program: document.getElementById('eu-program').value.trim(),
    role: document.getElementById('eu-role').value,
    account_status: document.getElementById('eu-status').value,
    grade_level: document.getElementById('eu-grade').value
  };
  fetch('functions/edit_user.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
    .then(r=>r.json())
    .then(data=>{
      if(data.success){
        toggleEdit(false);
        Swal.fire({toast:true,position:'top-end',icon:'success',title:'User updated',timer:1500,showConfirmButton:false}).then(()=>{
          // Preserve active tab on reload
          const activeTab = document.querySelector('.tab-content:not(.hidden)').id;
          if(activeTab) {
            localStorage.setItem('adminUsersActiveTab', activeTab);
            location.hash = '#' + activeTab;
          }
          location.reload();
        });
      }else{
        Swal.fire('Error', data.message || 'Update failed', 'error');
      }
    })
    .catch(err=>Swal.fire('Error', String(err), 'error'));
});
</script>



</body>
</html>
