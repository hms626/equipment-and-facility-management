<?php
session_start();
require 'db_connect.php';

// Initialize variables to avoid "undefined variable" warnings
$error = '';
$success = '';
$role = '';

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
</style>
</head>
<body class="bg-green-50 min-h-screen flex items-center justify-center p-4">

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

    <form action="login_process.php" method="POST" class="space-y-6 fade-in">
      <div>
        <label for="username" class="block mb-1 font-semibold text-gray-700">Access ID</label>
        <input type="text" id="username" name="username" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
          placeholder="Enter your ID number">
      </div>

      <div>
        <label for="password" class="block mb-1 font-semibold text-gray-700">Password</label>
        <input type="password" id="password" name="password" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
          placeholder="Enter your password">
      </div>

      <button type="submit" 
        class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition transform hover:scale-105">
        Login
      </button>
    </form>

    <div class="text-center mt-4 fade-in">
      <p class="text-sm text-gray-600">Don't have an account? 
        <a href="signup.php" class="text-green-700 hover:underline">Sign up</a>
      </p>
    </div>
  </div>
</div>

<!-- SweetAlert2 Toasts -->
<?php if ($error): ?>
<script>
  Swal.fire({
    toast: true,
    position: 'top-end',
    icon: 'error',
    title: '<?= $error ?>',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
  });
</script>
<?php endif; ?>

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
      <?php if ($role === 'admin'): ?>
        window.location.href = 'admin/dashboard.php';
      <?php elseif ($role === 'student'): ?>
        window.location.href = 'student/dashboard.php';
      <?php elseif ($role === 'faculty'): ?>
        window.location.href = 'faculty/dashboard.php';
      <?php else: ?>
        window.location.href = 'dashboard.php';
      <?php endif; ?>
    }
  });
</script>
<?php endif; ?>

</body>
</html>
