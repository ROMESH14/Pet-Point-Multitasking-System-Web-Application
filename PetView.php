<?php
require __DIR__ . '/config.php';

$q = $pdo->query("
  SELECT id, pet_name, pet_category, other_pet_category, pet_type, pet_age, pet_gender,
         owner_name, owner_mobile, owner_address, image_path
  FROM pets
  WHERE status = 'approved'
  ORDER BY id DESC
");
$rows = $q->fetchAll(PDO::FETCH_ASSOC);

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <Title> Pet Point Multitasking System </Title>
    <link rel="icon" type="image" href="TitleIcon.png">
        
    <!--Fonts-->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,500;1,14..32,500&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,900;1,14..32,800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Jersey+20&display=swap" rel="stylesheet">

    <!--External Files Linking-->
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
        <h1>Adopt Pet Animals</h1>
        <p>Find your forever friend today</p>
    </div>

    <div class="ItemContainer">
        <div class="holder">
            <?php if (!$rows): ?>
                <p style="text-align:center;color:#666;width:100%;">No approved pets yet.</p>
            <?php else: ?>
                <?php foreach ($rows as $p):
                    $title = $p['pet_name'] !== '' ? $p['pet_name'] : ($p['pet_type'] ?: 'Pet');
                    $breed = $p['pet_type'];
                    $cat   = ($p['pet_category'] === 'Other' && !empty($p['other_pet_category']))
                                ? $p['other_pet_category'] : $p['pet_category'];
                    $img   = !empty($p['image_path']) ? $p['image_path'] : 'no-image.png';
                ?>
                    <div class="item-card">
                        <div class="item-thumb">
                            <img src="<?= h($img) ?>" alt="Pet">
                        </div>
                        <div class="item-body">
                            <h3 class="item-title"><?= h($title) ?></h3>
                            <p class="item-text"><?= h($breed) ?></p>
                            <button class="btn-primary view-details-btn" 
                                    data-name="<?= h($title) ?>"
                                    data-type="<?= h($breed) ?>"
                                    data-category="<?= h($cat) ?>"
                                    data-age="<?= (int)$p['pet_age'] ?>"
                                    data-gender="<?= h($p['pet_gender']) ?>"
                                    data-owner="<?= h($p['owner_name']) ?>"
                                    data-mobile="<?= h($p['owner_mobile']) ?>"
                                    data-address="<?= h($p['owner_address']) ?>"
                                    data-img="<?= h($img) ?>">
                                View Details
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal" id="petDetailsModal">
        <div class="modal-card">
            <div class="modal-head">
                <h3 id="modalTitle">Pet Details</h3>
                <button class="close-x" data-close="petDetailsModal">x</button>
            </div>
            <div class="modal-body" id="modalBody">
                <img id="modalImg" src="" alt="Pet">
                <p><strong>Category:</strong> <span id="modalCategory"></span></p>
                <p><strong>Type/Breed:</strong> <span id="modalType"></span></p>
                <p><strong>Age:</strong> <span id="modalAge"></span> | <strong>Gender:</strong> <span id="modalGender"></span></p>
                <p><strong>Owner:</strong> <span id="modalOwner"></span></p>
                <p><strong>Contact:</strong> <span id="modalMobile"></span></p>
                <p><strong>Address:</strong> <span id="modalAddress"></span></p>
            </div>
        </div>
    </div>

    <script src="ViewPageCommon.js"></script>
</body>
</html>
