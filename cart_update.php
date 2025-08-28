<?php
// cart_update.php
session_start();

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if (isset($_POST['remove'])) {
  $rid = (int)$_POST['remove'];
  unset($_SESSION['cart'][$rid]);
} elseif (isset($_POST['qty']) && is_array($_POST['qty'])) {
  foreach ($_POST['qty'] as $id => $q) {
    $id = (int)$id; $q = max(1, (int)$q);
    if (isset($_SESSION['cart'][$id])) {
      $_SESSION['cart'][$id]['qty'] = $q;
    }
  }
}

header('Location: Cart.php');
exit;
