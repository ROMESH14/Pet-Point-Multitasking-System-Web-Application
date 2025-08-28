<?php
session_start();
require __DIR__ . '/config.php'; // $pdo

$products = $pdo->query("SELECT id, title, category, price, description, image_path FROM products ORDER BY id DESC")
                ->fetchAll(PDO::FETCH_ASSOC);

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$cartCount = 0;
if (!empty($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $row) { $cartCount += (int)$row['qty']; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <Title> Pet Point Multitasking System </Title>
  <link rel="icon" type="image" href="TitleIcon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,500;1,14..32,500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,900;1,14..32,800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Jersey+20&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="ViewPageCommon.css">
</head>
<body>
        <!-- Navigation Bar -->
        <div class="navresponsive">
            <nav class="navigationbar">
                <div class="navgrid">
                    <a href="#">
                        <img class="navimagetitle" src="TitleName.png" alt="Name">
                    </a>

                    <div class="navlinks">
                        <a class="navlink" href="LandingPage.html">Home</a>
                        <a class="navlink" href="PetView.php">Pet Animals</a>
                        <a class="navlink" href="StrayView.php">Stray Animals</a>
                        <a class="navlink" href="PetMart.php">Pet Mart</a>
                        <a class="navlink" href="VetView.php">Veterinarians</a>
                    </div>

                    <div class="navicons">
                        <a href="Cart.php">
                            <img class="navimage" src="Cart.png" alt="Cart">
                        </a>
                    </div>

                    <div class="userwrap">
                        <button class="user-btn" id="userBtn">
                            <img class="navimage" src="User.png" alt="User">
                        </button>

                        <div class="user-dd" id="userMenu">
                            <a href="#" id="openLogin">Login</a>
                            <a href="#" id="openRegister">Register</a>
                        </div>
                    </div>

                    <!-- Login Modal -->
                    <div class="modal" id="loginModal">
                        <div class="modal-card">

                            <div class="modal-head">
                                <h3 id="loginTitle">Login</h3>
                                <button class="close-x" data-close="loginModal">x</button>
                            </div>

                            <form class="modal-body" action="login.php" method="POST">
                                <div class="field">
                                    <label for="login_username">Username</label>
                                    <input id="login_username" name="username" type="text" required>
                                    </div>
                                    <div class="field">
                                    <label for="login_password">Password</label>
                                    <input id="login_password" name="password" type="password" required>
                                    </div>
                                    <div class="actions">
                                    <button class="btn-primary" type="submit">Login</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Register Modal -->
                    <div class="modal" id="registerModal">
                        <div class="modal-card">
                            <div class="modal-head">
                                <h3 id="registerTitle">Create Account</h3>
                                <button class="close-x" data-close="registerModal">x</button>
                            </div>

                            <form class="modal-body" action="register.php" method="POST">
                                <div class="field">
                                    <label for="reg_username">Username</label>
                                    <input id="reg_username" name="username" type="text" required>
                                </div>

                                <div class="field">
                                    <label for="reg_email">Email</label>
                                    <input id="reg_email" name="email" type="email" required>
                                </div>

                                <div class="field">
                                    <label for="reg_password">Password</label>
                                    <input id="reg_password" name="password" type="password" minlength="6" required>
                                </div>

                                <div class="field">
                                    <label for="reg_mobile">Mobile</label>
                                    <input id="reg_mobile" name="mobile" type="tel" pattern="[0-9]{10,15}" required>
                                </div>
                                
                                <div class="actions">
                                    <button class="btn-primary" type="submit">Register</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </nav>
        </div>

  <div class="page01">
    <img class="page01background" src="BlueBack.png" alt="">
  </div>

  <div class="Titles">
    <h1>Pet Mart</h1>
    <p>Everything your pet deserves</p>
  </div>

  <div class="ItemContainer">
    <div class="holder">
      <?php if (!$products): ?>
        <p style="text-align:center;color:#666;width:100%;">No products yet.</p>
      <?php else: ?>
        <?php foreach ($products as $p):
          $img = $p['image_path'] ?: 'no-image.png';
        ?>
          <div class="item-card">
            <div class="item-thumb">
              <img src="<?= h($img) ?>" alt="Product" style="width:100%;height:220px;object-fit:cover;display:block;">
            </div>
            <div class="item-body">
              <h3 class="item-title"><?= h($p['title']) ?></h3>
              <p class="item-text"><?= h($p['category']) ?> • LKR <?= number_format((float)$p['price'], 2) ?></p>
              <p class="item-meta"><?= h($p['description']) ?></p>

              <!-- Add to Cart -->
              <form action="cart_add.php" method="POST" style="margin-top:8px">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <input class="inputstyles" type="number" name="qty" value="1" min="1">
                <button class="BtnStyles" type="submit">
                  Add to Cart
                </button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <script src="ViewPageCommon.js"></script>
</body>
</html>
