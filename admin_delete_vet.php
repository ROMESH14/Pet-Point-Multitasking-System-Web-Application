<?php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) { http_response_code(403); exit('CSRF'); }

$id = (int)($_POST['id'] ?? 0);
if ($id<=0) { http_response_code(400); exit('Invalid id'); }

// fetch image to delete
$cur = $pdo->prepare("SELECT image_path FROM veterinarians WHERE id=?");
$cur->execute([$id]);
$row = $cur->fetch(PDO::FETCH_ASSOC);

$del = $pdo->prepare("DELETE FROM veterinarians WHERE id=?");
$del->execute([$id]);

if ($row && !empty($row['image_path']) && is_file($row['image_path'])) { @unlink($row['image_path']); }

header('Location: admin_dashboard.php');
exit;
