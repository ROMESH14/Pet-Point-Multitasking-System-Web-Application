<?php
// submit_stray.php
require __DIR__ . '/config.php'; // PDO $pdo

// If someone opens this URL directly, send them back to the form instead of 405
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: StrayRegistration.html');
  exit;
}

// -------- Collect & validate fields --------
$animal_type  = trim($_POST['animal_type'] ?? '');
$other_type   = trim($_POST['other_animal_type'] ?? '');
$description  = trim($_POST['description'] ?? '');
$location     = trim($_POST['location_found'] ?? '');
$condition    = trim($_POST['condition'] ?? '');
$rep_name     = trim($_POST['reporter_name'] ?? '');
$rep_contact  = trim($_POST['reporter_contact'] ?? '');

if ($animal_type === '' || $description === '' || $location === '' ||
    $condition === '' || $rep_name === '' || $rep_contact === '') {
  exit('Please fill all required fields.');
}

$allowedConditions = ['Healthy','Injured','Sick','Deceased','Unknown'];
if (!in_array($condition, $allowedConditions, true)) {
  exit('Invalid condition value.');
}

// -------- Validate & save image --------
if (!isset($_FILES['stray_image']) || $_FILES['stray_image']['error'] !== UPLOAD_ERR_OK) {
  exit('Image upload failed.');
}

// Accept only JPG/PNG/WEBP and <= 5MB
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
$finfo   = finfo_open(FILEINFO_MIME_TYPE);
$mime    = finfo_file($finfo, $_FILES['stray_image']['tmp_name']);
finfo_close($finfo);

if (!isset($allowed[$mime])) {
  exit('Only JPG, PNG, WEBP images are allowed.');
}
if (($_FILES['stray_image']['size'] ?? 0) > 5 * 1024 * 1024) {
  exit('File too large (max 5 MB).');
}

// Ensure upload dir exists and is writable
$dir = __DIR__ . '/uploads/strays';
if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
  exit('Failed to create upload directory.');
}
if (!is_writable($dir)) {
  exit('Upload directory is not writable.');
}

// Unique filename
$ext      = $allowed[$mime];
$filename = 'stray_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destPath = $dir . '/' . $filename;

if (!move_uploaded_file($_FILES['stray_image']['tmp_name'], $destPath)) {
  exit('Failed to save uploaded image.');
}

// Relative path saved to DB
$image_path = 'uploads/strays/' . $filename;

// -------- Insert into DB (status starts as pending) --------
$stmt = $pdo->prepare("
  INSERT INTO strays
  (animal_type, other_animal_type, description, location_found, `condition`,
   reporter_name, reporter_contact, image_path, status)
  VALUES
  (:animal_type, :other_type, :description, :location_found, :cond,
   :rname, :rcontact, :img, 'pending')
");

$stmt->execute([
  ':animal_type'    => $animal_type,
  ':other_type'     => $animal_type === 'Other' ? ($other_type ?: null) : null,
  ':description'    => $description,
  ':location_found' => $location,
  ':cond'           => $condition,
  ':rname'          => $rep_name,
  ':rcontact'       => $rep_contact,
  ':img'            => $image_path,
]);

// Success → alert + redirect (adjust target if you prefer dashboard)
echo "<script>
  alert('✅ Stray report submitted! Awaiting admin approval.');
  window.location.href = 'strayview.html';
</script>";
exit;
