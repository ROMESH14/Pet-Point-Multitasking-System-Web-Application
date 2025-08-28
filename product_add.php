<?php
// product_add.php
// (Optionally gate this behind admin login if you want)
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Product • Pet Point</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" type="image/png" href="TitleIcon.png">
  <link rel="stylesheet" href="ViewPageCommon.css">
  <style>
    /* small helper styles for the form only */
    .wrap{max-width:720px;margin:40px auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:18px}
    label{display:block;font-weight:700;margin:10px 0 6px}
    input, textarea{width:100%;padding:10px;border:1px solid #ccd4df;border-radius:10px}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    button{margin-top:12px;background:#0193F3;color:#fff;border:0;padding:12px 16px;border-radius:10px;font-weight:800;cursor:pointer}
    button:hover{background:#0e85d6}
  </style>
</head>
<body>
  <div class="wrap">
    <h2>Add Product</h2>
    <form action="product_store.php" method="POST" enctype="multipart/form-data">
      <label>Title</label>
      <input name="title" required>

      <div class="row">
        <div>
          <label>Category</label>
          <input name="category" placeholder="Food / Toys / Accessories" required>
        </div>
        <div>
          <label>Price (LKR)</label>
          <input type="number" step="0.01" min="0" name="price" required>
        </div>
      </div>

      <label>Description</label>
      <textarea name="description" rows="3" required></textarea>

      <label>Image (JPG/PNG/WEBP, max 5MB)</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>

      <button type="submit">Save Product</button>
    </form>
  </div>
</body>
</html>
