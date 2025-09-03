<?php
session_start();
require 'db_connect.php';
require 'security_functions.php'; // New file for security functions

// Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.tailwindcss.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:;");

// Initialize variables to avoid "undefined variable" warnings
$error = '';
$success = '';
$role = '';
$show_captcha = false;

// Check if IP is temporarily blocked
$client_ip = getClientIP();
if (isIPBlocked($conn, $client_ip)) {
    $error = 'Too many failed attempts. Access temporarily blocked.';
}

// Check for rate limiting
if (isRateLimited($conn, $client_ip, 'login_attempt')) {
    $error = 'Too many login attempts. Please wait before trying again.';
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if we should show CAPTCHA (after 2 failed attempts from this IP)
$failed_attempts_ip = getFailedAttemptsForIP($conn, $client_ip);
if ($failed_attempts_ip >= 2) {
    $show_captcha = true;
}

// Retrieve and sanitize login messages
if (isset($_SESSION['login_error'])) {
    $error = htmlspecialchars($_SESSION['login_error'], ENT_QUOTES, 'UTF-8');
    unset($_SESSION['login_error']);
}

if (isset($_SESSION['login_success'])) {
    $success = htmlspecialchars($_SESSION['login_success'], ENT_QUOTES, 'UTF-8');
    unset($_SESSION['login_success']);
}

if (isset($_SESSION['role'])) {
    $role = htmlspecialchars($_SESSION['role'], ENT_QUOTES, 'UTF-8');
}

// If user is already logged in, redirect them
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    $redirect_url = getRoleBasedRedirect($_SESSION['role']);
    header("Location: $redirect_url");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>EFMS | FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
  
  /* Loading Modal Styles */
  .loading-modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
    backdrop-filter: blur(5px);
  }
  
  .loading-modal.active {
    display: flex;
  }
  
  .loading-content {
    background: white;
    padding: 2rem;
    border-radius: 1rem;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    max-width: 350px;
    width: 90%;
  }
  
  .spinner {
    border: 4px solid #e5e7eb;
    border-top: 4px solid #15803d;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
    margin: 0 auto 1.5rem;
  }
  
  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  
  .loading-text {
    color: #374151;
    font-size: 1.125rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
  }
  
  .loading-subtext {
    color: #6b7280;
    font-size: 0.875rem;
  }
  
  .progress-dots {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 1rem;
  }
  
  .dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #d1d5db;
    animation: pulse 1.5s infinite;
  }
  
  .dot:nth-child(1) { animation-delay: 0s; }
  .dot:nth-child(2) { animation-delay: 0.3s; }
  .dot:nth-child(3) { animation-delay: 0.6s; }
  
  @keyframes pulse {
    0%, 80%, 100% {
      background: #d1d5db;
      transform: scale(1);
    }
    40% {
      background: #15803d;
      transform: scale(1.2);
    }
  }
  
  /* Disable button while loading */
  .btn-loading {
    opacity: 0.7;
    cursor: not-allowed !important;
  }
  
  /* Inline button spinner */
  .btn-spinner {
    display: inline-block;
    border: 2px solid rgba(255, 255, 255, 0.3);
    border-top: 2px solid white;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    animation: spin 0.8s linear infinite;
    margin-left: 8px;
  }
  
  /* Honeypot field - hidden from users */
  .honeypot {
    display: none !important;
    visibility: hidden !important;
    position: absolute !important;
    left: -9999px !important;
  }
  
  /* CAPTCHA styles */
  .captcha-container {
    background: #f9fafb;
    border: 1px solid #d1d5db;
    border-radius: 0.5rem;
    padding: 1rem;
    margin-bottom: 1rem;
    text-align: center;
  }
  
  .captcha-code {
    font-family: monospace;
    font-size: 1.5rem;
    font-weight: bold;
    background: #374151;
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 0.25rem;
    display: inline-block;
    letter-spacing: 0.2rem;
    user-select: none;
  }
  
  .input-error {
    border-color: #ef4444 !important;
    background-color: #fef2f2 !important;
  }
  
  .error-message {
    color: #ef4444;
    font-size: 0.875rem;
    margin-top: 0.25rem;
  }
</style>
</head>
<body class="bg-green-50 min-h-screen flex items-center justify-center p-4">

<!-- Loading Modal -->
<div id="loadingModal" class="loading-modal">
  <div class="loading-content">
    <div class="spinner"></div>
    <div class="loading-text" id="loadingText">Authenticating...</div>
    <div class="loading-subtext" id="loadingSubtext">Verifying credentials</div>
    <div class="progress-dots">
      <div class="dot"></div>
      <div class="dot"></div>
      <div class="dot"></div>
    </div>
  </div>
</div>

<div class="bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row w-full max-w-5xl">
  <!-- Left Side -->
  <div class="bg-gradient-to-br from-green-700 to-yellow-500 text-white flex flex-col justify-center items-center p-10 md:w-1/2 relative overflow-hidden">
    <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" 
         alt="Illustration" class="w-44 mb-6 drop-shadow-lg fade-in">
    <h2 class="text-3xl font-bold mb-4 text-center fade-in">Welcome Back!</h2>
    <p class="text-center text-sm max-w-xs fade-in">
      Access your dashboard, manage equipment and facilities, and stay updated with events — all in one place.
    </p>
    <div class="absolute -bottom-12 -left-12 w-36 h-36 bg-yellow-200 opacity-30 rounded-full animate-pulse"></div>
    <div class="absolute -top-12 -right-12 w-48 h-48 bg-white opacity-10 rounded-full animate-pulse"></div>
  </div>

  <!-- Right Side -->
  <div class="p-10 md:w-1/2 flex flex-col justify-center relative">
    <div class="absolute top-6 left-6 fade-in">
      <a href="home.php" class="text-green-700 hover:underline text-sm font-semibold">← Back to Home</a>
    </div>

    <div class="flex justify-center mb-6 fade-in">
      <img src="assets/logo.png" alt="FEU Roosevelt Marikina" class="h-20 sm:h-24 rounded-full shadow-md">
    </div>

    <h2 class="text-2xl font-bold text-center text-green-700 mb-6 fade-in">
      Login to Your Account
    </h2>

    <?php if ($error && !empty($error)): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mb-4 fade-in">
      <p class="text-sm"><?= $error ?></p>
    </div>
    <?php endif; ?>

    <form id="loginForm" action="login_process.php" method="POST" class="space-y-6 fade-in" autocomplete="on">
      <!-- CSRF Token -->
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      
      <!-- Honeypot field -->
      <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off">
      
      <!-- Timestamp for additional security -->
      <input type="hidden" name="form_timestamp" value="<?= time() ?>">

      <div>
        <label for="username" class="block mb-1 font-semibold text-gray-700">Access ID</label>
        <input type="text" id="username" name="username" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
          placeholder="Enter your ID number"
          maxlength="50"
          pattern="^[a-zA-Z0-9_.-@]+$"
          autocomplete="username"
          title="Only letters, numbers, hyphens, underscores, dots, and @ symbols allowed"
          data-validate="username">
        <div class="error-message" id="username-error"></div>
      </div>

      <div>
        <label for="password" class="block mb-1 font-semibold text-gray-700">Password</label>
        <input type="password" id="password" name="password" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
          placeholder="Enter your password"
          minlength="8"
          maxlength="128"
          autocomplete="current-password"
          data-validate="password">
        <div class="error-message" id="password-error"></div>
      </div>

      <?php if ($show_captcha): ?>
      <div class="captcha-container">
        <label class="block mb-2 font-semibold text-gray-700">Security Verification</label>
        <div class="captcha-code mb-3" id="captcha-code"><?= generateCaptcha() ?></div>
        <input type="hidden" name="captcha_answer" value="<?= $_SESSION['captcha_answer'] ?>">
        <input type="text" name="captcha_input" required
          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none"
          placeholder="Enter the code above"
          maxlength="6"
          autocomplete="off"
          data-validate="captcha">
        <div class="error-message" id="captcha-error"></div>
        <button type="button" onclick="refreshCaptcha()" class="text-sm text-green-600 hover:underline mt-2">
          Refresh Code
        </button>
      </div>
      <?php endif; ?>

      <button type="submit" id="loginBtn"
        class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition transform hover:scale-105 flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed">
        <span id="loginBtnText">Login</span>
        <span id="loginBtnSpinner" class="btn-spinner" style="display: none;"></span>
      </button>
    </form>

    <div class="text-center mt-4 fade-in">
      <p class="text-sm text-gray-600">Don't have an account? 
        <a href="signup.php" class="text-green-700 hover:underline">Sign up</a>
      </p>
    </div>
  </div>
</div>

<script>
// Security and validation functions
const SecurityForm = {
  init() {
    this.bindEvents();
    this.validateForm();
    this.preventDevTools();
  },

  bindEvents() {
    const form = document.getElementById('loginForm');
    const inputs = form.querySelectorAll('input[data-validate]');
    
    // Real-time validation
    inputs.forEach(input => {
      input.addEventListener('blur', () => this.validateField(input));
      input.addEventListener('input', () => this.clearFieldError(input));
    });
    
    // Form submission
    form.addEventListener('submit', (e) => this.handleSubmit(e));
    
    // Prevent multiple submissions with Enter key
    form.addEventListener('keypress', (e) => {
      if (e.key === 'Enter') {
        const loginBtn = document.getElementById('loginBtn');
        if (loginBtn.disabled) {
          e.preventDefault();
          return false;
        }
      }
    });
  },

  validateField(input) {
    const value = input.value.trim();
    const type = input.dataset.validate;
    let isValid = true;
    let errorMessage = '';

    switch(type) {
      case 'username':
        if (value.length < 3) {
          isValid = false;
          errorMessage = 'Username must be at least 3 characters';
        } else if (value.length > 50) { // Increased from 20 to 50
          isValid = false;
          errorMessage = 'Username must be less than 50 characters';
        } else if (!/^[a-zA-Z0-9_.-@]+$/.test(value)) { // Added . and @
          isValid = false;
          errorMessage = 'Username can only contain letters, numbers, hyphens, underscores, dots, and @ symbols';
        }
        break;

      case 'password':
        if (value.length < 8) {
          isValid = false;
          errorMessage = 'Password must be at least 8 characters';
        } else if (value.length > 128) {
          isValid = false;
          errorMessage = 'Password is too long';
        }
        break;

      case 'captcha':
        if (value.length !== 6) {
          isValid = false;
          errorMessage = 'Please enter the 6-digit code';
        } else if (!/^[A-Z0-9]+$/.test(value.toUpperCase())) {
          isValid = false;
          errorMessage = 'Invalid characters in code';
        }
        break;
    }

    this.setFieldError(input, isValid ? '' : errorMessage);
    return isValid;
  },

  setFieldError(input, message) {
    const errorElement = document.getElementById(input.dataset.validate + '-error');
    if (errorElement) {
      errorElement.textContent = message;
      if (message) {
        input.classList.add('input-error');
      } else {
        input.classList.remove('input-error');
      }
    }
  },

  clearFieldError(input) {
    this.setFieldError(input, '');
  },

  validateForm() {
    const form = document.getElementById('loginForm');
    const inputs = form.querySelectorAll('input[data-validate]');
    let isValid = true;

    inputs.forEach(input => {
      if (!this.validateField(input)) {
        isValid = false;
      }
    });

    return isValid;
  },

  handleSubmit(e) {
    const loginBtn = document.getElementById('loginBtn');
    const loginBtnText = document.getElementById('loginBtnText');
    const loginBtnSpinner = document.getElementById('loginBtnSpinner');
    const modal = document.getElementById('loadingModal');
    
    // Check if already submitting
    if (loginBtn.disabled) {
      e.preventDefault();
      return false;
    }
    
    // Validate form
    if (!this.validateForm()) {
      e.preventDefault();
      return false;
    }
    
    // Check honeypot
    const honeypot = document.querySelector('input[name="website"]');
    if (honeypot && honeypot.value.length > 0) {
      e.preventDefault();
      this.showError('Security check failed');
      return false;
    }
    
    // Disable button and show loading state
    loginBtn.disabled = true;
    loginBtn.classList.add('btn-loading');
    loginBtnText.textContent = 'Authenticating...';
    loginBtnSpinner.style.display = 'inline-block';
    
    // Show loading modal after a short delay
    setTimeout(() => {
      if (loginBtn.disabled) {
        modal.classList.add('active');
      }
    }, 500);
    
    return true;
  },

  showError(message) {
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'error',
      title: message,
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    });
  },

  preventDevTools() {
    // Basic developer tools detection (can be bypassed but adds a layer)
    document.addEventListener('contextmenu', (e) => {
      e.preventDefault();
    });
    
    document.addEventListener('keydown', (e) => {
      // Prevent F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+U
      if (e.key === 'F12' || 
          (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J')) ||
          (e.ctrlKey && e.key === 'u')) {
        e.preventDefault();
      }
    });
  }
};

// CAPTCHA functions
function refreshCaptcha() {
  fetch('generate_captcha.php')
    .then(response => response.json())
    .then(data => {
      document.getElementById('captcha-code').textContent = data.captcha;
      document.querySelector('input[name="captcha_answer"]').value = data.answer;
      document.querySelector('input[name="captcha_input"]').value = '';
    })
    .catch(error => {
      console.error('Error refreshing CAPTCHA:', error);
    });
}

// Handle browser back button
window.addEventListener('pageshow', function(event) {
  if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
    // Page is being restored from cache
    const loginBtn = document.getElementById('loginBtn');
    const loginBtnText = document.getElementById('loginBtnText');
    const loginBtnSpinner = document.getElementById('loginBtnSpinner');
    const modal = document.getElementById('loadingModal');
    
    // Reset everything
    loginBtn.disabled = false;
    loginBtn.classList.remove('btn-loading');
    loginBtnText.textContent = 'Login';
    loginBtnSpinner.style.display = 'none';
    modal.classList.remove('active');
  }
});

// Initialize security features
document.addEventListener('DOMContentLoaded', () => {
  SecurityForm.init();
});
</script>

<!-- SweetAlert2 Toasts -->
<?php if ($success && $role): ?>
<script>
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'success',
    title: '<?= $success ?>',
    showConfirmButton: false,
    timer: 2000,
    timerProgressBar: true,
    didClose: () => {
      <?php 
      $redirect_url = getRoleBasedRedirect($role);
      echo "window.location.href = '$redirect_url';";
      ?>
    }
  });
</script>
<?php endif; ?>

</body>
</html>