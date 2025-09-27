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
    $action = $_POST['action'] ?? '';

    if ($action === 'password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($new_password !== $confirm_password) {
            $alert = ['type' => 'error', 'message' => 'New password and confirm password do not match.'];
        } elseif (strlen($new_password) < 8 || !preg_match('/[A-Za-z]/', $new_password) || !preg_match('/\d/', $new_password)) {
            $alert = ['type' => 'error', 'message' => 'Password must be at least 8 characters and include letters and numbers.'];
        } else {
            $stmt = $conn->prepare("SELECT password FROM users WHERE id=? LIMIT 1");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $stmt->bind_result($hashed_password);
            $stmt->fetch();
            $stmt->close();

            if (!$hashed_password || !password_verify($current_password, $hashed_password)) {
                $alert = ['type' => 'error', 'message' => 'Current password is incorrect.'];
            } else {
                $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $new_hashed, $user_id);
                $ok = $stmt->execute();
                $stmt->close();
                $alert = $ok ? ['type' => 'success', 'message' => 'Password updated successfully!']
                             : ['type' => 'error', 'message' => 'Failed to update password.'];
            }
        }
    } elseif ($action === 'email') {
        $new_email = trim($_POST['new_email'] ?? '');
        $confirm_email = trim($_POST['confirm_email'] ?? '');

        if ($new_email === '' || $confirm_email === '') {
            $alert = ['type' => 'error', 'message' => 'Please enter and confirm your new email.'];
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $alert = ['type' => 'error', 'message' => 'Please enter a valid email address.'];
        } elseif (strcasecmp($new_email, $confirm_email) !== 0) {
            $alert = ['type' => 'error', 'message' => 'New email and confirm email do not match.'];
        } else {
            // Check if email already in use by another user
            $stmt = $conn->prepare("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
            $stmt->bind_param("si", $new_email, $user_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                $stmt->close();
                $alert = ['type' => 'error', 'message' => 'Email is already in use.'];
            } else {
                $stmt->close();
                $stmt = $conn->prepare("UPDATE users SET email=? WHERE id=?");
                $stmt->bind_param("si", $new_email, $user_id);
                $ok = $stmt->execute();
                $stmt->close();
                $alert = $ok ? ['type' => 'success', 'message' => 'Email updated successfully!']
                             : ['type' => 'error', 'message' => 'Failed to update email.'];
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
          <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['email'] ?? '') ?></div>
        </div>

        <div>
          <label class="block text-gray-500 font-semibold mb-1">Department</label>
          <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['department'] ?? '') ?></div>
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Grade Level</label>
          <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['grade_level'] ?? '') ?></div>
        </div>
      </div>
    </div>

    <!-- Password Update Card -->
    <form method="POST" class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200 hover:shadow-2xl transition duration-300">
      <input type="hidden" name="action" value="password">
      <h2 class="text-lg md:text-xl font-semibold text-gray-700 mb-4 flex items-center gap-2">
        <i data-lucide="lock" class="w-5 h-5 text-green-600"></i> Change Password
      </h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Current Password</label>
          <input type="password" name="current_password" required class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">New Password</label>
          <input type="password" name="new_password" minlength="8" required class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="At least 8 chars, letters & numbers">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-gray-500 font-semibold mb-1">Confirm New Password</label>
          <input type="password" name="confirm_password" required class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
      </div>
      <button type="submit" class="mt-4 px-6 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition w-full sm:w-auto font-medium">Update Password</button>
    </form>

    <!-- Email Update Card -->
    <form method="POST" class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200 hover:shadow-2xl transition duration-300">
      <input type="hidden" name="action" value="email">
      <h2 class="text-lg md:text-xl font-semibold text-gray-700 mb-4 flex items-center gap-2">
        <i data-lucide="mail" class="w-5 h-5 text-green-600"></i> Change Email
      </h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div class="sm:col-span-2">
          <label class="block text-gray-500 font-semibold mb-1">Current Email</label>
          <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly class="w-full p-3 border rounded-lg bg-gray-100">
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">New Email</label>
          <input type="email" name="new_email" required class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
        <div>
          <label class="block text-gray-500 font-semibold mb-1">Confirm New Email</label>
          <input type="email" name="confirm_email" required class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>
      </div>
      <button type="submit" class="mt-4 px-6 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition w-full sm:w-auto font-medium">Update Email</button>
    </form>

  </div>
</main>

<script src="https://unpkg.com/lucide@latest"></script>
<script>lucide.createIcons();</script>
</body>
</html>
