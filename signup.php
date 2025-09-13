<?php
session_start();
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/security_functions.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $fname = trim($_POST['fname']);
    $mname = trim($_POST['mname']);
    $lname = trim($_POST['lname']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validation
    $error = '';
    if (empty($username) || empty($fname) || empty($lname) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Username already exists';
        } else {
            // Insert user with default role = admin
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, fname, mname, lname, role) VALUES (?, ?, ?, ?, ?, 'admin')");
            $stmt->bind_param("sssss", $username, $hashed_password, $fname, $mname, $lname);
            if ($stmt->execute()) {
                // Redirect to login page after successful signup
                header("Location: login.php?signup=success");
                exit();
            } else {
                $error = 'Signup failed. Try again.';
            }
        }
    }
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
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  body { font-family: 'Poppins', sans-serif; }
  .fade-in { opacity: 0; transform: translateY(20px); animation: fadeInUp 0.8s forwards; }
  @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="bg-green-50 min-h-screen flex items-center justify-center p-4">

<div class="bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row w-full max-w-5xl">

<!-- Left Side (Signup Form) -->
<div class="p-10 md:w-1/2 flex flex-col justify-center relative">
  <div class="absolute top-6 left-6 fade-in">
    <a href="login.php" class="text-green-700 hover:underline text-sm font-semibold">← Back to Login</a>
  </div>

  <div class="flex justify-center mb-6 fade-in">
    <img src="assets/logo.png" alt="FEU Roosevelt Marikina" class="h-20 sm:h-24 rounded-full shadow-md">
  </div>

  <h2 class="text-2xl font-bold text-center text-green-700 mb-6 fade-in">Signup</h2>

  <?php if (!empty($error)): ?>
    <p class="text-red-600 text-center mb-4 font-semibold fade-in"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form action="" method="POST" class="space-y-6 fade-in">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div>
        <label for="fname" class="block mb-1 font-semibold text-gray-700">First Name</label>
        <input type="text" id="fname" name="fname" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition"
          placeholder="First Name">
      </div>
      <div>
        <label for="mname" class="block mb-1 font-semibold text-gray-700">Middle Name</label>
        <input type="text" id="mname" name="mname"
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition"
          placeholder="Middle Name (Optional)">
      </div>
      <div>
        <label for="lname" class="block mb-1 font-semibold text-gray-700">Last Name</label>
        <input type="text" id="lname" name="lname" required
          class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition"
          placeholder="Last Name">
      </div>
    </div>

    <div>
      <label for="username" class="block mb-1 font-semibold text-gray-700">Username</label>
      <input type="text" id="username" name="username" required
        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
        placeholder="Enter your username">
    </div>

    <div>
      <label for="password" class="block mb-1 font-semibold text-gray-700">Password</label>
      <input type="password" id="password" name="password" required
        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
        placeholder="Enter your password">
    </div>

    <div>
      <label for="confirm_password" class="block mb-1 font-semibold text-gray-700">Confirm Password</label>
      <input type="password" id="confirm_password" name="confirm_password" required
        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 outline-none shadow-sm transition" 
        placeholder="Confirm your password">
    </div>

    <button type="submit" 
      class="w-full bg-green-700 hover:bg-green-800 text-white font-semibold py-3 px-4 rounded-xl shadow-lg hover:shadow-xl transition transform hover:scale-105">
      Signup
    </button>
  </form>
</div>

<!-- Right Side (Illustration) -->
<div class="bg-gradient-to-br from-green-700 to-yellow-500 text-white flex flex-col justify-center items-center p-10 md:w-1/2 relative overflow-hidden">
  <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" 
       alt="Illustration" class="w-44 mb-6 drop-shadow-lg fade-in">
  <h2 class="text-3xl font-bold mb-4 text-center fade-in">Create Admin Account</h2>
  <p class="text-center text-sm max-w-xs fade-in">
    Sign up to access your dashboard and manage equipment and facilities efficiently.
  </p>
  <div class="absolute -bottom-12 -left-12 w-36 h-36 bg-yellow-200 opacity-30 rounded-full animate-pulse"></div>
  <div class="absolute -top-12 -right-12 w-48 h-48 bg-white opacity-10 rounded-full animate-pulse"></div>
</div>

</div>
</body>
</html>
