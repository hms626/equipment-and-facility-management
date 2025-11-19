<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$phpErrorLog = 'C:\xampp\php\logs\php_error_log';
$apacheErrorLog = 'C:\xampp\apache\logs\error.log';
$lines = isset($_GET['lines']) ? intval($_GET['lines']) : 100;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error Logs Viewer</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-4">Error Logs Viewer</h1>
            
            <div class="flex gap-4 mb-4">
                <a href="?lines=50" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Last 50 lines</a>
                <a href="?lines=100" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Last 100 lines</a>
                <a href="?lines=200" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600">Last 200 lines</a>
                <a href="view_error_logs.php" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600">Refresh</a>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">PHP Error Log</h2>
            <p class="text-sm text-gray-600 mb-2">Location: <?= htmlspecialchars($phpErrorLog) ?></p>
            <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm overflow-x-auto max-h-96 overflow-y-auto">
                <?php
                if (file_exists($phpErrorLog)) {
                    $phpLog = file($phpErrorLog);
                    $phpLog = array_slice($phpLog, -$lines);
                    foreach ($phpLog as $line) {
                        echo htmlspecialchars($line) . "<br>";
                    }
                } else {
                    echo "<span class='text-yellow-400'>File not found. Logs will appear here when errors occur.</span>";
                }
                ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">Apache Error Log</h2>
            <p class="text-sm text-gray-600 mb-2">Location: <?= htmlspecialchars($apacheErrorLog) ?></p>
            <div class="bg-gray-900 text-green-400 p-4 rounded-lg font-mono text-sm overflow-x-auto max-h-96 overflow-y-auto">
                <?php
                if (file_exists($apacheErrorLog)) {
                    $apacheLog = file($apacheErrorLog);
                    $apacheLog = array_slice($apacheLog, -$lines);
                    foreach ($apacheLog as $line) {
                        echo htmlspecialchars($line) . "<br>";
                    }
                } else {
                    echo "<span class='text-yellow-400'>File not found.</span>";
                }
                ?>
            </div>
        </div>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>

