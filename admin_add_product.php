<?php
// admin_add_product.php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: admin_dashboard.php');
  exit;
}

$title   = trim($_POST['title'] ?? '');
$category= trim($_POST['category'] ?? '');
$price   = (float)($_POST['price'] ?? 0);
$desc    = trim($_POST['description'] ?? '');

if ($title === '' || $category === '' || $price < 0 || $desc === '') {
  exit('Fill all fields.');
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
  exit('Product image required.');
}

// Validate image
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$finfo   = finfo_open(FILEINFO_MIME_TYPE);
$mime    = finfo_file($finfo, $_FILES['image']['tmp_name']);
finfo_close($finfo);

if (!isset($allowed[$mime])) {
  exit('Only JPG, PNG, WEBP images are allowed.');
}

// Make folder if needed
$dir = __DIR__ . '/uploads/products';
if (!is_dir($dir)) { mkdir($dir, 0777, true); }

// Save file
$ext = $allowed[$mime];
$name = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest = $dir . '/' . $name;
if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
  exit('Failed to save image.');
}
$image_path = 'uploads/products/' . $name;

// Insert
$stmt = $pdo->prepare("
  INSERT INTO products (title, category, price, description, image_path, created_at)
  VALUES (:t,:c,:p,:d,:img,NOW())
");
$stmt->execute([
  ':t'=>$title, ':c'=>$category, ':p'=>$price, ':d'=>$desc, ':img'=>$image_path
]);

echo "<script>alert('Product added.'); window.location.href='admin_dashboard.php';</script>";
exit;
