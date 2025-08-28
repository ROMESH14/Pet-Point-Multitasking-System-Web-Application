<?php
require __DIR__ . '/vet_require.php';
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }

$vet_id = (int)$_SESSION['vet_id'];
$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!$id || !in_array($action, ['accept','reject'], true)) { exit('Invalid request'); }

$status = $action === 'accept' ? 'accepted' : 'rejected';

// ensure request belongs to this vet
$chk = $pdo->prepare("SELECT id FROM vet_requests WHERE id=:id AND vet_id=:vid");
$chk->execute([':id'=>$id, ':vid'=>$vet_id]);
if (!$chk->fetch()) { exit('Not found'); }

$up = $pdo->prepare("UPDATE vet_requests SET status=:s WHERE id=:id");
$up->execute([':s'=>$status, ':id'=>$id]);

header('Location: vet_dashboard.php');
exit;
