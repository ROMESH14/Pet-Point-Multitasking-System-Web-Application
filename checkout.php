<?php
// checkout.php
session_start();
require __DIR__ . '/config.php';

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
  header('Location: Cart.php');
  exit;
}

function cart_total($cart){
  $t = 0.0; foreach ($cart as $it){ $t += (float)$it['price'] * (int)$it['qty']; } return $t;
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $address = trim($_POST['address'] ?? '');
  $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

  if ($name==='' || $phone==='' || $address==='') {
    $err = 'Please fill all fields.';
  } else {
    // Create order
    $total = cart_total($cart);
    $pdo->beginTransaction();
    try {
      $stmt = $pdo->prepare("INSERT INTO orders (user_id, customer_name, phone, address, total) VALUES (:uid,:n,:ph,:ad,:t)");
      $stmt->execute([
        ':uid'=>$userId, ':n'=>$name, ':ph'=>$phone, ':ad'=>$address, ':t'=>$total
      ]);
      $orderId = (int)$pdo->lastInsertId();

      $itemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, product_id, title_snapshot, price_snapshot, qty, subtotal)
        VALUES (:oid,:pid,:title,:price,:qty,:sub)
      ");

      foreach ($cart as $pid => $it) {
        $sub = (float)$it['price'] * (int)$it['qty'];
        $itemStmt->execute([
          ':oid'   => $orderId,
          ':pid'   => (int)$pid,
          ':title' => $it['title'],
          ':price' => (float)$it['price'],
          ':qty'   => (int)$it['qty'],
          ':sub'   => $sub,
        ]);
      }

      $pdo->commit();
      // Clear cart
      $_SESSION['cart'] = [];
      echo "<script>alert('Order placed! Order #{$orderId}'); window.location.href='PetMart.php';</script>";
      exit;
    } catch (Throwable $e) {
      $pdo->rollBack();
      $err = 'Failed to place order. Please try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Checkout • Pet Point</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" type="image/png" href="TitleIcon.png">
  <style>
    .wrap{max-width:720px;margin:30px auto;padding:0 16px;font-family:Arial,sans-serif}
    label{display:block;font-weight:700;margin:10px 0 6px}
    input,textarea{width:100%;padding:10px;border:1px solid #ccd4df;border-radius:10px}
    .btn{background:#FF6E00;color:#fff;border:0;padding:12px 16px;border-radius:10px;font-weight:800;cursor:pointer;margin-top:12px}
    .err{color:#b91c1c;background:#fee2e2;border:1px solid #fecaca;padding:10px;border-radius:10px;margin:10px 0}
  </style>
</head>
<body>
  <div class="wrap">
    <h2>Checkout</h2>
    <?php if ($err): ?><div class="err"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="POST" action="checkout.php">
      <label>Name</label>
      <input name="name" required>
      <label>Phone</label>
      <input name="phone" pattern="[0-9]{7,15}" required>
      <label>Address</label>
      <textarea name="address" rows="3" required></textarea>
      <button class="btn" type="submit">Place Order (LKR <?= number_format(cart_total($cart),2) ?>)</button>
    </form>
  </div>
</body>
</html>
