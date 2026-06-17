<?php
require "db.php";
require "auth.php";
require_auth();

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $type = $_POST["type"] ?? "";
  $amount = $_POST["amount"] ?? "";
  $category = trim($_POST["category"] ?? "");
  $note = trim($_POST["note"] ?? "");
  $uid = current_user_id();

  if (!in_array($type, ["income","expense"], true)) $error = "Неверный тип";
  else if (!is_numeric($amount) || (float)$amount <= 0) $error = "Сумма должна быть > 0";
  else {
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, category, note) VALUES (?, ?, ?, ?, ?)");
    $amt = (float)$amount;
    $stmt->bind_param("isdss", $uid, $type, $amt, $category, $note);
    $stmt->execute();
    header("Location: index.php");
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Добавить</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<div class="container">
  <h1>Добавить операцию</h1>
  <div class="card">
    <?php if($error): ?><div style="color:#ff9a9a; margin-bottom:10px;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="form-grid">
      <div>
        <label>Тип</label>
        <select name="type" required>
          <option value="income">Доход</option>
          <option value="expense">Расход</option>
        </select>
      </div>
      <div><label>Сумма</label><input type="number" step="0.01" min="0.01" name="amount" required /></div>
      <div class="full"><label>Категория</label><input type="text" name="category" /></div>
      <div class="full"><label>Комментарий</label><input type="text" name="note" /></div>
      <div class="full actions">
        <button type="submit">Сохранить</button>
        <a href="index.php">Назад</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>