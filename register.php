<?php
require "db.php";
require "auth.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email = trim($_POST["email"] ?? "");
  $pass1 = $_POST["password"] ?? "";
  $pass2 = $_POST["password2"] ?? "";

  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = "Неверный email";
  else if (strlen($pass1) < 6) $error = "Пароль минимум 6 символов";
  else if ($pass1 !== $pass2) $error = "Пароли не совпадают";
  else {
    $hash = password_hash($pass1, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
    $stmt->bind_param("ss", $email, $hash);

    if ($stmt->execute()) {
      $_SESSION['user_id'] = $conn->insert_id;
      $_SESSION['email'] = $email;
      header("Location: index.php");
      exit;
    } else {
      $error = "Email уже занят";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Регистрация</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
<div class="container">
  <h1>Регистрация</h1>
  <div class="card">
    <?php if($error): ?><div style="color:#ff9a9a; margin-bottom:10px;"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" class="form-grid">
      <div class="full"><label>Email</label><input type="email" name="email" required /></div>
      <div><label>Пароль</label><input type="password" name="password" required /></div>
      <div><label>Повтори пароль</label><input type="password" name="password2" required /></div>
      <div class="full actions">
        <button type="submit">Создать</button>
        <a href="login.php">Уже есть аккаунт</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>