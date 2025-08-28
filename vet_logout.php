<?php
// vet_logout.php
session_start();

// Clear all session data
$_SESSION = [];

// Also clear the session cookie (best practice)
if (ini_get('session.use_cookies')) {
  $params = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

// Destroy the session
session_destroy();

// Redirect to vet login
header('Location: vet_login.php');
exit;
