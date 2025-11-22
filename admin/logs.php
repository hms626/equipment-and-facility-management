<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/security_functions.php';

// Redirect to login if not logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../login.php");
    exit();
}

// Update current user last_activity
$conn->query("UPDATE users SET last_activity = NOW() WHERE username = '{$_SESSION['username']}'");

// Handle security actions
if (isset($_POST['unlock_account'])) {
    $user_id = intval($_POST['user_id']);
    $conn->query("UPDATE users SET failed_attempts = 0, account_status = 'active', account_locked_at = NULL WHERE id = $user_id");
    $success_message = "Account unlocked successfully!";
}

if (isset($_POST['unblock_ip'])) {
    $ip = $conn->real_escape_string($_POST['ip_address']);
    $conn->query("UPDATE ip_blocks SET status = 'expired' WHERE ip_address = '$ip'");
    $success_message = "IP unblocked successfully!";
}

// Get security statistics
$security_stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM security_logs WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as events_24h,
        (SELECT COUNT(*) FROM security_logs WHERE action = 'login_failed' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as failed_logins_24h,
        (SELECT COUNT(*) FROM ip_blocks WHERE status = 'active' AND expires_at > NOW()) as active_blocks,
        (SELECT COUNT(*) FROM users WHERE account_status = 'locked') as locked_accounts,
        (SELECT COUNT(*) FROM security_logs WHERE severity = 'critical' AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)) as critical_events_24h
")->fetch_assoc();

// Filter options
$log_type = $_GET['log_type'] ?? 'security'; // Default to security logs
$severity = $_GET['severity'] ?? 'all';
$date_range = $_GET['date_range'] ?? '7';

// Pagination setup
$limit = 15;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Build query based on log type
$date_condition = "created_at >= DATE_SUB(NOW(), INTERVAL $date_range DAY)";

if ($log_type === 'security') {
    // Security logs only
    $count_query = "
        SELECT COUNT(*) as total 
        FROM security_logs sl
        LEFT JOIN users u ON sl.user_id = u.id 
        WHERE sl.$date_condition
        " . ($severity !== 'all' ? " AND sl.severity = '$severity'" : '');
        
    $logs_query = "
        SELECT sl.id, sl.user_id, 
               COALESCE(CONCAT(u.fname, ' ', u.mname, ' ', u.lname), 'System') as fullname,
               sl.action, sl.details, sl.ip_address, 
               sl.user_agent, sl.severity, sl.created_at
        FROM security_logs sl
        LEFT JOIN users u ON sl.user_id = u.id 
        WHERE sl.$date_condition
        " . ($severity !== 'all' ? " AND sl.severity = '$severity'" : '') . "
        ORDER BY sl.created_at DESC
        LIMIT $offset, $limit
    ";
} else {
    // User logs only
    $count_query = "
        SELECT COUNT(*) as total
        FROM user_logs ul
        INNER JOIN users u ON ul.user_id = u.id
        WHERE ul.$date_condition
    ";
    
    $logs_query = "
        SELECT ul.id, ul.user_id,
               CONCAT(u.fname, ' ', u.mname, ' ', u.lname) as fullname,
               ul.role, ul.action, ul.details, ul.ip_address, 
               ul.user_agent, ul.created_at,
               CASE 
                   WHEN u.last_activity >= NOW() - INTERVAL 10 MINUTE THEN 'Online'
                   ELSE 'Offline'
               END AS status
        FROM user_logs ul
        INNER JOIN users u ON ul.user_id = u.id
        WHERE ul.$date_condition
        ORDER BY ul.created_at DESC
        LIMIT $offset, $limit
    ";
}

// Get total count for pagination
$total_result = $conn->query($count_query);
$total_logs = $total_result ? $total_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_logs / $limit);

// Execute main query
$result = $conn->query($logs_query);
$logs = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Get blocked IPs
$blocked_ips = $conn->query("
    SELECT ip_address, reason, expires_at, attempt_count 
    FROM ip_blocks 
    WHERE status = 'active' AND expires_at > NOW() 
    ORDER BY created_at DESC LIMIT 10
");

// Get locked accounts
$locked_accounts = $conn->query("
    SELECT id, username, CONCAT(fname, ' ', lname) as name, failed_attempts, account_locked_at 
    FROM users 
    WHERE account_status = 'locked' 
    ORDER BY account_locked_at DESC LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>EFMS | System Logs & Security</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://unpkg.com/lucide@latest"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Poppins', sans-serif; }
    .table-scroll { max-height: 600px; overflow-y: auto; }
    .security-critical { background-color: #fef2f2; border-left: 4px solid #dc2626; }
    .security-warning { background-color: #fffbeb; border-left: 4px solid #d97706; }
    .security-info { border-left: 4px solid #2563eb; }
    .tab-active { background-color: #16a34a; color: white; }
    .tab-inactive { background-color: #e5e7eb; color: #374151; }
/* Ensure full height and width layout */
html, body {
  height: 100%;
  width: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
}

body { 
  display: block;
}

/* Main content fills remaining space */
main {
  min-height: 100vh;
  width: 100% !important;
  max-width: 100% !important;
  box-sizing: border-box;
  margin: 0;
}
</style>
</head>
<body class="bg-gray-50 flex min-h-screen">

<?php include 'sidebar.php'; ?>

<!-- Main Content -->
<div class="flex-1 md:ml-72 overflow-auto relative bg-gray-50">
  <!-- Enhanced Mobile Top Bar -->
  <div class="flex items-center justify-between p-4 bg-white/95 backdrop-blur-md shadow-lg md:hidden sticky top-0 z-30 border-b border-gray-100">
    <button onclick="toggleSidebar()" class="text-green-600 hover:text-green-700 focus:outline-none transition-all duration-300 hover:scale-110 p-2 rounded-xl hover:bg-green-50">
      <i data-lucide="menu" class="w-6 h-6"></i>
    </button>
    <div class="flex items-center gap-3">
      <img src="../assets/logo.png" alt="Logo" class="h-8 w-8 rounded-full shadow-md">
      <span class="font-bold text-lg bg-gradient-to-r from-green-500 to-yellow-500 bg-clip-text text-transparent">EFMS Portal</span>
    </div>
    <div class="w-10"></div> <!-- Spacer for alignment -->
  </div>

<main class="flex-1 bg-gray-100 min-h-screen p-5">
    <!-- Header Bar -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-green-700">System Logs & Security Monitor</h1>
                <p class="text-gray-600 text-sm mt-1">Monitor system activity, security events, and user actions</p>
            </div>
            <button onclick="refreshPage()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Refresh
            </button>
        </div>
    </div>

    <?php if (isset($success_message)): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?= $success_message ?>
    </div>
    <?php endif; ?>

    <!-- Security Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white p-4 rounded-lg shadow">
            <div class="flex items-center">
                <i data-lucide="activity" class="w-8 h-8 text-blue-500 mr-3"></i>
                <div>
                    <p class="text-2xl font-bold text-gray-800"><?= $security_stats['events_24h'] ?></p>
                    <p class="text-sm text-gray-600">Events (24h)</p>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <div class="flex items-center">
                <i data-lucide="shield-x" class="w-8 h-8 text-red-500 mr-3"></i>
                <div>
                    <p class="text-2xl font-bold text-gray-800"><?= $security_stats['failed_logins_24h'] ?></p>
                    <p class="text-sm text-gray-600">Failed Logins</p>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <div class="flex items-center">
                <i data-lucide="ban" class="w-8 h-8 text-orange-500 mr-3"></i>
                <div>
                    <p class="text-2xl font-bold text-gray-800"><?= $security_stats['active_blocks'] ?></p>
                    <p class="text-sm text-gray-600">Blocked IPs</p>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <div class="flex items-center">
                <i data-lucide="lock" class="w-8 h-8 text-purple-500 mr-3"></i>
                <div>
                    <p class="text-2xl font-bold text-gray-800"><?= $security_stats['locked_accounts'] ?></p>
                    <p class="text-sm text-gray-600">Locked Accounts</p>
                </div>
            </div>
        </div>
        <div class="bg-white p-4 rounded-lg shadow">
            <div class="flex items-center">
                <i data-lucide="alert-triangle" class="w-8 h-8 text-red-600 mr-3"></i>
                <div>
                    <p class="text-2xl font-bold text-gray-800"><?= $security_stats['critical_events_24h'] ?></p>
                    <p class="text-sm text-gray-600">Critical Events</p>
                </div>
            </div>
        </div>
    </div>

<!-- Add this before the Logs Table -->
<?php
// Maintenance logs query
if ($log_type === 'maintenance') {
    // Add missing columns if they don't exist
    $conn->query("ALTER TABLE maintenance_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL");
    $conn->query("ALTER TABLE maintenance_logs ADD COLUMN IF NOT EXISTS user_agent TEXT DEFAULT NULL");
    
    $count_query = "
        SELECT COUNT(*) as total 
        FROM maintenance_logs ml
        LEFT JOIN users u ON ml.admin_id = u.id 
        WHERE ml.created_at >= DATE_SUB(NOW(), INTERVAL $date_range DAY)
    ";
    
    $logs_query = "
        SELECT ml.id, ml.equipment_id, 
               COALESCE(CONCAT(u.fname, ' ', u.lname), 'System') as fullname,
               ml.action, ml.notes, ml.ip_address, 
               ml.user_agent, ml.created_at
        FROM maintenance_logs ml
        LEFT JOIN users u ON ml.admin_id = u.id 
        WHERE ml.created_at >= DATE_SUB(NOW(), INTERVAL $date_range DAY)
        ORDER BY ml.created_at DESC
        LIMIT $offset, $limit
    ";

    // Get total count for pagination
    $total_result = $conn->query($count_query);
    $total_logs = $total_result ? $total_result->fetch_assoc()['total'] : 0;
    $total_pages = ceil($total_logs / $limit);

    // Execute main query
    $result = $conn->query($logs_query);
    $logs = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}
?>


<!-- Log Type Tabs -->
<div class="bg-white p-4 rounded-xl shadow mb-4">
    <div class="flex flex-wrap gap-2 mb-4">
        <button onclick="switchLogType('security')" 
                class="px-4 py-2 rounded-lg font-medium transition <?= $log_type === 'security' ? 'tab-active' : 'tab-inactive' ?>">
            <i data-lucide="shield" class="w-4 h-4 inline mr-2"></i>Security Logs
        </button>
        <button onclick="switchLogType('user')" 
                class="px-4 py-2 rounded-lg font-medium transition <?= $log_type === 'user' ? 'tab-active' : 'tab-inactive' ?>">
            <i data-lucide="users" class="w-4 h-4 inline mr-2"></i>User Activity
        </button>
        <button onclick="switchLogType('maintenance')" 
                class="px-4 py-2 rounded-lg font-medium transition <?= $log_type === 'maintenance' ? 'tab-active' : 'tab-inactive' ?>">
            <i data-lucide="wrench" class="w-4 h-4 inline mr-2"></i>Maintenance Logs
        </button>
        <button type="button" onclick="toggleSecurityPanel()" class="ml-auto bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
            <i data-lucide="settings" class="w-4 h-4 inline mr-1"></i>Security Actions
        </button>
    </div>
    
    <!-- Filters -->
    <form method="GET" class="flex flex-wrap gap-4 items-end">
        <input type="hidden" name="log_type" value="<?= $log_type ?>">
        
        <?php if ($log_type === 'security'): ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Severity</label>
            <select name="severity" class="border border-gray-300 rounded-lg px-3 py-2">
                <option value="all" <?= $severity === 'all' ? 'selected' : '' ?>>All Levels</option>
                <option value="critical" <?= $severity === 'critical' ? 'selected' : '' ?>>Critical</option>
                <option value="warning" <?= $severity === 'warning' ? 'selected' : '' ?>>Warning</option>
                <option value="info" <?= $severity === 'info' ? 'selected' : '' ?>>Info</option>
            </select>
        </div>
        <?php endif; ?>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Time Range</label>
            <select name="date_range" class="border border-gray-300 rounded-lg px-3 py-2">
                <option value="1" <?= $date_range === '1' ? 'selected' : '' ?>>Last 24 hours</option>
                <option value="7" <?= $date_range === '7' ? 'selected' : '' ?>>Last 7 days</option>
                <option value="30" <?= $date_range === '30' ? 'selected' : '' ?>>Last 30 days</option>
            </select>
        </div>
        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i data-lucide="filter" class="w-4 h-4 inline mr-1"></i>Filter
        </button>
    </form>
</div>

    <!-- Security Management Panel -->
    <div id="securityPanel" class="hidden bg-white p-4 rounded-xl shadow mb-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Blocked IPs -->
            <div>
                <h3 class="text-lg font-semibold mb-3 text-red-600">Blocked IP Addresses</h3>
                <?php if ($blocked_ips && $blocked_ips->num_rows > 0): ?>
                    <div class="space-y-2">
                        <?php while($ip = $blocked_ips->fetch_assoc()): ?>
                        <div class="flex justify-between items-center p-2 bg-red-50 rounded">
                            <div>
                                <span class="font-mono text-sm"><?= $ip['ip_address'] ?></span>
                                <small class="text-gray-600 block">Expires: <?= $ip['expires_at'] ?></small>
                            </div>
                            <form method="POST" class="inline">
                                <input type="hidden" name="ip_address" value="<?= $ip['ip_address'] ?>">
                                <button type="submit" name="unblock_ip" class="text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600">Unblock</button>
                            </form>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500">No blocked IPs</p>
                <?php endif; ?>
            </div>

            <!-- Locked Accounts -->
            <div>
                <h3 class="text-lg font-semibold mb-3 text-orange-600">Locked Accounts</h3>
                <?php if ($locked_accounts && $locked_accounts->num_rows > 0): ?>
                    <div class="space-y-2">
                        <?php while($account = $locked_accounts->fetch_assoc()): ?>
                        <div class="flex justify-between items-center p-2 bg-orange-50 rounded">
                            <div>
                                <span class="font-semibold"><?= $account['name'] ?></span>
                                <small class="text-gray-600 block"><?= $account['failed_attempts'] ?> failed attempts</small>
                            </div>
                            <form method="POST" class="inline">
                                <input type="hidden" name="user_id" value="<?= $account['id'] ?>">
                                <button type="submit" name="unlock_account" class="text-xs bg-green-500 text-white px-2 py-1 rounded hover:bg-green-600">Unlock</button>
                            </form>
                        </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500">No locked accounts</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

<!-- Logs Table -->
<div class="bg-white shadow rounded-xl p-4 table-scroll">
    <div class="mb-4">
        <h3 class="text-lg font-semibold text-gray-800">
            <?= $log_type === 'security' ? 'Security Events' : ($log_type === 'user' ? 'User Activity Logs' : 'Maintenance Logs') ?>
            <span class="text-sm font-normal text-gray-500">(<?= $total_logs ?> total)</span>
        </h3>
    </div>
    
    <table class="w-full text-sm border-collapse">
        <thead class="bg-green-700 text-white uppercase text-xs sticky top-0">
            <tr>
                <th class="p-3 text-left">#</th>
                <?php if ($log_type === 'security'): ?>
                    <th class="p-3 text-left">Severity</th>
                    <th class="p-3 text-left">User</th>
                    <th class="p-3 text-left">Action</th>
                    <th class="p-3 text-left">IP Address</th>
                    <th class="p-3 text-left">Details</th>
                    <th class="p-3 text-left">Timestamp</th>
                <?php elseif ($log_type === 'user'): ?>
                    <th class="p-3 text-left">User</th>
                    <th class="p-3 text-left">Role</th>
                    <th class="p-3 text-left">Action</th>
                    <th class="p-3 text-left">IP Address</th>
                    <th class="p-3 text-left">Details</th>
                    <th class="p-3 text-left">Timestamp</th>
                    <th class="p-3 text-left">Status</th>
                <?php else: // maintenance ?>
                    <th class="p-3 text-left">User</th>
                    <th class="p-3 text-left">Equipment ID</th>
                    <th class="p-3 text-left">Action</th>
                    <th class="p-3 text-left">Reason</th>
                    <th class="p-3 text-left">IP Address</th>
                    <th class="p-3 text-left">Notes</th>
                    <th class="p-3 text-left">Timestamp</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if(count($logs) > 0): ?>
                <?php foreach($logs as $i => $log): ?>
                    <tr class="<?= $i % 2 === 0 ? 'bg-gray-50' : '' ?> hover:bg-gray-100 border-b
                              <?= $log_type === 'security' && isset($log['severity']) ? 
                                  ($log['severity'] === 'critical' ? 'security-critical' : 
                                   ($log['severity'] === 'warning' ? 'security-warning' : 'security-info')) : '' ?>">
                        <td class="p-3"><?= $offset + $i + 1 ?></td>
                        
                        <?php if ($log_type === 'security'): ?>
                            <td class="p-3">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?= $log['severity'] === 'critical' ? 'bg-red-100 text-red-800' : 
                                        ($log['severity'] === 'warning' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800') ?>">
                                    <?= strtoupper($log['severity']) ?>
                                </span>
                            </td>
                            <td class="p-3"><?= htmlspecialchars($log['fullname']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($log['action']) ?></td>
                            <td class="p-3">
                                <span class="font-mono text-xs"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></span>
                            </td>
                            <td class="p-3 max-w-xs truncate" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                                <?= htmlspecialchars(substr($log['details'] ?? '', 0, 50)) . (strlen($log['details'] ?? '') > 50 ? '...' : '') ?>
                            </td>
                            <td class="p-3"><?= htmlspecialchars($log['created_at']) ?></td>
                        <?php elseif ($log_type === 'user'): ?>
                            <td class="p-3"><?= htmlspecialchars($log['fullname']) ?></td>
                            <td class="p-3">
                                <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800">
                                    <?= strtoupper($log['role']) ?>
                                </span>
                            </td>
                            <td class="p-3"><?= htmlspecialchars($log['action']) ?></td>
                            <td class="p-3">
                                <span class="font-mono text-xs"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></span>
                            </td>
                            <td class="p-3 max-w-xs truncate" title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                                <?= htmlspecialchars(substr($log['details'] ?? '', 0, 50)) . (strlen($log['details'] ?? '') > 50 ? '...' : '') ?>
                            </td>
                            <td class="p-3"><?= htmlspecialchars($log['created_at']) ?></td>
                            <td class="p-3">
                                <span class="<?= $log['status'] === 'Online' ? 'text-green-600 font-semibold' : 'text-gray-400' ?>">
                                    <?= $log['status'] ?>
                                </span>
                            </td>
                        <?php else: // maintenance ?>
                            <td class="p-3"><?= htmlspecialchars($log['fullname']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($log['equipment_id']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($log['action']) ?></td>
                            <td class="p-3 max-w-xs truncate" title="<?= htmlspecialchars($log['notes'] ?? '') ?>">
                                <?= htmlspecialchars(substr($log['notes'] ?? '', 0, 50)) . (strlen($log['notes'] ?? '') > 50 ? '...' : '') ?>
                            </td>
                            <td class="p-3">
                                <span class="font-mono text-xs"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></span>
                            </td>
                            <td class="p-3 max-w-xs truncate" title="<?= htmlspecialchars($log['notes'] ?? '') ?>">
                                <?= htmlspecialchars(substr($log['notes'] ?? '', 0, 50)) . (strlen($log['notes'] ?? '') > 50 ? '...' : '') ?>
                            </td>
                            <td class="p-3"><?= htmlspecialchars($log['created_at']) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?= $log_type === 'security' ? '7' : ($log_type === 'user' ? '8' : '7') ?>" class="p-3 text-center text-gray-500">
                        No <?= $log_type ?> logs found for the selected filters.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="mt-4 flex justify-center space-x-2">
        <?php if($page > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-3 py-1 bg-green-700 text-white rounded">Prev</a>
        <?php endif; ?>
        <?php 
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);
        for($p = $start; $p <= $end; $p++): 
        ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" 
               class="px-3 py-1 <?= $p === $page ? 'bg-green-900 text-white' : 'bg-gray-200 text-gray-700' ?> rounded"><?= $p ?></a>
        <?php endfor; ?>
        <?php if($page < $total_pages): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-3 py-1 bg-green-700 text-white rounded">Next</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</main>

<script>
    lucide.createIcons();
    
    function refreshPage() {
        window.location.reload();
    }
    
    function toggleSecurityPanel() {
        const panel = document.getElementById('securityPanel');
        panel.classList.toggle('hidden');
    }
    
    function switchLogType(type) {
        const currentUrl = new URL(window.location);
        currentUrl.searchParams.set('log_type', type);
        currentUrl.searchParams.set('page', '1'); // Reset to first page
        window.location = currentUrl;
    }
    
    // Auto-refresh every 30 seconds for security stats
    setInterval(function() {
        // Could implement AJAX refresh for stats only
    }, 30000);
</script>
</main>
</div>
</body>
</html>