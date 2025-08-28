<?php
// admin_require.php
session_start();
// ... your existing auth checks ...
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
