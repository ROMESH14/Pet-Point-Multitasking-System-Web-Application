<?php
session_start();
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$items = $_SESSION['cart'] ?? [];
$total = 0.00;
foreach ($items as $it) { $total += ((float)$it['price'] * (int)$it['qty']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Your Cart • Pet Point</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" type="image/png" href="TitleIcon.png">
<link rel="stylesheet" href="cart.css">

</head>
<body>
  <div class="wrap">
    <div class="topbar">
      <h2>Your Cart</h2>
      <a class="btn gray" href="PetMart.php">Continue Shopping</a>
    </div>

    <?php if (!$items): ?>
      <p>Your cart is empty.</p>
    <?php else: ?>
      <form action="cart_update.php" method="POST">
        <table>
          <tr>
            <th>Item</th><th>Price (LKR)</th><th>Qty</th><th class="right">Subtotal (LKR)</th><th></th>
          </tr>
          <?php foreach ($items as $id => $it):
            $sub = (float)$it['price'] * (int)$it['qty'];
          ?>
            <tr>
              <td style="display:flex;align-items:center;gap:1vw">
                <img src="<?= h($it['image'] ?: 'no-image.png') ?>" alt="">
                <div><?= h($it['title']) ?></div>
              </td>
              <td><?= number_format((float)$it['price'], 2) ?></td>
              <td>
                <input class="InputQuality" type="number" name="qty[<?= (int)$id ?>]" value="<?= (int)$it['qty'] ?>" min="1">
              </td>
              <td class="right"><?= number_format($sub, 2) ?></td>
              <td>
                <button class="btn danger" type="submit" name="remove" value="<?= (int)$id ?>">Remove</button>
              </td>
            </tr>
          <?php endforeach; ?>
          <tr>
            <td colspan="3" class="right"><strong>Total</strong></td>
            <td class="right"><strong><?= number_format($total, 2) ?></strong></td>
            <td></td>
          </tr>
        </table>

        <div style="display:flex;justify-content:space-between;gap:1vw;margin-top:1vw">
          <button class="btn gray" type="submit" name="action" value="update">Update Cart</button>
          <a class="btn" href="checkout.php">Checkout</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
