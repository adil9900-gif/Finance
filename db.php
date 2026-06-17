<?php
$host = "localhost";
$user = "root";
$pass = "";         // если есть пароль — впиши
$db   = "finance_db";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) die("DB connection failed: " . $conn->connect_error);
$conn->set_charset("utf8mb4");
?>