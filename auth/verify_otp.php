<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';

// Check if user has pending OTP verification
if (!isset($_SESSION['otp_pending']) || !$_SESSION['otp_pending']) {
    header("Location: ../login.php");
    exit();
}

// Check if OTP session has expired (15 minutes)
if (time() - $_SESSION['otp_time'] > 900) {
    session_destroy();
    session_start();
    $_SESSION['login_error'] = "Session expired. Please login again.";
    header("Location: ../login.php");
    exit();
}

$email = $_SESSION['otp_email'];
$fname = $_SESSION['otp_fname'];
// Mask email for privacy
$emailParts = explode('@', $email);
$maskedEmail = substr($emailParts[0], 0, 2) . str_repeat('*', strlen($emailParts[0]) - 2) . '@' . $emailParts[1];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Verify OTP | EFMS FEU Roosevelt Marikina</title>
<link rel="icon" type="image/png" href="assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
  
  .otp-input {
    width: 50px;
    height: 50px;
    text-align: center;
    font-size: 24px;
    margin: 0 5px;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    transition: all 0.3s;
  }
  
  .otp-input:focus {
    border-color: #15803d;
    outline: none;
    box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.1);
  }
  
  .otp-input.filled {
    background-color: #f0fdf4;
    border-color: #15803d;
  }
  
  .countdown {
    font-size: 14px;
    color: #6b7280;
    margin-top: 10px;
  }
  
  /* Loading states */
  .spinner {
    border: 3px solid #f3f4f6;
    border-top: 3px solid #15803d;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    animation: spin 1s linear infinite;
    display: inline-block;
    margin-left: 8px;
  }
  
  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  
  .btn-loading {
    opacity: 0.7;
    cursor: not-allowed !important;
  }
  
  /* Verifying overlay */
  .verifying-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: none;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    backdrop-filter: blur(5px);
  }
  
  .verifying-overlay.active {
    display: flex;
  }
  
  .verifying-content {
    background: white;
    padding: 40px;
    border-radius: 20px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    max-width: 400px;
  }
  
  .verifying-spinner {
    border: 5px solid #f3f4f6;
    border-top: 5px solid #15803d;
    border-radius: 50%;
    width: 60px;
    height: 60px;
    animation: spin 1s linear infinite;
    margin: 0 auto 25px;
  }
  
  .progress-dots {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 20px;
  }
  
  .dot {
    width: 10px;
    height: 10px;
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
</style>
</head>
<body class="bg-green-50 min-h-screen flex items-center justify-center p-4">

<!-- Verifying Overlay -->
<div id="verifyingOverlay" class="verifying-overlay">
  <div class="verifying-content">
    <div class="verifying-spinner"></div>
    <h3 class="text-xl font-bold text-gray-800">Verifying OTP</h3>
    <p class="text-sm text-gray-600 mt-3">Please wait while we verify your code...</p>
    <div class="progress-dots">
      <div class="dot"></div>
      <div class="dot"></div>
      <div class="dot"></div>
    </div>
  </div>
</div>

<div class="bg-white rounded-3xl shadow-2xl overflow-hidden max-w-md w-full fade-in">
  <div class="bg-gradient-to-br from-green-700 to-yellow-500 text-white text-center p-6">
    <div class="flex justify-center mb-4">
      <div class="bg-white rounded-full p-4">
        <svg class="w-12 h-12 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
        </svg>
      </div>
    </div>
    <h2 class="text-2xl font-bold">Verify Your Identity</h2>
    <p class="text-sm mt-2 opacity-90">Hi <?= htmlspecialchars($fname) ?>! Enter the 6-digit code sent to</p>
    <p class="font-semibold"><?= htmlspecialchars($maskedEmail) ?></p>
  </div>

  <div class="p-8">
    <form id="otpForm" method="POST">
      <div class="mb-6">
        <label class="block text-gray-700 text-sm font-semibold mb-3">Enter OTP Code</label>
        <div class="flex justify-center" id="otpInputs">
          <input type="text" maxlength="1" class="otp-input" data-index="0" autofocus>
          <input type="text" maxlength="1" class="otp-input" data-index="1">
          <input type="text" maxlength="1" class="otp-input" data-index="2">
          <input type="text" maxlength="1" class="otp-input" data-index="3">
          <input type="text" maxlength="1" class="otp-input" data-index="4">
          <input type="text" maxlength="1" class="otp-input" data-index="5">
        </div>
        <input type="hidden" name="otp" id="otpValue">
      </div>

      <button type="submit" id="verifyBtn" disabled
        class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center">
        <span id="verifyBtnText">Verify OTP</span>
        <span id="verifyBtnSpinner" class="spinner" style="display: none;"></span>
      </button>
    </form>

    <div class="text-center mt-6">
      <p class="text-sm text-gray-600 countdown" id="countdown"></p>
      <button onclick="resendOTP()" id="resendBtn" disabled
        class="text-green-700 hover:underline font-semibold text-sm mt-2 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center">
        <span id="resendBtnText">Resend OTP</span>
        <span id="resendBtnSpinner" class="spinner" style="display: none;"></span>
      </button>
    </div>

    <div class="text-center mt-4">
      <a href="logout.php" class="text-gray-500 hover:text-gray-700 text-sm">Cancel and go back</a>
    </div>
  </div>
</div>

<script>
// OTP Input handling
const otpInputs = document.querySelectorAll('.otp-input');
const otpValue = document.getElementById('otpValue');
const verifyBtn = document.getElementById('verifyBtn');
const verifyBtnText = document.getElementById('verifyBtnText');
const verifyBtnSpinner = document.getElementById('verifyBtnSpinner');
let isSubmitting = false;

otpInputs.forEach((input, index) => {
  input.addEventListener('input', (e) => {
    const value = e.target.value;
    
    // Only allow digits
    if (!/^\d*$/.test(value)) {
      e.target.value = '';
      return;
    }
    
    // Add filled class
    if (value) {
      e.target.classList.add('filled');
    } else {
      e.target.classList.remove('filled');
    }
    
    if (value && index < otpInputs.length - 1) {
      otpInputs[index + 1].focus();
    }
    
    updateOTPValue();
  });

  input.addEventListener('keydown', (e) => {
    if (e.key === 'Backspace' && !e.target.value && index > 0) {
      otpInputs[index - 1].focus();
      otpInputs[index - 1].classList.remove('filled');
    }
  });

  input.addEventListener('paste', (e) => {
    e.preventDefault();
    const pastedData = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);
    
    for (let i = 0; i < pastedData.length && i < otpInputs.length; i++) {
      otpInputs[i].value = pastedData[i];
      if (pastedData[i]) {
        otpInputs[i].classList.add('filled');
      }
    }
    
    updateOTPValue();
  });
});

function updateOTPValue() {
  let otp = '';
  otpInputs.forEach(input => {
    otp += input.value;
  });
  otpValue.value = otp;
  
  // Enable/disable verify button
  verifyBtn.disabled = otp.length !== 6 || isSubmitting;
  
  // Auto-submit if 6 digits entered
  if (otp.length === 6 && !isSubmitting) {
    setTimeout(() => {
      if (!isSubmitting) {
        submitForm();
      }
    }, 300);
  }
}

// AJAX Form submission with loading state
async function submitForm() {
  if (isSubmitting) return;
  
  const otpVal = document.getElementById('otpValue').value;
  if (otpVal.length !== 6) return;
  
  isSubmitting = true;
  verifyBtn.disabled = true;
  verifyBtn.classList.add('btn-loading');
  verifyBtnText.textContent = 'Verifying...';
  verifyBtnSpinner.style.display = 'inline-block';
  
  // Show verifying overlay after a short delay
  setTimeout(() => {
    if (isSubmitting) {
      document.getElementById('verifyingOverlay').classList.add('active');
    }
  }, 200);
  
  // Add a minimum delay to show the loading state
  await new Promise(resolve => setTimeout(resolve, 1000));
  
  try {
    const formData = new FormData();
    formData.append('otp', otpVal);
    formData.append('ajax', '1');
    
    const response = await fetch('verify_otp_ajax.php', {
      method: 'POST',
      body: formData
    });
    
    const data = await response.json();
    
    if (data.success) {
      // Success - show success message then redirect
      document.getElementById('verifyingOverlay').classList.remove('active');
      
      await Swal.fire({
        icon: 'success',
        title: 'Success!',
        text: data.message || 'OTP verified successfully!',
        showConfirmButton: false,
        timer: 1500,
        timerProgressBar: true
      });
      
      // Redirect to dashboard
      window.location.href = data.redirect || 'dashboard.php';
      
    } else {
      // Error - hide overlay and show error
      document.getElementById('verifyingOverlay').classList.remove('active');
      isSubmitting = false;
      verifyBtn.disabled = false;
      verifyBtn.classList.remove('btn-loading');
      verifyBtnText.textContent = 'Verify OTP';
      verifyBtnSpinner.style.display = 'none';
      
      if (data.redirect) {
        // Session expired or other critical error
        await Swal.fire({
          icon: 'error',
          title: 'Session Expired',
          text: data.message,
          confirmButtonColor: '#15803d'
        });
        window.location.href = data.redirect;
      } else {
        // Invalid OTP - clear inputs and show error
        otpInputs.forEach(input => {
          input.value = '';
          input.classList.remove('filled');
        });
        otpInputs[0].focus();
        updateOTPValue();
        
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'error',
          title: data.message || 'Invalid OTP. Please try again.',
          showConfirmButton: false,
          timer: 3000,
          timerProgressBar: true
        });
      }
    }
  } catch (error) {
    console.error('Error:', error);
    // If AJAX fails, fallback to regular form submission
    document.getElementById('verifyingOverlay').classList.remove('active');
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'verify_otp_process.php';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'otp';
    input.value = otpVal;
    
    form.appendChild(input);
    document.body.appendChild(form);
    form.submit();
  }
}

// Handle form submission
document.getElementById('otpForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  await submitForm();
});

// Countdown timer
let countdownTime = 300; // 5 minutes
const countdownEl = document.getElementById('countdown');
const resendBtn = document.getElementById('resendBtn');

function updateCountdown() {
  const minutes = Math.floor(countdownTime / 60);
  const seconds = countdownTime % 60;
  
  countdownEl.textContent = `Code expires in ${minutes}:${seconds.toString().padStart(2, '0')}`;
  
  if (countdownTime > 0) {
    countdownTime--;
    setTimeout(updateCountdown, 1000);
  } else {
    countdownEl.textContent = 'Code expired. Please request a new one.';
    countdownEl.classList.add('text-red-600');
    resendBtn.disabled = false;
  }
}

updateCountdown();

// Enable resend after 30 seconds
setTimeout(() => {
  if (countdownTime > 0) {
    resendBtn.disabled = false;
  }
}, 30000);

// Resend OTP function
let isResending = false;
async function resendOTP() {
  if (isResending) return;
  
  isResending = true;
  const resendBtnText = document.getElementById('resendBtnText');
  const resendBtnSpinner = document.getElementById('resendBtnSpinner');
  
  resendBtn.disabled = true;
  resendBtnText.textContent = 'Sending...';
  resendBtnSpinner.style.display = 'inline-block';
  
  try {
    const response = await fetch('resend_otp.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({ action: 'resend' })
    });
    
    const data = await response.json();
    
    if (data.success) {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'New OTP sent to your email',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
      });
      
      // Reset countdown
      countdownTime = 300;
      countdownEl.classList.remove('text-red-600');
      updateCountdown();
      
      // Clear OTP inputs
      otpInputs.forEach(input => {
        input.value = '';
        input.classList.remove('filled');
      });
      otpInputs[0].focus();
      updateOTPValue();
      
      // Disable resend for 30 seconds
      let cooldown = 30;
      const cooldownInterval = setInterval(() => {
        if (cooldown > 0) {
          resendBtnText.textContent = `Resend OTP (${cooldown}s)`;
          cooldown--;
        } else {
          clearInterval(cooldownInterval);
          resendBtn.disabled = false;
          resendBtnText.textContent = 'Resend OTP';
          isResending = false;
        }
      }, 1000);
    } else {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'error',
        title: data.message || 'Failed to resend OTP',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
      });
      resendBtn.disabled = false;
      resendBtnText.textContent = 'Resend OTP';
      resendBtnSpinner.style.display = 'none';
      isResending = false;
    }
  } catch (error) {
    Swal.fire({
      toast: true,
      position: 'top-end',
      icon: 'error',
      title: 'Network error. Please try again.',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    });
    resendBtn.disabled = false;
    resendBtnText.textContent = 'Resend OTP';
    resendBtnSpinner.style.display = 'none';
    isResending = false;
  }
}

// Show any session messages
<?php if (isset($_SESSION['otp_error'])): ?>
Swal.fire({
  toast: true,
  position: 'top-end',
  icon: 'error',
  title: '<?= htmlspecialchars($_SESSION['otp_error']) ?>',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true
});
<?php unset($_SESSION['otp_error']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['login_message'])): ?>
Swal.fire({
  toast: true,
  position: 'top-end',
  icon: 'info',
  title: '<?= htmlspecialchars($_SESSION['login_message']) ?>',
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true
});
<?php unset($_SESSION['login_message']); ?>
<?php endif; ?>

// Handle browser back button
window.addEventListener('pageshow', function(event) {
  if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
    // Page is being restored from cache
    isSubmitting = false;
    isResending = false;
    verifyBtn.disabled = otpValue.value.length !== 6;
    verifyBtn.classList.remove('btn-loading');
    verifyBtnText.textContent = 'Verify OTP';
    verifyBtnSpinner.style.display = 'none';
    document.getElementById('verifyingOverlay').classList.remove('active');
  }
});
</script>

</body>
</html>