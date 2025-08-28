<?php
// dashboard.php
session_start();
require __DIR__ . '/config.php';

// Require login
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit;
}

$userId = (int)$_SESSION['user_id'];

// --- USER ---
$stmt = $pdo->prepare("SELECT username, name FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();
$displayName = ($user['name'] ?? '') ?: ($user['username'] ?? 'User');

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// --- PETS: counts for THIS user ---
$petCnt = $pdo->prepare("
  SELECT
    SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved,
    SUM(CASE WHEN status='pending'  THEN 1 ELSE 0 END) AS pending
  FROM pets
  WHERE user_id = :uid
");
$petCnt->execute([':uid'=>$userId]);
$pets = $petCnt->fetch() ?: ['approved'=>0,'pending'=>0];

// --- STRAYS: GLOBAL counts (no user_id column yet) ---
$strayCnt = $pdo->query("
  SELECT
    SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved,
    SUM(CASE WHEN status='pending'  THEN 1 ELSE 0 END) AS pending
  FROM strays
");
$strays = $strayCnt->fetch() ?: ['approved'=>0,'pending'=>0];

// --- ACTIVE VETS (for KPI) ---
$activeVets = (int)$pdo->query("SELECT COUNT(*) FROM veterinarians WHERE status='active'")->fetchColumn();

// --- MY VET REQUESTS: counts + latest list ---
$myVetCountsStmt = $pdo->prepare("
  SELECT
    SUM(CASE WHEN status='pending'  THEN 1 ELSE 0 END) AS pending,
    SUM(CASE WHEN status='accepted' THEN 1 ELSE 0 END) AS accepted,
    SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) AS rejected
  FROM vet_requests
  WHERE user_id = :uid
");
$myVetCountsStmt->execute([':uid'=>$userId]);
$myVetCounts = $myVetCountsStmt->fetch() ?: ['pending'=>0,'accepted'=>0,'rejected'=>0];

$myVetReqsStmt = $pdo->prepare("
  SELECT vr.id, vr.vet_id, v.name AS vet_name, v.clinic, v.phone AS vet_phone,
         vr.preferred_date, vr.preferred_time, vr.pet_type, vr.reason, vr.status, vr.created_at
  FROM vet_requests vr
  JOIN veterinarians v ON v.id = vr.vet_id
  WHERE vr.user_id = :uid
  ORDER BY vr.created_at DESC
  LIMIT 10
");
$myVetReqsStmt->execute([':uid'=>$userId]);
$myVetReqs = $myVetReqsStmt->fetchAll() ?: [];

// --- MY PET SUBMISSIONS (latest 10) ---
$myPetsStmt = $pdo->prepare("
  SELECT id, pet_name, pet_category, other_pet_category, pet_type, pet_age, pet_gender, image_path, status, created_at
  FROM pets
  WHERE user_id = :uid
  ORDER BY created_at DESC
  LIMIT 10
");
$myPetsStmt->execute([':uid'=>$userId]);
$myPets = $myPetsStmt->fetchAll() ?: [];

// --- MY ORDERS (latest 10) ---
$myOrdersStmt = $pdo->prepare("
  SELECT id, total, customer_name, phone, address, created_at
  FROM orders
  WHERE user_id = :uid
  ORDER BY id DESC
  LIMIT 10
");
$myOrdersStmt->execute([':uid'=>$userId]);
$myOrders = $myOrdersStmt->fetchAll() ?: [];

// Preload order items for displayed orders
$orderItemsByOrder = [];
if ($myOrders) {
  $ids = array_map(fn($o) => (int)$o['id'], $myOrders);
  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $itemsStmt = $pdo->prepare("
    SELECT order_id, title_snapshot, price_snapshot, qty, subtotal
    FROM order_items
    WHERE order_id IN ($placeholders)
    ORDER BY id ASC
  ");
  $itemsStmt->execute($ids);
  $rows = $itemsStmt->fetchAll() ?: [];
  foreach ($rows as $r) {
    $orderItemsByOrder[(int)$r['order_id']][] = $r;
  }
}

// Orders count KPI
$myOrdersCountStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :uid");
$myOrdersCountStmt->execute([':uid'=>$userId]);
$myOrdersCount = (int)$myOrdersCountStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>User Dashboard • Pet Point</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" type="image/png" href="TitleIcon.png" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;800;900&display=swap" rel="stylesheet">
  <style>
    :root{
      --brand:#0193F3; --accent:#FF6E00; --bg:#f6f7fb; --white:#fff;
      --shadow:0 12px 30px rgba(0,0,0,.10); --radius:18px;
    }
    *{box-sizing:border-box}
    body{margin:0; background:var(--bg); font-family:"Inter",Arial,sans-serif; color:#0b0b0b}

    .wrap{max-width:1100px; margin:40px auto; padding:0 16px}
    .topbar{display:flex; justify-content:flex-end; align-items:center; margin-bottom:12px;}
    .logout{background:#111827; color:#fff; border:0; padding:10px 14px; border-radius:10px; cursor:pointer; font-weight:800;}
    .logout:hover{opacity:.92}

    .hero{background:var(--brand); color:#fff; border-radius:var(--radius); padding:28px; box-shadow:var(--shadow); display:flex; justify-content:space-between; align-items:center; gap:16px;}
    .hero h1{margin:0; font-weight:900; font-size:clamp(22px,3.2vw,36px)}
    .hero p{margin:6px 0 0; opacity:.95; font-weight:500}

    .row{display:flex; gap:16px; flex-wrap:wrap; margin-top:16px;}
    .kpi{background:#fff; border-radius:14px; box-shadow:var(--shadow); padding:16px; min-width:220px; flex:1}
    .kpi .label{color:#6b7280; font-size:13px}
    .kpi .value{font-weight:900; font-size:26px; margin-top:4px}

    .grid{margin-top:22px; display:grid; grid-template-columns: repeat(auto-fill, minmax(240px,1fr)); gap:16px;}
    .card{background:var(--white); border-radius:var(--radius); padding:18px; box-shadow:var(--shadow); display:flex; flex-direction:column; gap:8px;}
    .card h3{margin:0; font-weight:800; color: #0193F3;}
    .muted{color:#4b5563; font-size:14px}
    .btn{display:inline-flex; align-items:center; justify-content:center; background:var(--accent); color:#fff; border:0; border-radius:10px; padding:10px 14px; font-weight:800; cursor:pointer; width:100%; text-decoration:none; text-align:center; transition:.15s transform, .2s background}
    .btn:hover{background:#e35f02; transform:translateY(-1px)}

    .section-title{margin:32px 0 10px; font-weight:900; font-size:clamp(18px,2vw,24px)}
    .cards{display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:12px;}

    .pet-card{background:#f8fafc; border-radius:14px; padding:10px; border:1px solid #e5e7eb}
    .thumb{height:140px; border-radius:10px; background:#eef6ff center / cover no-repeat}
    .name{font-weight:800; margin-top:8px}
    .small{color:#6b7280; font-size:13px}

    .status{display:inline-block; padding:4px 8px; border-radius:6px; font-weight:700; font-size:12px; text-transform:capitalize}
    .status.pending{background:#fff3cd; color:#856404}
    .status.approved{background:#d4edda; color:#155724}
    .status.rejected{background:#f8d7da; color:#721c24}
    .status.accepted{background:#d1fae5; color:#065f46}

    /* order + vet request cards */
    .box{background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:12px}
    .row2{display:grid; grid-template-columns:1fr 1fr; gap:12px}
    .tag{display:inline-block; padding:2px 8px; border-radius:999px; font-weight:800; font-size:12px; background:#eef2ff; color:#3730a3}
    details{background:#f8fafc; border:1px solid #e5e7eb; border-radius:10px; padding:8px; margin-top:6px}
    summary{cursor:pointer; font-weight:800}
    table{width:100%; border-collapse:collapse; margin-top:6px}
    th,td{padding:6px; border-bottom:1px solid #e5e7eb; text-align:left; font-size:14px}
    .right{text-align:right}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="topbar">
      <form action="logout.php" method="POST"><button class="logout" type="submit">Logout</button></form>
    </div>

    <section class="hero">
      <div>
        <h1>Welcome, <?= h($displayName) ?> 👋</h1>
        <p>Manage your pets, book vets, and track your orders.</p>
      </div>
      <img src="TitleIcon.png" alt="" style="width:64px;height:64px;opacity:.9;border-radius:12px; background:#ffffff22; padding:8px;">
    </section>

    <!-- KPIs -->
    <div class="row">
      <div class="kpi"><div class="label">My Pets (Approved)</div><div class="value"><?= (int)($pets['approved'] ?? 0) ?></div></div>
      <div class="kpi"><div class="label">My Pets (Pending)</div><div class="value"><?= (int)($pets['pending'] ?? 0) ?></div></div>
      <div class="kpi"><div class="label">Active Vets</div><div class="value"><?= (int)$activeVets ?></div></div>
      <div class="kpi"><div class="label">My Vet Requests (Pending)</div><div class="value"><?= (int)($myVetCounts['pending'] ?? 0) ?></div></div>
      <div class="kpi"><div class="label">My Vet Requests (Accepted)</div><div class="value"><?= (int)($myVetCounts['accepted'] ?? 0) ?></div></div>
      <div class="kpi"><div class="label">My Orders</div><div class="value"><?= (int)$myOrdersCount ?></div></div>
    </div>

    <!-- Quick actions -->
    <section class="grid">
      <div class="card">
        <h3>My Profile</h3>
        <div class="muted">View and update your personal info and photo.</div>
        <a class="btn" href="profile.php">Open Profile</a>
      </div>
      <div class="card">
        <h3>Register a Pet</h3>
        <div class="muted">Add your pet to the system. Pending admin approval.</div>
        <a class="btn" href="PetRegistration.html">Go to Pet Form</a>
      </div>
      <div class="card">
        <h3>Report a Stray</h3>
        <div class="muted">Submit details of a stray animal you found.</div>
        <a class="btn" href="StrayRegistration.html">Report Stray</a>
      </div>
      <div class="card">
        <h3>Browse Pets</h3>
        <div class="muted">See approved pets shared by the community.</div>
        <a class="btn" href="petview.php">Open PetView</a>
      </div>
      <div class="card">
        <h3>Browse Stray Reports</h3>
        <div class="muted">See approved stray reports in your area.</div>
        <a class="btn" href="strayview.php">Open StrayView</a>
      </div>
      <div class="card">
        <h3>Find Veterinarians</h3>
        <div class="muted">Search active vets and book an appointment.</div>
        <a class="btn" href="VetView.php">Book a Vet</a>
      </div>
      <div class="card">
        <h3>Pet Mart</h3>
        <div class="muted">Shop products and manage your orders.</div>
        <a class="btn" href="PetMart.php">Open Pet Mart</a>
      </div>
    </section>

    <!-- My pet submissions -->
    <div class="section-title">📋 My Pet Requests</div>
    <div class="cards">
      <?php if (!$myPets): ?>
        <div class="small">No pets submitted yet.</div>
      <?php else: foreach ($myPets as $p): ?>
        <div class="pet-card">
          <div class="thumb" style="background-image:url('<?= h($p['image_path']) ?>')"></div>
          <div class="name"><?= h($p['pet_name']) ?></div>
          <div class="small">
            <?= h($p['pet_category']) ?><?= $p['other_pet_category'] ? ' - '.h($p['other_pet_category']) : '' ?><br>
            Type: <?= h($p['pet_type']) ?> | Age: <?= (int)$p['pet_age'] ?> | <?= h($p['pet_gender']) ?>
          </div>
          <div class="small">Submitted: <?= h(date('Y-m-d H:i', strtotime($p['created_at']))) ?></div>
          <div class="status <?= h($p['status']) ?>"><?= h($p['status']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- My Vet Requests -->
    <div class="section-title">🩺 My Vet Requests</div>
    <div class="cards">
      <?php if (!$myVetReqs): ?>
        <div class="small">No vet requests yet. <a href="VetView.php">Book a vet</a>.</div>
      <?php else: foreach ($myVetReqs as $r): ?>
        <div class="box">
          <div class="name"><?= h($r['vet_name']) ?> <span class="tag"><?= h($r['clinic']) ?></span></div>
          <div class="small">Vet Phone: <?= h($r['vet_phone']) ?></div>
          <div class="row2" style="margin-top:6px">
            <div>
              <div class="small"><strong>Date/Time:</strong> <?= h($r['preferred_date']) ?> @ <?= h($r['preferred_time']) ?></div>
              <div class="small"><strong>Pet:</strong> <?= h($r['pet_type']) ?></div>
            </div>
            <div style="text-align:right">
              <span class="status <?= h($r['status']) ?>"><?= h($r['status']) ?></span><br>
              <span class="small">Requested: <?= h(date('Y-m-d H:i', strtotime($r['created_at']))) ?></span>
            </div>
          </div>
          <div class="small" style="margin-top:6px"><strong>Reason:</strong> <?= nl2br(h($r['reason'])) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <!-- My Orders -->
    <div class="section-title">🧾 My Orders</div>
    <div class="cards">
      <?php if (!$myOrders): ?>
        <div class="small">No orders yet. Visit the <a href="PetMart.php">Pet Mart</a>.</div>
      <?php else: foreach ($myOrders as $o): ?>
        <div class="box">
          <div class="row2">
            <div>
              <div class="name">Order #<?= (int)$o['id'] ?></div>
              <div class="small"><?= h(date('Y-m-d H:i', strtotime($o['created_at']))) ?></div>
            </div>
            <div style="text-align:right">
              <div class="name">LKR <?= number_format((float)$o['total'], 2) ?></div>
              <div class="small"><?= h($o['customer_name']) ?> • <?= h($o['phone']) ?></div>
            </div>
          </div>
          <div class="small" style="margin-top:6px"><strong>Address:</strong> <?= h($o['address']) ?></div>

          <?php $items = $orderItemsByOrder[(int)$o['id']] ?? []; ?>
          <?php if ($items): ?>
            <details>
              <summary>View items</summary>
              <table>
                <tr><th>Item</th><th class="right">Price</th><th class="right">Qty</th><th class="right">Subtotal</th></tr>
                <?php foreach ($items as $it): ?>
                  <tr>
                    <td><?= h($it['title_snapshot']) ?></td>
                    <td class="right"><?= number_format((float)$it['price_snapshot'], 2) ?></td>
                    <td class="right"><?= (int)$it['qty'] ?></td>
                    <td class="right"><?= number_format((float)$it['subtotal'], 2) ?></td>
                  </tr>
                <?php endforeach; ?>
              </table>
            </details>
          <?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    </div>

  </div>
</body>
</html>
