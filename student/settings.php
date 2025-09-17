<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) die("User not found.");

$alert = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $grade_level = trim($_POST['grade_level'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!empty($email) || !empty($department) || !empty($grade_level)) {
        // Update profile fields (grade_level only if column exists)
        $hasGrade = $conn->query("SHOW COLUMNS FROM users LIKE 'grade_level'");
        if ($hasGrade && $hasGrade->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE users SET email=COALESCE(NULLIF(?,''), email), department=COALESCE(NULLIF(?,''), department), grade_level=COALESCE(NULLIF(?,''), grade_level) WHERE id=?");
            $stmt->bind_param("sssi", $email, $department, $grade_level, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET email=COALESCE(NULLIF(?,''), email), department=COALESCE(NULLIF(?,''), department) WHERE id=?");
            $stmt->bind_param("ssi", $email, $department, $user_id);
        }
        $alert = $stmt->execute()
            ? ['type' => 'success', 'message' => 'Email updated successfully!']
            : ['type' => 'error', 'message' => 'Failed to update email.'];
        $stmt->close();
    }

    if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
        if ($new_password !== $confirm_password) {
            $alert = ['type' => 'error', 'message' => 'New password and confirm password do not match.'];
        } else {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id=? LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->bind_result($hashed_password);
            $stmt->fetch();
            $stmt->close();

            if (!password_verify($current_password, $hashed_password)) {
                $alert = ['type' => 'error', 'message' => 'Current password is incorrect.'];
            } else {
                $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $new_hashed, $user_id);
                $alert = $stmt->execute()
                    ? ['type' => 'success', 'message' => 'Password updated successfully!']
                    : ['type' => 'error', 'message' => 'Failed to update password.'];
                $stmt->close();
            }
        }
    }
}

// Fetch latest user info
$stmt = $conn->prepare("SELECT fname, mname, lname, username, email, department, COALESCE(grade_level,'') AS grade_level FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
$fullName = $user['fname'] . ' ' . ($user['mname'] ? $user['mname'].' ' : '') . $user['lname'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Update Account | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="../assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="bg-gray-50 flex flex-col md:flex-row min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-4 md:p-6">
  <h1 class="text-2xl md:text-3xl font-bold text-green-700 mb-6">Update Account</h1>

  <div class="max-w-3xl mx-auto space-y-6 fade-in">

    <?php if($alert): ?>
      <script>
        Swal.fire({
          icon: '<?= $alert['type'] ?>',
          title: '<?= $alert['message'] ?>',
          timer: 3000,
          showConfirmButton: false,
          position: 'top-end',
          toast: true
        });
      </script>
    <?php endif; ?>

    <!-- Account Info Card -->
    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200 hover:shadow-2xl transition duration-300">
      <h2 class="text-lg md:text-xl font-semibold text-gray-700 mb-4 flex items-center gap-2">
        <i data-lucide="user" class="w-5 h-5 text-green-600"></i> Account Information
      </h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Full Name</label>
          <p class="text-gray-800 font-medium"><?= htmlspecialchars($fullName) ?></p>
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Username</label>
          <p class="text-gray-800 font-medium"><?= htmlspecialchars($user['username']) ?></p>
        </div>

        <div class="sm:col-span-2 mt-2">
          <label class="block text-gray-500 font-semibold mb-1">Email</label>
          <?php if (!empty($user['email'])): ?>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
              <span class="text-gray-800 font-medium"><?= htmlspecialchars($user['email']) ?></span>
              <button type="button" 
                      onclick="document.getElementById('emailEdit').classList.toggle('hidden');" 
                      class="flex items-center gap-2 px-3 py-2 bg-green-500 text-white font-medium rounded-lg shadow hover:bg-green-600 hover:scale-105 transition transform duration-200 mt-2 sm:mt-0 w-full sm:w-auto justify-center">
                <i data-lucide="edit-2" class="w-4 h-4"></i> Update Email
              </button>
            </div>
            <input type="email" name="email" id="emailEdit" placeholder="Enter new email" 
                   class="w-full mt-3 p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 hidden transition-all duration-200">
          <?php else: ?>
            <input type="email" name="email" placeholder="Enter your email" required
                   class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 transition-all duration-200">
          <?php endif; ?>
        </div>

        <div>
          <label class="block text-gray-500 font-semibold mb-1">Department</label>
          <input type="text" name="department" value="<?= htmlspecialchars($user['department'] ?? '') ?>" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 transition-all duration-200" placeholder="e.g., K-12, TED">
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Grade Level</label>
          <select name="grade_level" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 transition-all duration-200">
            <option value="">—</option>
            <option value="K-12" <?= ($user['grade_level'] ?? '')==='K-12' ? 'selected' : '' ?>>K-12</option>
            <option value="TED" <?= ($user['grade_level'] ?? '')==='TED' ? 'selected' : '' ?>>TED</option>
            <option value="All" <?= ($user['grade_level'] ?? '')==='All' ? 'selected' : '' ?>>All</option>
          </select>
        </div>
      </div>
    </div>

    <!-- Password Update Card -->
    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200 hover:shadow-2xl transition duration-300">
      <h2 class="text-lg md:text-xl font-semibold text-gray-700 mb-4 flex items-center gap-2">
        <i data-lucide="lock" class="w-5 h-5 text-green-600"></i> Change Password
      </h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Current Password</label>
          <input type="password" name="current_password" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">New Password</label>
          <input type="password" name="new_password" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-gray-500 font-semibold mb-1">Confirm New Password</label>
          <input type="password" name="confirm_password" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
      </div>
      <button type="submit" class="mt-4 px-6 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition w-full sm:w-auto font-medium">Update Account</button>
    </div>

  </div>
</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
