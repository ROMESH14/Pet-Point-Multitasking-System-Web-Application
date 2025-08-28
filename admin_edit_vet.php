<?php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); exit('Invalid id'); }

$stmt = $pdo->prepare("
  SELECT id, name, qualification, clinic, phone, address, username, image_path, status
  FROM veterinarians WHERE id=?");
$stmt->execute([$id]);
$vet = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$vet) { http_response_code(404); exit('Vet not found'); }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$statuses = ['active','inactive'];
?>
<!doctype html><html><head><meta charset="utf-8"><title>Edit Veterinarian</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;800;900&display=swap" rel="stylesheet">
<style>
body{font-family:Inter,Arial,sans-serif;max-width:800px;margin:24px auto;padding:0 16px}
label{display:block;font-weight:800;margin:10px 0 6px}
input,textarea,select{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:10px}
.btn{background:#111827;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-weight:800;cursor:pointer}
.preview{margin:10px 0}
</style></head><body>
<h2>Edit Veterinarian</h2>

<form action="admin_edit_vet_save.php" method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="id" value="<?= (int)$vet['id'] ?>">

  <label>Name</label>
  <input type="text" name="name" value="<?= h($vet['name']) ?>" required>

  <label>Qualification</label>
  <input type="text" name="qualification" value="<?= h($vet['qualification']) ?>" required>

  <label>Clinic</label>
  <input type="text" name="clinic" value="<?= h($vet['clinic']) ?>" required>

  <label>Phone</label>
  <input type="tel" name="phone" pattern="[0-9]{7,15}" value="<?= h($vet['phone']) ?>" required>

  <label>Address</label>
  <input type="text" name="address" value="<?= h($vet['address']) ?>" required>

  <label>Username</label>
  <input type="text" name="username" value="<?= h($vet['username']) ?>" required>

  <label>New Password (leave blank to keep current)</label>
  <input type="password" name="password" placeholder="Leave empty to keep current">

  <label>Status</label>
  <select name="status" required>
    <?php foreach($statuses as $st): ?>
      <option value="<?= h($st) ?>" <?= $vet['status']===$st?'selected':'' ?>><?= h(ucfirst($st)) ?></option>
    <?php endforeach; ?>
  </select>

  <div class="preview">
    <div>Current Photo:</div>
    <?php if(!empty($vet['image_path'])): ?>
      <img src="<?= h($vet['image_path']) ?>" alt="" style="max-width:240px;border-radius:12px">
    <?php else: ?>
      <em>No image</em>
    <?php endif; ?>
  </div>

  <label>Replace Photo (optional)</label>
  <input type="file" name="image" accept="image/jpeg,image/png,image/webp">

  <div style="margin-top:12px">
    <button class="btn" type="submit">Save Changes</button>
    <a class="btn" href="admin_dashboard.php" style="text-decoration:none;background:#0193F3">Back</a>
  </div>
</form>
</body></html>
