<?php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) { http_response_code(403); exit('CSRF'); }

$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? '');
$price = (float)($_POST['price'] ?? 0);
$description = trim($_POST['description'] ?? '');

if ($id<=0 || $title==='' || $category==='' || $price<0 || $description==='') {
  http_response_code(400); exit('Invalid input');
}

// Get current
$cur = $pdo->prepare("SELECT image_path FROM products WHERE id=?");
$cur->execute([$id]);
$row = $cur->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('Not found'); }
$currentImage = $row['image_path'] ?? null;

// Handle optional image
$newPath = $currentImage;
if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
  $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, ['jpg','jpeg','png','webp'])) { http_response_code(400); exit('Bad image'); }
  $fname = 'uploads/products/'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
  if (!is_dir(dirname($fname))) mkdir(dirname($fname), 0775, true);
  if (!move_uploaded_file($_FILES['image']['tmp_name'], $fname)) { http_response_code(500); exit('Upload failed'); }
  $newPath = $fname;
  // Optionally unlink old file
  if ($currentImage && is_file($currentImage)) @unlink($currentImage);
}

$st = $pdo->prepare("UPDATE products SET title=?, category=?, price=?, description=?, image_path=? WHERE id=?");
$st->execute([$title, $category, $price, $description, $newPath, $id]);

header('Location: admin_dashboard.php');
exit;
