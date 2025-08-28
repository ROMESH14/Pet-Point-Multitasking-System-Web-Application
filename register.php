<?php
session_start();
require __DIR__ . '/config.php';

function fail($msg){ echo "<script>alert(".json_encode($msg)."); history.back();</script>"; exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $email    = trim($_POST['email'] ?? '');
  $password = (string)($_POST['password'] ?? '');
  $mobile   = trim($_POST['mobile'] ?? '');

  if ($username===''||$email===''||$password===''||$mobile==='') fail('Fill all fields.');
  if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/',$username)) fail('Invalid username.');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Invalid email.');
  if (strlen($password)<6) fail('Password must be at least 6 chars.');
  if (!preg_match('/^[0-9]{10,15}$/',$mobile)) fail('Mobile must be 10–15 digits.');

  $chk=$pdo->prepare("SELECT id FROM users WHERE username=:u OR email=:e LIMIT 1");
  $chk->execute([':u'=>$username,':e'=>$email]);
  if($chk->fetch()) fail('Username or email already exists.');

  $hash=password_hash($password,PASSWORD_DEFAULT);
  $ins=$pdo->prepare("INSERT INTO users (username,email,password_hash,mobile,name) VALUES (:u,:e,:ph,:m,:n)");
  $ins->execute([':u'=>$username,':e'=>$email,':ph'=>$hash,':m'=>$mobile,':n'=>$username]);
  $_SESSION['user_id']=(int)$pdo->lastInsertId();
  header('Location: dashboard.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><title>Register</title>
  <style>
    body{font-family:Inter,Arial,sans-serif;background:#f0f4f8;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
    .card{background:#0193F3;color:#fff;padding:30px;border-radius:20px;width:380px;box-shadow:0 8px 20px rgba(0,0,0,.2);text-align:center}
    .card h2{margin:0 0 18px}
    .input{width:100%;padding:10px;margin:8px 0;border:0;border-radius:10px;font-size:16px}
    .btn{width:100%;padding:12px;background:#FF6E00;border:0;border-radius:10px;color:#fff;font-weight:800;cursor:pointer}
    .btn:hover{background:#e35f02}
    .link{display:block;margin-top:12px;color:#fff}
  </style>
</head>
<body>
  <div class="card">
    <h2>Create Account</h2>
    <form method="POST">
      <input class="input" type="text"   name="username" placeholder="Username" required>
      <input class="input" type="email"  name="email"    placeholder="Email" required>
      <input class="input" type="tel"    name="mobile"   placeholder="Mobile (10–15 digits)" pattern="[0-9]{10,15}" required>
      <input class="input" type="password" name="password" placeholder="Password (min 6)" minlength="6" required>
      <button class="btn" type="submit">Register</button>
    </form>
    <a class="link" href="login.php">Already have an account? Login</a>
  </div>
</body>
</html>
