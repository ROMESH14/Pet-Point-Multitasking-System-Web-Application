<?php
// vet_login.php
session_start();
require __DIR__ . '/config.php';

if (!empty($_SESSION['vet_id'])) { header('Location: vet_dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['username'] ?? '');
  $p = (string)($_POST['password'] ?? '');
  if ($u==='' || $p==='') {
    $error = 'Enter username and password.';
  } else {
    $st = $pdo->prepare("SELECT id, name, login_password_hash FROM veterinarians WHERE login_username=:u LIMIT 1");
    $st->execute([':u'=>$u]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row && password_verify($p, $row['login_password_hash'])) {
      $_SESSION['vet_id'] = (int)$row['id'];
      $_SESSION['vet_name'] = $row['name'];
      header('Location: vet_dashboard.php'); exit;
    } else {
      $error = 'Invalid credentials.';
    }
  }
}
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><title>Vet Login</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" type="image/png" href="TitleIcon.png">
  <style>
    body {
      background: #f5f5f5;
      font-family: Arial, sans-serif;
    }

    .wrap{
      max-width: 24vw;
      margin: 10vw auto;
      background:#0193F3;
      border-radius:1vw;
      padding:2vw;
      box-sizing:border-box;
    }

    h2{
      font-size:2vw;
      font-weight: 800;
      margin: 1vw 5vw;
      white-space: nowrap;
      color:#fff;
    }

    label{
      display:block;
      font-weight:700;
      margin:0.8vw 0 0.4vw;
      font-size:1vw;
      color:#fff;
    }

    input{
      width:100%;
      padding:0.8vw;
      border:1px solid #ccd4df;
      border-radius:0.8vw;
      font-size:0.9vw;
      box-sizing:border-box;
      height:2.8vw;
      outline: none;
    }

    .btn{
      width:100%;
      margin-top:2vw;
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


    @media (max-width:800px){
      .wrap{
        max-width:90vw;
        padding:4vw;
      }
      h2, label, input, .btn, .err{
        font-size:3vw;
      }
      input, .btn{
        height:7vw;
      }
    }
  </style>
</head>
<body>
  <div class="wrap">

    <div class="ImgBack">
      <img src="TitleName.png" alt="Title" style="max-width:8vw; height:auto;">
    </div>

    <h2>Vet Login</h2>
    <?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
    <form method="POST" action="vet_login.php">
      <label>Username</label>
      <input name="username" required autofocus>

      <label>Password</label>
      <input type="password" name="password" required>

      <button class="btn" type="submit">Sign in</button>
    </form>
  </div>
</body>
</html>
