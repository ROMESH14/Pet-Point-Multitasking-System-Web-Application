<?php
// cart_add.php
session_start();
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: PetMart.php');
  exit;
}

$product_id = (int)($_POST['product_id'] ?? 0);
$qty        = max(1, (int)($_POST['qty'] ?? 1));

$stmt = $pdo->prepare("SELECT id, title, price, image_path FROM products WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $product_id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$p) {
  echo "<script>alert('Product not found'); window.location.href='PetMart.php';</script>";
  exit;
}

if (empty($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['cart'][$product_id])) {
  $_SESSION['cart'][$product_id] = [
    'id'    => (int)$p['id'],
    'title' => $p['title'],
    'price' => (float)$p['price'],
    'image' => $p['image_path'],
    'qty'   => 0,
  ];
}
$_SESSION['cart'][$product_id]['qty'] += $qty;

// back to where we came from (or to cart)
$ref = $_SERVER['HTTP_REFERER'] ?? 'PetMart.php';
header('Location: ' . $ref);
exit;
