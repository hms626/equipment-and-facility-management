<?php
// Minimal faculty/login.php to redirect to canonical login.php
// This avoids redirect loops when efms_require_login points to a directory-local login.php
if (session_status() === PHP_SESSION_NONE) session_start();

$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: ../login.php' . $qs);
exit();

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