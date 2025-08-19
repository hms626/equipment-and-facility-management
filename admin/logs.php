<?php
session_start();
require '../db_connect.php';

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Update current user last_activity
$conn->query("UPDATE users SET last_activity = NOW() WHERE username = '{$_SESSION['username']}'");

// --- Pagination setup ---
$limit = 10; // logs per page
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Get total number of logs
$totalResult = $conn->query("SELECT COUNT(*) as total FROM user_logs");
$totalRow = $totalResult->fetch_assoc();
$totalLogs = $totalRow['total'];
$totalPages = ceil($totalLogs / $limit);

// Fetch logs with user full name, paginated, and active status
$stmt = $conn->prepare("
    SELECT l.id, CONCAT(u.fname, ' ', u.mname, ' ', u.lname) AS fullname,
           l.role, l.action, l.created_at,
           CASE 
               WHEN u.last_activity >= NOW() - INTERVAL 10 MINUTE THEN 'Online'
               ELSE 'Offline'
           END AS status
    FROM user_logs l
    INNER JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
    LIMIT ?, ?
");
$stmt->bind_param("ii", $offset, $limit);
$stmt->execute();
$result = $stmt->get_result();
$logs = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>EFMS | User Logs</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Poppins', sans-serif; }
    .table-scroll { max-height: 600px; overflow-y: auto; }
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
    <!-- Top Bar -->
    <div class="flex justify-between items-center p-5 bg-white shadow mb-6 rounded-xl">
        <h1 class="text-2xl font-bold text-green-700">User Logs</h1>
    </div>

    <!-- Logs Table -->
    <div class="bg-white shadow rounded-xl p-4 table-scroll">
        <table class="w-full text-sm border-collapse">
            <thead class="bg-green-700 text-white uppercase text-xs sticky top-0">
                <tr>
                    <th class="p-3 text-left">#</th>
                    <th class="p-3 text-left">Name</th>
                    <th class="p-3 text-left">Role</th>
                    <th class="p-3 text-left">Action</th>
                    <th class="p-3 text-left">Timestamp</th>
                    <th class="p-3 text-left">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($logs) > 0): ?>
                    <?php foreach($logs as $i => $log): ?>
                        <tr class="<?= $i % 2 === 0 ? 'bg-gray-50' : '' ?> hover:bg-gray-100 border-b">
                            <td class="p-3"><?= $offset + $i + 1 ?></td>
                            <td class="p-3"><?= htmlspecialchars($log['fullname']) ?></td>
                            <td class="p-3 capitalize"><?= htmlspecialchars($log['role']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($log['action']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($log['created_at']) ?></td>
                            <td class="p-3">
                                <span class="<?= $log['status'] === 'Online' ? 'text-green-600 font-semibold' : 'text-gray-400' ?>">
                                    <?= $log['status'] ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="p-3 text-center text-gray-500">No logs found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex justify-center space-x-2">
        <?php if($page > 1): ?>
            <a href="?page=<?= $page - 1 ?>" class="px-3 py-1 bg-green-700 text-white rounded">Prev</a>
        <?php endif; ?>
        <?php for($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?page=<?= $p ?>" class="px-3 py-1 <?= $p === $page ? 'bg-green-900 text-white' : 'bg-gray-200 text-gray-700' ?> rounded"><?= $p ?></a>
        <?php endfor; ?>
        <?php if($page < $totalPages): ?>
            <a href="?page=<?= $page + 1 ?>" class="px-3 py-1 bg-green-700 text-white rounded">Next</a>
        <?php endif; ?>
    </div>
</main>

<script>
    lucide.createIcons();
</script>
</body>
</html>
