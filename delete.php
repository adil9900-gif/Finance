<?php
require "db.php";
require "auth.php";
require_auth();

$uid = current_user_id();
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

if ($id > 0) {
  $stmt = $conn->prepare("DELETE FROM transactions WHERE id=? AND user_id=?");
  $stmt->bind_param("ii", $id, $uid);
  $stmt->execute();
}

header("Location: index.php");
exit;