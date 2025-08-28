<?php
require __DIR__ . '/config.php';

$vet_id = (int)($_GET['vet_id'] ?? 0);
$stmt = $pdo->prepare("SELECT id, name, clinic, phone FROM veterinarians WHERE id=:id AND status='active' LIMIT 1");
$stmt->execute([':id'=>$vet_id]);
$vet = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$vet) { echo "Vet not found."; exit; }

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
session_start();
$user_id = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Book Vet • <?= h($vet['name']) ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="icon" type="image/png" href="TitleIcon.png">
  <style>
    body {
      background: #f5f5f5;
      font-family: Arial, sans-serif;
    }

    .wrap{
      max-width: 60vw;
      margin: 3vw auto;
      padding: 2vw;
      background-color: #0193F3;
      border-radius: 1vw;
      color: #fff;
    }

    h2 {
      color: #fff;
      font-size: 1.5vw;
      margin-bottom: 1vw;
    }

    label{
      display:block;
      font-weight:700;
      color: #fff;
      margin: 0.8vw 0 0.4vw;
      font-size: 1vw;
    }

    input, textarea, select{
      width: 100%;
      padding: 0.8vw;
      border:1px solid #FF6E00;
      border-radius:0.8vw;
      font-size: 0.9vw;
      box-sizing: border-box;
      height: 2.8vw;  /* same height for inputs, selects */
    }

    textarea{
      height: 5vw;  /* slightly taller for notes */
      resize: vertical;
      padding-top:0.8vw;
    }

    .btn{
      background:#FF6E00;
      color:#fff;
      border:0;
      padding:0.8vw 1.5vw;
      border-radius:0.8vw;
      font-weight:800;
      font-size:0.9vw;
      cursor:pointer;
      margin-top:1vw;
    }

    .muted{
      color:#e0e0e0;
      margin-bottom:1.5vw;
      font-size:0.9vw;
    }

    .row{
      display:flex;
      gap:1vw;
    }

    .row > div{
      flex:1;
    }

    @media (max-width: 800px){
      .wrap {
        max-width: 90vw;
      }
      h2, label, .btn, .muted, input, select, textarea{
        font-size: 3vw;
        height: 7vw;
      }
      textarea{
        height: 12vw;
      }
    }
  </style>
</head>
<body>
  <div class="wrap">
    <h2>Book Appointment with <?= h($vet['name']) ?></h2>
    <p class="muted"><?= h($vet['clinic']) ?> • <?= h($vet['phone']) ?></p>

    <form action="vet_book_store.php" method="POST">
      <input type="hidden" name="vet_id" value="<?= (int)$vet['id'] ?>">

      <label>Your Name</label>
      <input name="customer_name" required>

      <label>Phone</label>
      <input name="phone" pattern="[0-9]{7,15}" required>

      <div class="row">
        <div>
          <label>Preferred Date</label>
          <input type="date" name="preferred_date" required>
        </div>
        <div>
          <label>Preferred Time</label>
          <input type="time" name="preferred_time" required>
        </div>
      </div>

      <label>Pet Type</label>
      <select name="pet_type" required>
        <option value="">--Select--</option>
        <option>Dog</option>
        <option>Cat</option>
        <option>Bird</option>
        <option>Other</option>
      </select>

      <label>Reason / Notes</label>
      <textarea name="reason" rows="3" required></textarea>

      <button class="btn" type="submit">Send Request</button>
    </form>
  </div>
</body>
</html>
