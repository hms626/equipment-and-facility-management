<?php
// Lightweight redirect: forward student/login.php to the root login.php
// This avoids 404s while preserving a single canonical login implementation.
// Preserves any query string parameters.

// Start session in case login.php expects session state
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Build redirect target relative to this file
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
$target = dirname($_SERVER['REQUEST_URI']);
// If dirname yields "/student" we want to redirect to parent "/login.php"
// So build explicit parent path
$parent = dirname(__DIR__); // absolute filesystem path, not URL
// Construct URL path to root login.php relative to document root
// We can safely redirect to ../login.php
$location = '../login.php' . $qs;
header('Location: ' . $location);
exit();

// Fallback HTML (won't be shown when headers work)
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="refresh" content="0;url=../login.php">
  <title>Redirecting...</title>
</head>
<body>
  <p>If you are not redirected automatically, <a href="../login.php">click here to continue to login</a>.</p>
</body>
</html>
