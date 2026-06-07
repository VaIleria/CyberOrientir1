<?php
// logout.php
session_start();
require_once 'auth_functions.php';

logout_user();

// Редирект на главную страницу
header("Location: index.php");
exit();
?>