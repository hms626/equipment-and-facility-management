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
  /* Ensure full height and width layout */
  html, body {
    height: 100%;
    width: 100%;
    margin: 0;
    padding: 0;
    overflow-x: hidden;
  }

  body { 
    display: block;
  }

  /* Main content fills remaining space */
  main {
    min-height: 100vh;
    box-sizing: border-box;
    margin: 0;
  }
  </style>
  </head>
  <body class="bg-gray-50 flex min-h-screen">
    
    <?php include 'sidebar.php'; ?>

<main class="bg-gray-100 min-h-screen p-6 w-full">
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 m-5 mb-0">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">User Management</h1>
                <p class="text-gray-600 text-sm mt-1">Manage user accounts, roles, and permissions</p>
            </div>
            <div class="flex items-center gap-3">
                <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    Refresh
                </button>
                <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition flex items-center gap-2" id="openBulkImport">
                    <i data-lucide="upload" class="w-5 h-5"></i> Import Users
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
          <label for="password" class="block font-semibold text-gray-700 mb-1">Password <span class="text-xs text-gray-500">(Leave empty to auto-generate)</span></label>
          <div class="relative">
            <input type="password" id="password" name="password"
              class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none"
              placeholder="Enter password or leave empty for auto-generation">
            <button type="button" onclick="togglePasswordVisibility('password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
              <i data-lucide="eye" id="password-eye-icon" class="w-5 h-5"></i>
            </button>
          </div>
          <!-- Password Strength Indicator -->
          <div id="password-strength" class="mt-2 hidden">
            <div class="flex items-center gap-2 mb-1">
              <div class="flex-1 h-2 bg-gray-200 rounded-full overflow-hidden">
                <div id="password-strength-bar" class="h-full transition-all duration-300" style="width: 0%"></div>
              </div>
              <span id="password-strength-text" class="text-xs font-medium"></span>
            </div>
            <ul id="password-requirements" class="text-xs text-gray-600 space-y-1 mt-2">
              <li id="req-length" class="flex items-center gap-2"><span class="req-icon">✗</span> At least 8 characters</li>
              <li id="req-uppercase" class="flex items-center gap-2"><span class="req-icon">✗</span> One uppercase letter</li>
              <li id="req-lowercase" class="flex items-center gap-2"><span class="req-icon">✗</span> One lowercase letter</li>
              <li id="req-number" class="flex items-center gap-2"><span class="req-icon">✗</span> One number</li>
              <li id="req-special" class="flex items-center gap-2"><span class="req-icon">✗</span> One special character (!@#$%^&*)</li>
            </ul>
          </div>
        </div>

        <!-- Confirm Password -->
        <div class="md:col-span-2">
          <label for="confirm_password" class="block font-semibold text-gray-700 mb-1">Confirm Password <span class="text-xs text-gray-500">(Required if password is provided)</span></label>
          <div class="relative">
            <input type="password" id="confirm_password" name="confirm_password"
              class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none"
              placeholder="Re-enter password (leave empty if auto-generating)">
            <button type="button" onclick="togglePasswordVisibility('confirm_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
              <i data-lucide="eye" id="confirm_password-eye-icon" class="w-5 h-5"></i>
            </button>
          </div>
          <div id="password-match-error" class="text-xs text-red-600 mt-1 hidden">Passwords do not match</div>
          <p class="text-xs text-gray-500 mt-1">If you leave the password field empty, a secure password will be auto-generated and sent via email.</p>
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
        <label for="grade_level" class="block font-semibold text-gray-700">Grade Level <span id="grade-level-required" class="text-red-600 text-sm hidden">*</span><span id="grade-level-optional" class="text-gray-500 text-sm">(optional)</span></label>
        <select id="grade_level" name="grade_level" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
          <option value="">Select Grade Level</option>
        </select>
        <div id="grade-level-error" class="text-xs text-red-600 mt-1 hidden">Grade Level is required for students</div>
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
        <button type="button" onclick="toggleModal(false)" id="cancel-btn"
          class="px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 transition w-full sm:w-auto">Cancel</button>
        <button type="submit" id="submit-btn"
          class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700 transition w-full sm:w-auto flex items-center justify-center gap-2">
          <span id="submit-text">Add User</span>
          <span id="submit-loader" class="hidden">
            <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
          </span>
        </button>
      </div>
    </form>
    </div>
  </div>
</div>

<!-- Bulk Import Modal -->
<div id="bulkImportModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
  <div class="bg-white rounded-2xl w-full max-w-2xl p-0 relative mx-4 my-8 shadow-xl">
    <div class="flex items-center justify-between px-6 py-4 bg-gradient-to-r from-blue-700 to-blue-600 text-white">
      <h2 class="text-xl font-semibold">Bulk Import Users</h2>
      <button type="button" onclick="toggleBulkImport(false)" class="text-white/80 hover:text-white">✕</button>
    </div>
    <div class="p-6">
      <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
        <h3 class="font-semibold text-blue-900 mb-2">📋 Instructions:</h3>
        <ul class="text-sm text-blue-800 space-y-1 list-disc list-inside">
          <li>Download the template below and fill in user details</li>
          <li>Supported formats: Excel (.xlsx) or CSV (.csv)</li>
          <li>Maximum 500 users per import</li>
          <li>All fields are required except middle name and password</li>
          <li>If password is empty, Access ID will be used as default password</li>
        </ul>
      </div>
      
      <div class="mb-4">
        <a href="templates/user_import_template.csv" download class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
          </svg>
          Download Template
        </a>
      </div>
      
      <form id="bulkImportForm" action="functions/import_users.php" method="POST" enctype="multipart/form-data">
        <div class="mb-4">
          <label class="block font-semibold text-gray-700 mb-2">Upload File</label>
          <input type="file" name="user_file" id="user_file" accept=".xlsx,.csv" required
            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
          <p class="text-xs text-gray-500 mt-1">Accepted formats: .xlsx, .csv</p>
        </div>
        
        <div class="flex justify-end gap-2">
          <button type="button" onclick="toggleBulkImport(false)"
            class="px-4 py-2 rounded-lg bg-gray-200 hover:bg-gray-300 transition">Cancel</button>
          <button type="submit"
            class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition">Import Users</button>
        </div>
      </form>
      
      <?php if (isset($_SESSION['user_import_issues']) && !empty($_SESSION['user_import_issues'])): ?>
      <div class="mt-4 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
        <h4 class="font-semibold text-yellow-900 mb-2">⚠️ Import Issues:</h4>
        <ul class="text-sm text-yellow-800 space-y-1 list-disc list-inside max-h-40 overflow-y-auto">
          <?php foreach ($_SESSION['user_import_issues'] as $issue): ?>
            <li><?= $issue ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php unset($_SESSION['user_import_issues']); ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  // Add User Modal
  const addUserModal = document.getElementById('addUserModal');
  const addBtn = document.getElementById('openAddUser');
  function toggleModal(show) {
    if (show) {
      addUserModal.classList.remove('hidden');
      addUserModal.classList.add('flex');
      // Reset form when opening
      document.getElementById('addUserForm').reset();
      document.getElementById('password-strength').classList.add('hidden');
      document.getElementById('password-match-error').classList.add('hidden');
      document.getElementById('grade-level-error').classList.add('hidden');
      document.getElementById('password').classList.remove('border-red-500');
      document.getElementById('confirm_password').classList.remove('border-red-500');
      document.getElementById('grade_level').classList.remove('border-red-500');
      // Reset password fields to password type
      document.getElementById('password').type = 'password';
      document.getElementById('confirm_password').type = 'password';
      lucide.createIcons();
    } else {
      addUserModal.classList.add('hidden');
      addUserModal.classList.remove('flex');
      // Reset form when closing
      document.getElementById('addUserForm').reset();
      document.getElementById('password-strength').classList.add('hidden');
      document.getElementById('password-match-error').classList.add('hidden');
      document.getElementById('grade-level-error').classList.add('hidden');
    }
  }

  if (addBtn) {
    addBtn.addEventListener('click', () => toggleModal(true));
  }

  // Bulk Import Modal
  const bulkImportModal = document.getElementById('bulkImportModal');
  const bulkImportBtn = document.getElementById('openBulkImport');
  function toggleBulkImport(show) {
    if (show) {
      bulkImportModal.classList.remove('hidden');
      bulkImportModal.classList.add('flex');
    } else {
      bulkImportModal.classList.add('hidden');
      bulkImportModal.classList.remove('flex');
    }
  }
  if (bulkImportBtn) {
    bulkImportBtn.addEventListener('click', () => toggleBulkImport(true));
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
    if(isStudent){ 
      deptGroup.classList.remove('hidden'); 
      gradeGroup.classList.remove('hidden');
      // Make grade level required for students
      setTimeout(checkGradeLevelRequirement, 100);
    }
    else if(isFaculty){ 
      deptGroup.classList.remove('hidden'); 
      gradeGroup.classList.add('hidden');
      checkGradeLevelRequirement();
    }
    else {
      deptGroup.classList.add('hidden'); 
      gradeGroup.classList.add('hidden');
      if(deptGroupSel) deptGroupSel.value='';
      if(programSel) programSel.value='';
      deptSel.value='';
      gradeSel.value='';
      if(programGroup) programGroup.classList.add('hidden');
      checkGradeLevelRequirement();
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
        ['Nursery','Nursery'],['Kindergarten','Kindergarten']
      ]);
    } else {
      setGradeOptions([]);
    }

    // Toggle program visibility
    if(programGroup){
      programGroup.classList.toggle('hidden', !(deptGroupVal==='TED' || deptGroupVal==='SHS'));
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

  // Password visibility toggle
  function togglePasswordVisibility(fieldId) {
    const field = document.getElementById(fieldId);
    const icon = document.getElementById(fieldId + '-eye-icon');
    if (field.type === 'password') {
      field.type = 'text';
      if (icon) {
        icon.setAttribute('data-lucide', 'eye-off');
        lucide.createIcons();
      }
    } else {
      field.type = 'password';
      if (icon) {
        icon.setAttribute('data-lucide', 'eye');
        lucide.createIcons();
      }
    }
  }

  // Password strength checker
  function checkPasswordStrength(password) {
    const strengthDiv = document.getElementById('password-strength');
    const strengthBar = document.getElementById('password-strength-bar');
    const strengthText = document.getElementById('password-strength-text');
    
    if (!password || password.length === 0) {
      strengthDiv.classList.add('hidden');
      return { strength: 0, valid: false };
    }

    strengthDiv.classList.remove('hidden');

    let strength = 0;
    let checks = {
      length: password.length >= 8,
      uppercase: /[A-Z]/.test(password),
      lowercase: /[a-z]/.test(password),
      number: /[0-9]/.test(password),
      special: /[!@#$%^&*]/.test(password)
    };

    // Update requirement indicators
    Object.keys(checks).forEach(key => {
      const reqEl = document.getElementById('req-' + key);
      if (reqEl) {
        const icon = reqEl.querySelector('.req-icon');
        if (checks[key]) {
          icon.textContent = '✓';
          icon.className = 'req-icon text-green-600';
          strength++;
        } else {
          icon.textContent = '✗';
          icon.className = 'req-icon text-red-600';
        }
      }
    });

    // Calculate strength percentage
    const percentage = (strength / 5) * 100;
    strengthBar.style.width = percentage + '%';

    let strengthLabel = '';
    let strengthColor = '';
    let valid = strength === 5;

    if (strength <= 2) {
      strengthLabel = 'Weak';
      strengthColor = 'bg-red-500';
    } else if (strength <= 3) {
      strengthLabel = 'Fair';
      strengthColor = 'bg-yellow-500';
    } else if (strength <= 4) {
      strengthLabel = 'Good';
      strengthColor = 'bg-blue-500';
    } else {
      strengthLabel = 'Strong';
      strengthColor = 'bg-green-500';
    }

    strengthBar.className = 'h-full transition-all duration-300 ' + strengthColor;
    strengthText.textContent = strengthLabel;
    strengthText.className = 'text-xs font-medium ' + (strengthColor.replace('bg-', 'text-'));

    return { strength, valid, checks };
  }

  // Password match checker
  function checkPasswordMatch() {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const errorDiv = document.getElementById('password-match-error');
    
    if (confirmPassword.length === 0) {
      errorDiv.classList.add('hidden');
      return true;
    }

    if (password !== confirmPassword) {
      errorDiv.classList.remove('hidden');
      document.getElementById('confirm_password').classList.add('border-red-500');
      return false;
    } else {
      errorDiv.classList.add('hidden');
      document.getElementById('confirm_password').classList.remove('border-red-500');
      return true;
    }
  }

  // Grade level requirement for students
  function checkGradeLevelRequirement() {
    const role = document.getElementById('role').value;
    const gradeLevel = document.getElementById('grade_level').value;
    const gradeGroup = document.getElementById('gradeLevelGroup');
    const requiredSpan = document.getElementById('grade-level-required');
    const optionalSpan = document.getElementById('grade-level-optional');
    const errorDiv = document.getElementById('grade-level-error');
    const gradeSelect = document.getElementById('grade_level');

    if (role === 'student' && gradeGroup && !gradeGroup.classList.contains('hidden')) {
      requiredSpan.classList.remove('hidden');
      optionalSpan.classList.add('hidden');
      gradeSelect.setAttribute('required', 'required');
      
      if (gradeLevel === '') {
        errorDiv.classList.remove('hidden');
        gradeSelect.classList.add('border-red-500');
        return false;
      } else {
        errorDiv.classList.add('hidden');
        gradeSelect.classList.remove('border-red-500');
        return true;
      }
    } else {
      requiredSpan.classList.add('hidden');
      optionalSpan.classList.remove('hidden');
      gradeSelect.removeAttribute('required');
      errorDiv.classList.add('hidden');
      gradeSelect.classList.remove('border-red-500');
      return true;
    }
  }

  // Event listeners
  document.getElementById('password').addEventListener('input', function() {
    checkPasswordStrength(this.value);
    if (document.getElementById('confirm_password').value) {
      checkPasswordMatch();
    }
  });

  document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

  document.getElementById('role').addEventListener('change', function() {
    setTimeout(checkGradeLevelRequirement, 100);
  });

  document.getElementById('grade_level').addEventListener('change', checkGradeLevelRequirement);

  // Form validation before submission
  document.getElementById('addUserForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const role = document.getElementById('role').value;
    
    // Check if password is provided (if provided, validate it)
    if (password.length > 0) {
      // Validate password strength
      const strengthResult = checkPasswordStrength(password);
      if (!strengthResult.valid) {
        Swal.fire({
          icon: 'error',
          title: 'Password Requirements Not Met',
          html: 'Please ensure your password meets all requirements:<br>• At least 8 characters<br>• One uppercase letter<br>• One lowercase letter<br>• One number<br>• One special character (!@#$%^&*)',
          confirmButtonText: 'OK'
        });
        return false;
      }

      // Check password match (only if password is provided)
      if (confirmPassword.length > 0 && !checkPasswordMatch()) {
        Swal.fire({
          icon: 'error',
          title: 'Passwords Do Not Match',
          text: 'Please ensure both password fields match.',
          confirmButtonText: 'OK'
        });
        return false;
      }
      
      // If password is provided, confirm password must also be provided
      if (confirmPassword.length === 0) {
        Swal.fire({
          icon: 'error',
          title: 'Confirm Password Required',
          text: 'Please confirm your password.',
          confirmButtonText: 'OK'
        });
        return false;
      }
    }

    // Check grade level requirement for students
    if (!checkGradeLevelRequirement()) {
      Swal.fire({
        icon: 'error',
        title: 'Grade Level Required',
        text: 'Grade Level is required for student accounts.',
        confirmButtonText: 'OK'
      });
      return false;
    }

    // Show loading state
    const submitBtn = document.getElementById('submit-btn');
    const submitText = document.getElementById('submit-text');
    const submitLoader = document.getElementById('submit-loader');
    const cancelBtn = document.getElementById('cancel-btn');
    
    submitBtn.disabled = true;
    submitText.classList.add('hidden');
    submitLoader.classList.remove('hidden');
    cancelBtn.disabled = true;

    // Submit form via AJAX
    const formData = new FormData(this);
    
    fetch('functions/add_user.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      submitBtn.disabled = false;
      submitText.classList.remove('hidden');
      submitLoader.classList.add('hidden');
      cancelBtn.disabled = false;

      if (data.success) {
        Swal.fire({
          icon: 'success',
          title: 'User Created Successfully',
          html: data.message || `User created successfully. Welcome email sent to ${data.email || 'the user'}.`,
          confirmButtonText: 'OK',
          timer: 5000,
          timerProgressBar: true
        }).then(() => {
          toggleModal(false);
          document.getElementById('addUserForm').reset();
          location.reload();
        });
      } else {
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.message || 'Failed to create user. Please try again.',
          confirmButtonText: 'OK'
        });
      }
    })
    .catch(error => {
      submitBtn.disabled = false;
      submitText.classList.remove('hidden');
      submitLoader.classList.add('hidden');
      cancelBtn.disabled = false;
      
      console.error('Error:', error);
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'An error occurred. Please try again.',
        confirmButtonText: 'OK'
      });
    });
  });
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
  // Initialize Lucide icons - ensure it runs after script is loaded
  function initLucideIcons() {
    if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
      lucide.createIcons();
    } else {
      // Retry if not loaded yet
      setTimeout(initLucideIcons, 100);
    }
  }
  
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLucideIcons);
  } else {
    initLucideIcons();
  }
  
  // Also re-initialize after window load
  window.addEventListener('load', () => {
    setTimeout(() => {
      if (typeof lucide !== 'undefined' && typeof lucide.createIcons === 'function') {
        lucide.createIcons();
      }
    }, 100);
  });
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
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Grade 7">Grade 7</option>'+
      '<option value="Grade 8">Grade 8</option>'+
      '<option value="Grade 9">Grade 9</option>'+
      '<option value="Grade 10">Grade 10</option>';
  } else if(deptGroupVal === 'Elementary'){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Grade 1">Grade 1</option>'+
      '<option value="Grade 2">Grade 2</option>'+
      '<option value="Grade 3">Grade 3</option>'+
      '<option value="Grade 4">Grade 4</option>'+
      '<option value="Grade 5">Grade 5</option>'+
      '<option value="Grade 6">Grade 6</option>';
  } else if(deptGroupVal === 'Pre-School'){
    if(euGradeGroup){ euGradeGroup.classList.remove('hidden'); }
    euGrade.innerHTML = '<option value="">Select Grade Level</option>'+
      '<option value="Nursery">Nursery</option>'+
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



</main>
</div> <!-- Close sidebar wrapper div -->
</body>
</html>
