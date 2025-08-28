<?php
// vet_require.php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
if (empty($_SESSION['vet_id'])) {
  header('Location: vet_login.php');
  exit;
}
