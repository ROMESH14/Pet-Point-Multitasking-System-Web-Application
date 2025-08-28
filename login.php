<?php
session_start();
require __DIR__ . '/config.php';

function fail($msg){
  echo "<script>alert(".json_encode($msg)."); history.back();</script>"; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $identifier = trim($_POST['username'] ?? '');
  $password   = (string)($_POST['password'] ?? '');
  if ($identifier === '' || $password === '') fail('Enter username/email and password.');

  $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
  $stmt = $pdo->prepare($isEmail
    ? "SELECT id, password_hash FROM users WHERE email = :id LIMIT 1"
    : "SELECT id, password_hash FROM users WHERE username = :id LIMIT 1");
  $stmt->execute([':id'=>$identifier]);
  $user = $stmt->fetch();
  if (!$user || !password_verify($password, $user['password_hash'])) fail('Invalid credentials.');
  $_SESSION['user_id'] = (int)$user['id'];
  header('Location: dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><title>Login</title>
  <style>
    body{font-family:Inter,Arial,sans-serif;background:#f0f4f8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
    .card{background:#0193F3;color:#fff;padding:30px;border-radius:20px;width:350px;box-shadow:0 8px 20px rgba(0,0,0,.2);text-align:center}
    .card h2{margin:0 0 18px}
    .input{width:100%;padding:10px;margin:8px 0;border:0;border-radius:10px;font-size:16px}
    .btn{width:100%;padding:12px;background:#FF6E00;border:0;border-radius:10px;color:#fff;font-weight:800;cursor:pointer}
    .btn:hover{background:#e35f02}
    .link{display:block;margin-top:12px;color:#fff}
  </style>
</head>
<body>
  <div class="card">
    <h2>Login</h2>
    <form method="POST">
      <input class="input" type="text" name="username" placeholder="Username or Email" required>
      <input class="input" type="password" name="password" placeholder="Password" required>
      <button class="btn" type="submit">Login</button>
    </form>
    <a class="link" href="register.php">Create an account</a>
  </div>
</body>
</html>
