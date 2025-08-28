<?php
// admin_add_vet.php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: admin_dashboard.php');
  exit;
}

$name   = trim($_POST['name'] ?? '');
$qual   = trim($_POST['qualification'] ?? '');
$clinic = trim($_POST['clinic'] ?? '');
$phone  = trim($_POST['phone'] ?? '');
$addr   = trim($_POST['address'] ?? '');

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// --- Required field check ---
if ($name === '' || $qual === '' || $clinic === '' || $phone === '' || $addr === '' || $username === '' || $password === '') {
  exit('Fill all fields.');
}

// --- Phone validation ---
if (!preg_match('/^[0-9]{7,15}$/', $phone)) {
  exit('Invalid phone.');
}

// --- Username validation ---
if (!preg_match('/^[A-Za-z0-9._]{3,32}$/', $username)) {
  exit('Invalid username. Use letters, numbers, dot or underscore (3–32 chars).');
}

// --- Password validation ---
if (strlen($password) < 8) {
  exit('Password must be at least 8 characters.');
}

// --- Image validation ---
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
  exit('Photo required.');
}
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$finfo   = finfo_open(FILEINFO_MIME_TYPE);
$mime    = finfo_file($finfo, $_FILES['image']['tmp_name']);
finfo_close($finfo);
if (!isset($allowed[$mime])) {
  exit('Only JPG, PNG, WEBP images are allowed.');
}

// --- Save image ---
$dir = __DIR__ . '/uploads/vets';
if (!is_dir($dir)) { mkdir($dir, 0777, true); }
$ext = $allowed[$mime];
$nameImg = 'vet_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest = $dir . '/' . $nameImg;
if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
  exit('Failed to save image.');
}
$image_path = 'uploads/vets/' . $nameImg;

// --- Hash password ---
$pwd_hash = password_hash($password, PASSWORD_DEFAULT);

// --- Insert into DB ---
try {
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

  $stmt = $pdo->prepare("
    INSERT INTO veterinarians
      (name, qualification, clinic, phone, address, image_path, login_username, login_password_hash, status, created_at)
    VALUES
      (:n, :q, :c, :p, :a, :img, :u, :ph, 'active', NOW())
  ");

  $stmt->execute([
    ':n'   => $name,
    ':q'   => $qual,
    ':c'   => $clinic,
    ':p'   => $phone,
    ':a'   => $addr,
    ':img' => $image_path,
    ':u'   => $username,
    ':ph'  => $pwd_hash,
  ]);

  echo "<script>alert('Veterinarian added with login access.'); window.location.href='admin_dashboard.php';</script>";
  exit;

} catch (PDOException $e) {
  if ($e->getCode() === '23000') {
    exit('Username already exists, please choose another.');
  }
  exit('Database error: ' . $e->getMessage());
}
