<?php
// profile.php
session_start();
require __DIR__ . '/config.php'; // PDO $pdo

// Require login
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php'); // or index.php
  exit;
}

$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT name, nic, address, mobile, gender, other_bio, photo_path FROM users WHERE id=:id LIMIT 1");
$stmt->execute([':id'=>$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { http_response_code(404); exit('User not found'); }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$photo = ($user['photo_path'] && is_file(__DIR__.'/'.$user['photo_path'])) ? $user['photo_path'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Pet Point Multitasking System</title>
  <link rel="icon" type="image/png" href="TitleIcon.png">
        
  <!--Fonts-->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;700;900&display=swap" rel="stylesheet">

  <style>
    body {overflow: hidden;}
    .Container { display:flex; justify-content:center; padding:1vw 0; }
    .profile-card {
      background:#039dfc; width:60vw; max-width:900px; border-radius:1vw; padding:3vw;
      display:flex; justify-content:space-between; align-items:flex-start; color:white; gap:2vw;
      box-sizing:border-box;
    }
    .profile-left h2 { font-family:Inter,Arial,sans-serif; font-weight:900; color:#fff; font-size:2vw; margin:0 0 1.5vw; }
    .profile-right { text-align:center; }

    .profile-photo {
      width:22vw; height:20vw; border-radius:5px; margin-bottom:15px;
      background-color:#f0f8ff48; background-size:cover; background-position:center;
      border:1px solid rgba(255,255,255,.3);
      <?php if ($photo): ?>background-image:url('<?= h($photo) ?>');<?php endif; ?>
    }

    /* Form styles (kept subtle to match blue card) */
    .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:0.8vw 1.2vw; }
    .form-row-full { grid-column:1 / -1; }
    label { display:block; font-weight:700; font-size:0.95vw; margin:0.2vw 0 0.3vw; color:#fff; }
    input, select, textarea {
      width:100%; padding:0.7vw; border:1px solid rgba(255,255,255,.35);
      border-radius:0.6vw; font-size:1vw; box-sizing:border-box;
      background:rgba(255,255,255,.15); color:#fff;
    }
    input::placeholder, textarea::placeholder { color:#eef6ff; opacity:.8; }
    textarea { resize:vertical; min-height:4.5vw; }

    .btn {
      font-family:Inter,Arial,sans-serif; font-weight:700; color:#ffffff; font-size:1vw;
      display:block; width:22vw; padding:1vw; background:#ff6600; border:none;
      border-radius:0.5vw; margin:1vw auto; cursor:pointer; transition:0.2s;
    }
    .btn:hover { background:#e65500; }
    .btn.small { width:auto; padding:0.7vw 1vw; display:inline-block; margin:0.6vw 0 0; }

    .upload-label {
      display:block; width:20vw; margin:0 auto; color:#fff; border:2px dashed rgba(255,255,255,.7);
      border-radius:8px; padding:1vw; cursor:pointer; font-size:1vw;
    }
    .upload-label:hover { background:rgba(255,255,255,.1); }
    .note { font-size:.9vw; opacity:.9; }

    select option {
      color: #000;
      background: #fff;
    }

    /* Responsive */
    @media (max-width: 1280px) {
      .profile-photo { width:20vw; height:20vw; }
    }
    @media (max-width: 720px) {
      .profile-card { flex-direction:column; align-items:center; text-align:center; width:90vw; padding:5vw 4vw; }
      .profile-photo { width:44vw; height:44vw; }
      .btn { width:100%; font-size:2.9vw; }
      label { font-size:2.4vw; }
      input, select, textarea { font-size:2.8vw; padding:2.2vw; border-radius:2.2vw; }
      .form-grid { grid-template-columns:1fr; gap:2.4vw; }
      .note { font-size:2.4vw; }
      .profile-left h2 { font-size:6vw; }
    }
    @media (max-width: 480px) {
      .profile-card { width:95vw; padding:6vw 4vw; }
      .profile-photo { width:60vw; height:60vw; }
      .btn { font-size:4vw; padding:12px; }
      label { font-size:3.6vw; }
      input, select, textarea { font-size:3.8vw; padding:3.4vw; border-radius:3.4vw; }
      .profile-left h2 { font-size:8vw; }
    }
  </style>
</head>
<body>
  <div class="Container">
    <div class="profile-card">
      <!-- LEFT: editable details -->
      <div class="profile-left" style="flex:1 1 55%;">
        <h2>Your Profile</h2>

        <form action="profile_update.php" method="POST" class="form-grid" autocomplete="on">
          <input type="hidden" name="user_id" value="<?= $userId ?>">

          <div class="form-row-full">
            <label for="name">Full Name</label>
            <input id="name" name="name" value="<?= h($user['name'] ?? '') ?>" placeholder="Your name" required>
          </div>

          <div>
            <label for="nic">NIC</label>
            <input id="nic" name="nic" value="<?= h($user['nic'] ?? '') ?>" placeholder="NIC">
          </div>

          <div>
            <label for="mobile">Mobile</label>
            <input id="mobile" name="mobile" value="<?= h($user['mobile'] ?? '') ?>" placeholder="07XXXXXXXX" pattern="[0-9]{7,15}" title="7–15 digits">
          </div>

          <div>
            <label for="gender">Gender</label>
            <select id="gender" name="gender">
              <?php
                $g = (string)($user['gender'] ?? '');
                $opts = ['','Male','Female','Other'];
                foreach ($opts as $opt) {
                  $sel = ($opt === $g) ? 'selected' : '';
                  $label = $opt === '' ? '-- Select --' : $opt;
                  echo "<option value=\"".h($opt)."\" $sel>".h($label)."</option>";
                }
              ?>
            </select>
          </div>

          <div class="form-row-full">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2" placeholder="Your address"><?= h($user['address'] ?? '') ?></textarea>
          </div>

          <div class="form-row-full">
            <label for="other_bio">Other Bio Data</label>
            <textarea id="other_bio" name="other_bio" rows="3" placeholder="Any other info..."><?= h($user['other_bio'] ?? '') ?></textarea>
          </div>

          <div class="form-row-full" style="display:flex; gap:0.8vw; flex-wrap:wrap">
            <button class="btn small" type="submit">Save Details</button>
            <a class="btn small" href="dashboard.php" style="background:#111827; text-decoration:none;">Back to Dashboard</a>
          </div>
        </form>
      </div>

      <!-- RIGHT: photo + logout -->
      <div class="profile-right" style="flex:1 1 40%;">
        <div class="profile-photo" role="img" aria-label="Profile photo"></div>

        <!-- Upload Photo -->
        <form action="upload_profile_photo.php" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="user_id" value="<?= $userId ?>">
          <label class="upload-label" for="photo">Click to choose a profile photo (JPG/PNG/WEBP, ≤5MB)</label>
          <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" style="display:none" required>
          <button class="btn" type="submit">Save Photo</button>
          <div class="note">Tip: after choosing a file, you’ll see a live preview.</div>
        </form>

        <!-- Logout -->
        <form action="logout.php" method="POST">
          <button class="btn" type="submit">Logout</button>
        </form>
      </div>
    </div>
  </div>

<script>
  // open file picker via label
  document.querySelector('.upload-label').addEventListener('click', ()=> {
    document.getElementById('photo').click();
  });
  // live preview
  const input = document.getElementById('photo');
  const box = document.querySelector('.profile-photo');
  input.addEventListener('change', () => {
    const f = input.files?.[0];
    if(!f) return;
    box.style.backgroundImage = `url('${URL.createObjectURL(f)}')`;
  });
</script>
</body>
</html>
