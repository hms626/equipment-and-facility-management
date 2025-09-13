<?php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/otp_service.php';
require_once __DIR__ . '/../includes/security_functions.php';

session_start();
session_unset();
session_destroy();
header("Location: ../home.php"); // back to landing page
exit();
?>
