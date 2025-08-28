<?php
// profile_update.php
session_start();
require __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: profile.php');
  exit;
}

// Always trust the session, not the posted user_id
$userId = (int)$_SESSION['user_id'];

// Collect + sanitize
$name      = trim($_POST['name'] ?? '');
$nic       = trim($_POST['nic'] ?? '');
$address   = trim($_POST['address'] ?? '');
$mobile    = trim($_POST['mobile'] ?? '');
$gender    = trim($_POST['gender'] ?? '');
$other_bio = trim($_POST['other_bio'] ?? '');

// Basic validation
if ($name === '') {
  echo "<script>alert('Name is required.'); history.back();</script>";
  exit;
}

if ($mobile !== '' && !preg_match('/^[0-9]{7,15}$/', $mobile)) {
  echo "<script>alert('Mobile must be 7–15 digits.'); history.back();</script>";
  exit;
}

$allowedGenders = ['', 'Male', 'Female', 'Other'];
if (!in_array($gender, $allowedGenders, true)) {
  $gender = '';
}

// Update
$sql = "
  UPDATE users
  SET name=:name, nic=:nic, address=:address, mobile=:mobile, gender=:gender, other_bio=:other_bio
  WHERE id=:id
";
$stmt = $pdo->prepare($sql);
$stmt->execute([
  ':name' => $name,
  ':nic' => $nic !== '' ? $nic : null,
  ':address' => $address !== '' ? $address : null,
  ':mobile' => $mobile !== '' ? $mobile : null,
  ':gender' => $gender !== '' ? $gender : null,
  ':other_bio' => $other_bio !== '' ? $other_bio : null,
  ':id' => $userId,
]);

echo "<script>
  alert('Profile updated successfully.');
  window.location.href = 'profile.php';
</script>";
exit;
