
<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/security_functions.php';

// Security Headers
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-XSS-Protection: 1; mode=block");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.tailwindcss.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:;");

// Initialize variables
$error = '';
$success = '';
$role = '';
$show_captcha = false;

// Get client IP
$client_ip = getClientIP();

// Check if IP is temporarily blocked
if (isIPBlocked($conn, $client_ip)) {
    $error = 'Too many failed attempts. Access temporarily blocked.';
}

// Check for rate limiting
if (isRateLimited($conn, $client_ip, 'login_attempt', 30, 300)) { // Updated limits
    $error = 'Too many rapid login attempts. Please wait 5 minutes before trying again.';
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle CAPTCHA reset parameter
if (isset($_GET['reset_captcha']) && $_GET['reset_captcha'] === '1') {
    clearFailedAttemptsForIP($conn, $client_ip);
    unset($_SESSION['captcha_answer']);
    unset($_SESSION['captcha_generated_at']);
    unset($_SESSION['captcha_attempts']);
    header("Location: login.php");
    exit();
}

// IMPROVED: CAPTCHA logic - check user-specific failed attempts
$show_captcha = false;
$recent_success = hasRecentSuccessfulLogin($conn, $client_ip, 900); // 15 minutes

// Check if there's a last attempted username in session
if (isset($_SESSION['last_attempted_username']) && !empty($_SESSION['last_attempted_username'])) {
    $last_username = $_SESSION['last_attempted_username'];
    
    // Try to get user_id for this username
    $user_check = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    if ($user_check) {
        $user_check->bind_param("s", $last_username);
        $user_check->execute();
        $user_result = $user_check->get_result();
        
        if ($user_result->num_rows > 0) {
            $user_row = $user_result->fetch_assoc();
            $failed_attempts_user = getActiveFailedAttemptsForUser($conn, $user_row['id']);
            
            // Show CAPTCHA if 3+ failed attempts for this specific user AND no recent success
            if ($failed_attempts_user >= 3 && !$recent_success) {
                $show_captcha = true;
            }
        } else {
            // Username not found, check by username pattern
            $failed_attempts_username = getActiveFailedAttemptsForUsername($conn, $last_username);
            
            // Show CAPTCHA if 3+ failed attempts for this specific username AND no recent success
            if ($failed_attempts_username >= 3 && !$recent_success) {
                $show_captcha = true;
            }
        }
        $user_check->close();
    }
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
  
  .loading-modal.active { display: flex; }
  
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
  
  /* Button loading states */
  .btn-loading {
    opacity: 0.7;
    cursor: not-allowed !important;
  }
  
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
  
  /* Honeypot field */
  .honeypot {
    display: none !important;
    visibility: hidden !important;
    position: absolute !important;
    left: -9999px !important;
  }
  
  /* Enhanced CAPTCHA styles */
  .captcha-container {
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    border: 2px solid #cbd5e0;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1rem;
    text-align: center;
    position: relative;
    overflow: hidden;
  }
  
  .captcha-container::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: linear-gradient(45deg, transparent, rgba(59, 130, 246, 0.1), transparent);
    animation: shimmer 3s linear infinite;
  }
  
  @keyframes shimmer {
    0% { transform: translateX(-100%) translateY(-100%) rotate(30deg); }
    100% { transform: translateX(100%) translateY(100%) rotate(30deg); }
  }
  
  .captcha-header {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-bottom: 1rem;
  }
  
  .security-icon {
    width: 20px;
    height: 20px;
    fill: #059669;
  }
  
  .captcha-code-container {
    position: relative;
    z-index: 1;
    display: inline-block;
    margin-bottom: 1rem;
  }
  
  .captcha-code {
    font-family: 'Courier New', monospace;
    font-size: 1.8rem;
    font-weight: bold;
    background: linear-gradient(135deg, #1f2937, #374151);
    color: #f9fafb;
    padding: 12px 20px;
    border-radius: 8px;
    display: inline-block;
    letter-spacing: 4px;
    user-select: none;
    position: relative;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    transform: perspective(500px) rotateX(5deg);
    transition: transform 0.3s ease;
  }
  
  .captcha-code:hover {
    transform: perspective(500px) rotateX(0deg) scale(1.05);
  }
  
  .captcha-noise {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: 
      radial-gradient(circle at 20% 30%, rgba(255,255,255,0.1) 1px, transparent 1px),
      radial-gradient(circle at 80% 70%, rgba(255,255,255,0.1) 1px, transparent 1px),
      radial-gradient(circle at 60% 20%, rgba(255,255,255,0.1) 1px, transparent 1px);
    background-size: 30px 30px, 40px 40px, 50px 50px;
    pointer-events: none;
  }
  
  .captcha-input {
    position: relative;
    z-index: 1;
  }
  
  .refresh-btn, .reset-btn {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: white;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    margin: 2px;
  }
  
  .refresh-btn {
    background: #059669;
  }
  
  .refresh-btn:hover {
    background: #047857;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
  }
  
  .reset-btn {
    background: #dc2626;
  }
  
  .reset-btn:hover {
    background: #b91c1c;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
  }
  
  .refresh-icon {
    width: 14px;
    height: 14px;
    transition: transform 0.3s ease;
  }
  
  .refresh-btn:hover .refresh-icon {
    transform: rotate(180deg);
  }
  
  .input-error {
    border-color: #ef4444 !important;
    background-color: #fef2f2 !important;
    transition: all 0.3s ease;
  }
  
  .error-message {
    color: #ef4444;
    font-size: 0.875rem;
    margin-top: 0.25rem;
    opacity: 0;
    transform: translateY(-10px);
    transition: opacity 0.3s ease, transform 0.3s ease;
  }
  
  .error-message:not(:empty) {
    opacity: 1;
    transform: translateY(0);
  }

  .refresh-btn.loading {
    opacity: 0.7;
    cursor: not-allowed;
  }
  
  .refresh-btn.loading .refresh-icon {
    animation: spin 1s linear infinite;
  }

  /* Security info box */
  .security-info {
    background: #e0f2fe;
    border: 1px solid #0288d1;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
    font-size: 0.875rem;
    color: #01579b;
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

    <!-- Show security info when CAPTCHA appears -->
    <?php if ($show_captcha): ?>
    <div class="security-info fade-in">
      <strong>🔒 Enhanced Security Active</strong><br>
      Security verification is required after multiple failed login attempts from this location. This helps protect accounts from unauthorized access.
    </div>
    <?php endif; ?>

    <form id="loginForm" action="auth/login_process.php" method="POST" class="space-y-6 fade-in" autocomplete="on">
      <!-- CSRF Token -->
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      
      <!-- Honeypot field -->
      <input type="text" name="website" class="honeypot" tabindex="-1" autocomplete="off">
      
      <!-- Timestamp for additional security -->
      <input type="hidden" name="form_timestamp" value="<?= time() ?>">

      <div>
        <label for="access_id" class="block mb-1 font-semibold text-gray-700">Access ID</label>
        <div class="flex items-stretch gap-2">
          <input type="text" id="access_id" name="access_id" required
            class="flex-1 px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
            placeholder="e.g., R2023029811"
            maxlength="50"
            pattern="^[A-Z][0-9A-Za-z]+$"
            autocomplete="username"
            title="Use your ID only (e.g., R2023029811)">
        </div>
        <div class="error-message" id="username-error"></div>
      </div>

      <div>
        <label for="password" class="block mb-1 font-semibold text-gray-700">Password</label>
        <div class="relative">
          <input type="password" id="password" name="password" required
            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition pr-12" 
            placeholder="Enter your password"
            minlength="8"
            maxlength="128"
            autocomplete="current-password"
            data-validate="password">
          <button type="button" 
            id="togglePassword"
            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none p-1 rounded-lg hover:bg-gray-100 transition-colors">
            <!-- Eye icon (show) -->
            <svg class="w-5 h-5" id="showPasswordIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
            </svg>
            <!-- Eye off icon (hide) -->
            <svg class="w-5 h-5 hidden" id="hidePasswordIcon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
            </svg>
          </button>
        </div>
        <div class="error-message" id="password-error"></div>
      </div>

      <!-- Forgot Password Link -->
      <div class="flex justify-end">
        <a href="forgot_password.php" class="text-sm text-green-600 hover:text-green-700 hover:underline transition-colors">
          Forgot Password?
        </a>
      </div>

      <?php if ($show_captcha): ?>
      <div class="captcha-container">
        <div class="captcha-header">
          <svg class="security-icon" viewBox="0 0 24 24">
            <path d="M12,1L3,5V11C3,16.55 6.84,21.74 12,23C17.16,21.74 21,16.55 21,11V5L12,1M12,7C13.4,7 14.8,8.6 14.8,10V11.5C15.4,11.5 16,12.4 16,13V16C16,17.4 15.4,18 14.8,18H9.2C8.6,18 8,17.4 8,16V13C8,12.4 8.6,11.5 9.2,11.5V10C9.2,8.6 10.6,7 12,7M12,8.2C11.2,8.2 10.5,8.7 10.5,10V11.5H13.5V10C13.5,8.7 12.8,8.2 12,8.2Z"/>
          </svg>
          <label class="block font-semibold text-gray-700">Security Verification</label>
        </div>
        
        <div class="captcha-code-container">
          <div class="captcha-code" id="captcha-code">
            <?= generateEnhancedCaptcha() ?>
            <div class="captcha-noise"></div>
          </div>
        </div>
        
        <input type="hidden" name="captcha_answer" value="<?= $_SESSION['captcha_answer'] ?>">
        <input type="text" name="captcha_input" required
          class="captcha-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none mb-3"
          placeholder="Enter the code above"
          maxlength="6"
          autocomplete="off"
          data-validate="captcha">
        <div class="error-message" id="captcha-error"></div>
        
        <div class="flex gap-2 justify-center flex-wrap">
          <button type="button" id="refreshCaptcha" class="refresh-btn">
            <svg class="refresh-icon" viewBox="0 0 24 24" fill="currentColor">
              <path d="M17.65,6.35C16.2,4.9 14.21,4 12,4A8,8 0 0,0 4,12A8,8 0 0,0 12,20C15.73,20 18.84,17.45 19.73,14H17.65C16.83,16.33 14.61,18 12,18A6,6 0 0,1 6,12A6,6 0 0,1 12,6C13.66,6 15.14,6.69 16.22,7.78L13,11H20V4L17.65,6.35Z"/>
            </svg>
            Refresh
          </button>
          
          <a href="login.php?reset_captcha=1" class="reset-btn">
            <svg class="refresh-icon" viewBox="0 0 24 24" fill="currentColor">
              <path d="M19,6.41L17.59,5L12,10.59L6.41,5L5,6.41L10.59,12L5,17.59L6.41,19L12,13.41L17.59,19L19,17.59L13.41,12L19,6.41Z"/>
            </svg>
            Reset
          </a>
        </div>
        
        <p class="text-xs text-gray-500 mt-3">
          🛡️ Security verification helps protect against automated attacks.<br>
          Having trouble? Click Reset or contact support.
        </p>
      </div>
      <?php endif; ?>

      <button type="submit" id="loginBtn"
        class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition transform hover:scale-105 flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed">
        <span id="loginBtnText">Login</span>
        <span id="loginBtnSpinner" class="btn-spinner" style="display: none;"></span>
      </button>
    </form>

    <!-- Sign up removed: accounts are admin-managed -->
  </div>
</div>

<script>
// Security and validation functions
const SecurityForm = {
  touchedFields: new Set(),
  
  init() {
    this.bindEvents();
    this.preventDevTools();
  },

  bindEvents() {
    const form = document.getElementById('loginForm');
    const inputs = form.querySelectorAll('input[data-validate]');
    
    inputs.forEach(input => {
      input.addEventListener('input', () => {
        this.touchedFields.add(input.dataset.validate);
        this.clearFieldError(input);
        if (input.value.trim().length > 0) {
          this.validateField(input);
        }
      });
      
      input.addEventListener('blur', () => {
        if (this.touchedFields.has(input.dataset.validate) && input.value.trim().length > 0) {
          this.validateField(input);
        }
      });
      
      input.addEventListener('focus', () => {
        this.touchedFields.add(input.dataset.validate);
      });
    });
    
    form.addEventListener('submit', (e) => this.handleSubmit(e));
    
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

    if (value.length === 0) {
      this.setFieldError(input, '');
      return true;
    }

    switch(type) {
      case 'username':
        if (value.length < 3) {
          isValid = false;
          errorMessage = 'Username must be at least 3 characters';
        } else if (value.length > 50) {
          isValid = false;
          errorMessage = 'Username must be less than 50 characters';
        } else if (!/^[a-zA-Z0-9_.-@]+$/.test(value)) {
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

  validateFieldForSubmission(input) {
    const value = input.value.trim();
    const type = input.dataset.validate;
    let isValid = true;
    let errorMessage = '';

    if (input.required && value.length === 0) {
      switch(type) {
        case 'username':
          errorMessage = 'Please enter your username';
          break;
        case 'password':
          errorMessage = 'Please enter your password';
          break;
        case 'captcha':
          errorMessage = 'Please enter the verification code';
          break;
        default:
          errorMessage = 'This field is required';
      }
      isValid = false;
    } else if (value.length > 0) {
      return this.validateField(input);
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
      this.touchedFields.add(input.dataset.validate);
      if (!this.validateFieldForSubmission(input)) {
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
    
    if (loginBtn.disabled) {
      e.preventDefault();
      return false;
    }
    
    if (!this.validateForm()) {
      e.preventDefault();
      return false;
    }
    
    const honeypot = document.querySelector('input[name="website"]');
    if (honeypot && honeypot.value.length > 0) {
      e.preventDefault();
      this.showError('Security check failed');
      return false;
    }
    
    loginBtn.disabled = true;
    loginBtn.classList.add('btn-loading');
    loginBtnText.textContent = 'Authenticating...';
    loginBtnSpinner.style.display = 'inline-block';
    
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
    document.addEventListener('contextmenu', (e) => {
      e.preventDefault();
    });
    
    document.addEventListener('keydown', (e) => {
      if (e.key === 'F12' || 
          (e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'J')) ||
          (e.ctrlKey && e.key === 'u')) {
        e.preventDefault();
      }
    });
  }
};

// Enhanced CAPTCHA functions
function refreshCaptcha() {
  const refreshBtn = document.getElementById('refreshCaptcha');
  const refreshIcon = refreshBtn.querySelector('.refresh-icon');
  
  refreshBtn.classList.add('loading');
  refreshBtn.disabled = true;
  
  fetch('generate_captcha.php')
    .then(response => response.json())
    .then(data => {
      const captchaCode = document.getElementById('captcha-code');
      captchaCode.style.transform = 'perspective(500px) rotateY(90deg)';
      
      setTimeout(() => {
        captchaCode.textContent = data.captcha;
        document.querySelector('input[name="captcha_answer"]').value = data.answer;
        document.querySelector('input[name="captcha_input"]').value = '';
        captchaCode.style.transform = 'perspective(500px) rotateY(0deg)';
      }, 150);
      
      SecurityForm.clearFieldError(document.querySelector('input[name="captcha_input"]'));
    })
    .catch(error => {
      console.error('Error refreshing CAPTCHA:', error);
      SecurityForm.showError('Failed to refresh CAPTCHA. Please try again.');
    })
    .finally(() => {
      setTimeout(() => {
        refreshBtn.classList.remove('loading');
        refreshBtn.disabled = false;
      }, 300);
    });
}

window.addEventListener('pageshow', function(event) {
  if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
    const loginBtn = document.getElementById('loginBtn');
    const loginBtnText = document.getElementById('loginBtnText');
    const loginBtnSpinner = document.getElementById('loginBtnSpinner');
    const modal = document.getElementById('loadingModal');
    
    loginBtn.disabled = false;
    loginBtn.classList.remove('btn-loading');
    loginBtnText.textContent = 'Login';
    loginBtnSpinner.style.display = 'none';
    modal.classList.remove('active');
    
    SecurityForm.touchedFields.clear();
  }
});

document.addEventListener('DOMContentLoaded', () => {
  SecurityForm.init();
  
  const refreshBtn = document.getElementById('refreshCaptcha');
  if (refreshBtn) {
    refreshBtn.addEventListener('click', refreshCaptcha);
  }

  // Password Toggle Functionality
  const togglePassword = document.getElementById('togglePassword');
  const password = document.getElementById('password');
  const showIcon = document.getElementById('showPasswordIcon');
  const hideIcon = document.getElementById('hidePasswordIcon');

  if (togglePassword && password) {
    togglePassword.addEventListener('click', function(e) {
      // Prevent the button from submitting the form
      e.preventDefault();
      
      // Toggle the password visibility
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      
      // Toggle the icons
      showIcon.classList.toggle('hidden');
      hideIcon.classList.toggle('hidden');
      
      // Set focus back to password field
      password.focus();
    });
  }
});

window.addEventListener('load', () => {
  const form = document.getElementById('loginForm');
  if (form) {
    form.reset();
    const errorElements = form.querySelectorAll('.error-message');
    errorElements.forEach(el => el.textContent = '');
    const inputs = form.querySelectorAll('.input-error');
    inputs.forEach(input => input.classList.remove('input-error'));
  }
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