<?php
require_once __DIR__ . '/admin_require.php';
require_once __DIR__ . '/config.php';

// Debug during setup:
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$adminName = $_SESSION['admin_name'] ?? $_SESSION['admin_username'] ?? 'Admin';

// ----- Fetch data -----
$pendingPets = $pdo->query("
  SELECT id, pet_name, pet_category, other_pet_category, pet_type, pet_age, pet_gender,
         image_path, owner_name, owner_mobile, owner_address, created_at
  FROM pets
  WHERE status='pending'
  ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$pendingStrays = $pdo->query("
  SELECT id, animal_type, other_animal_type, description, location_found, `condition`,
         reporter_name, reporter_contact, image_path, created_at
  FROM strays
  WHERE status='pending'
  ORDER BY created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$recentProducts = $pdo->query("
  SELECT id, title, category, price, image_path, created_at
  FROM products
  ORDER BY id DESC
  LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$recentVets = $pdo->query("
  SELECT id, name, qualification, clinic, phone, image_path, status, created_at
  FROM veterinarians
  ORDER BY id DESC
  LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Admin Dashboard • Pet Point</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" type="image/png" href="TitleIcon.png" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;800;900&display=swap" rel="stylesheet">
<style>
:root {
    --brand: #0193F3;
    --accent: #FF6E00;
    --bg: #f6f7fb;
    --white: #fff;
    --shadow: 0 12px 30px rgba(0,0,0,.10);
    --radius: 16px;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--bg);
    font-family: "Inter", Arial, sans-serif;
    color: #0b0b0b;
}

.wrap {
    max-width: 1200px;
    margin: 32px auto;
    padding: 0 16px;
}

.top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.hello {
    font-weight: 900;
    font-size: clamp(20px, 2.6vw, 32px);
}

.pill {
    background: #111827;
    color: #fff;
    border: 0;
    border-radius: 10px;
    padding: 10px 14px;
    font-weight: 800;
    text-decoration: none;
}

.section {
    margin: 20px 0;
}

.card {
    background: var(--brand);
    color: #fff;
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px;
}

.card h3 {
    margin: 0 0 8px;
    font-weight: 900;
}

.muted {
    color: #000000ff;
    font-size: 14px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 14px;
}

.thumb {
    width: 100%;
    height: 160px;
    border-radius: 12px;
    background: #eef6ff center/cover no-repeat;
    margin-bottom: 8px;
}

.actions {
    display: flex;
    gap: 8px;
    margin-top: 8px;
}

.btn {
    background: var(--accent);
    color: #fff;
    border: 0;
    border-radius: 10px;
    padding: 8px 12px;
    font-weight: 800;
    cursor: pointer;
}

.btn.reject {
    background: #f43f5e;
}

.btn.dark {
    background: #111827;
}

.pair {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

label {
    font-weight: 800;
    margin: 6px 0 4px;
    display: block;
    color: #fff;
}

input,
select,
textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
}

.mini {
    font-size: 12px;
    color: #000000a6;
}

.table {
    width: 100%;
    border-collapse: collapse;
}

.table th,
.table td {
    padding: 8px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    font-size: 14px;
}

.status {
    padding: 2px 8px;
    border-radius: 8px;
    font-weight: 800;
    font-size: 12px;
    text-transform: capitalize;
}

.status.active {
    background: #d1fae5;
    color: #065f46;
}

.status.inactive {
    background: #fee2e2;
    color: #991b1b;
}

.ItemTitle {
  font-weight: 900;
  color: #FF6E00;
  font-size: 1.6vw;
}

.Itemcard {
    background: var(--white);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 16px;
}
/* TABLE: sleek, readable, responsive */
.table-wrap {
  width: 100%;
  overflow-x: auto;               /* mobile-safe horizontal scroll */
  -webkit-overflow-scrolling: touch;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  background: var(--white);
}

.table {
  width: 100%;
  border-collapse: separate;      /* needed for rounded corners */
  border-spacing: 0;
  min-width: 760px;               /* keeps columns readable */
  font-size: 14px;
}

.table thead th {
  position: sticky;               /* header sticks while scrolling */
  top: 0;
  background: #f8fafc;
  color: #111827;
  text-align: left;
  padding: 14px 16px;
  font-weight: 900;
  letter-spacing: .2px;
  border-bottom: 1px solid #e5e7eb;
  z-index: 1;
}

/* cells */
.table td {
  padding: 12px 16px;
  border-bottom: 1px solid #eef2f7;
  color: #111827;
  vertical-align: middle;
}

/* first/last cell rounding (for the outer container radius) */
.table thead th:first-child,
.table tbody td:first-child { border-left: 0; }
.table thead th:last-child,
.table tbody td:last-child  { border-right: 0; }

/* zebra rows + hover */
.table tbody tr:nth-child(odd)  { background: #fbfdff; }
.table tbody tr:nth-child(even) { background: #ffffff; }
.table tbody tr:hover {
  background: #f1f7ff;
  transition: background .15s ease-in-out;
}

/* numeric columns look better right-aligned */
.table td.num, .table th.num { text-align: right; }

/* action cell: keep buttons in a row with gaps */
.table td.actions {
  white-space: nowrap;
}
.table td.actions form { display: inline; }
.table td.actions .btn { margin-right: 8px; }
.table td.actions .btn:last-child { margin-right: 0; }

/* status pills (you already had these—kept + refined) */
.status {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 999px;
  font-weight: 800;
  font-size: 12px;
  line-height: 1;
}
.status.active   { background: #d1fae5; color: #065f46; }
.status.inactive { background: #fee2e2; color: #991b1b; }

/* compact on very small screens */
@media (max-width: 520px) {
  .table { min-width: 620px; } /* stays scrollable inside .table-wrap */
}

</style>

</head>
<body>
  <div class="wrap">
    <div class="top">
      <div class="hello">Welcome, <?= h($adminName) ?></div>
      <a class="pill" href="admin_logout.php">Logout</a>
    </div>

    <!-- Pending Pets -->
    <div class="section">
      <div class="card">
        <h3>Pending Pet Registrations (<?= count($pendingPets) ?>)</h3>
        <?php if (!$pendingPets): ?>
          <div class="muted">Nothing to review.</div>
        <?php else: ?>
          <div class="grid">
            <?php foreach ($pendingPets as $p):
              $img = $p['image_path'] ?: 'no-image.png';
              $cat = ($p['pet_category']==='Other' && !empty($p['other_pet_category'])) ? $p['other_pet_category'] : $p['pet_category'];
            ?>
              <div class="Itemcard">
                <div class="thumb" style="background-image:url('<?= h($img) ?>')"></div>
                <div class="ItemTitle"><?= h($p['pet_name']) ?></div>
                <div class="muted"><?= h($cat) ?> • <?= h($p['pet_type']) ?> • Age <?= (int)$p['pet_age'] ?> • <?= h($p['pet_gender']) ?></div>
                <div class="mini">Owner: <?= h($p['owner_name']) ?> • <?= h($p['owner_mobile']) ?></div>
                <div class="mini">Address: <?= h($p['owner_address']) ?></div>
                <div class="actions">
                  <form method="POST" action="admin_update_status.php">
                    <input type="hidden" name="entity" value="pet">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn" type="submit">Approve</button>
                  </form>
                  <form method="POST" action="admin_update_status.php">
                    <input type="hidden" name="entity" value="pet">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="btn reject" type="submit">Reject</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Pending Strays -->
    <div class="section">
      <div class="card">
        <h3>Pending Stray Reports (<?= count($pendingStrays) ?>)</h3>
        <?php if (!$pendingStrays): ?>
          <div class="muted">Nothing to review.</div>
        <?php else: ?>
          <div class="grid">
            <?php foreach ($pendingStrays as $s):
              $img = $s['image_path'] ?: 'no-image.png';
              $type = ($s['animal_type']==='Other' && !empty($s['other_animal_type'])) ? $s['other_animal_type'] : $s['animal_type'];
            ?>
              <div class="Itemcard">
                <div class="thumb" style="background-image:url('<?= h($img) ?>')"></div>
                <div class="ItemTitle"><?= h($type) ?></div>
                <div class="muted"><?= h($s['description']) ?></div>
                <div class="mini">Location: <?= h($s['location_found']) ?> • Condition: <?= h($s['condition']) ?></div>
                <div class="mini">Reporter: <?= h($s['reporter_name']) ?> • <?= h($s['reporter_contact']) ?></div>
                <div class="actions">
                  <form method="POST" action="admin_update_status.php">
                    <input type="hidden" name="entity" value="stray">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn" type="submit">Approve</button>
                  </form>
                  <form method="POST" action="admin_update_status.php">
                    <input type="hidden" name="entity" value="stray">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="btn reject" type="submit">Reject</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Add Product -->
    <div class="section">
      <div class="card">
        <h3>Add Product</h3>
        <form action="admin_add_product.php" method="POST" enctype="multipart/form-data">
          <div class="pair">
            <div>
              <label>Title</label>
              <input type="text" name="title" required>
            </div>
            <div>
              <label>Category</label>
              <input type="text" name="category" placeholder="Food / Toys / Accessories" required>
            </div>
          </div>
          <div class="pair">
            <div>
              <label>Price (LKR)</label>
              <input type="number" step="0.01" min="0" name="price" required>
            </div>
            <div>
              <label>Image</label>
              <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            </div>
          </div>
          <label>Description</label>
          <textarea name="description" rows="3" required></textarea>
          <div style="margin-top:10px">
            <button class="btn" type="submit">Add Product</button>
          </div>
        </form>
      </div>
    </div>

   <!-- Add Veterinarian -->
<div class="section">
  <div class="card">
    <h3>Add Veterinarian</h3>
    <form action="admin_add_vet.php" method="POST" enctype="multipart/form-data">
      
      <div class="pair">
        <div>
          <label>Name</label>
          <input type="text" name="name" required>
        </div>
        <div>
          <label>Qualification</label>
          <input type="text" name="qualification" placeholder="DVM, BVSc, etc" required>
        </div>
      </div>
      
      <div class="pair">
        <div>
          <label>Clinic</label>
          <input type="text" name="clinic" placeholder="Clinic / Hospital" required>
        </div>
        <div>
          <label>Phone</label>
          <input type="tel" name="phone" pattern="[0-9]{7,15}" required>
        </div>
      </div>
      
      <label>Address</label>
      <input type="text" name="address" required>

      <div class="pair">
        <div>
          <label>Username</label>
          <input type="text" name="username" placeholder="Unique login name" required>
        </div>
        <div>
          <label>Password</label>
          <input type="password" name="password" placeholder="At least 8 characters" required>
        </div>
      </div>

      <label>Photo</label>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
      
      <div style="margin-top:10px">
        <button class="btn" type="submit">Add Veterinarian</button>
      </div>
    </form>
  </div>
</div>
<table class="table">
  <tr><th>Title</th><th>Category</th><th>Price</th><th>Added</th><th>Actions</th></tr>
  <?php foreach($recentProducts as $r): ?>
    <tr>
      <td><?= h($r['title']) ?></td>
      <td><?= h($r['category']) ?></td>
      <td><?= number_format((float)$r['price'],2) ?></td>
      <td><?= h(date('Y-m-d H:i', strtotime($r['created_at']))) ?></td>
      <td>
        <form style="display:inline" method="GET" action="admin_edit_product.php">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn dark" type="submit">Edit</button>
        </form>
        <form style="display:inline" method="POST" action="admin_delete_product.php" onsubmit="return confirm('Delete this product?');">
          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn reject" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

    <table class="table">
  <tr><th>Name</th><th>Clinic</th><th>Phone</th><th>Status</th><th>Added</th><th>Actions</th></tr>
  <?php foreach($recentVets as $v): ?>
    <tr>
      <td><?= h($v['name']) ?></td>
      <td><?= h($v['clinic']) ?></td>
      <td><?= h($v['phone']) ?></td>
      <td><span class="status <?= h($v['status']) ?>"><?= h($v['status']) ?></span></td>
      <td><?= h(date('Y-m-d H:i', strtotime($v['created_at']))) ?></td>
      <td>
        <form style="display:inline" method="GET" action="admin_edit_vet.php">
          <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
          <button class="btn dark" type="submit">Edit</button>
        </form>
        <form style="display:inline" method="POST" action="admin_delete_vet.php" onsubmit="return confirm('Delete this veterinarian?');">
          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
          <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
          <button class="btn reject" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
</table>

  </div>
</body>
</html>
