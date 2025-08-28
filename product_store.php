<?php
// product_store.php
require __DIR__ . '/config.php'; // PDO $pdo

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: product_add.php');
  exit;
}

$title = trim($_POST['title'] ?? '');
$category = trim($_POST['category'] ?? '');
$price = (float)($_POST['price'] ?? 0);
$description = trim($_POST['description'] ?? '');

if ($title === '' || $category === '' || $price < 0 || $description === '') {
  exit('Please fill all required fields.');
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
  exit('Image upload failed.');
}

// Validate image
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $_FILES['image']['tmp_name']);
finfo_close($finfo);

if (!isset($allowed[$mime])) exit('Only JPG/PNG/WEBP allowed.');
if (($_FILES['image']['size'] ?? 0) > 5 * 1024 * 1024) exit('Max 5MB file allowed.');

// Ensure folder
$dir = __DIR__ . '/uploads/products';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
  exit('Failed to create upload directory.');
}
if (!is_writable($dir)) exit('Upload directory not writable.');

// Save file
$ext = $allowed[$mime];
$filename = 'product_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest = $dir . '/' . $filename;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
  exit('Failed to save uploaded image.');
}

$image_path = 'uploads/products/' . $filename;

// Insert
$stmt = $pdo->prepare("
  INSERT INTO products (title, category, price, description, image_path)
  VALUES (:t, :c, :p, :d, :img)
");
$stmt->execute([
  ':t' => $title,
  ':c' => $category,
  ':p' => $price,
  ':d' => $description,
  ':img' => $image_path,
]);

echo "<script>
  alert('Product saved!');
  window.location.href = 'PetMart.php';
</script>";
exit;
