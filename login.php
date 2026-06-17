<?php
require "db.php";
require "auth.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $pass  = $_POST["password"] ?? "";

  $stmt = $conn->prepare("SELECT id, email, password_hash FROM users WHERE email=? LIMIT 1");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $res = $stmt->get_result();

  if ($row = $res->fetch_assoc()) {
    if (password_verify($pass, $row["password_hash"])) {
      $_SESSION["user_id"] = (int)$row["id"];
      $_SESSION["email"] = $row["email"];
      header("Location: index.php");
      exit;
    }
  }
  $error = "Неверный email или пароль";
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Вход</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<div class="container">
  <h1>Вход</h1>
  <div class="card">
    <?php if($error): ?><div style="color:#ff9a9a; margin-bottom:10px;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="form-grid">
      <div class="full"><label>Email</label><input type="email" name="email" required /></div>
      <div class="full"><label>Пароль</label><input type="password" name="password" required /></div>
      <div class="full actions">
        <button type="submit">Войти</button>
        <a href="register.php">Регистрация</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>