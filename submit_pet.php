<?php
// submit_pet.php
session_start();
require __DIR__ . '/config.php'; // provides $pdo (PDO)

if (!isset($_SESSION['user_id'])) {
  echo "<script>alert('Please login first.'); window.location.href='login.php';</script>";
  exit;
}
$user_id = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: pet_register.html'); // friendly redirect if opened directly
  exit;
}

/* -----------------------------
   Collect and validate fields
------------------------------*/
$pet_name      = trim($_POST['pet_name'] ?? '');
$category      = trim($_POST['pet_category'] ?? '');
$pet_age       = (int)($_POST['pet_age'] ?? 0);
$pet_type      = trim($_POST['pet_type'] ?? '');
$gender        = trim($_POST['pet_gender'] ?? '');
$owner_name    = trim($_POST['owner_name'] ?? '');
$owner_mobile  = trim($_POST['owner_mobile'] ?? '');
$owner_address = trim($_POST['owner_address'] ?? '');
$other_cat     = trim($_POST['other_pet_category'] ?? '');

if (
  $pet_name === '' || $category === '' || $pet_type === '' || $gender === '' ||
  $owner_name === '' || $owner_mobile === '' || $owner_address === '' ||
  $pet_age < 0
) {
  exit('Please fill all required fields.');
}

// Optional: simple mobile format check (10–15 digits)
if (!preg_match('/^\d{10,15}$/', $owner_mobile)) {
  exit('Mobile number must be 10–15 digits.');
}

/* -----------------------------
   Validate & save image
------------------------------*/
if (!isset($_FILES['pet_image']) || $_FILES['pet_image']['error'] !== UPLOAD_ERR_OK) {
  exit('Image upload failed.');
}

$allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $_FILES['pet_image']['tmp_name']);
finfo_close($finfo);

if (!isset($allowedMimes[$mime])) {
  exit('Only JPG, PNG, or WEBP images are allowed.');
}
if (($_FILES['pet_image']['size'] ?? 0) > 5 * 1024 * 1024) { // 5MB
  exit('File too large (max 5 MB).');
}

// Ensure upload folder exists and is writable
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
  exit('Failed to create upload directory.');
}
if (!is_writable($uploadDir)) {
  exit('Upload directory is not writable.');
}

// Unique filename and move
$ext      = $allowedMimes[$mime];
$filename = 'pet_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

if (!move_uploaded_file($_FILES['pet_image']['tmp_name'], $destPath)) {
  exit('Failed to save uploaded image.');
}

// Path stored in DB should be web-accessible relative to this file
$image_path = 'uploads/' . $filename;

/* -----------------------------
   Insert into DB (status=pending)
------------------------------*/
$stmt = $pdo->prepare("
  INSERT INTO pets
  (user_id, pet_name, pet_category, other_pet_category, pet_type, pet_age, pet_gender,
   owner_name, owner_mobile, owner_address, image_path, status)
  VALUES
  (:uid, :pet_name, :cat, :other_cat, :type, :age, :gender, :owner, :mobile, :addr, :img, 'pending')
");

$stmt->execute([
  ':uid'       => $user_id,
  ':pet_name'  => $pet_name,
  ':cat'       => $category,
  ':other_cat' => $category === 'Other' ? ($other_cat ?: null) : null,
  ':type'      => $pet_type,
  ':age'       => $pet_age,
  ':gender'    => $gender,
  ':owner'     => $owner_name,
  ':mobile'    => $owner_mobile,
  ':addr'      => $owner_address,
  ':img'       => $image_path,
]);

echo "<script>
  alert('Pet submitted successfully! Awaiting admin approval.');
  window.location.href = 'dashboard.php';
</script>";
exit;
