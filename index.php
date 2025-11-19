<?php
session_start();
$redirect = 'home.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>EFMS | FEU Roosevelt Marikina</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="assets/logo.png">

<script src="https://cdn.tailwindcss.com"></script>
<style>
  body {
    font-family: 'Poppins', sans-serif;
  }

  /* Fade-in and slide-up animation */
  .fade-slide-in {
    opacity: 0;
    transform: translateY(20px);
    animation: fadeSlideIn 1s ease forwards;
  }
  @keyframes fadeSlideIn {
    to { opacity: 1; transform: translateY(0); }
  }

  /* Bouncing logo animation */
  .bounce-logo {
    animation: bounce 1.5s infinite;
  }
  @keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-20px); }
  }

  /* Progress bar animation */
  .progress-bar {
    width: 0%;
    height: 4px;
    background-color: #16a34a;
    animation: load 3s linear forwards;
    border-radius: 2px;
  }
  @keyframes load {
    to { width: 100%; }
  }
</style>
</head>
<body class="bg-green-50 flex items-center justify-center min-h-screen">

<div class="text-center fade-slide-in space-y-3">
    <img src="assets/logo.png" alt="Logo" class="mx-auto w-32 h-32 bounce-logo">
    <h1 class="text-3xl font-extrabold text-green-700">Welcome to EFMS</h1>
    <p class="text-gray-600">Equipment & Facility Management System</p>
    <p class="text-gray-600">for FEU Roosevelt Marikina</p>

    <!-- Progress Bar -->
    <div class="w-64 mx-auto mt-6 bg-green-100 rounded-full overflow-hidden">
        <div class="progress-bar"></div>
    </div>
</div>

<script>
  // Wait for animation to complete, then redirect
  const progressBar = document.querySelector('.progress-bar');
  
  progressBar.addEventListener('animationend', () => {
    setTimeout(() => {
      window.location.href = "<?= $redirect ?>";
    }, 200); // Small delay after animation completes
  });
  
  // Fallback redirect in case animation doesn't fire
  setTimeout(() => {
    window.location.href = "<?= $redirect ?>";
  }, 4000);
</script>

</body>
</html>"<!-- Auto deployment test -->" 
