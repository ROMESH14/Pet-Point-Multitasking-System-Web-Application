<?php
// admin_update_status.php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method not allowed');
}

$entity = trim($_POST['entity'] ?? '');
$id     = (int)($_POST['id'] ?? 0);
$action = trim($_POST['action'] ?? ''); // approve | reject | activate | deactivate

if ($id <= 0 || $entity === '' || $action === '') {
  exit('Missing fields.');
}

try {
  if ($entity === 'pet') {
    if (!in_array($action, ['approve','reject'], true)) exit('Bad action');
    $status = $action === 'approve' ? 'approved' : 'rejected';
    $stmt = $pdo->prepare("UPDATE pets SET status=:s WHERE id=:id");
    $stmt->execute([':s'=>$status, ':id'=>$id]);
  }
  elseif ($entity === 'stray') {
    if (!in_array($action, ['approve','reject'], true)) exit('Bad action');
    $status = $action === 'approve' ? 'approved' : 'rejected';
    $stmt = $pdo->prepare("UPDATE strays SET status=:s WHERE id=:id");
    $stmt->execute([':s'=>$status, ':id'=>$id]);
  }
  elseif ($entity === 'vet') {
    // Optional: toggle veterinarian visibility
    if (!in_array($action, ['activate','deactivate'], true)) exit('Bad action');
    $status = $action === 'activate' ? 'active' : 'inactive';
    $stmt = $pdo->prepare("UPDATE veterinarians SET status=:s WHERE id=:id");
    $stmt->execute([':s'=>$status, ':id'=>$id]);
  }
  else {
    exit('Unknown entity.');
  }

  echo "<script>alert('Updated successfully.'); window.location.href='admin_dashboard.php';</script>";
  exit;
} catch (Throwable $e) {
  http_response_code(500);
  echo "DB error: " . htmlspecialchars($e->getMessage());
}
