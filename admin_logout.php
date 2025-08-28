<?php
session_start();
unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_name']);
session_destroy();
header('Location: admin_login.php');
exit;
