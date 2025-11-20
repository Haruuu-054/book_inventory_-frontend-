<?php
session_start();
require_once __DIR__ . '/includes/User.class.php';

$user = new User();
$user->logout();

// Redirect to login page (one level up from root)
header("Location: login.php");
exit();
?>