<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function require_auth() {
  if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
  }
}

function current_user_id(): int {
  return (int)($_SESSION['user_id'] ?? 0);
}
?>