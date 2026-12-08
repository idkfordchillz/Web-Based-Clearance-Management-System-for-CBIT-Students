<?php require 'includes/core.php';
if(user())log_act('LOGOUT');
$_SESSION=[]; session_destroy(); header('Location: login.php');
