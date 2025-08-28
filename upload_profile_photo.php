<?php
// upload_profile_photo.php
session_start();
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }

$userId = (int)($_POST['user_id'] ?? 0);
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] !== $userId) {
  http_response_code(403); exit('Unauthorized');
}

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
  echo "<script>alert('Photo upload failed.'); history.back();</script>"; exit;
}

$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $_FILES['photo']['tmp_name']); finfo_close($finfo);
if (!isset($allowed[$mime])) { echo "<script>alert('Only JPG, PNG, WEBP allowed.'); history.back();</script>"; exit; }
if ($_FILES['photo']['size'] > 5*1024*1024) { echo "<script>alert('Max file size is 5 MB.'); history.back();</script>"; exit; }

$dir = __DIR__ . '/uploads/profiles';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) { exit('Failed to create upload directory.'); }
if (!is_writable($dir)) { exit('Upload directory not writable.'); }

$ext = $allowed[$mime];
$filename = 'u' . $userId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
$dest = $dir . '/' . $filename;
if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
  echo "<script>alert('Failed to save photo.'); history.back();</script>"; exit;
}

// delete old
$old = $pdo->prepare("SELECT photo_path FROM users WHERE id=:id");
$old->execute([':id'=>$userId]);
$oldPathRel = $old->fetchColumn();
if ($oldPathRel) {
  $oldAbs = __DIR__ . '/' . $oldPathRel;
  if (is_file($oldAbs)) @unlink($oldAbs);
}

// save new
$publicRel = 'uploads/profiles/' . $filename;
$upd = $pdo->prepare("UPDATE users SET photo_path=:p WHERE id=:id");
$upd->execute([':p'=>$publicRel, ':id'=>$userId]);

echo "<script>alert('Profile photo updated!'); window.location.href='profile.php';</script>";
exit;
