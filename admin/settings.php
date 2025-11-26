<?php
session_start();
require_once '../includes/db_connect.php';
require_once '../includes/path_helpers.php';

// Password complexity validation function
function validatePasswordComplexity($password) {
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return false; // No uppercase
    }
    if (!preg_match('/[a-z]/', $password)) {
        return false; // No lowercase
    }
    if (!preg_match('/[0-9]/', $password)) {
        return false; // No number
    }
    if (!preg_match('/[!@#$%^&*]/', $password)) {
        return false; // No special character
    }
    return true;
}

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
        } elseif (!validatePasswordComplexity($new_password)) {
            $alert = ['type' => 'error', 'message' => 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character (!@#$%^&*).'];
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
                $stmt = $conn->prepare("UPDATE users SET password=?, password_changed_at = NOW() WHERE id=?");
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
    box-sizing: border-box;
    margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">
                <?php include 'sidebar.php'; ?>

                <main class="bg-gray-100 min-h-screen p-6 w-full">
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
                        
                        <form method="POST" id="passwordForm" class="space-y-4">
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Current Password</label>
                                <div class="relative">
                                    <input type="password" id="current_password" name="current_password" 
                                           class="w-full p-3 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500" 
                                           placeholder="Enter current password">
                                    <button type="button" onclick="togglePasswordVisibility('current_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                        <i data-lucide="eye" id="current_password-eye-icon" class="w-5 h-5"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">New Password</label>
                                <div class="relative">
                                    <input type="password" id="new_password" name="new_password" 
                                           class="w-full p-3 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500" 
                                           placeholder="Enter new password">
                                    <button type="button" onclick="togglePasswordVisibility('new_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                        <i data-lucide="eye" id="new_password-eye-icon" class="w-5 h-5"></i>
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
                            
                            <div>
                                <label class="block text-gray-500 font-semibold mb-1">Confirm New Password</label>
                                <div class="relative">
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           class="w-full p-3 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-yellow-500" 
                                           placeholder="Confirm new password">
                                    <button type="button" onclick="togglePasswordVisibility('confirm_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                                        <i data-lucide="eye" id="confirm_password-eye-icon" class="w-5 h-5"></i>
                                    </button>
                                </div>
                                <div id="password-match-error" class="text-xs text-red-600 mt-1 hidden">Passwords do not match</div>
                            </div>
                            
                            <input type="hidden" name="action" value="password">
                            <button type="submit" id="submit-password-btn" class="w-full bg-yellow-500 text-white py-3 px-4 rounded-lg hover:bg-yellow-600 transition duration-200 font-semibold">
                                Update Password
                            </button>
                        </form>
                    </div>
                </div>
        </div>
        </main>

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
      if (strengthDiv) strengthDiv.classList.add('hidden');
      return { strength: 0, valid: false };
    }

    if (strengthDiv) strengthDiv.classList.remove('hidden');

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
    if (strengthBar) strengthBar.style.width = percentage + '%';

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

    if (strengthBar) {
      strengthBar.className = 'h-full transition-all duration-300 ' + strengthColor;
    }
    if (strengthText) {
      strengthText.textContent = strengthLabel;
      strengthText.className = 'text-xs font-medium ' + (strengthColor.replace('bg-', 'text-'));
    }

    return { strength, valid, checks };
  }

  // Password match checker
  function checkPasswordMatch() {
    const passwordField = document.getElementById('new_password');
    const confirmField = document.getElementById('confirm_password');
    const errorDiv = document.getElementById('password-match-error');
    
    if (!passwordField || !confirmField) return true;
    
    const password = passwordField.value;
    const confirmPassword = confirmField.value;
    
    if (confirmPassword.length === 0) {
      if (errorDiv) errorDiv.classList.add('hidden');
      confirmField.classList.remove('border-red-500');
      return true;
    }

    if (password !== confirmPassword) {
      if (errorDiv) errorDiv.classList.remove('hidden');
      confirmField.classList.add('border-red-500');
      return false;
    } else {
      if (errorDiv) errorDiv.classList.add('hidden');
      confirmField.classList.remove('border-red-500');
      return true;
    }
  }

  // Event listeners for password form
  const passwordForm = document.getElementById('passwordForm');
  if (passwordForm) {
    const newPasswordField = document.getElementById('new_password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    if (newPasswordField) {
      newPasswordField.addEventListener('input', function() {
        checkPasswordStrength(this.value);
        if (confirmPasswordField && confirmPasswordField.value) {
          checkPasswordMatch();
        }
      });
    }
    
    if (confirmPasswordField) {
      confirmPasswordField.addEventListener('input', checkPasswordMatch);
    }
    
    // Form validation before submission
    passwordForm.addEventListener('submit', function(e) {
      const password = newPasswordField ? newPasswordField.value : '';
      const confirmPassword = confirmPasswordField ? confirmPasswordField.value : '';
      
      // Validate password strength
      const strengthResult = checkPasswordStrength(password);
      if (!strengthResult.valid) {
        e.preventDefault();
        Swal.fire({
          icon: 'error',
          title: 'Password Requirements Not Met',
          html: 'Please ensure your password meets all requirements:<br>• At least 8 characters<br>• One uppercase letter<br>• One lowercase letter<br>• One number<br>• One special character (!@#$%^&*)',
          confirmButtonText: 'OK'
        });
        return false;
      }

      // Check password match
      if (!checkPasswordMatch()) {
        e.preventDefault();
        Swal.fire({
          icon: 'error',
          title: 'Passwords Do Not Match',
          text: 'Please ensure both password fields match.',
          confirmButtonText: 'OK'
        });
        return false;
      }
    });
  }
</script>
</div>
</body>
</html>
