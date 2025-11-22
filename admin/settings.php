<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/path_helpers.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$alert = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'email') {
        $new_email = trim($_POST['new_email'] ?? '');
        $confirm_email = trim($_POST['confirm_email'] ?? '');

        if ($new_email === '' || $confirm_email === '') {
            $alert = ['type' => 'error', 'message' => 'Please enter and confirm your new email.'];
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $alert = ['type' => 'error', 'message' => 'Please enter a valid email address.'];
        } elseif (strcasecmp($new_email, $confirm_email) !== 0) {
            $alert = ['type' => 'error', 'message' => 'New email and confirm email do not match.'];
        } else {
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
                $alert = $ok ? ['type' => 'success', 'message' => 'Email updated successfully!'] : ['type' => 'error', 'message' => 'Failed to update email.'];
            }
        }
    } elseif ($action === 'password') {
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
                $hashed_new = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                $stmt->bind_param("si", $hashed_new, $user_id);
                $ok = $stmt->execute();
                $stmt->close();
                $alert = $ok ? ['type' => 'success', 'message' => 'Password updated successfully!'] : ['type' => 'error', 'message' => 'Failed to update password.'];
            }
        }
    }
}

// Get current user data
$stmt = $conn->prepare("SELECT fname, mname, lname, username, email FROM users WHERE id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings - EFMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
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
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box;
  margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">
        <?php include 'sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="flex-1 md:ml-72 overflow-auto relative bg-gray-50">
          <!-- Enhanced Mobile Top Bar -->
          <div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
            <button onclick="toggleSidebar()" class="text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
              <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
            <div class="flex items-center gap-3">
              <img src="../assets/logo.png" alt="Logo" class="h-8 w-8 rounded-full shadow-md">
              <span class="font-bold text-lg bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">EFMS Portal</span>
            </div>
            <div class="w-10"></div> <!-- Spacer for alignment -->
          </div>
        
        <main class="flex-1 bg-gray-100 min-h-screen p-6">
            <div class="max-w-4xl mx-auto">
                <!-- Header Bar -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-green-700">Admin Settings</h1>
                            <p class="text-gray-600 text-sm mt-1">Manage your account settings and preferences</p>
                        </div>
                        <button onclick="location.reload()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            Refresh
                        </button>
                    </div>
                </div>
                
                <?php if ($alert): ?>
                <div class="mb-6 p-4 rounded-lg <?= $alert['type'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= htmlspecialchars($alert['message']) ?>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Profile Information Card -->
                    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200 hover:shadow-2xl transition duration-300">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                <i data-lucide="user" class="w-6 h-6 text-green-600"></i>
                            </div>
                            <h2 class="text-xl font-semibold text-gray-800">Profile Information</h2>
                        </div>
                        
                        <form method="POST" class="space-y-4">
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Full Name</label>
                                <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['fname'] . ' ' . ($user['mname'] ? $user['mname'] . ' ' : '') . $user['lname']) ?></div>
                            </div>
                            
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Username</label>
                                <div class="text-gray-800 font-medium"><?= htmlspecialchars($user['username']) ?></div>
                            </div>
                            
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Current Email</label>
                                <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly 
                                       class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" 
                                       >
                            </div>
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">New Email</label>
                                <input type="email" name="new_email" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Enter new email" required>
                            </div>
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Confirm New Email</label>
                                <input type="email" name="confirm_email" class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" placeholder="Confirm new email" required>
                            </div>
                            
                            <input type="hidden" name="action" value="email">
                            <button type="submit" class="w-full bg-green-500 text-white py-3 px-4 rounded-lg hover:bg-green-600 transition duration-200 font-semibold">
                                Update Email
                            </button>
                        </form>
                    </div>

                    <!-- Change Password Card -->
                    <div class="bg-white shadow-lg rounded-2xl p-6 border border-gray-200 hover:shadow-2xl transition duration-300">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                                <i data-lucide="lock" class="w-6 h-6 text-yellow-600"></i>
                            </div>
                            <h2 class="text-xl font-semibold text-gray-800">Change Password</h2>
                        </div>
                        
                        <form method="POST" class="space-y-4">
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Current Password</label>
                                <input type="password" name="current_password" 
                                       class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500" 
                                       placeholder="Enter current password">
                            </div>
                            
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">New Password</label>
                                <input type="password" name="new_password" 
                                       class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500" 
                                       placeholder="Enter new password">
                            </div>
                            
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Confirm New Password</label>
                                <input type="password" name="confirm_password" 
                                       class="w-full p-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500" 
                                       placeholder="Confirm new password">
                            </div>
                            
                            <input type="hidden" name="action" value="password">
                            <button type="submit" class="w-full bg-yellow-500 text-white py-3 px-4 rounded-lg hover:bg-yellow-600 transition duration-200 font-semibold">
                                Update Password
                            </button>
                        </form>
                    </div>
                </div>
        </div>
        </main>
        </div>

<script>
        lucide.createIcons();
    </script>
</body>
</html>
