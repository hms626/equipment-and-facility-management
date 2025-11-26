<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/system_functions.php';
efms_require_login(['faculty']);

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
        } elseif (!validatePasswordComplexity($new_password)) {
            $post_alert = ['type' => 'error', 'message' => 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character (!@#$%^&*).'];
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
                $stmt = $conn->prepare("UPDATE users SET password=?, password_changed_at = NOW() WHERE id=?");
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
            <div class="relative">
              <input type="password" id="current_password" name="current_password" required 
                class="w-full p-2 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
              <button type="button" onclick="togglePasswordVisibility('current_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                <i data-lucide="eye" id="current_password-eye-icon" class="w-4 h-4"></i>
              </button>
            </div>
          </div>
          <div>
            <label class="block text-gray-500 font-semibold mb-1">New Password</label>
            <div class="relative">
              <input type="password" id="new_password" name="new_password" required 
                class="w-full p-2 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm" 
                placeholder="Enter new password">
              <button type="button" onclick="togglePasswordVisibility('new_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                <i data-lucide="eye" id="new_password-eye-icon" class="w-4 h-4"></i>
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
          <div class="sm:col-span-2">
            <label class="block text-gray-500 font-semibold mb-1">Confirm New Password</label>
            <div class="relative">
              <input type="password" id="confirm_password" name="confirm_password" required 
                class="w-full p-2 pr-10 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 text-sm">
              <button type="button" onclick="togglePasswordVisibility('confirm_password')" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700">
                <i data-lucide="eye" id="confirm_password-eye-icon" class="w-4 h-4"></i>
              </button>
            </div>
            <div id="password-match-error" class="text-xs text-red-600 mt-1 hidden">Passwords do not match</div>
          </div>
        </div>
        <div class="mt-2">
          <input type="hidden" name="action" value="password">
          <button type="submit" id="submit-password-btn" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition w-full sm:w-auto font-medium text-sm md:text-base">Update Password</button>
        </div>
      </div>
    </form>

  </div>
</main>


<script src="https://unpkg.com/lucide@latest"></script>
<script>
lucide.createIcons();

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
  const password = document.getElementById('new_password').value;
  const confirmPassword = document.getElementById('confirm_password').value;
  const errorDiv = document.getElementById('password-match-error');
  const confirmField = document.getElementById('confirm_password');
  
  if (confirmPassword.length === 0) {
    errorDiv.classList.add('hidden');
    confirmField.classList.remove('border-red-500');
    return true;
  }

  if (password !== confirmPassword) {
    errorDiv.classList.remove('hidden');
    confirmField.classList.add('border-red-500');
    return false;
  } else {
    errorDiv.classList.add('hidden');
    confirmField.classList.remove('border-red-500');
    return true;
  }
}

// Event listeners
document.getElementById('new_password').addEventListener('input', function() {
  checkPasswordStrength(this.value);
  if (document.getElementById('confirm_password').value) {
    checkPasswordMatch();
  }
});

document.getElementById('confirm_password').addEventListener('input', checkPasswordMatch);

// Form validation before submission
document.querySelector('form').addEventListener('submit', function(e) {
  const action = document.querySelector('input[name="action"]')?.value;
  if (action === 'password') {
    const password = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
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
  }
});
</script>
</body>
</html>
