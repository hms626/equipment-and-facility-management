<?php
session_start();
require '../db_connect.php';

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Get totals for each role
$roles = ['admin', 'student', 'faculty'];
$totals = [];

foreach ($roles as $role) {
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $totals[$role] = $count;
    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>EFMS | Admin Report Page</title>
<!-- Favicon / logo for browser tab -->
<link rel="icon" type="image/png" href="../assets/logo.png">

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>
<body class="bg-gray-50 flex min-h-screen">
    
    <?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen">
    <!-- Top Bar -->
    <div class="flex justify-between items-center p-5 bg-white shadow">
        <h1 class="text-2xl font-bold text-green-700">Reports</h1>
    </div>

    <!-- Main Content Note -->
<!-- Main Content Caution Note -->
<div class="p-6 m-10 bg-red-100 border-l-4 border-red-500 text-black-700 text-center text-lg font-medium rounded-lg shadow">
    ⚠️ Reports Not Available Yet
</div>

</main>

</body>
</html>
