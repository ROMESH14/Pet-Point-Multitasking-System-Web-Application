<?php
session_start();
require __DIR__ . '/config.php';

if (!empty($_SESSION['admin_id'])) { header('Location: admin_dashboard.php'); exit; }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = (string)($_POST['password'] ?? '');
  if ($username === '' || $password === '') {
    $error = 'Enter username and password.';
  } else {
    $stmt = $pdo->prepare('SELECT id, username, password_hash, name FROM admins WHERE username=:u LIMIT 1');
    $stmt->execute([':u'=>$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($admin && password_verify($password, $admin['password_hash'])) {
      session_regenerate_id(true);
      $_SESSION['admin_id'] = (int)$admin['id'];
      $_SESSION['admin_username'] = $admin['username'];
      $_SESSION['admin_name'] = $admin['name'] ?: $admin['username'];
      header('Location: admin_dashboard.php'); exit;
    } else {
      $error = 'Invalid username or password.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" type="image/png" href="TitleIcon.png">
<style>
body{background:#f5f5f5;font-family:Arial,sans-serif;}
.wrap{
  max-width:24vw;
  margin:10vw auto;
  background:#0193F3;
  border-radius:1vw;
  padding:2vw;
  box-sizing:border-box;
}
h2{
  font-size:2vw;
  font-weight:800;
  margin:1vw 3vw;
  white-space:
  nowrap;
  color:#fff;
}
label{display:block;font-weight:700;margin:0.8vw 0 0.4vw;font-size:1vw;color:#fff;}
input{
  width:100%;
  padding:0.8vw;
  border:1px solid #ccd4df;
  border-radius:0.8vw;
  font-size:0.9vw;
  box-sizing:border-box;
  height:2.8vw;
  outline:none;
}
.btn{
  width:100%;
  margin-top: 2vw;
  background:#FF6E00;
  color:#fff;
  border:0;
  padding:0.8vw 1vw;
  border-radius:0.8vw;
  font-weight:800;
  font-size:0.9vw;
  cursor:pointer;
  height:2.8vw;
}
.err{
  color:#b91c1c;
  background:#fee2e2;
  border:1px solid #fecaca;
  padding:0.8vw;
  border-radius:0.8vw;
  margin-bottom:1vw;
  font-size:0.9vw;
}
.ImgBack {
  text-align: center;
  margin: 0vw auto;
  background-color: #fff;
  width: 12vw;
  padding: 1vw;
  border-radius: 0.4vw;
}

@media(max-width:800px){
  .wrap{max-width:90vw;padding:4vw;}
  h2,label,input,.btn,.err{font-size:3vw;}
  input,.btn{height:7vw;}
}
</style>
</head>

<body>
<div class="wrap">

  <div class="ImgBack">
    <img src="TitleName.png" alt="Title" style="max-width:8vw; height:auto;">
  </div>

  <h2>Admin Login</h2>
  <?php if($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
  <form method="POST" action="admin_login.php" autocomplete="on">
    <label>Username</label>
    <input name="username" autocomplete="username" required autofocus>
    <label>Password</label>
    <input type="password" name="password" autocomplete="current-password" required>
    <button class="btn" type="submit">Sign in</button>
  </form>
</div>
</body>
</html>
