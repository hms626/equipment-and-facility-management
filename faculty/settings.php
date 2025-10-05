<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['faculty']);

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'faculty') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) die("User not found.");

// Check if there is a stored alert from previous POST
$alert = $_SESSION['alert'] ?? null;
unset($_SESSION['alert']); // Clear it after reading

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Initialize alert array
    $post_alert = null;

    if ($action === 'password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($new_password !== $confirm_password) {
            $post_alert = ['type' => 'error', 'message' => 'New password and confirm password do not match.'];
        } elseif (strlen($new_password) < 8 || !preg_match('/[A-Za-z]/', $new_password) || !preg_match('/\d/', $new_password)) {
            $post_alert = ['type' => 'error', 'message' => 'Password must be at least 8 characters and include letters and numbers.'];
        } else {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id=? LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->bind_result($hashed_password);
            $stmt->fetch();
            $stmt->close();

            if (!$hashed_password || !password_verify($current_password, $hashed_password)) {
                $post_alert = ['type' => 'error', 'message' => 'Current password is incorrect.'];
            } else {
                $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $new_hashed, $user_id);
                $ok = $stmt->execute();
                $stmt->close();
                $post_alert = $ok ? ['type' => 'success', 'message' => 'Password updated successfully!'] : ['type' => 'error', 'message' => 'Failed to update password.'];
            }
        }
    }

    // Store alert in session and redirect to prevent resubmission
    $_SESSION['alert'] = $post_alert;
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Fetch latest user info
$stmt = $conn->prepare("SELECT fname, mname, lname, username, email, department, program FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$fullName = $user['fname'] . ' ' . ($user['mname'] ? $user['mname'] . ' ' : '') . $user['lname'];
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

<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
  <h1 class="text-xl md:text-2xl font-bold text-green-700 mb-3 md:mb-6">Update Account</h1>

  <div class="max-w-2xl mx-auto space-y-3 md:space-y-6 fade-in">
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

    <form method="POST" class="space-y-3 md:space-y-4">
      <!-- Account Info Card -->
      <div class="bg-white shadow rounded-xl p-3 md:p-5 border border-gray-200 hover:shadow-lg transition duration-300">
        <h2 class="text-md md:text-lg font-semibold text-gray-700 mb-2 md:mb-3 flex items-center gap-2">
          <i data-lucide="user" class="w-5 h-5 text-green-600"></i> Account Information
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
          <div>
            <label class="block text-gray-500 font-semibold mb-1">Full Name</label>
            <p class="text-gray-800 font-medium"><?= htmlspecialchars($fullName) ?></p>
          </div>
          <div>
            <label class="block text-gray-500 font-semibold mb-1">Username</label>
            <p class="text-gray-800 font-medium"><?= htmlspecialchars($user['username']) ?></p>
          </div>
          <div class="sm:col-span-2 mt-1">
            <label class="block text-gray-500 font-semibold mb-1">Email</label>
            <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['email'] ?? '') ?></div>
          </div>
          <div>
            <label class="block text-gray-500 font-semibold mb-1">Department</label>
            <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['department'] ?? '') ?></div>
          </div>
          <div>
            <label class="block text-gray-500 font-semibold mb-1">Program</label>
            <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['program'] ?? '') ?></div>
          </div>
        </div>
      </div>

      <!-- Password Update Card -->
      <div class="bg-white shadow rounded-xl p-3 md:p-5 border border-gray-200 hover:shadow-lg transition duration-300">
        <h2 class="text-md md:text-lg font-semibold text-gray-700 mb-2 md:mb-3 flex items-center gap-2">
          <i data-lucide="lock" class="w-5 h-5 text-green-600"></i> Change Password
        </h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
          <div>
            <label class="block text-gray-500 font-semibold mb-1">Current Password</label>
            <input type="password" name="current_password" required class="w-full p-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
          </div>
          <div>
            <label class="block text-gray-500 font-semibold mb-1">New Password</label>
            <input type="password" name="new_password" minlength="8" required class="w-full p-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm" placeholder="At least 8 chars, letters & numbers">
          </div>
          <div class="sm:col-span-2">
            <label class="block text-gray-500 font-semibold mb-1">Confirm New Password</label>
            <input type="password" name="confirm_password" required class="w-full p-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
          </div>
        </div>
        <div class="mt-2">
          <input type="hidden" name="action" value="password">
          <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition w-full sm:w-auto font-medium text-sm md:text-base">Update Password</button>
        </div>
      </div>
    </form>

  </div>
</main>


<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
