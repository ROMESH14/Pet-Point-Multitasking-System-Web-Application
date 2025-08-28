<?php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) { http_response_code(403); exit('CSRF'); }

$id = (int)($_POST['id'] ?? 0);
$name = trim($_POST['name'] ?? '');
$qualification = trim($_POST['qualification'] ?? '');
$clinic = trim($_POST['clinic'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$username = trim($_POST['username'] ?? '');
$status = trim($_POST['status'] ?? '');
$password = $_POST['password'] ?? '';

if ($id<=0 || $name==='' || $qualification==='' || $clinic==='' || $address==='' || $username==='' || !in_array($status, ['active','inactive'], true) || !preg_match('/^[0-9]{7,15}$/', $phone)) {
  http_response_code(400); exit('Invalid input');
}

// Current record
$cur = $pdo->prepare("SELECT image_path FROM veterinarians WHERE id=?");
$cur->execute([$id]);
$row = $cur->fetch(PDO::FETCH_ASSOC);
if (!$row) { http_response_code(404); exit('Not found'); }
$currentImage = $row['image_path'] ?? null;

// Optional photo
$newPath = $currentImage;
if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
  $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, ['jpg','jpeg','png','webp'])) { http_response_code(400); exit('Bad image'); }
  $fname = 'uploads/vets/'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
  if (!is_dir(dirname($fname))) mkdir(dirname($fname), 0775, true);
  if (!move_uploaded_file($_FILES['image']['tmp_name'], $fname)) { http_response_code(500); exit('Upload failed'); }
  $newPath = $fname;
  if ($currentImage && is_file($currentImage)) @unlink($currentImage);
}

// Build query depending on password presence
if ($password !== '') {
  $password_hash = password_hash($password, PASSWORD_DEFAULT);
  $st = $pdo->prepare("
    UPDATE veterinarians
    SET name=?, qualification=?, clinic=?, phone=?, address=?, username=?, password_hash=?, status=?, image_path=?
    WHERE id=?");
  $st->execute([$name, $qualification, $clinic, $phone, $address, $username, $password_hash, $status, $newPath, $id]);
} else {
  $st = $pdo->prepare("
    UPDATE veterinarians
    SET name=?, qualification=?, clinic=?, phone=?, address=?, username=?, status=?, image_path=?
    WHERE id=?");
  $st->execute([$name, $qualification, $clinic, $phone, $address, $username, $status, $newPath, $id]);
}

header('Location: admin_dashboard.php');
exit;
