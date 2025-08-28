<?php
// vet_dashboard.php
require_once __DIR__ . '/vet_require.php';
require_once __DIR__ . '/config.php';

$vet_id   = (int)($_SESSION['vet_id'] ?? 0);
$vet_name = $_SESSION['vet_name'] ?? 'Veterinarian';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Vet info
$vetInfo = ['clinic' => '', 'phone' => ''];
try {
  $st = $pdo->prepare("SELECT clinic, phone FROM veterinarians WHERE id=:id LIMIT 1");
  $st->execute([':id' => $vet_id]);
  if ($row = $st->fetch(PDO::FETCH_ASSOC)) { $vetInfo = $row; }
} catch (Throwable $e) {}

// Fetch requests
$pendingRows = $upcomingRows = $recentRows = [];
try {
  $st = $pdo->prepare("SELECT * FROM vet_requests WHERE vet_id = :vid AND status = 'pending' ORDER BY created_at DESC");
  $st->execute([':vid' => $vet_id]);
  $pendingRows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

try {
  $st = $pdo->prepare("SELECT * FROM vet_requests WHERE vet_id = :vid AND status = 'accepted' AND preferred_date >= CURDATE() ORDER BY preferred_date ASC, preferred_time ASC");
  $st->execute([':vid' => $vet_id]);
  $upcomingRows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

try {
  $st = $pdo->prepare("SELECT * FROM vet_requests WHERE vet_id = :vid AND status IN ('accepted','rejected') ORDER BY created_at DESC LIMIT 30");
  $st->execute([':vid' => $vet_id]);
  $recentRows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$cntPending  = count($pendingRows);
$cntUpcoming = count($upcomingRows);
$cntRecent   = count($recentRows);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Vet Dashboard • Pet Point</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <link rel="icon" type="image/png" href="TitleIcon.png" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;800;900&display=swap" rel="stylesheet">
  <style>
    :root{--brand:#0193F3;--accent:#FF6E00;--bg:#ffffff;--white:#fff;--shadow:0 12px 30px rgba(0,0,0,.10);--radius:14px}
    *{box-sizing:border-box}
    body{margin:0;font-family:"Inter",Arial,sans-serif;color:#0b0b0b;background:var(--bg)}

    /* Blue container smaller than screen */
    .background{
      background:var(--brand);
      max-width:1200px;   /* narrower than screen */
      margin:40px auto;   /* center horizontally + margin top/bottom */
      padding:20px;
      border-radius:20px;
      box-shadow:0 12px 30px rgba(0,0,0,.2);
    }

    .wrap{max-width:1100px;margin:0 auto;padding:0 16px}

    .top{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
    .hello{font-weight:900;font-size:clamp(20px,2.6vw,32px);color:#fff}
    .sub{color:#e0e7ff;font-size:14px}
    .pill{background:#111827;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-weight:800;text-decoration:none}

    .row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin:14px 0}
    .kpi{background:#fff;border-radius:12px;box-shadow:var(--shadow);padding:14px}
    .kpi .label{color:#6b7280;font-size:13px}
    .kpi .value{font-weight:900;font-size:24px;margin-top:4px}

    .section{margin:18px 0}
    .card{background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:16px}
    .card h3{margin:0 0 10px;font-weight:900}
    .muted{color:#4b5563;font-size:14px}

    table{width:100%;border-collapse:collapse}
    th,td{padding:10px;border-bottom:1px solid #e5e7eb;text-align:left;vertical-align:top}
    th{font-weight:900}
    .small{font-size:12px;color:#6b7280}
    .status{padding:2px 8px;border-radius:8px;font-weight:800;font-size:12px;text-transform:capitalize}
    .status.pending{background:#fef3c7;color:#92400e}
    .status.accepted{background:#d1fae5;color:#065f46}
    .status.rejected{background:#fee2e2;color:#991b1b}

    .actions{display:flex;gap:8px}
    .btn{background:var(--accent);color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:800;cursor:pointer}
    .btn.reject{background:#f43f5e}
    .btn.gray{background:#111827}

    @media (max-width:680px){
      .actions{flex-direction:column;align-items:stretch}
    }
  </style>
</head>
<body>
  <!-- Blue container -->
  <div class="background">
    <div class="wrap">
      <div class="top">
        <div>
          <div class="hello">Welcome, <?= h($vet_name) ?> 👋</div>
          <div class="sub"><?= h($vetInfo['clinic']) ?> <?= $vetInfo['phone'] ? ' • '.h($vetInfo['phone']) : '' ?></div>
        </div>
        <a class="pill" href="vet_logout.php">Logout</a>
      </div>

      <!-- KPIs -->
      <div class="row">
        <div class="kpi"><div class="label">Pending Requests</div><div class="value"><?= (int)$cntPending ?></div></div>
        <div class="kpi"><div class="label">Upcoming (Accepted)</div><div class="value"><?= (int)$cntUpcoming ?></div></div>
        <div class="kpi"><div class="label">Recent Decisions</div><div class="value"><?= (int)$cntRecent ?></div></div>
      </div>

      <!-- Pending -->
      <div class="section">
        <div class="card">
          <h3>Pending Requests (<?= (int)$cntPending ?>)</h3>
          <?php if (!$pendingRows): ?>
            <div class="muted">No pending requests.</div>
          <?php else: ?>
            <table>
              <tr><th>Customer</th><th>Preferred</th><th>Pet</th><th>Reason</th><th>Actions</th></tr>
              <?php foreach ($pendingRows as $r): ?>
                <tr>
                  <td><strong><?= h($r['customer_name']) ?></strong><br><span class="small"><?= h($r['phone']) ?></span><br><span class="status pending"><?= h($r['status']) ?></span></td>
                  <td><?= h($r['preferred_date']) ?> @ <?= h($r['preferred_time']) ?><br><span class="small">Requested: <?= h(date('Y-m-d H:i', strtotime($r['created_at']))) ?></span></td>
                  <td><?= h($r['pet_type']) ?></td>
                  <td><?= nl2br(h($r['reason'])) ?></td>
                  <td>
                    <div class="actions">
                      <form method="POST" action="vet_update_request.php">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="accept">
                        <button class="btn" type="submit">Accept</button>
                      </form>
                      <form method="POST" action="vet_update_request.php">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <button class="btn reject" type="submit">Reject</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- Upcoming -->
      <div class="section">
        <div class="card">
          <h3>Upcoming Appointments (Accepted)</h3>
          <?php if (!$upcomingRows): ?>
            <div class="muted">No upcoming accepted appointments.</div>
          <?php else: ?>
            <table>
              <tr><th>Customer</th><th>Date/Time</th><th>Pet</th><th>Reason</th><th>Status</th></tr>
              <?php foreach ($upcomingRows as $r): ?>
                <tr>
                  <td><strong><?= h($r['customer_name']) ?></strong><br><span class="small"><?= h($r['phone']) ?></span></td>
                  <td><?= h($r['preferred_date']) ?> @ <?= h($r['preferred_time']) ?></td>
                  <td><?= h($r['pet_type']) ?></td>
                  <td><?= nl2br(h($r['reason'])) ?></td>
                  <td><span class="status accepted"><?= h($r['status']) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- Recent -->
      <div class="section">
        <div class="card">
          <h3>Recent Decisions</h3>
          <?php if (!$recentRows): ?>
            <div class="muted">No recent accepted or rejected requests.</div>
          <?php else: ?>
            <table>
              <tr><th>Customer</th><th>Date/Time</th><th>Pet</th><th>Reason</th><th>Status</th><th>When</th></tr>
              <?php foreach ($recentRows as $r): ?>
                <tr>
                  <td><strong><?= h($r['customer_name']) ?></strong><br><span class="small"><?= h($r['phone']) ?></span></td>
                  <td><?= h($r['preferred_date']) ?> @ <?= h($r['preferred_time']) ?></td>
                  <td><?= h($r['pet_type']) ?></td>
                  <td><?= nl2br(h($r['reason'])) ?></td>
                  <td><span class="status <?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
                  <td class="small"><?= h(date('Y-m-d H:i', strtotime($r['created_at']))) ?></td>
                </tr>
              <?php endforeach; ?>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- Quick links -->
      <div class="section">
        <div class="card" style="display:flex;gap:10px;justify-content:flex-end">
          <a class="btn gray" href="VetView.php">Back to Vet Listing</a>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
