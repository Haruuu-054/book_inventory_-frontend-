<?php
session_start();
require_once '../includes/User.class.php';

$user = new User();
$user->logout();

header("Location: ../login.php");
exit();
?>