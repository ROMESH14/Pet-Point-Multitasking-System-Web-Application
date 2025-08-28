<?php
// vet_book_store.php
session_start();
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: VetView.php'); exit; }

$vet_id = (int)($_POST['vet_id'] ?? 0);
$customer_name  = trim($_POST['customer_name'] ?? '');
$phone          = trim($_POST['phone'] ?? '');
$preferred_date = trim($_POST['preferred_date'] ?? '');
$preferred_time = trim($_POST['preferred_time'] ?? '');
$pet_type       = trim($_POST['pet_type'] ?? '');
$reason         = trim($_POST['reason'] ?? '');
$user_id        = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if (!$vet_id || $customer_name==='' || $phone==='' || $preferred_date==='' || $preferred_time==='' || $pet_type==='' || $reason==='') {
  exit('Please fill all fields.');
}

// make sure vet exists and active
$chk = $pdo->prepare("SELECT id FROM veterinarians WHERE id=:id AND status='active'");
$chk->execute([':id'=>$vet_id]);
if (!$chk->fetch()) { exit('Invalid veterinarian.'); }

// insert request
$stmt = $pdo->prepare("
  INSERT INTO vet_requests
  (vet_id, user_id, customer_name, phone, preferred_date, preferred_time, pet_type, reason, status)
  VALUES
  (:vid,:uid,:n,:ph,:d,:t,:pt,:r,'pending')
");
$stmt->execute([
  ':vid'=>$vet_id, ':uid'=>$user_id, ':n'=>$customer_name, ':ph'=>$phone,
  ':d'=>$preferred_date, ':t'=>$preferred_time, ':pt'=>$pet_type, ':r'=>$reason
]);

echo "<script>
  alert('Request sent! The veterinarian will review your request.');
  window.location.href = 'VetView.php';
</script>";
exit;
