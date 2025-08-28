<?php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); exit('Invalid id'); }

$stmt = $pdo->prepare("SELECT id, title, category, price, description, image_path FROM products WHERE id=?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$product) { http_response_code(404); exit('Product not found'); }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html><head><meta charset="utf-8"><title>Edit Product</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;800;900&display=swap" rel="stylesheet">
<style>
body{font-family:Inter,Arial,sans-serif;max-width:800px;margin:24px auto;padding:0 16px}
label{display:block;font-weight:800;margin:10px 0 6px}
input,textarea{width:100%;padding:10px;border:1px solid #e5e7eb;border-radius:10px}
.btn{background:#111827;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-weight:800;cursor:pointer}
.preview{margin:10px 0}
</style></head><body>
<h2>Edit Product</h2>

<form action="admin_edit_product_save.php" method="POST" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">

  <label>Title</label>
  <input type="text" name="title" value="<?= h($product['title']) ?>" required>

  <label>Category</label>
  <input type="text" name="category" value="<?= h($product['category']) ?>" required>

  <label>Price (LKR)</label>
  <input type="number" step="0.01" min="0" name="price" value="<?= h($product['price']) ?>" required>

  <label>Description</label>
  <textarea name="description" rows="4" required><?= h($product['description']) ?></textarea>

  <div class="preview">
    <div>Current Image:</div>
    <?php if(!empty($product['image_path'])): ?>
      <img src="<?= h($product['image_path']) ?>" alt="" style="max-width:240px;border-radius:12px">
    <?php else: ?>
      <em>No image</em>
    <?php endif; ?>
  </div>

  <label>Replace Image (optional)</label>
  <input type="file" name="image" accept="image/jpeg,image/png,image/webp">

  <div style="margin-top:12px">
    <button class="btn" type="submit">Save Changes</button>
    <a class="btn" href="admin_dashboard.php" style="text-decoration:none;background:#0193F3">Back</a>
  </div>
</form>
</body></html>
